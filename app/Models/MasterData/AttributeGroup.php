<?php

namespace App\Models\MasterData;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttributeGroup extends Model
{
    use HasFactory;

    protected $table = 'm_attribute_group';

    protected $fillable = [
        'code',
        'name',
        'description'
    ];

    public function attributes()
    {
        return $this->hasMany(Attribute::class, 'group_id');
    }
}
