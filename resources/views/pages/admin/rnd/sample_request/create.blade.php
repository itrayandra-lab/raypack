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
                <li>Membuat Sample Request langsung dengan status apapun</li>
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
                                <label>Merek</label>
                                <select name="brand_id" class="form-control select2">
                                    <option value="">Pilih Merek</option>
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
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jenis Permintaan <span class="text-danger">*</span></label>
                                <select name="type_request" class="form-control select2" required>
                                    <option value="">Pilih Jenis Permintaan</option>
                                    @foreach(type_request_samples() as $type)
                                        <option value="{{ $type }}" {{ old('type_request') == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Mekanisme Aplikasi</label>
                                <select name="app_mech_id" class="form-control select2">
                                    <option value="">Pilih Mekanisme Aplikasi</option>
                                    @foreach($appMechs as $attr)
                                        <option value="{{ $attr->id }}" {{ old('app_mech_id') == $attr->id ? 'selected' : '' }}>{{ $attr->name }}</option>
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
                                <select name="product_purpose" class="form-control select2" required>
                                    <option value="">Pilih Tujuan Produk</option>
                                    @foreach(product_purposeds() as $purpose)
                                        <option value="{{ $purpose }}" {{ old('product_purpose') == $purpose ? 'selected' : '' }}>{{ $purpose }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Harga Target (HPP per unit)</label>
                                <input type="number" name="target_price" class="form-control" value="{{ old('target_price') }}" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Jadwal Launching</label>
                                <input type="date" name="launching_schedule" class="form-control" value="{{ old('launching_schedule') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Channel Distribusi</label>
                                <input type="text" name="distribution_channel" class="form-control" value="{{ old('distribution_channel') }}" placeholder="Contoh: BPOM, Klinik, Online, MLM, dll" >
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
                                    <label>Jenis Kulit</label>
                                    <select name="skin_type" class="form-control">
                                        <option value="">Pilih Jenis Kulit</option>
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
                                    <label>Produk Pembanding / benchmark</label>
                                    <input type="text" name="benchmark" class="form-control" value="{{ old('benchmark') }}" placeholder="Produk referensi kompetitor">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Warna</label>
                                    <input type="text" name="color" class="form-control" value="{{ old('color') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Aroma</label>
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
                                    <label>Nilai Netto</label>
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
                                    <label>Bahan Aktif</label>
                                    <textarea name="active_ingredients" class="form-control" rows="2">{{ old('active_ingredients') }}</textarea>
                                    <small class="text-muted">Gunakan koma (,) untuk memisahkan multiple bahan aktif</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Kemasan -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kemasan Primer</label>
                                    <select name="primary_pkg_ids[]" class="form-control select2" multiple>
                                        @foreach($primaryPackaging as $packaging)
                                            <option value="{{ $packaging->id }}">
                                                {{ $packaging->package_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">
                                        Pilih satu atau lebih kemasan primer. 
                                        <a href="javascript:void(0)" class="text-primary" data-toggle="modal" data-target="#createPackagingModal" data-type="Primary Master">
                                            Belum ada data?
                                        </a>
                                    </small>
                                </div>
                            </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Finishing & Aksesori</label>
                                <div class="row">
                                    @foreach($finishingAccessories->chunk(ceil($finishingAccessories->count() / 4)) as $chunk)
                                        <div class="col-md-3">
                                            @foreach($chunk as $item)
                                                <div class="checkbox checkbox-primary">
                                                    <input id="finishing_{{ $item->id }}" name="secondary_pkg_ids[]" type="checkbox" value="{{ $item->id }}" {{ in_array($item->id, old('secondary_pkg_ids', [])) ? 'checked' : '' }}>
                                                    <label for="finishing_{{ $item->id }}">
                                                        {{ $item->package_name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                                <small class="text-muted">
                                    Pilih satu atau lebih finishing & aksesori. 
                                    <a href="javascript:void(0)" class="text-primary" data-toggle="modal" data-target="#createPackagingModal" data-type="Packaging Features">
                                        Belum ada data?
                                    </a>
                                </small>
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
                                    <i class="fa fa-save"></i> Simpan Sample Request
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Create Packaging Modal -->
<div class="modal fade" id="createPackagingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="createPackagingForm">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Nama Kemasan <span class="text-danger">*</span></label>
                                        <input type="text" name="package_name" class="form-control" placeholder="Contoh: Bottle Amber, Ivory Box Glossy" required>
                                        <small class="text-muted">Masukkan nama kemasan yang jelas dan deskriptif</small>
                                    </div>
                                    <div class="form-group">
                                        <label>Material / Bahan <span class="text-danger">*</span></label>
                                        <select name="material_id" class="form-control select2" required>
                                            <option value="">Pilih Material</option>
                                            @foreach($materials as $material)
                                                <option value="{{ $material->id }}">{{ $material->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Tipe Kemasan <span class="text-danger">*</span></label>
                                        <select name="type" class="form-control select2" required>
                                            <option value="">Pilih Tipe</option>
                                            <option value="Primary Master">Primary Master (Kemasan Utama)</option>
                                            <option value="Secondary Master">Secondary Master (Kemasan Pelindung)</option>
                                        </select>
                                        <small class="text-muted">Primary: langsung bersentuhan dengan produk | Secondary: kemasan pelindung</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Nilai Kapasitas</label>
                                        <input type="number" name="capacity_value" class="form-control" step="0.01" min="0" placeholder="Contoh: 20, 50, 100">
                                        <small class="text-muted">Masukkan nilai numerik kapasitas (opsional)</small>
                                    </div>
                                    <div class="form-group">
                                        <label>Satuan</label>
                                        <select name="uom_id" class="form-control select2">
                                            <option value="">Pilih Satuan</option>
                                            @foreach($uoms as $uom)
                                                <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->symbol }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Kapasitas Lama</label>
                                        <input type="text" name="capacity" class="form-control" placeholder="Contoh: 20ml, 50g (opsional)">
                                        <small class="text-muted">Untuk data lama yang belum terpisah (opsional)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Data
                    </button>
                </div>
            </form>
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

    let currentPackagingType = 'Primary Master';

    $('#createPackagingModal').on('show.bs.modal', function (event) {
        const button = $(event.relatedTarget);
        const type = button.data('type');
        currentPackagingType = type;
        
        $(this).find('select[name="type"]').val(type).trigger('change');
        $(this).find('.modal-title').html('<i class="fa fa-plus-circle"></i> Tambah Kemasan ' + type + ' Baru');
    });

    $('#createPackagingForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route("rnd.sample-requests.create-packaging") }}',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    const selectName = currentPackagingType === 'Primary Master' ? 'primary_pkg_ids[]' : 'secondary_pkg_ids[]';
                    const $select = $('select[name="' + selectName + '"]');
                    
                    const newOption = new Option(response.packaging.package_name, response.packaging.id, true, true);
                    $select.append(newOption).trigger('change');
                    
                    $('#createPackagingModal').modal('hide');
                    $('#createPackagingForm')[0].reset();
                    $('.select2').val(null).trigger('change');
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: response.message,
                        timer: 2000
                    });
                }
            },
            error: function(xhr) {
                let errorMessage = 'Terjadi kesalahan saat menyimpan data';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    errorMessage = errors.join('\n');
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage
                });
            }
        });
    });
});
</script>
@endpush