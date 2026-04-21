<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductApproval extends Model
{
    use HasFactory;

    protected $table = 't_product_approval';

    protected $fillable = [
        'approval_no',
        'approval_date',
        'formula_id',
        'manufacture_id',
        'application',
        'other_notes',
        'rnd_note',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'approval_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function manufacture(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'manufacture_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function signoffs(): HasMany
    {
        return $this->hasMany(ProductApprovalSignoff::class, 'product_approval_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProductApprovalAttachment::class, 'product_approval_id');
    }

    public static function generateApprovalNo(): string
    {
        $year = date('Y');
        $month = date('m');
        $prefix = "PA/{$year}/{$month}/";
        
        $lastApproval = self::where('approval_no', 'like', $prefix . '%')
            ->orderBy('approval_no', 'desc')
            ->first();
        
        if ($lastApproval) {
            $lastNumber = (int) substr($lastApproval->approval_no, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /** Siapapun yang tanda tangan → langsung approved */
    public function checkAndApprove(): void
    {
        $this->update(['status' => 'approved']);
    }
}
