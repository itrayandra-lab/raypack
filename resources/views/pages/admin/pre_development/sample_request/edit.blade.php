@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('sample-requests.update', $sampleRequest->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <!-- Basic Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Dasar</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No. Request</label>
                                <input type="text" class="form-control" value="{{ $sampleRequest->no_request }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $sampleRequest->customer_id == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->nama_customer }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Brand</label>
                                <select name="brand_id" class="form-control select2">
                                    <option value="">Pilih Brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" {{ $sampleRequest->brand_id == $brand->id ? 'selected' : '' }}>
                                            {{ $brand->brand_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" value="{{ $sampleRequest->product_name }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Type Request <span class="text-danger">*</span></label>
                                <select name="type_request" class="form-control select2" required>
                                    <option value="">Pilih Type Request</option>
                                    @foreach(type_request_samples() as $type)
                                        <option value="{{ $type }}" {{ $sampleRequest->type_request == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kategori Produk <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-control select2" required>
                                    <option value="">Pilih Kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ $sampleRequest->category_id == $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Distribution Channel</label>
                                <input type="text" name="distribution_channel" class="form-control" value="{{ $sampleRequest->distribution_channel }}" placeholder="Contoh: BPOM, Klinik, Online, MLM, dll">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    @if(isset($userDivision) && $userDivision === 'MKT')
                                        <!-- Marketing hanya bisa update ke new atau pending -->
                                        <option value="new" {{ $sampleRequest->status == 'new' ? 'selected' : '' }}>New</option>
                                        <option value="pending" {{ $sampleRequest->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                    @else
                                        <!-- RND dan Admin bisa update semua status -->
                                        <option value="new" {{ $sampleRequest->status == 'new' ? 'selected' : '' }}>New</option>
                                        <option value="pending" {{ $sampleRequest->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="release" {{ $sampleRequest->status == 'release' ? 'selected' : '' }}>Release</option>
                                        <option value="reject" {{ $sampleRequest->status == 'reject' ? 'selected' : '' }}>Reject</option>
                                        <option value="cancel" {{ $sampleRequest->status == 'cancel' ? 'selected' : '' }}>Cancel</option>
                                    @endif
                                </select>
                                @if(isset($userDivision) && $userDivision === 'MKT')
                                    <small class="text-muted">Marketing hanya dapat mengubah status ke "New" atau "Pending"</small>
                                @elseif(isset($userDivision) && $userDivision === 'RND')
                                    <small class="text-success">R&D dapat mengacc (Release) atau menolak (Reject) pengajuan</small>
                                @endif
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
                                <textarea name="product_purpose" class="form-control" rows="3" required>{{ $sampleRequest->product_purpose }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Target Price (HPP per unit)</label>
                                <input type="number" name="target_price" class="form-control" value="{{ $sampleRequest->target_price }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Launching Schedule</label>
                                <input type="date" name="launching_schedule" class="form-control" value="{{ $sampleRequest->launching_schedule ? $sampleRequest->launching_schedule->format('Y-m-d') : '' }}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Skin Type</label>
                                <select name="skin_type" class="form-control">
                                    <option value="">Pilih Skin Type</option>
                                    @foreach(skin_types() as $skinType)
                                        <option value="{{ $skinType }}" {{ $sampleRequest->skin_type == $skinType ? 'selected' : '' }}>{{ $skinType }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Product Application</label>
                                <input type="text" name="product_application" class="form-control" value="{{ $sampleRequest->product_application }}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto Value</label>
                                <input type="number" name="netto_value" class="form-control" value="{{ $sampleRequest->netto_value }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan (UOM)</label>
                                <select name="netto_uom_id" class="form-control select2">
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ $sampleRequest->netto_uom_id == $uom->id ? 'selected' : '' }}>{{ $uom->symbol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Color</label>
                                <input type="text" name="color" class="form-control" value="{{ $sampleRequest->color }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Fragrance</label>
                                <input type="text" name="fragrance" class="form-control" value="{{ $sampleRequest->fragrance }}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Formulasi/Sediaan</label>
                                <select name="formulation" class="form-control select2">
                                    <option value="">Pilih Formulasi</option>
                                    @foreach(form_types() as $formType)
                                        <option value="{{ $formType }}" {{ $sampleRequest->formulation == $formType ? 'selected' : '' }}>{{ $formType }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Benchmark</label>
                                <textarea name="benchmark" class="form-control" rows="2">{{ $sampleRequest->benchmark }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Active Ingredients (Bahan Aktif)</label>
                                <textarea name="active_ingredients" class="form-control" rows="2">{{ $sampleRequest->active_ingredients }}</textarea>
                                <small class="text-muted">Gunakan koma (,) untuk memisahkan multiple bahan aktif</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Packaging -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-archive"></i> Kemasan</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Primary Packaging</label>
                                <select name="primary_pkg_id" class="form-control select2">
                                    <option value="">Pilih Primary Packaging</option>
                                    @foreach($primaryPackaging as $packaging)
                                        <option value="{{ $packaging->id }}" {{ $sampleRequest->primary_pkg_id == $packaging->id ? 'selected' : '' }}>
                                            {{ $packaging->package_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mekanisme Aplikasi</label>
                                <select name="app_mech_id" class="form-control select2">
                                    <option value="">Pilih Mekanisme Aplikasi</option>
                                    @foreach($appMechs as $attr)
                                        <option value="{{ $attr->id }}" {{ $sampleRequest->app_mech_id == $attr->id ? 'selected' : '' }}>
                                            {{ $attr->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Finishing & Aksesori</label>
                                <div class="row">
                                    @foreach($finishingAccessories->chunk(ceil($finishingAccessories->count() / 4)) as $chunk)
                                        <div class="col-md-3">
                                            @foreach($chunk as $item)
                                                <div class="checkbox checkbox-primary">
                                                    <input id="finishing_{{ $item->id }}" name="secondary_pkg_ids[]" type="checkbox" value="{{ $item->id }}" 
                                                        {{ in_array($item->id, old('secondary_pkg_ids', $sampleRequest->secondary_packaging_array)) ? 'checked' : '' }}>
                                                    <label for="finishing_{{ $item->id }}">
                                                        {{ $item->package_name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-file-text"></i> Informasi Tambahan</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Klaim Produk</label>
                                <textarea name="claim" class="form-control" rows="3">{{ $sampleRequest->claim }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Cara Pemakaian</label>
                                <textarea name="how_to_use" class="form-control" rows="3">{{ $sampleRequest->how_to_use }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan Marketing</label>
                                <textarea name="note_marketing" class="form-control" rows="3">{{ $sampleRequest->note_marketing }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catatan R&D</label>
                                <textarea name="note_rnd" class="form-control" rows="3">{{ $sampleRequest->note_rnd }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('sample-requests.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Update Pengajuan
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