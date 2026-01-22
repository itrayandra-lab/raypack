<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngredientsTechnical extends Model
{
    use HasFactory;

    protected $table = 'm_ingredients_technical';

    protected $fillable = [
        'ingredient_code',
        'ingredient_master_id',
        'ingredient_name',
        'supplier_id',
        'appearance',
        'odor',
        'ph_range',
        'shelf_life_months',
        'halal_status',
        'halal_certification_body',
        'msds_file_path',
        'coa_sample_path',
        'specification_file_path',
        'producer_country',
        'technical_note'
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->ingredient_code)) {
                $year = date('y');
                $lastCode = static::where('ingredient_code', 'like', "BB{$year}%")
                    ->orderBy('ingredient_code', 'desc')
                    ->first();
                
                if ($lastCode) {
                    $lastNumber = intval(substr($lastCode->ingredient_code, 4));
                    $newNumber = $lastNumber + 1;
                } else {
                    $newNumber = 1;
                }
                
                $model->ingredient_code = 'BB' . $year . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public static function getAsianCountries()
    {
        return [
            'Indonesia' => 'Indonesia',
            'Malaysia' => 'Malaysia',
            'Singapore' => 'Singapore',
            'Thailand' => 'Thailand',
            'Philippines' => 'Philippines',
            'Vietnam' => 'Vietnam',
            'Cambodia' => 'Cambodia',
            'Laos' => 'Laos',
            'Myanmar' => 'Myanmar',
            'Brunei' => 'Brunei',
            'China' => 'China',
            'Japan' => 'Japan',
            'South Korea' => 'South Korea',
            'North Korea' => 'North Korea',
            'Taiwan' => 'Taiwan',
            'Hong Kong' => 'Hong Kong',
            'Macau' => 'Macau',
            'India' => 'India',
            'Pakistan' => 'Pakistan',
            'Bangladesh' => 'Bangladesh',
            'Sri Lanka' => 'Sri Lanka',
            'Nepal' => 'Nepal',
            'Bhutan' => 'Bhutan',
            'Maldives' => 'Maldives',
            'Afghanistan' => 'Afghanistan',
            'Iran' => 'Iran',
            'Iraq' => 'Iraq',
            'Saudi Arabia' => 'Saudi Arabia',
            'UAE' => 'UAE',
            'Qatar' => 'Qatar',
            'Kuwait' => 'Kuwait',
            'Bahrain' => 'Bahrain',
            'Oman' => 'Oman',
            'Yemen' => 'Yemen',
            'Jordan' => 'Jordan',
            'Lebanon' => 'Lebanon',
            'Syria' => 'Syria',
            'Turkey' => 'Turkey',
            'Israel' => 'Israel',
            'Palestine' => 'Palestine',
            'Cyprus' => 'Cyprus',
            'Georgia' => 'Georgia',
            'Armenia' => 'Armenia',
            'Azerbaijan' => 'Azerbaijan',
            'Kazakhstan' => 'Kazakhstan',
            'Kyrgyzstan' => 'Kyrgyzstan',
            'Tajikistan' => 'Tajikistan',
            'Turkmenistan' => 'Turkmenistan',
            'Uzbekistan' => 'Uzbekistan',
            'Mongolia' => 'Mongolia'
        ];
    }
}