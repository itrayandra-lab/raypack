<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTag extends Model
{
    protected $table = 't_message_tags';

    protected $fillable = ['message_id', 'tagged_user_id'];

    public function message()    { return $this->belongsTo(Message::class, 'message_id'); }
    public function taggedUser() { return $this->belongsTo(User::class, 'tagged_user_id'); }
}
