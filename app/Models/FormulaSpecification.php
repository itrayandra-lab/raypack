<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    // Status options
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESS = 'process';
    const STATUS_FINISH = 'finish';
    const STATUS_REJECTED = 'rejected';

    public static function getStatusOptions()
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_PROCESS => 'Process',
            self::STATUS_FINISH => 'Finish',
            self::STATUS_REJECTED => 'Rejected'
        ];
    }

    public function getStatusLabelAttribute()
    {
        $statuses = self::getStatusOptions();
        return $statuses[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        switch ($this->status) {
            case self::STATUS_PENDING:
                return 'badge-info';
            case self::STATUS_PROCESS:
                return 'badge-warning';
            case self::STATUS_FINISH:
                return 'badge-success';
            case self::STATUS_REJECTED:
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