<?php

namespace app\model;

use support\Model;

class BizMessageBoard extends Model
{
    protected $table = 'biz_message_board';
    protected $primaryKey = 'message_id';
    public $timestamps = false;

    protected $fillable = [
        'title', 'content',
        'create_by', 'create_time', 'update_by', 'update_time'
    ];

    public function replies()
    {
        return $this->hasMany(BizMessageBoardReply::class, 'message_id', 'message_id');
    }
}
