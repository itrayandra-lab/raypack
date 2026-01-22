@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-success alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-flask"></i> R&D Sample Request</h4>
            <p><strong>Sebagai R&D, Anda memiliki akses penuh untuk:</strong></p>
            <ul class="mb-0">
                <li>Membuat request sample langsung dengan status apapun</li>
                <li>Mengisi catatan R&D untuk dokumentasi internal</li>
                <li>Menetapkan status sesuai kebutuhan (new, pending, release, reject, cancel)</li>
            </ul>
        </div>
        
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('rnd.sample-requests.store') }}" method="POST">
                    @csrf
                    
                    <!-- Basic Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Dasar</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->nama_customer }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" class="form-control select2" required>
                                    <option value="">Pilih Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" {{ old('brand_id') == $brand->id ? 'selected' : '' }}>
                                            {{ $brand->brand_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Kategori Produk <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-control select2" required>
                                    <option value="">Pilih Kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="new" {{ old('status') == 'new' ? 'selected' : '' }}>New</option>
                                    <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="release" {{ old('status') == 'release' ? 'selected' : '' }}>Release</option>
                                    <option value="reject" {{ old('status') == 'reject' ? 'selected' : '' }}>Reject</option>
                                    <option value="cancel" {{ old('status') == 'cancel' ? 'selected' : '' }}>Cancel</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" value="{{ old('product_name') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Type Request <span class="text-danger">*</span></label>
                                <select name="type_request" class="form-control select2" required>
                                    <option value="">Pilih Type Request</option>
                                    @foreach(type_request_samples() as $type)
                                        <option value="{{ $type }}" {{ old('type_request') == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Details -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-cube"></i> Detail Produk</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Tujuan Produk <span class="text-danger">*</span></label>
                                <textarea name="product_purpose" class="form-control" rows="3" required>{{ old('product_purpose') }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Target Price (HPP per unit)</label>
                                <input type="number" name="target_price" class="form-control" value="{{ old('target_price') }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Launching Schedule</label>
                                <input type="date" name="launching_schedule" class="form-control" value="{{ old('launching_schedule') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Distribution Channel <span class="text-danger">*</span></label>
                                <input type="text" name="distribution_channel" class="form-control" value="{{ old('distribution_channel') }}" placeholder="Contoh: BPOM, Klinik, Online, MLM, dll" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Specifications (Collapsed by default) -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary">
                                <a data-toggle="collapse" href="#specifications" role="button" aria-expanded="false">
                                    <i class="fa fa-flask"></i> Spesifikasi Produk (Optional) <i class="fa fa-chevron-down"></i>
                                </a>
                            </h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="collapse" id="specifications">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Skin Type</label>
                                    <select name="skin_type" class="form-control">
                                        <option value="">Pilih Skin Type</option>
                                        @foreach(skin_types() as $skinType)
                                            <option value="{{ $skinType }}" {{ old('skin_type') == $skinType ? 'selected' : '' }}>{{ $skinType }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Product Application</label>
                                    <input type="text" name="product_application" class="form-control" value="{{ old('product_application') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Benchmark</label>
                                    <input type="text" name="benchmark" class="form-control" value="{{ old('benchmark') }}" placeholder="Produk referensi kompetitor">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Color</label>
                                    <input type="text" name="color" class="form-control" value="{{ old('color') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Fragrance</label>
                                    <input type="text" name="fragrance" class="form-control" value="{{ old('fragrance') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Formulasi/Sediaan</label>
                                    <select name="formulation" class="form-control select2">
                                        <option value="">Pilih Formulasi</option>
                                        @foreach(form_types() as $formType)
                                            <option value="{{ $formType }}" {{ old('formulation') == $formType ? 'selected' : '' }}>{{ $formType }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Netto Value</label>
                                    <input type="number" name="netto_value" class="form-control" value="{{ old('netto_value') }}" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Satuan (UOM)</label>
                                    <select name="netto_uom_id" class="form-control select2">
                                        <option value="">Pilih Satuan</option>
                                        @foreach($uoms as $uom)
                                            <option value="{{ $uom->id }}" {{ old('netto_uom_id') == $uom->id ? 'selected' : '' }}>{{ $uom->symbol }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Active Ingredients (Bahan Aktif)</label>
                                    <textarea name="active_ingredients" class="form-control" rows="2">{{ old('active_ingredients') }}</textarea>
                                    <small class="text-muted">Gunakan koma (,) untuk memisahkan multiple bahan aktif</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Packaging -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Primary Packaging</label>
                                    <select name="primary_pkg_id" class="form-control select2">
                                        <option value="">Pilih Primary Packaging</option>
                                        @foreach($primaryPackaging as $packaging)
                                            <option value="{{ $packaging->id }}" {{ old('primary_pkg_id') == $packaging->id ? 'selected' : '' }}>
                                                {{ $packaging->package_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Secondary Packaging</label>
                                    <select name="secondary_pkg_id" class="form-control select2">
                                        <option value="">Pilih Secondary Packaging</option>
                                        @foreach($secondaryPackaging as $packaging)
                                            <option value="{{ $packaging->id }}" {{ old('secondary_pkg_id') == $packaging->id ? 'selected' : '' }}>
                                                {{ $packaging->package_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Additional Information -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Klaim Produk</label>
                                    <textarea name="claim" class="form-control" rows="3">{{ old('claim') }}</textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Cara Pemakaian</label>
                                    <textarea name="how_to_use" class="form-control" rows="3">{{ old('how_to_use') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notes -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-comments"></i> Catatan</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan Marketing</label>
                                <textarea name="note_marketing" class="form-control" rows="3">{{ old('note_marketing') }}</textarea>
                                <small class="text-muted">Catatan dari perspektif marketing</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan R&D</label>
                                <textarea name="note_rnd" class="form-control" rows="3">{{ old('note_rnd') }}</textarea>
                                <small class="text-muted">Catatan teknis atau feedback R&D</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('rnd.sample-requests.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i> Simpan Request Sample
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    min-height: 34px !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    outline: 0 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });
});
</script>
@endpush