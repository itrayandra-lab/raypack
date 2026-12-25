<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        Product::create($this->withImage($request, $this->validated($request)));

        return redirect()->route('products.index')->with('ok', 'Produk ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->withImage($request, $this->validated($request, $product->id), $product));

        return redirect()->route('products.index')->with('ok', 'Produk diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->quotationItems()->exists() || $product->poCustomerItems()->exists() || $product->poSupplierItems()->exists()
            || StockAdjustment::where('product_id', $product->id)->exists()) {
            return back()->with('error', 'Produk sudah dipakai di quotation, PO, atau stok, tidak bisa dihapus.');
        }
        $product->delete();
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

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
            'moq' => 'required|integer|min:1|max:10000000',
            'last_hpp' => 'required|numeric|min:0|max:100000000',
            'qty_per_carton' => 'nullable|integer|min:1',
        ]);
    }

    // Foto diperkecil (maks. 800 px) supaya halaman dan PDF tetap ringan.
    private function storeImage(UploadedFile $file): string
    {
        $source = imagecreatefromstring($file->getContent());
        abort_if($source === false, 422, 'Gambar tidak bisa dibaca.');
        // Foto ponsel sering disimpan miring dengan penanda arah EXIF.
        $orientation = function_exists('exif_read_data') && $file->getMimeType() === 'image/jpeg'
            ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        if ($angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? null) {
            $source = imagerotate($source, $angle, 0);
        }
        $scale = min(1, 800 / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $target = imagecreatetruecolor($width, $height);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($target, null, 85);
        $path = 'products/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    private function withImage(Request $request, array $data, ?Product $product = null): array
    {
        $request->validate(['image' => 'nullable|image|mimes:jpg,jpeg,png|max:4096|dimensions:max_width=6000,max_height=6000'], [], ['image' => 'foto produk']);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'));
            if ($product?->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
        }

        return $data;
    }
}
