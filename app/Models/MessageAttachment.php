<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageAttachment extends Model
{
    protected $table = 't_message_attachments';

    protected $fillable = ['message_id', 'file_path', 'file_name', 'mime_type', 'size'];

    public function message()
    {
        return $this->belongsTo(Message::class, 'message_id');
    }
}
