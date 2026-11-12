<?php

namespace App\Http\Controllers\Admin\Qc;

use App\Http\Controllers\Controller;
use App\Models\MasterData\Attribute;
use App\Models\PurchaseOrderItem;

class QcPoListController extends Controller
{
    /**
     * Daftar produk dari PO masuk (PO IN) kategori Finish Good, satu baris per item PO.
     * User biasa hanya melihat PO yang supplier-nya terhubung ke company user.
     */
    public function index()
    {
        $user = auth()->user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $userCompanyIds = $user->companies()->pluck('m_company.id')->all();
        $fgCategoryId = Attribute::where('code', 'FG')->value('id');

        $items = PurchaseOrderItem::with([
                'purchaseOrder:id,po_number,po_date,customer_id,supplier_id,type,po_category',
                'purchaseOrder.customer:id,greeting,nama_customer',
                'product:id,name',
                'formula:id,product_name',
            ])
            ->whereHas('purchaseOrder', function ($q) use ($fgCategoryId, $isExcludedRole, $userCompanyIds) {
                $q->where('type', 'in')
                    ->where('po_category', $fgCategoryId);

                if (! $isExcludedRole) {
                    $q->whereHas('supplier', fn ($s) => $s->whereIn('company_id', $userCompanyIds));
                }
            })
            ->orderByDesc('id')
            ->paginate(25);

        return view('pages.admin.warehouse.qc.po-list', [
            'page' => 'QC - List PO',
            'items' => $items,
        ]);
    }
}
