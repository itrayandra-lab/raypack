<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HppCalculation extends Model
{
    protected $table = 't_hpp_calculations';

    protected $fillable = [
        'formula_id',
        'formula_number',
        'quotation_no',
        'customer_id',
        'quotation_vat_status',
        'quotation_vat_percentage',
        'revision_no',
        'vat_status',
        'vat_percentage',
        'addition_input',
        'total_materials_cost',
        'total_vat_amount',
        'addition_amount',
        'final_price_per_gram',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'hpp_no',
        'is_locked',
        'locked_at',
    ];

    protected $casts = [
        'vat_percentage' => 'decimal:2',
        'total_materials_cost' => 'decimal:4',
        'total_vat_amount' => 'decimal:4',
        'addition_amount' => 'decimal:4',
        'final_price_per_gram' => 'decimal:4',
        'approved_at' => 'datetime',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(HppCalculationItem::class, 'hpp_calculation_id');
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'hpp_calculation_id');
    }

    /** Nomor HPP berikutnya: HPPMMYY-NNN, nomor urut reset tiap bulan. */
    public static function nextHppNo(?\Carbon\Carbon $date = null): string
    {
        $date ??= now();
        $period = $date->format('my');

        return \Illuminate\Support\Facades\DB::transaction(function () use ($period) {
            $next = static::bumpSequence($period);

            return 'HPP' . $period . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        });
    }

    /** Pratinjau nomor berikutnya tanpa menaikkan penghitung (untuk tampilan form). */
    public static function previewHppNo(?\Carbon\Carbon $date = null): string
    {
        $date ??= now();
        $period = $date->format('my');
        $last = static::sequenceStart($period);
        $current = \Illuminate\Support\Facades\DB::table('t_hpp_sequences')->where('period', $period)->value('last_no');
        $next = max($last, (int) ($current ?? 0)) + 1;

        return 'HPP' . $period . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /** Naikkan penghitung periode dengan kunci baris agar aman dari nomor ganda. */
    private static function bumpSequence(string $period): int
    {
        $db = \Illuminate\Support\Facades\DB::table('t_hpp_sequences');
        if (! $db->where('period', $period)->exists()) {
            $db->insert(['period' => $period, 'last_no' => static::sequenceStart($period)]);
        }

        $row = $db->where('period', $period)->lockForUpdate()->first();
        $next = max((int) $row->last_no, static::sequenceStart($period)) + 1;
        $db->where('period', $period)->update(['last_no' => $next]);

        return $next;
    }

    /** Nilai awal penghitung dari HPP yang sudah ada pada periode tersebut (jaga-jaga data lama). */
    private static function sequenceStart(string $period): int
    {
        $prefix = 'HPP' . $period . '-';

        return (int) (static::where('hpp_no', 'like', $prefix . '%')
            ->pluck('hpp_no')
            ->map(fn ($no) => (int) substr($no, strlen($prefix)))
            ->max() ?? 0);
    }

    /**
     * Salinan HPP untuk revisi quotation: semua biaya, baris harga MOQ, dan tambahan ikut disalin.
     * Salinan belum terkunci dan memakai nomor HPP baru.
     */
    public function duplicateForRevision(): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $copy = $this->replicate(['hpp_no', 'is_locked', 'locked_at', 'approved_by', 'approved_at']);
            $copy->hpp_no = static::nextHppNo();
            $copy->revision_no = (int) static::where('formula_number', $this->formula_number)->max('revision_no') + 1;
            $copy->quotation_no = null;
            $copy->is_locked = false;
            $copy->locked_at = null;
            $copy->save();

            foreach ($this->items as $item) {
                $newItem = $item->replicate();
                $newItem->hpp_calculation_id = $copy->id;
                $newItem->save();
            }

            foreach ($this->quotationExtraCosts as $extra) {
                $newExtra = $extra->replicate();
                $newExtra->hpp_calculation_id = $copy->id;
                $newExtra->save();
            }

            foreach ($this->quotationRows as $row) {
                $newRow = $row->replicate();
                $newRow->hpp_calculation_id = $copy->id;
                $newRow->price_id = null;
                $newRow->save();
            }

            return $copy;
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function quotationExtraCosts(): HasMany
    {
        return $this->hasMany(HppQuotationExtraCost::class, 'hpp_calculation_id')->orderBy('sort_order');
    }

    public function quotationRows(): HasMany
    {
        return $this->hasMany(HppQuotationRow::class, 'hpp_calculation_id')->orderBy('sort_order');
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
