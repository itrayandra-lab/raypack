<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PpicMaterialCheck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ppic_material_check')]
#[Description('Returns one ERP PPIC material check by ID (read-only). Requires the view ppic material check permission. Includes PO, formula, uom, details, reserves, productions, and formula revisions info.')]
#[IsReadOnly]
class GetPpicMaterialCheckTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'ppic_material_check';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->ppicMaterialChecks($user);
    }

    protected function idParameter(): string
    {
        return 'ppic_material_check_id';
    }

    protected function requestQuery(): Builder
    {
        return PpicMaterialCheck::query()
            ->select([
                'id',
                'po_id',
                'po_item_id',
                'formula_id',
                'qty_produksi',
                'netto_produk',
                'overhead_type',
                'overhead_value',
                'total_produksi',
                'uom_id',
                'notes',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'purchaseOrder:id,po_number',
                'poItem:id,item_name',
                'formula:id,formula_no',
                'uom:id,name,symbol',
                'creator:id,name',
                'details',
                'reserves',
                'productions',
                'formulaRevisions',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_id' => $row->po_id,
            'po_number' => $row->purchaseOrder?->po_number,
            'po_item_id' => $row->po_item_id,
            'po_item_name' => $row->poItem?->item_name,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'qty_produksi' => $row->qty_produksi,
            'netto_produk' => $row->netto_produk,
            'overhead_type' => $row->overhead_type,
            'overhead_value' => $row->overhead_value,
            'total_produksi' => $row->total_produksi,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'notes' => $row->notes,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'booking_status' => $row->getBookingStatusAttribute(),
            'details' => $row->details->map(fn ($d) => [
                'id' => $d->id,
                'ingredient_master_id' => $d->ingredient_master_id,
                'ingredient_name' => $d->ingredientMaster?->name,
                'supplier_id' => $d->supplier_id,
                'supplier_name' => $d->supplier?->supplier_name,
                'percentage' => $d->percentage,
                'qty_kebutuhan' => $d->qty_kebutuhan,
                'status_ketersediaan' => $d->status_ketersediaan,
                'selisih_kekurangan' => $d->selisih_kekurangan,
                'rnd_approval_status' => $d->rnd_approval_status,
            ])->values()->all(),
            'reserves_count' => $row->reserves->count(),
            'productions_count' => $row->productions->count(),
            'formula_revisions_count' => $row->formulaRevisions->count(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
