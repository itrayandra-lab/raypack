<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormulaProcedure extends Model
{
    use HasFactory;

    protected $table = 't_formula_procedure';

    protected $fillable = [
        'formula_id',
        'phase',
        'step_no',
        'description',
        'logged_at'
    ];

    protected $casts = [
        'logged_at' => 'datetime'
    ];

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }
}