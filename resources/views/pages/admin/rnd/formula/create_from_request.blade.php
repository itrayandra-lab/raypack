@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Sample Request Info -->
        <div class="alert alert-success alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-check-circle"></i> Sample Request: 
                <a href="javascript:void(0)" class="btn-view-request" data-request-id="{{ $sampleRequest->id }}" style="color: #000000; text-decoration: underline; cursor: pointer;">
                    {{ $sampleRequest->no_request }}
                </a>
            </h4>
            <p><strong>{{ $sampleRequest->product_name }}</strong> - {{ $sampleRequest->customer->nama_customer ?? '' }}</p>
            <p>Membuat formulasi dari sample request yang sudah disetujui. Data akan otomatis terisi dari sample request.</p>
        </div>
        
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('formulas.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="sample_request_id" value="{{ $sampleRequest->id }}">
                    <input type="hidden" name="customer_id" value="{{ $sampleRequest->customer_id }}">
                    <input type="hidden" name="product_name" value="{{ $sampleRequest->product_name }}">
                    <input type="hidden" name="category_id" value="{{ $sampleRequest->category_id }}">
                    <input type="hidden" name="type_request" value="{{ $sampleRequest->type_request }}">
                    <input type="hidden" name="product_purpose" value="{{ $sampleRequest->product_purpose }}">
                    
                    <!-- Sample Request Information (Read Only) -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Sample Request</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <table class="table table-bordered">
                                <tr>
                                    <td width="20%"><strong>No. Sample Request</strong></td>
                                    <td width="30%">
                                        <a href="javascript:void(0)" class="btn-view-request" data-request-id="{{ $sampleRequest->id }}" style="color: #337ab7; text-decoration: underline; cursor: pointer;">
                                            {{ $sampleRequest->no_request }}
                                        </a>
                                    </td>
                                    <td width="20%"><strong>Customer</strong></td>
                                    <td width="30%">{{ $sampleRequest->customer->full_name ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Brand</strong></td>
                                    <td>{{ $sampleRequest->brand->brand_name ?? '' }}</td>
                                    <td><strong>Sales</strong></td>
                                    <td>{{ $sampleRequest->customer->salesPic->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kategori</strong></td>
                                    <td>{{ $sampleRequest->category->category_name ?? '' }}</td>
                                    <td><strong>Nama Produk</strong></td>
                                    <td>{{ $sampleRequest->product_name }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Formula Configuration -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-flask"></i> Konfigurasi Formulasi</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No Formulasi <span class="text-danger">*</span></label>
                                <input type="text" id="formula_no_display" class="form-control" value="{{ $generatedFormulaNo }}" readonly style="background-color: #f5f5f5; font-weight: bold; color: #1155cc;">
                                <input type="hidden" name="sequential_no" id="sequential_no" value="{{ $sequentialNoPadded }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No Percobaan <span class="text-danger">*</span></label>
                                <input type="text" name="trial_no" id="trial_no" class="form-control" value="1" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Formulasi <span class="text-danger">*</span></label>
                                <input type="date" name="trial_date" id="trial_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="text" id="netto_display" class="form-control" 
                                       value="{{ rtrim(rtrim(number_format($sampleRequest->netto_value ?? 100, 2, ',', '.'), '0'), ',') }}" required>
                                <input type="hidden" name="netto" id="netto_value" 
                                       value="{{ $sampleRequest->netto_value ?? 100 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="unit" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->symbol }}" 
                                                {{ ($sampleRequest->nettoUom && $sampleRequest->nettoUom->symbol == $uom->symbol) ? 'selected' : '' }}>
                                            {{ $uom->symbol }} - {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Otomatis dari sample request</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Team Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-users"></i> Tim Formulasi</h4>
                            <hr>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Sales (Marketing)</label>
                                <select name="sales_id" class="form-control select2">
                                    <option value="">Pilih Sales</option>
                                    @foreach($companies as $company)
                                        @php
                                            $isSelected = false;
                                            if ($sampleRequest->creator && $sampleRequest->creator->employee && $sampleRequest->creator->employee->company_id == $company->id) {
                                                $isSelected = true;
                                            }
                                        @endphp
                                        <option value="{{ $company->id }}" {{ $isSelected ? 'selected' : '' }}>
                                            {{ $company->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Otomatis dari perusahaan pembuat request</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Formulator (R&D)</label>
                                @php
                                    $currentUserEmployeeId = auth()->user()->employee_id;
                                @endphp
                                <select name="formulator_id" class="form-control select2">
                                    <option value="">Pilih Formulator</option>
                                    @foreach($rndEmployees as $employee)
                                        <option value="{{ $employee->id }}" {{ $currentUserEmployeeId == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Otomatis dipilih berdasarkan user login, dapat diubah</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Information -->
                    @if($sampleRequest->active_ingredients || $sampleRequest->claim || $sampleRequest->note_marketing)
                    <div class="row">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-file-text"></i> Informasi Tambahan dari Sample Request</h4>
                            <hr>
                        </div>
                    </div>

                    <div class="row">
                        @if($sampleRequest->active_ingredients)
                        <div class="col-md-6">
                            <div style="background: #fff8e1; border-left: 4px solid #f39c12; border-radius: 6px; padding: 14px 18px; margin-bottom: 16px;">
                                <div style="font-weight: 700; color: #e67e22; font-size: 13px; margin-bottom: 6px;">
                                    <i class="fa fa-flask" style="margin-right: 6px;"></i> Kandungan Bahan Aktif
                                </div>
                                <div style="color: #333; font-size: 13px; line-height: 1.6; white-space: pre-line;">{{ $sampleRequest->active_ingredients }}</div>
                            </div>
                        </div>
                        @endif
                        @if($sampleRequest->claim)
                        <div class="col-md-6">
                            <div style="background: #e8f5e9; border-left: 4px solid #27ae60; border-radius: 6px; padding: 14px 18px; margin-bottom: 16px;">
                                <div style="font-weight: 700; color: #27ae60; font-size: 13px; margin-bottom: 6px;">
                                    <i class="fa fa-tag" style="margin-right: 6px;"></i> Klaim Produk
                                </div>
                                <div style="color: #333; font-size: 13px; line-height: 1.6; white-space: pre-line;">{{ $sampleRequest->claim }}</div>
                            </div>
                        </div>
                        @endif
                    </div>

                    @if($sampleRequest->note_marketing)
                    <div class="row">
                        <div class="col-md-12">
                            <div style="background: #e3f2fd; border-left: 4px solid #3498db; border-radius: 6px; padding: 14px 18px; margin-bottom: 16px;">
                                <div style="font-weight: 700; color: #2980b9; font-size: 13px; margin-bottom: 6px;">
                                    <i class="fa fa-comment" style="margin-right: 6px;"></i> Catatan dari Marketing
                                </div>
                                <div style="color: #333; font-size: 13px; line-height: 1.6; white-space: pre-line;">{{ $sampleRequest->note_marketing }}</div>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endif
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan Formulasi</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Catatan tambahan untuk formulasi ini..."></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <a href="{{ route('formulas.pending-requests') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-save"></i> Buat Formulasi Inovasi
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="requestDetailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-file-text"></i> Detail Sample Request</h4>
            </div>
            <div class="modal-body" id="request-detail-content">
                <div class="text-center">
                    <i class="fa fa-spinner fa-spin fa-3x"></i>
                    <p>Loading...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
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

    // Formula Number Update Logic
    const trialNoInput = document.getElementById('trial_no');
    const trialDateInput = document.getElementById('trial_date');
    const formulaNoDisplay = document.getElementById('formula_no_display');
    const sequentialNo = document.getElementById('sequential_no').value;

    function updateFormulaNo() {
        if (!trialNoInput || !trialDateInput || !formulaNoDisplay) return;
        
        let trialNo = trialNoInput.value || '1';
        let trialNoPadded = trialNo.padStart(3, '0');
        
        // Get date in ddmmyy format
        let dateValue = trialDateInput.value; // YYYY-MM-DD
        let dateParts = dateValue.split('-');
        let dateFormatted = dateParts[2] + dateParts[1] + dateParts[0].slice(2); // ddmmyy
        
        formulaNoDisplay.value = `LCA/${sequentialNo}/${trialNoPadded}/${dateFormatted}`;
    }

    if (trialNoInput && trialDateInput && formulaNoDisplay) {
        trialNoInput.addEventListener('input', updateFormulaNo);
        trialDateInput.addEventListener('change', updateFormulaNo);
    }

    // Netto Formatting Logic
    const nettoDisplay = document.getElementById('netto_display');
    const nettoValue = document.getElementById('netto_value');

    if (nettoDisplay) {
        nettoDisplay.addEventListener('input', function(e) {
            let value = e.target.value;
            
            // Remove non-digit characters except comma
            let cleanValue = value.replace(/[^\d,]/g, '');
            
            // Ensure only one comma
            let parts = cleanValue.split(',');
            if (parts.length > 2) {
                cleanValue = parts[0] + ',' + parts.slice(1).join('');
            }
            
            // Format for display (dots for thousands, comma for decimal)
            let formattedValue = '';
            let integerPart = parts[0];
            let decimalPart = parts[1] !== undefined ? ',' + parts[1] : '';
            
            if (integerPart) {
                // Remove existing dots before parsing
                let num = parseInt(integerPart.replace(/\./g, ''));
                if (!isNaN(num)) {
                    formattedValue = num.toLocaleString('id-ID');
                    e.target.value = formattedValue + decimalPart;
                }
            } else if (decimalPart) {
                e.target.value = '0' + decimalPart;
            } else {
                e.target.value = '';
            }
            
            // Update hidden value (standard numeric format: dot for decimal)
            let hiddenVal = cleanValue.replace(',', '.');
            nettoValue.value = hiddenVal || 0;
        });

        nettoDisplay.addEventListener('blur', function(e) {
            let val = parseFloat(nettoValue.value);
            if (isNaN(val)) val = 0;
            nettoValue.value = val;
            e.target.value = val.toLocaleString('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 3
            });
        });
    }
    
    $('.btn-view-request').on('click', function() {
        const requestId = $(this).data('request-id');
        $('#requestDetailModal').modal('show');
        $('#request-detail-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Loading...</p></div>');
        
        $.get("{{ route('formulas.sample-request.detail', ':id') }}".replace(':id', requestId))
            .done(function(response) {
                if (response.success) {
                    const data = response.data;
                    let html = `
                        <div class="row">
                            <div class="col-md-12">
                                <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Umum</h4>
                                <table class="table table-bordered">
                                    <tr>
                                        <td width="25%"><strong>No. Request</strong></td>
                                        <td width="25%">${data.no_request}</td>
                                        <td width="25%"><strong>Status</strong></td>
                                        <td width="25%"><span class="badge badge-success">Disetujui</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Customer</strong></td>
                                        <td>${data.customer_name}</td>
                                        <td><strong>Brand</strong></td>
                                        <td>${data.brand_name}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kategori</strong></td>
                                        <td>${data.category_name}</td>
                                        <td><strong>Sales PIC</strong></td>
                                        <td>${data.sales_pic}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nama Produk</strong></td>
                                        <td colspan="3">${data.product_name}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <h4 class="text-primary"><i class="fa fa-flask"></i> Detail Produk</h4>
                                <table class="table table-bordered">
                                    <tr>
                                        <td width="25%"><strong>Tipe Request</strong></td>
                                        <td width="75%" colspan="3">${data.type_request || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tujuan Produk</strong></td>
                                        <td colspan="3">${data.product_purpose || '-'}</td>
                                    </tr>
                                    ${data.benchmark ? `<tr><td><strong>Benchmark</strong></td><td colspan="3">${data.benchmark}</td></tr>` : ''}
                                    ${data.target_price ? `<tr><td><strong>Target Harga</strong></td><td colspan="3">${data.target_price}</td></tr>` : ''}
                                    ${data.distribution_channel ? `<tr><td><strong>Saluran Distribusi</strong></td><td colspan="3">${data.distribution_channel}</td></tr>` : ''}
                                    ${data.launching_schedule ? `<tr><td><strong>Jadwal Launching</strong></td><td colspan="3">${data.launching_schedule}</td></tr>` : ''}
                                </table>
                            </div>
                        </div>
                        
                        ${data.skin_type || data.product_application || data.color || data.fragrance || data.formulation ? `
                        <div class="row">
                            <div class="col-md-12">
                                <h4 class="text-primary"><i class="fa fa-paint-brush"></i> Spesifikasi</h4>
                                <table class="table table-bordered">
                                    ${data.skin_type ? `<tr><td width="25%"><strong>Tipe Kulit</strong></td><td width="75%">${data.skin_type}</td></tr>` : ''}
                                    ${data.product_application ? `<tr><td><strong>Aplikasi Produk</strong></td><td>${data.product_application}</td></tr>` : ''}
                                    ${data.color ? `<tr><td><strong>Warna</strong></td><td>${data.color}</td></tr>` : ''}
                                    ${data.fragrance ? `<tr><td><strong>Aroma</strong></td><td>${data.fragrance}</td></tr>` : ''}
                                    ${data.formulation ? `<tr><td><strong>Formulasi</strong></td><td>${data.formulation}</td></tr>` : ''}
                                    ${data.netto_value ? `<tr><td><strong>Netto</strong></td><td>${data.netto_value} ${data.netto_uom}</td></tr>` : ''}
                                </table>
                            </div>
                        </div>
                        ` : ''}
                        
                        ${data.active_ingredients || data.claim || data.how_to_use ? `
                        <div class="row">
                            <div class="col-md-12">
                                <h4 class="text-primary"><i class="fa fa-file-text"></i> Informasi Tambahan</h4>
                                <table class="table table-bordered">
                                    ${data.active_ingredients ? `<tr><td width="25%"><strong>Active Ingredients</strong></td><td width="75%">${data.active_ingredients}</td></tr>` : ''}
                                    ${data.claim ? `<tr><td><strong>Klaim</strong></td><td>${data.claim}</td></tr>` : ''}
                                    ${data.how_to_use ? `<tr><td><strong>Cara Penggunaan</strong></td><td>${data.how_to_use}</td></tr>` : ''}
                                </table>
                            </div>
                        </div>
                        ` : ''}
                        
                        ${data.note_marketing || data.note_rnd ? `
                        <div class="row">
                            <div class="col-md-12">
                                <h4 class="text-primary"><i class="fa fa-comment"></i> Catatan</h4>
                                <table class="table table-bordered">
                                    ${data.note_marketing ? `<tr><td width="25%"><strong>Catatan Marketing</strong></td><td width="75%">${data.note_marketing}</td></tr>` : ''}
                                    ${data.note_rnd ? `<tr><td><strong>Catatan R&D</strong></td><td>${data.note_rnd}</td></tr>` : ''}
                                </table>
                            </div>
                        </div>
                        ` : ''}
                        
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-bordered">
                                    <tr>
                                        <td width="25%"><strong>Dibuat Oleh</strong></td>
                                        <td width="25%">${data.created_by}</td>
                                        <td width="25%"><strong>Tanggal Dibuat</strong></td>
                                        <td width="25%">${data.created_at}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    `;
                    $('#request-detail-content').html(html);
                } else {
                    $('#request-detail-content').html('<div class="alert alert-danger">Gagal memuat data</div>');
                }
            })
            .fail(function() {
                $('#request-detail-content').html('<div class="alert alert-danger">Gagal memuat data</div>');
            });
    });
});
</script>
@endpush