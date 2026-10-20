<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Division extends Model
{
    protected $table = 'm_division';
    
    protected $fillable = [
        'division_name',
        'code_div'
    ];

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function notificationEventsAsSource()
    {
        return $this->hasMany(NotificationEvent::class, 'source_division_id');
    }

    public function notificationEventTargets()
    {
        return $this->hasMany(NotificationEventTarget::class, 'division_id');
    }
}
