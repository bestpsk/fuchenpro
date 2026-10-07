<?php

namespace app\model;

use support\Model;

class BizMessageBoardReply extends Model
{
    protected $table = 'biz_message_board_reply';
    protected $primaryKey = 'reply_id';
    public $timestamps = false;

    protected $fillable = [
        'message_id', 'content', 'create_by', 'create_time'
    ];
}
