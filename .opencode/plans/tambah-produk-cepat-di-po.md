# Implementasi: "+ Tambah Produk Baru" di PO Create

## 1. Import + Data di `PurchaseOrderController@create()`

**File:** `app/Http/Controllers/Admin/Finance/PurchaseOrderController.php`

```php
// Tambah use di atas
use App\Models\ProductCategory;

// Di method create(), sebelum return view:
$productCategories = ProductCategory::all();

// Tambah 'productCategories' ke compact()
return view($this->viewPath . '.create', compact(
    'customers', 'categories', 'page', 'brands', 'suppliers',
    'companyCode', 'nextSequence', 'generatedNumber', 'uoms', 'formulas', 
    'currencies', 'defaultCurrency', 'type', 'routePrefix',
    'productCategories'
));
```

## 2. Route Baru

**File:** `routes/web.php` — di sekitar route `products` group (line ~218):

```php
Route::post('products/quick-store', [ProductController::class, 'quickStore'])->name('products.quick-store');
```

Atau alternatif: buat method di `PurchaseOrderController` saja biar gak perlu route baru.

## 3. Method `quickStore()` di ProductController

**File:** `app/Http/Controllers/Admin/MasterData/ProductController.php`

```php
public function quickStore(Request $request)
{
    $request->validate([
        'name'      => 'required|string|max:255',
        'brand_id'  => 'required|exists:m_brand,id',
        'category_id' => 'required|exists:m_product_category,id',
        'netto'     => 'required|numeric|min:0',
        'uom_id'    => 'required|exists:m_uom,id',
    ]);

    $product = Product::create([
        'brand_id'    => $request->brand_id,
        'category_id' => $request->category_id,
        'name'        => ucwords(strtolower($request->name)),
        'status'      => 'active',
    ]);

    ProductVariant::create([
        'product_id' => $product->id,
        'netto'      => $request->netto,
        'uom_id'     => $request->uom_id,
    ]);

    return response()->json([
        'success' => true,
        'product' => [
            'id'   => $product->id,
            'text' => $product->name,
        ]
    ]);
}
```

## 4. View — Tambah Option "+ Tambah Produk Baru"

**File:** `resources/views/pages/admin/finance/purchase_orders/in/create.blade.php`

### a. Option di first row (line ~123):
```html
<select name="items[0][product_id]" class="form-control select2 product-select">
    <option value="">Select Product</option>
    <option value="__new__">+ Tambah Produk Baru</option>
</select>
```

### b. Option di template add-row JS (line ~271):
```javascript
productOptions += `<option value="__new__">+ Tambah Produk Baru</option>`;
```

### c. Handler saat pilih `__new__` — di bagian event binding:
```javascript
$(document).on('change', '.product-select', function() {
    if ($(this).val() === '__new__') {
        $(this).val(''); // reset
        $('#modalTambahProduk').data('target-select', $(this)).modal('show');
    }
});
```

### d. Modal HTML — di dalam panel-body, sebelum `</div>` panel:
```html
<div class="modal fade" id="modalTambahProduk" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Produk Baru</h4>
            </div>
            <div class="modal-body">
                <form id="formTambahProduk">
                    @csrf
                    <div class="form-group">
                        <label>Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Brand <span class="text-danger">*</span></label>
                        <select name="brand_id" class="form-control select2-modal" required>
                            <option value="">Pilih Brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->brand_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-control select2-modal" required>
                            <option value="">Pilih Kategori</option>
                            @foreach($productCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="number" name="netto" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2-modal" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSimpanProdukCepat"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>
```

### e. JS — Submit modal:
```javascript
$('#btnSimpanProdukCepat').on('click', function() {
    var form = $('#formTambahProduk');
    var data = form.serialize();
    
    $.post('{{ route("products.quick-store") }}', data)
        .done(function(res) {
            if (res.success) {
                var $select = $('#modalTambahProduk').data('target-select');
                var newOption = new Option(res.product.text, res.product.id, true, true);
                $select.append(newOption).trigger('change');
                $('#modalTambahProduk').modal('hide');
                form[0].reset();
            }
        })
        .fail(function(xhr) {
            var msg = xhr.responseJSON?.message || 'Gagal menyimpan produk';
            Swal.fire({ icon: 'error', title: 'Error', text: msg });
        });
});
```
