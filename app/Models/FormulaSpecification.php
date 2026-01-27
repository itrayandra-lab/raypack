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
        'packaging',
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
    const STATUS_PROGRESS = 'progress';
    const STATUS_DONE = 'done';
    const STATUS_REVISION = 'revision';

    public static function getStatusOptions()
    {
        return [
            self::STATUS_PROGRESS => 'Progress',
            self::STATUS_DONE => 'Done',
            self::STATUS_REVISION => 'Revision'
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
            case self::STATUS_PROGRESS:
                return 'badge-warning';
            case self::STATUS_DONE:
                return 'badge-success';
            case self::STATUS_REVISION:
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
}