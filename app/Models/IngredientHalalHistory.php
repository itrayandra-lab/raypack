<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngredientHalalHistory extends Model
{
    protected $table = 't_ingredient_halal_histories';

    protected $fillable = [
        'ingredient_technical_id',
        'version',
        'action',
        'halal_status',
        'halal_certification_body',
        'halal_certificate_number',
        'halal_certificate_file_path',
        'halal_certificate_start_date',
        'halal_certificate_expired_date',
        'changed_by',
    ];

    protected $casts = [
        'version' => 'integer',
        'halal_certificate_start_date' => 'date:Y-m-d',
        'halal_certificate_expired_date' => 'date:Y-m-d',
    ];

    public function ingredientTechnical()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'ingredient_technical_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}