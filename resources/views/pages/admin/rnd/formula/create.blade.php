@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('formulas.store') }}" method="POST">
                    @csrf
                    
                    <input type="hidden" name="create_manual_request" value="1">
                    <input type="hidden" name="is_innovation" value="0">

                    <!-- Manual Request Section -->
                    <div id="manual-request-section">
                         <h4 class="text-primary"><i class="fa fa-pencil-square-o"></i> Detail Produk</h4>
                         <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Customer <span class="text-danger">*</span></label>
                                    <select name="customer_id" class="form-control select2" required>
                                        <option value="">Pilih Customer</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" {{ $customer->nama_customer == 'PT Lunaray Cahya Abadi' || $customer->id == 10 ? 'selected' : '' }}>
                                                {{ $customer->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Filtered based on Company PIC</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kategori Produk <span class="text-danger">*</span></label>
                                    <select name="category_id" class="form-control select2" id="manual_category_id" required>
                                        <option value="">Pilih Kategori</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Jenis Permintaan <span class="text-danger">*</span></label>
                                    <select name="type_request" class="form-control select2" id="manual_type_request" required>
                                        <option value="">Pilih Jenis</option>
                                        @foreach(type_request_samples() as $type)
                                            <option value="{{ $type }}">{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tujuan Produk <span class="text-danger">*</span></label>
                                    <select name="product_purpose" class="form-control select2" id="manual_product_purpose" required>
                                        <option value="">Pilih Tujuan</option>
                                        @foreach(product_purposeds() as $purpose)
                                            <option value="{{ $purpose }}">{{ $purpose }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Shared Fields Grouped -->
                    
                    <!-- Product & Form Info -->
                    <h4 class="text-primary mt-4"><i class="fa fa-flask"></i> Identitas Formulasi</h4>
                    <hr>
                    <div class="row">
                         <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="product_name" class="form-control" required id="product-name-input" placeholder="Masukkan nama produk...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No Percobaan <span class="text-danger">*</span></label>
                                <input type="text" name="trial_no" class="form-control" value="1" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Formulasi <span class="text-danger">*</span></label>
                                <input type="date" name="trial_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Team Information -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Sales (Marketing)</label>
                                <select name="sales_id" class="form-control select2">
                                    <option value="">Pilih Sales</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ $company->id == 3 ? 'selected' : '' }}>
                                            {{ $company->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Formulator (R&D)</label>
                                <select name="formulator_id" class="form-control select2">
                                    <option value="">Pilih Formulator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}" {{ auth()->user()->employee_id == $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Formula Specifications -->
                    <h4 class="text-primary mt-4"><i class="fa fa-cubes"></i> Spesifikasi Fisik</h4>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" name="netto" class="form-control" step="0.001" min="0.001" value="100" required>
                                    <span class="input-group-addon">Qty</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="unit" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->symbol }}" {{ $uom->symbol == 'gr' ? 'selected' : '' }}>
                                            {{ $uom->symbol }} - {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <textarea name="notes" class="form-control" rows="3" placeholder="Catatan tambahan untuk formulasi ini..."></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group" style="margin-top: 10px;">
                                    <label style="font-weight: 600; display: block;">Produk Inovasi R&D ?</label>
                                    <div class="innovation-switch-wrap">
                                        <span class="innovation-side active" id="innovation-label-no">Tidak</span>
                                        <label class="innovation-switch">
                                            <input type="checkbox" name="is_innovation" value="1" id="is-innovation-toggle">
                                            <span class="innovation-slider"></span>
                                        </label>
                                        <span class="innovation-side" id="innovation-label-yes">Ya</span>
                                    </div>
                                    <small class="text-muted" style="display:block; margin-top:6px;">Aktifkan jika formulasi ini merupakan produk inovasi dari R&D</small>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group" style="margin-top: 10px;">
                                    <label style="font-weight: 600; display: block;">Customer Request Price ?</label>
                                    <div class="innovation-switch-wrap">
                                        <span class="innovation-side active" id="crp-label-no">Tidak</span>
                                        <label class="innovation-switch">
                                            <input type="checkbox" name="is_customer_request_price" value="1" id="crp-toggle">
                                            <span class="innovation-slider"></span>
                                        </label>
                                        <span class="innovation-side" id="crp-label-yes">Ya</span>
                                        <span id="for-marketing-wrap" style="margin-left:18px; display:none;">
                                            <label style="font-weight: 600; margin:0; cursor:pointer;">
                                                <input type="checkbox" name="for_marketing" value="1" id="for-marketing-check" style="margin-right:6px;">Untuk Marketing
                                            </label>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" style="margin-top: 10px;">
                                    <label style="font-weight: 600;">No Request</label>
                                    <input type="text" id="request-no-preview" class="form-control" value="" readonly style="background-color:#f5f5f5; font-weight:700;">
                                    <small class="text-muted">Nomor request memakai kode dan urutan terakhir dari Sales (Marketing) yang dipilih</small>
                                </div>
                            </div>
                        </div>

                    <div class="row mt-4">
                        <div class="col-md-12 text-right">
                            <a href="{{ route('formulas.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fa fa-save"></i> Buat Formulasi Inovasi
                            </button>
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
.mt-4 { margin-top: 20px; }

.innovation-switch-wrap {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-top: 6px;
}
.innovation-side {
    font-weight: 600;
    color: #888;
}
.innovation-side.active {
    color: #28a745;
}
.innovation-switch {
    position: relative;
    display: inline-block;
    width: 46px;
    height: 24px;
    margin: 0;
}
.innovation-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.innovation-slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: #ccc;
    border-radius: 24px;
    transition: 0.3s;
}
.innovation-slider:before {
    content: "";
    position: absolute;
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    border-radius: 50%;
    transition: 0.3s;
}
.innovation-switch input:checked + .innovation-slider {
    background-color: #28a745;
}
.innovation-switch input:checked + .innovation-slider:before {
    transform: translateX(22px);
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    $('#is-innovation-toggle').on('change', function() {
        $('#innovation-label-yes').toggleClass('active', this.checked);
        $('#innovation-label-no').toggleClass('active', !this.checked);
    });

    // Customer Request Price: Untuk Marketing hanya muncul bila Ya.
    $('#crp-toggle').on('change', function() {
        $('#crp-label-yes').toggleClass('active', this.checked);
        $('#crp-label-no').toggleClass('active', !this.checked);
        $('#for-marketing-wrap').toggle(this.checked);
        if (!this.checked) { $('#for-marketing-check').prop('checked', false); }
        refreshRequestNo();
    });

    // No Request: pratinjau nomor sesuai Customer Request Price / Untuk Marketing / Sales (Marketing).
    function refreshRequestNo() {
        $.get(@json(route('formulas.request-number-preview')), {
            is_customer_request_price: $('#crp-toggle').is(':checked') ? 1 : 0,
            for_marketing: $('#for-marketing-check').is(':checked') ? 1 : 0,
            sales_id: $('select[name="sales_id"]').val() || ''
        }).done(function (res) {
            $('#request-no-preview').val(res.no_request || '').attr('placeholder', res.message || '');
        });
    }
    $('#for-marketing-check').on('change', refreshRequestNo);
    $('select[name="sales_id"]').on('change', refreshRequestNo);
    refreshRequestNo();

    $('form').has('#crp-toggle').on('submit', function(e) {
        if ($('#for-marketing-check').is(':checked') && !$('select[name="sales_id"]').val()) {
            e.preventDefault();
            Swal.fire('Data belum lengkap', 'Pilih Sales (Marketing) terlebih dahulu untuk request Untuk Marketing.', 'warning');
        }
    });
});
</script>
@endpush