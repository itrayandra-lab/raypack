<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageRead extends Model
{
    protected $table    = 't_message_reads';
    public    $timestamps = false;

    protected $fillable = ['message_id', 'user_id', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function message() { return $this->belongsTo(Message::class, 'message_id'); }
    public function user()    { return $this->belongsTo(User::class, 'user_id'); }
}
