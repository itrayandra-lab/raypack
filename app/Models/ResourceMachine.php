<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResourceMachine extends Model
{
    protected $table = 'm_resource_machine';
    
    protected $fillable = [
        'machine_name',
        'code_mc',
        'process_type',
        'max_cap_kg',
        'status',
        'description',
        'last_maintenance',
        'next_maintenance'
    ];

    protected $casts = [
        'last_maintenance' => 'date',
        'next_maintenance' => 'date',
    ];

    public function getMaintenanceStatusAttribute()
    {
        if (!$this->next_maintenance) {
            return 'No Schedule';
        }
        
        $daysUntilMaintenance = now()->diffInDays($this->next_maintenance, false);
        
        if ($daysUntilMaintenance < 0) {
            return 'Overdue';
        } elseif ($daysUntilMaintenance <= 7) {
            return 'Due Soon';
        }
        
        return 'Normal';
    }
}
