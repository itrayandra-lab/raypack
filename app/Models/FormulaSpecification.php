<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;

class FormulaSpecification extends Model
{
    use HasFactory;

    protected $table = 't_formula_specification';

    protected $fillable = [
        'formula_id',
        'dev_rnd_date',
        'color',
        'form_types',
        'odor',
        'packaging_type_id',
        'homogeneity',
        'ph_standard',
        'ph_result',
        'viscosity_standard_rotor',
        'viscosity_result_rotor',
        'revs_standard',
        'revs_result',
        'viscosity_time_standard',
        'viscosity_time_result',
        'angle_standard',
        'angle_result',
        'range_standard',
        'range_result',
        'density_standard',
        'density_result',
        'status',
        'note',
        'expired'
    ];

    protected $casts = [
        'dev_rnd_date' => 'date'
    ];

    public static function getStatusOptions()
    {
        $group = AttributeGroup::where('code', 'STS_SPECK')->first();

        if (!$group) {
            return collect([]);
        }

        return Attribute::where('group_id', $group->id)->get()->keyBy('code');
    }

    public function getStatusLabelAttribute()
    {
        $statuses = self::getStatusOptions();
        $status = $statuses->where('code', $this->status)->first();
        return $status ? $status->name : $this->status;
    }

    public function getStatusColorAttribute()
    {
        switch (strtoupper($this->status)) {
            case 'PENDING':
                return 'badge-info';
            case 'PROCESS':
            case 'REVISION':
                return 'badge-warning';
            case 'FINISH':
                return 'badge-success';
            case 'CANCEL':
            case 'CANCELED':
                return 'badge-danger';
            default:
                return 'badge-secondary';
        }
    }

    // Relationships
    public function formula()
    {
        return $this->belongsTo(Formula::class , 'formula_id');
    }

    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class , 'packaging_type_id');
    }

    // Accessor for viscosity (combined format)
    public function getViscosityAttribute()
    {
        if ($this->viscosity_result_rotor) {
            $viscosity = $this->viscosity_result_rotor;
            if ($this->revs_result) {
                $viscosity .= ' @ ' . $this->revs_result . ' RPM';
            }
            return $viscosity;
        }
        return null;
    }
}