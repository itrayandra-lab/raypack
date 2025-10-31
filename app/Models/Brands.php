<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Brands extends Model
{
    use HasFactory;

    protected $table = 'brands';

    protected $fillable = [
        'name',
        'code',
        'customer_id',
        'last_user_id',
    ];

    protected $casts = [
        'name' => 'string',
        'code' => 'string',
        'customer_id' => 'integer',
        'last_user_id' => 'string',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function lastUser()
    {
        return $this->belongsTo(User::class, 'last_user_id', 'id');
    }
}
