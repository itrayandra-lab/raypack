<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeInventory extends Model
{
    public const CATEGORIES = [
        'Laptop',
        'PC',
        'Monitor',
        'Keyboard',
        'Mouse',
        'Printer',
        'Handphone',
        'TV',
        'Proyektor',
        'Kamera',
        'Tablet',
        'Lainnya',
    ];

    public const CONDITIONS = [
        'Baik',
        'Rusak Ringan',
        'Rusak Berat',
    ];

    protected $table = 'm_employee_inventories';

    protected $fillable = [
        'employee_id',
        'item_name',
        'category',
        'brand',
        'model',
        'specifications',
        'serial_number',
        'condition',
        'photo',
        'received_date',
        'notes',
    ];

    protected $casts = [
        'received_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? asset($this->photo) : null;
    }
}
