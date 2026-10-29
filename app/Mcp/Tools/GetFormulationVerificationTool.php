<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Models\PurchaseOrderItem;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_formulation_verification')]
#[Description('Returns one finished-good purchase order item with its verification history. Requires the view formulation verification permission.')]
#[IsReadOnly]
class GetFormulationVerificationTool extends Tool
{
    public function __construct(
        private readonly GlobalAccess $access,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->formulationVerification($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->formulationVerification($user)) {
            return Response::error('You do not have permission to view formulation verification.');
        }

        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'min:1'],
        ]);

        $item = PurchaseOrderItem::with([
            'purchaseOrder.customer',
            'purchaseOrder.supplier',
            'purchaseOrder.category',
            'purchaseOrder.statusOrder',
            'purchaseOrder.brand',
            'formula',
            'product.brand',
            'uom',
            'verificationLogs.oldFormula',
            'verificationLogs.newFormula',
            'verificationLogs.changedBy',
        ])->find($validated['item_id']);

        if (! $item) {
            return Response::error('Purchase order item not found.');
        }

        if (! $item->purchaseOrder?->category || $item->purchaseOrder->category->code !== 'FG') {
            return Response::error('Purchase order item is not in the FG/Service category.');
        }

        $po = $item->purchaseOrder;

        return Response::structured([
            'id' => $item->id,
            'po_number' => $po?->po_number,
            'po_date' => $po?->po_date?->format('Y-m-d'),
            'po_status' => $po?->statusOrder?->name,
            'item_type' => $item->item_type,
            'description' => $item->description,
            'formula' => $item->formula ? [
                'id' => $item->formula->id,
                'formula_no' => $item->formula->formula_no,
                'product_name' => $item->formula->product_name,
            ] : null,
            'product' => $item->product ? [
                'id' => $item->product->id,
                'name' => $item->product->name,
                'brand_name' => $item->product->brand?->brand_name,
            ] : null,
            'customer_name' => $po?->customer?->full_name,
            'po_brand_name' => $po?->brand?->brand_name,
            'supplier_name' => $po?->supplier
                ? trim(($po->supplier->prefix ? $po->supplier->prefix.' ' : '').$po->supplier->supplier_name)
                : null,
            'qty' => $item->qty,
            'netto' => $item->netto !== null ? (float) $item->netto : null,
            'uom' => $item->uom?->symbol,
            'status_verif' => $item->status_verif,
            'notes' => $item->notes,
            'is_scaleup' => (bool) $item->is_scaleup,
            'na_number' => $item->na_number,
            'no_halal' => $item->no_halal,
            'no_kemenkes' => $item->no_kemenkes,
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
            'verification_logs' => $item->verificationLogs->map(fn ($log) => [
                'id' => $log->id,
                'action' => $log->action,
                'status_verif' => $log->status_verif,
                'notes' => $log->notes,
                'old_formula' => $log->oldFormula ? [
                    'id' => $log->oldFormula->id,
                    'formula_no' => $log->oldFormula->formula_no,
                    'product_name' => $log->oldFormula->product_name,
                ] : null,
                'new_formula' => $log->newFormula ? [
                    'id' => $log->newFormula->id,
                    'formula_no' => $log->newFormula->formula_no,
                    'product_name' => $log->newFormula->product_name,
                ] : null,
                'changed_by' => $log->changedBy?->name,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()
                ->required()
                ->description('The purchase order item ID returned by list_formulation_verifications.'),
        ];
    }
}
