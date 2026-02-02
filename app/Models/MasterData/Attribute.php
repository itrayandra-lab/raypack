<?php

namespace App\Models\MasterData;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    use HasFactory;

    protected $table = 'm_attribute';

    protected $fillable = [
        'group_id',
        'code',
        'name',
        'description',
        'data_type',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function group()
    {
        return $this->belongsTo(AttributeGroup::class, 'group_id');
    }
}
