<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.form', ['product' => new Product(['origin_type' => 'LOKAL', 'unit' => 'pcs', 'moq' => 1])]);
    }

    public function store(Request $request)
    {
        Product::create($this->validated($request));

        return redirect()->route('products.index')->with('ok', 'Produk ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, $product->id));

        return redirect()->route('products.index')->with('ok', 'Produk diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->quotationItems()->exists() || $product->poCustomerItems()->exists()) {
            return back()->with('error', 'Produk sudah dipakai di quotation atau PO, tidak bisa dihapus.');
        }
        $product->delete();

        return redirect()->route('products.index')->with('ok', 'Produk dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'sku' => 'required|string|max:50|unique:products,sku,'.$ignoreId,
            'name' => 'required|string|max:200',
            'specification' => 'nullable|string',
            'origin_type' => 'required|in:LOKAL,IMPORT',
            'unit' => 'required|in:pcs,set,karton',
            'moq' => 'required|integer|min:1',
            'last_hpp' => 'required|numeric|min:0',
        ]);
    }
}
