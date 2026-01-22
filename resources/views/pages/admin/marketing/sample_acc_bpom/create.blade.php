@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-plus"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="accBpomForm" action="{{ route('marketing.sample-acc-bpom.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- Basic Information -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Informasi Dasar</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="request_date">Tanggal Pengajuan ACC <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="request_date" name="request_date" 
                                               value="{{ date('Y-m-d') }}" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Formula Selection -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Pilih Formulasi</h4>
                        </div>
                        <div class="panel-body">
                            <div class="form-group">
                                <label for="formula_id">Kode Formulasi <span class="text-danger">*</span></label>
                                <select class="form-control select2" id="formula_id" name="formula_id" required>
                                    <option value="">-- Pilih Formula yang akan di-ACC --</option>
                                </select>
                                <small class="text-muted">Pilih formulasi yang sudah selesai (completed) atau disetujui (approved) untuk di-ACC</small>
                            </div>
                            
                            <!-- Auto-filled information -->
                            <div class="row" id="formula-info" style="display: none;">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>No. Request System</label>
                                        <input type="text" class="form-control" id="request_no" readonly>
                                        <small class="text-muted">Nomor request asal dari sistem</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nama Customer</label>
                                        <input type="text" class="form-control" id="customer_name" readonly>
                                        <small class="text-muted">Customer yang mengajukan request</small>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Nama Produk Request</label>
                                        <input type="text" class="form-control" id="product_name" readonly>
                                        <small class="text-muted">Nama produk dari request asal</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BPOM Information -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Informasi BPOM</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bpom_brand_name">Nama Merek BPOM <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="bpom_brand_name" name="bpom_brand_name" 
                                               placeholder="Masukkan nama merek untuk notifikasi BPOM" required>
                                        <small class="text-muted">Nama merek yang akan didaftarkan ke BPOM</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bpom_product_name">Nama Produk BPOM <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="bpom_product_name" name="bpom_product_name" 
                                               placeholder="Masukkan nama produk untuk notifikasi BPOM" required>
                                        <small class="text-muted">Nama produk yang akan didaftarkan ke BPOM</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Netto Produk BPOM <span class="text-danger">*</span></label>
                                        <div id="netto-container">
                                            <div class="netto-entry" data-index="0">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <input type="number" step="0.01" class="form-control" 
                                                               name="netto_entries[0][value]" placeholder="Nilai netto" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <select class="form-control select2-uom" name="netto_entries[0][uom_id]" required>
                                                            <option value="">-- Pilih Satuan --</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <button type="button" class="btn btn-success btn-sm add-netto-btn">
                                                            <i class="fa fa-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            Tambahkan satu atau lebih varian netto untuk produk ini. 
                                            <a href="javascript:void(0)" id="add-uom-btn" class="text-primary">
                                                <i class="fa fa-plus"></i> Tambah Satuan Baru
                                            </a>
                                        </small>
                                    </div>
                                </div>
                            </div>
                                
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="bpom_packaging_type">Jenis Kemasan BPOM <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="bpom_packaging_type" name="bpom_packaging_type" 
                                               placeholder="Contoh: Tube dan dus, Botol pump dan dus" required>
                                        <small class="text-muted">Jenis kemasan untuk notifikasi BPOM</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- File Upload & Additional Notes -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Dokumen & Catatan</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="product_knowledge_file">File Product Knowledge (PDF)</label>
                                        <input type="file" class="form-control" id="product_knowledge_file" name="product_knowledge_file" 
                                               accept=".pdf">
                                        <small class="text-muted">Upload file PDF Product Knowledge (Maksimal 10MB)</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="additional_note">Catatan Tambahan</label>
                                        <textarea class="form-control" id="additional_note" name="additional_note" rows="4" 
                                                  placeholder="Masukkan catatan tambahan jika diperlukan..."></textarea>
                                        <small class="text-muted">Catatan tambahan untuk request BPOM</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Simpan ACC & BPOM
                        </button>
                        <a href="{{ route('marketing.sample-acc-bpom.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.netto-entry {
    margin-bottom: 10px;
}

.netto-entry:first-child {
    margin-bottom: 0;
}

.netto-entry .row {
    align-items: end;
}

.select2-container {
    width: 100% !important;
}

#netto-container {
    border: 1px solid #e3e3e3;
    border-radius: 4px;
    padding: 15px;
    background-color: #fafafa;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    let formChanged = false;
    
    function trackFormChanges() {
        $('#accBpomForm input, #accBpomForm select, #accBpomForm textarea').on('change input', function() {
            formChanged = true;
        });
    }
    
    $('#formula_id').select2({
        placeholder: '-- Pilih Formula yang akan di-ACC --',
        allowClear: true,
        ajax: {
            url: "{{ route('marketing.sample-acc-bpom.search-formula') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results || []
                };
            },
            cache: true,
            error: function(xhr, status, error) {
                if (status === 'abort') {
                    return;
                }
                let errorMessage = 'Terjadi kesalahan saat mencari formula';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                } else if (xhr.responseText) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        errorMessage = response.message || response.error || errorMessage;
                    } catch (e) {
                        errorMessage = 'Server error: ' + xhr.status;
                    }
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: errorMessage
                });
            }
        },
        minimumInputLength: 2,
        language: {
            inputTooShort: function() {
                return "Silahkan masukkan minimal 2 karakter...";
            },
            noResults: function() {
                return "Tidak ada formula yang ditemukan. Pastikan status sudah Completed/Approved.";
            },
            searching: function() {
                return "Sedang mencari data...";
            }
        }
    });
    
    $('#formula_id').on('select2:select', function (e) {
        const data = e.params.data;
        $('#formula-info').show();
        $('#request_no').val(data.request_no || '-');
        $('#customer_name').val(data.customer_name || '-');
        $('#product_name').val(data.product_name || '-');
        if (!$('#bpom_product_name').val()) {
            $('#bpom_product_name').val(data.product_name || '');
        }
    });
    
    $('#formula_id').on('select2:clear', function (e) {
        $('#formula-info').hide();
        $('#request_no').val('');
        $('#customer_name').val('');
        $('#product_name').val('');
    });
    
    $('#product_knowledge_file').on('change', function() {
        const file = this.files[0];
        if (file) {
            if (file.type !== 'application/pdf') {
                Swal.fire({
                    icon: 'error',
                    title: 'File Tidak Valid',
                    text: 'Hanya file PDF yang diperbolehkan.'
                });
                $(this).val('');
                return;
            }
            
            if (file.size > 10 * 1024 * 1024) {
                Swal.fire({
                    icon: 'error',
                    title: 'File Terlalu Besar',
                    text: 'Ukuran file maksimal 10MB.'
                });
                $(this).val('');
                return;
            }
        }
    });
    
    $('#accBpomForm').on('submit', function(e) {
        let isValid = true;
        let errorMessage = '';
        
        const requiredFields = [
            { field: '#request_date', message: 'Tanggal pengajuan harus diisi' },
            { field: '#formula_id', message: 'Formula harus dipilih' },
            { field: '#bpom_brand_name', message: 'Nama merek BPOM harus diisi' },
            { field: '#bpom_product_name', message: 'Nama produk BPOM harus diisi' },
            { field: '#bpom_packaging_type', message: 'Jenis kemasan BPOM harus diisi' }
        ];
        
        for (let item of requiredFields) {
            if (!$(item.field).val()) {
                isValid = false;
                errorMessage = item.message;
                $(item.field).focus();
                break;
            }
        }
        
        if (isValid) {
            let hasValidNetto = false;
            $('.netto-entry').each(function() {
                const value = $(this).find('input[name*="[value]"]').val();
                const uomId = $(this).find('select[name*="[uom_id]"]').val();
                
                if (value && uomId) {
                    hasValidNetto = true;
                    return false; 
                }
            });
            
            if (!hasValidNetto) {
                isValid = false;
                errorMessage = 'Minimal satu netto produk harus diisi';
                $('.netto-entry:first input[name*="[value]"]').focus();
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Validasi Error',
                text: errorMessage
            });
        } else {
            formChanged = false;
        }
    });
    
    $(window).on('beforeunload', function(e) {
        if (formChanged) {
            const message = 'Perubahan belum tersimpan. Apakah Anda yakin ingin meninggalkan halaman ini?';
            e.returnValue = message;
            return message;
        }
    });
    
    function initializeSelect2Uom(element) {
        element.select2({
            placeholder: '-- Pilih Satuan --',
            allowClear: true,
            ajax: {
                url: "{{ route('delivery-note.search-uom') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.results || []
                    };
                },
                cache: true
            },
            minimumInputLength: 0
        });
    }
    
    initializeSelect2Uom($('.select2-uom'));
    
    let nettoIndex = 1;
    
    $(document).on('click', '.add-netto-btn', function() {
        const newEntry = `
            <div class="netto-entry" data-index="${nettoIndex}">
                <div class="row" style="margin-top: 10px;">
                    <div class="col-md-4">
                        <input type="number" step="0.01" class="form-control" 
                               name="netto_entries[${nettoIndex}][value]" placeholder="Nilai netto" required>
                    </div>
                    <div class="col-md-6">
                        <select class="form-control select2-uom" name="netto_entries[${nettoIndex}][uom_id]" required>
                            <option value="">-- Pilih Satuan --</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-sm remove-netto-btn">
                            <i class="fa fa-minus"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        $('#netto-container').append(newEntry);
        
        const newSelect = $(`.netto-entry[data-index="${nettoIndex}"] .select2-uom`);
        initializeSelect2Uom(newSelect);
        
        nettoIndex++;
    });
    
    $(document).on('click', '.remove-netto-btn', function() {
        $(this).closest('.netto-entry').remove();
    });
    
    $('#add-uom-btn').on('click', function() {
        Swal.fire({
            title: 'Tambah Satuan Baru',
            html: `
                <div class="form-group text-left">
                    <label for="uom_name">Nama Satuan:</label>
                    <input type="text" id="uom_name" class="form-control" placeholder="Contoh: Mililiter">
                </div>
                <div class="form-group text-left">
                    <label for="uom_symbol">Simbol:</label>
                    <input type="text" id="uom_symbol" class="form-control" placeholder="Contoh: ml">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            preConfirm: () => {
                const name = document.getElementById('uom_name').value;
                const symbol = document.getElementById('uom_symbol').value;
                
                if (!name || !symbol) {
                    Swal.showValidationMessage('Nama dan simbol harus diisi');
                    return false;
                }
                
                return { name: name, symbol: symbol };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('delivery-note.store-uom') }}",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        name: result.value.name,
                        symbol: result.value.symbol
                    },
                    success: function(response) {
                        const uomData = response.uom || response;
                        const newOption = new Option(
                            uomData.name + ' (' + uomData.symbol + ')', 
                            uomData.id, 
                            true, 
                            true
                        );
                        
                        $('.select2-uom').each(function() {
                            $(this).append(newOption.cloneNode(true)).trigger('change');
                        });
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Satuan baru berhasil ditambahkan',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menambahkan satuan: ' + (xhr.responseJSON?.message || 'Unknown error')
                        });
                    }
                });
            }
        });
    });
    trackFormChanges();
});
</script>
@endpush