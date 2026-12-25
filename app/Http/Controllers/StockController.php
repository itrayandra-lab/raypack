<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request)
    {
        $all = $this->stock->summary();
        $short = $all->filter(fn ($s) => $s['available'] < 0 || $s['on_hand'] < 0)->keys();
        $products = Product::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%")))
            ->when($request->boolean('kurang'), fn ($q) => $q->whereIn('id', $short))
            ->orderBy('name')->paginate(20)->withQueryString();
        // Nilai persediaan memakai HPP terakhir; stok minus tidak mengurangi nilai.
        $value = Product::whereIn('id', $all->keys())->get(['id', 'last_hpp'])
            ->sum(fn ($p) => max(0, $all[$p->id]['on_hand']) * (float) $p->last_hpp);

        return view('stock.index', ['products' => $products, 'stock' => $all, 'value' => $value, 'shortCount' => $short->count()]);
    }

    public function show(Product $product)
    {
        return view('stock.show', [
            'product' => $product,
            'summary' => $this->stock->summary([$product->id])[$product->id],
            'ledger' => $this->stock->ledger($product->id),
        ]);
    }

    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'adjusted_at' => 'required|date|before_or_equal:today',
            'qty' => 'required|integer|not_in:0|between:-100000000,100000000',
            'reason' => 'required|string|max:200',
        ], [], ['adjusted_at' => 'tanggal', 'qty' => 'jumlah', 'reason' => 'alasan']);

        StockAdjustment::create($data + ['product_id' => $product->id, 'created_by' => $request->user()->id]);

        return back()->with('ok', 'Stok disesuaikan.');
    }
}
