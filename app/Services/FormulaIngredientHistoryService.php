<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\FormulaDetailHistory;
use Illuminate\Support\Facades\Auth;

class FormulaIngredientHistoryService
{
    /** Draft tidak dicatat; hanya checking & release. */
    private const RECORDABLE_STATUSES = ['checking', 'release'];

    private const TRACKED_FIELDS = [
        'ingredient_master_id',
        'phase',
        'supplier_id',
        'function_id',
        'percentage',
        'quantity_weighted',
        'note_change',
    ];

    public function shouldRecord(Formula $formula): bool
    {
        return in_array($formula->status, self::RECORDABLE_STATUSES, true);
    }

    /** Ambil snapshot nilai + nama relasi supaya riwayat tetap terbaca jika master dihapus. */
    public function snapshot(FormulaDetail $detail): array
    {
        $detail->loadMissing(['ingredientMaster', 'supplier', 'function']);

        return [
            'phase' => $detail->phase,
            'ingredient_master_id' => $detail->ingredient_master_id,
            'ingredient_master_name' => $detail->ingredientMaster?->name,
            'supplier_id' => $detail->supplier_id,
            'supplier_name' => $detail->supplier?->supplier_name,
            'function_id' => $detail->function_id,
            'function_name' => $detail->function?->function_name,
            'percentage' => $detail->percentage !== null ? (float) $detail->percentage : null,
            'quantity_weighted' => $detail->quantity_weighted !== null ? (float) $detail->quantity_weighted : null,
            'note_change' => $detail->note_change,
        ];
    }

    public function recordCreate(
        Formula $formula,
        FormulaDetail $detail,
        string $action = 'tambah_bahan',
        ?string $operationId = null
    ): void {
        if (! $this->shouldRecord($formula)) {
            return;
        }

        $this->write($formula, $detail, $action, null, null, $this->snapshot($detail), $operationId);
    }

    /** Satu baris riwayat untuk semua field yang berubah dalam satu kali edit. */
    public function recordUpdate(Formula $formula, FormulaDetail $detail, array $old, array $new): void
    {
        if (! $this->shouldRecord($formula)) {
            return;
        }

        $changedFields = [];
        foreach (self::TRACKED_FIELDS as $field) {
            if ($this->normalize($old[$field] ?? null) !== $this->normalize($new[$field] ?? null)) {
                $changedFields[] = $field;
            }
        }

        if (empty($changedFields)) {
            return;
        }

        $this->write(
            $formula,
            $detail,
            'ubah_bahan',
            implode(',', $changedFields),
            $old,
            $new
        );
    }

    public function recordDelete(
        Formula $formula,
        FormulaDetail $detail,
        string $action = 'hapus_bahan',
        ?string $operationId = null
    ): void {
        if (! $this->shouldRecord($formula)) {
            return;
        }

        $this->write($formula, $detail, $action, null, $this->snapshot($detail), null, $operationId);
    }

    private function write(
        Formula $formula,
        FormulaDetail $detail,
        string $action,
        ?string $fieldChanged,
        ?array $oldValue,
        ?array $newValue,
        ?string $operationId = null
    ): void {
        FormulaDetailHistory::create([
            'formula_id' => $formula->id,
            'formula_detail_id' => $detail->id,
            'ingredient_master_id' => $detail->ingredient_master_id,
            'action' => $action,
            'field_changed' => $fieldChanged,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'created_by' => Auth::id(),
            'operation_id' => $operationId,
        ]);
    }

    private function normalize($value)
    {
        return is_numeric($value) ? (float) $value : $value;
    }
}
