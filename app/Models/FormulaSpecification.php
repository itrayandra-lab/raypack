<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterData\Attribute;

class FormulaSpecification extends Model
{
    use HasFactory;

    protected $table = 't_formula_specification';

    protected $fillable = [
        'formula_id',
        'dev_rnd_date',
        'color',
        'odor',
        'packaging_type_id',
        'homogeneity',
        'ph_standard',
        'ph_result',
        'viscosity_standard_rotor',
        'viscosity_result_rotor',
        'revs_standard',
        'revs_result',
        'angle_standard',
        'angle_result',
        'range_standard',
        'range_result',
        'density_standard',
        'density_result',
        'status',
        'note'
    ];

    protected $casts = [
        'dev_rnd_date' => 'date'
    ];

    public static function getStatusOptions()
    {
        return Attribute::where('group_id', 2)
            ->where('is_active', true)
            ->pluck('name', 'code')
            ->toArray();
    }

    public function getStatusLabelAttribute()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        switch (strtoupper($this->status)) {
            case 'PENDING':
                return 'badge-info';
            case 'REVISION':
                return 'badge-warning';
            case 'FINISH':
                return 'badge-success';
            case 'CANCELED':
                return 'badge-danger';
            default:
                return 'badge-secondary';
        }
    }

    // Relationships
    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class, 'packaging_type_id');
    }
}