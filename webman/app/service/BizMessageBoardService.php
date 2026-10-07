<?php

namespace app\service;

use app\model\BizMessageBoard;
use app\model\BizMessageBoardReply;
use app\model\SysUser;

/**
 * 留言板服务（全公司可见：不做数据权限过滤，区别于问题反馈）
 */
class BizMessageBoardService
{
    public function selectMessageList($params = [])
    {
        $query = BizMessageBoard::query()->withCount('replies');
        if (!empty($params['title'])) {
            $query->where('title', 'like', '%' . $params['title'] . '%');
        }
        if (!empty($params['create_by'])) {
            $query->where('create_by', 'like', '%' . $params['create_by'] . '%');
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $list = $query->orderBy('message_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
        // 批量映射发布人昵称，避免N+1查询
        $userNames = $list->getCollection()->pluck('create_by')->filter()->unique()->values()->all();
        $userMap = SysUser::whereIn('user_name', $userNames)->pluck('nick_name', 'user_name');
        $list->getCollection()->each(function ($item) use ($userMap) {
            $item->create_nick_name = $userMap[$item->create_by] ?? $item->create_by;
        });
        return $list;
    }

    public function selectMessageById($messageId)
    {
        $message = BizMessageBoard::find($messageId);
        if ($message) {
            // 批量查询帖子和所有回复的用户昵称，避免N+1查询
            $message->replies = BizMessageBoardReply::where('message_id', $messageId)
                ->orderBy('reply_id', 'asc')->get();
            $userNames = collect([$message->create_by])
                ->merge($message->replies->pluck('create_by'))->filter()->unique()->values()->all();
            $userMap = SysUser::whereIn('user_name', $userNames)->pluck('nick_name', 'user_name');

            $message->create_nick_name = $userMap[$message->create_by] ?? $message->create_by;
            $message->replies->each(function ($reply) use ($userMap) {
                $reply->create_nick_name = $userMap[$reply->create_by] ?? $reply->create_by;
            });
        }
        return $message;
    }

    public function insertMessage($data)
    {
        $data['create_time'] = date('Y-m-d H:i:s');
        return BizMessageBoard::create($data);
    }

    public function insertReply($data)
    {
        $data['create_time'] = date('Y-m-d H:i:s');
        return BizMessageBoardReply::create($data);
    }

    /**
     * 删除自己的帖子（仅 create_by 归属本人的可删，级联删除其下全部回复）
     * 返回实际删除条数
     */
    public function deleteOwnMessages($messageIds, $userName)
    {
        $ownIds = BizMessageBoard::whereIn('message_id', $messageIds)
            ->where('create_by', $userName)->pluck('message_id')->toArray();
        if (empty($ownIds)) {
            return 0;
        }
        BizMessageBoardReply::whereIn('message_id', $ownIds)->delete();
        return BizMessageBoard::whereIn('message_id', $ownIds)->delete();
    }

    /**
     * 管理删除任意帖子（级联删除其下全部回复）
     */
    public function deleteMessages($messageIds)
    {
        BizMessageBoardReply::whereIn('message_id', $messageIds)->delete();
        return BizMessageBoard::whereIn('message_id', $messageIds)->delete();
    }
}
