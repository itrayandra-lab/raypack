<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    // Satu kotak cari untuk semua dokumen; hanya kelompok yang boleh dibuka peran ini.
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->string('q'));
        $user = $request->user();
        $like = '%'.$q.'%';
        $sources = [
            ['Customer', 'customers.manage', Customer::query(), ['name', 'code', 'pic_name'], 'customers.show', fn ($m) => [$m->name, $m->code]],
            ['Supplier', 'suppliers.manage', Supplier::query(), ['name', 'code'], 'suppliers.edit', fn ($m) => [$m->name, $m->code]],
            ['Produk & stok', null, Product::query(), ['name', 'sku'], 'stock.show', fn ($m) => [$m->name, $m->sku]],
            ['Quotation', 'quotations.view', Quotation::with('customer'), ['quote_number', 'subject'], 'quotations.show', fn ($m) => [$m->quote_number, $m->customer->name]],
            ['PO Customer', null, PoCustomer::with('customer'), ['po_number', 'customer_po_ref'], 'po-customers.show', fn ($m) => [$m->po_number, $m->customer->name]],
            ['PO Supplier', 'po-suppliers.view', PoSupplier::with('supplier'), ['po_supplier_number'], 'po-suppliers.show', fn ($m) => [$m->po_supplier_number, $m->supplier->name]],
            ['Surat Jalan', 'delivery.view', DeliveryOrder::with('poCustomer.customer'), ['do_number'], 'delivery-orders.show', fn ($m) => [$m->do_number, $m->poCustomer->customer->name]],
            ['Invoice', 'invoices.view', Invoice::with('poCustomer.customer'), ['invoice_number'], 'invoices.show', fn ($m) => [$m->invoice_number, $m->poCustomer->customer->name]],
        ];

        $groups = collect();
        if (mb_strlen($q) >= 2) {
            foreach ($sources as [$label, $permission, $query, $columns, $route, $present]) {
                if ($permission && ! $user->can($permission)) {
                    continue;
                }
                $rows = $query->where(fn ($w) => collect($columns)->each(fn ($c) => $w->orWhere($c, 'like', $like)))->latest('id')->limit(8)->get()
                    ->map(fn ($m) => [...$present($m), route($route, $m)]);
                if ($rows->isNotEmpty()) {
                    $groups[$label] = $rows;
                }
            }
        }

        return view('search.index', compact('q', 'groups'));
    }
}
