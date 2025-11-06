<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = ['prefix', 'name', 'email', 'address', 'city', 'phone_number', 'note'];

    public function picDetails()
    {
        return $this->hasMany(PicDetail::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class);
    }

    public function requestSamples()
    {
        return $this->hasMany(RequestSample::class, 'customer_id');
    }
}
