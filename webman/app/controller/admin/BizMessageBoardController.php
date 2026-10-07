<?php

namespace app\controller\admin;

use support\Request;
use app\service\BizMessageBoardService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;

class BizMessageBoardController
{
    public function list(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'admin:messageBoard:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $service = new BizMessageBoardService();
        $params = convert_to_snake_case($request->all());
        $result = $service->selectMessageList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    public function getInfo(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'admin:messageBoard:query')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $messageId = intval(end($parts));
        $service = new BizMessageBoardService();
        $message = $service->selectMessageById($messageId);
        if (!$message) return AjaxResult::error('留言不存在');
        return AjaxResult::success($message);
    }

    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'admin:messageBoard:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        if (empty($data['title']) || empty($data['content'])) {
            return AjaxResult::error('留言标题和内容不能为空');
        }
        $data['create_by'] = $request->loginUser->user->user_name ?? '';
        $service = new BizMessageBoardService();
        $result = $service->insertMessage($data);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    public function reply(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'admin:messageBoard:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        $messageId = intval($data['message_id'] ?? 0);
        if (!$messageId) return AjaxResult::error('留言ID不能为空');
        if (empty($data['content'])) return AjaxResult::error('回复内容不能为空');
        $service = new BizMessageBoardService();
        $message = \app\model\BizMessageBoard::find($messageId);
        if (!$message) return AjaxResult::error('留言不存在');
        $result = $service->insertReply([
            'message_id' => $messageId,
            'content' => $data['content'],
            'create_by' => $request->loginUser->user->user_name ?? '',
        ]);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 删除自己的帖子（级联删除其下回复）
    public function removeOwn(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'admin:messageBoard:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $messageIds = $request->input('messageIds', '');
        if (!is_array($messageIds)) {
            $messageIds = explode(',', $messageIds);
        }
        $messageIds = array_map('intval', array_filter($messageIds));
        if (empty($messageIds)) return AjaxResult::error('请选择要删除的留言');
        $service = new BizMessageBoardService();
        $userName = $request->loginUser->user->user_name ?? '';
        $count = $service->deleteOwnMessages($messageIds, $userName);
        if ($count <= 0) return AjaxResult::error('仅能删除自己发布的留言');
        return AjaxResult::success('删除成功');
    }

    // 管理删除任意帖子（级联删除其下回复）
    public function remove(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'admin:messageBoard:remove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $messageIds = $request->input('messageIds', '');
        if (!is_array($messageIds)) {
            $messageIds = explode(',', $messageIds);
        }
        $messageIds = array_map('intval', array_filter($messageIds));
        if (empty($messageIds)) return AjaxResult::error('请选择要删除的留言');
        $service = new BizMessageBoardService();
        $result = $service->deleteMessages($messageIds);
        return AjaxResult::toAjax($result ? 1 : 0);
    }
}
