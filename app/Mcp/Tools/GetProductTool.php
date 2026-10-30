<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product')]
#[Description('Returns one ERP product by ID (read-only). Requires the view products permission. Includes brand/customer, category, formulation, legal validity, and variants; attachment paths are replaced with has_* flags.')]
#[IsReadOnly]
class GetProductTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'product';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->products($user);
    }

    protected function idParameter(): string
    {
        return 'product_id';
    }

    protected function requestQuery(): Builder
    {
        return Product::query()
            ->select([
                'id',
                'brand_id',
                'category_id',
                'formulation_id',
                'sku_code',
                'name',
                'description',
                'pendaftar_bpom',
                'notification_applicant_company',
                'no_bpom',
                'no_halal',
                'no_kemenkes',
                'bpom_start_date',
                'bpom_end_date',
                'halal_start_date',
                'halal_end_date',
                'kemenkes_start_date',
                'kemenkes_end_date',
                'bpom_attachment',
                'halal_attachment',
                'kemenkes_attachment',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with([
                'brand:id,brand_name,brand_code,customer_id',
                'brand.customer:id,nama_customer,greeting',
                'category:id,category_name,code_cat',
                'formulation:id,formula_no,product_name,status',
                'variants:id,product_id,netto,uom_id',
                'variants.uom:id,name,symbol',
            ])
            ->withCount('variants');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'sku_code' => $row->sku_code,
            'description' => $row->description,
            'status' => $row->status,
            'pendaftar_bpom' => $row->pendaftar_bpom,
            'notification_applicant_company' => $row->notification_applicant_company,
            'brand' => $row->brand === null ? null : [
                'id' => $row->brand->id,
                'name' => $row->brand->brand_name,
                'code' => $row->brand->brand_code,
                'customer_id' => $row->brand->customer_id,
                'customer_name' => $row->brand->customer?->full_name,
            ],
            'category' => $row->category === null ? null : [
                'id' => $row->category->id,
                'name' => $row->category->category_name,
                'code' => $row->category->code_cat,
            ],
            'formulation' => $row->formulation === null ? null : [
                'id' => $row->formulation->id,
                'formula_no' => $row->formulation->formula_no,
                'product_name' => $row->formulation->product_name,
                'status' => $row->formulation->status,
            ],
            'legal' => [
                'bpom' => $this->legalItem($row->no_bpom, $row->bpom_start_date, $row->bpom_end_date, $row->bpom_attachment),
                'halal' => $this->legalItem($row->no_halal, $row->halal_start_date, $row->halal_end_date, $row->halal_attachment),
                'kemenkes' => $this->legalItem($row->no_kemenkes, $row->kemenkes_start_date, $row->kemenkes_end_date, $row->kemenkes_attachment),
            ],
            'variants' => $row->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'netto' => $variant->formatted_netto,
                'uom_name' => $variant->uom?->name,
                'uom_symbol' => $variant->uom?->symbol,
                'display' => $variant->display_name,
            ])->values()->all(),
            'variants_count' => (int) ($row->variants_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function legalItem(?string $number, mixed $start, mixed $end, ?string $attachment): array
    {
        return [
            'no' => $number,
            'start_date' => $start?->format('Y-m-d'),
            'end_date' => $end?->format('Y-m-d'),
            'has_attachment' => $attachment !== null,
        ];
    }
}
