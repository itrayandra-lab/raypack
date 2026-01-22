@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong> Anda sedang mengedit surat jalan yang sudah ada. Pastikan perubahan yang dilakukan sudah benar.
                </div>

                <form id="deliveryForm" action="{{ route('sample-deliveries.update', $delivery->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <!-- Header Information -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Informasi Surat Jalan</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>No. Surat Jalan</label>
                                        <input type="text" class="form-control" value="{{ $delivery->sj_no }}" readonly>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="delivery_date">Tanggal Pengiriman <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="delivery_date" name="delivery_date" 
                                               value="{{ $delivery->delivery_date->format('Y-m-d') }}" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="customer_id">Customer <span class="text-danger">*</span></label>
                                        <select class="form-control select2" id="customer_id" name="customer_id" required>
                                            <option value="">-- Pilih Customer --</option>
                                            @foreach($customers as $customer)
                                                <option value="{{ $customer->id }}" {{ $delivery->customer_id == $customer->id ? 'selected' : '' }}>
                                                    {{ $customer->nama_customer }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="delivery_address">Alamat Pengiriman <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="delivery_address" name="delivery_address" 
                                                  rows="3" placeholder="Masukkan alamat lengkap pengiriman sampel" required>{{ $delivery->delivery_address }}</textarea>
                                        <small class="text-muted">Alamat lengkap tempat pengiriman sampel</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Section -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Detail Item Sampel</h4>
                        </div>
                        <div class="panel-body">
                            <div class="form-group">
                                <button type="button" class="btn btn-info" id="add-item-btn">
                                    <i class="fa fa-plus"></i> Tambah Item
                                </button>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered" id="items-table">
                                    <thead>
                                        <tr>
                                            <th width="25%">Formula / Request</th>
                                            <th width="15%">Tanggal Formula</th>
                                            <th width="20%">Nama Produk</th>
                                            <th width="10%">Satuan</th>
                                            <th width="10%">Netto (gram)</th>
                                            <th width="8%">Qty</th>
                                            <th width="10%">Keterangan</th>
                                            <th width="2%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="items-container">
                                        @foreach($delivery->items as $index => $item)
                                            <tr data-item="{{ $index + 1 }}">
                                                <td>
                                                    <select class="form-control formula-select" name="items[{{ $index }}][formula_id]" required>
                                                        <option value="{{ $item->formula_id }}" selected>
                                                            {{ $item->formula->formula_no }} - {{ $item->formula->product_name }}
                                                        </option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control formula-date" 
                                                           value="{{ $item->formula->created_at->format('d/m/Y') }}" readonly>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control product-name" 
                                                           value="{{ $item->formula->product_name }}" readonly>
                                                </td>
                                                <td>
                                                    <select class="form-control unit-select" name="items[{{ $index }}][unit_id]" required>
                                                        <option value="">-- Pilih Satuan --</option>
                                                        @if($item->unit)
                                                            <option value="{{ $item->unit_id }}" selected>
                                                                {{ $item->unit->symbol ? $item->unit->symbol . ' - ' : '' }}{{ $item->unit->name }}
                                                            </option>
                                                        @endif
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control" name="items[{{ $index }}][netto_custom]" 
                                                           step="0.01" min="0.01" value="{{ $item->netto_custom }}" required>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control" name="items[{{ $index }}][qty_send]" 
                                                           min="1" value="{{ $item->qty_send }}" required>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control" name="items[{{ $index }}][remark_item]" 
                                                           value="{{ $item->remark_item }}" placeholder="Keterangan...">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-danger btn-xs remove-item" title="Hapus">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sender and Receiver Information -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">Informasi Pengirim & Penerima</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="sender_id">Pengirim (Staff) <span class="text-danger">*</span></label>
                                        <select class="form-control select2" id="sender_id" name="sender_id" required>
                                            <option value="">-- Pilih Staff Pengirim --</option>
                                            @foreach($employees as $employee)
                                                <option value="{{ $employee->id }}" {{ $delivery->sender_id == $employee->id ? 'selected' : '' }}>
                                                    {{ $employee->name }} - {{ $employee->division->nama_divisi ?? '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Staff pengirim sampel</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="receiver_name">Nama Penerima</label>
                                        <input type="text" class="form-control" id="receiver_name" name="receiver_name" 
                                               value="{{ $delivery->receiver_name }}" placeholder="Masukkan nama penerima di customer (opsional)">
                                        <small class="text-muted">Opsional - Nama orang yang akan menerima sampel di customer</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Update Surat Jalan
                        </button>
                        <a href="{{ route('sample-deliveries.show', $delivery->id) }}" class="btn btn-info">
                            <i class="fa fa-eye"></i> Lihat Detail
                        </a>
                        <a href="{{ route('sample-deliveries.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add UOM Modal -->
<div class="modal fade" id="addUomModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Satuan Baru</h4>
            </div>
            <form id="addUomForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="uom_name">Nama Satuan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="uom_name" name="name" 
                               placeholder="Contoh: gram, mililiter, pieces" required>
                    </div>
                    <div class="form-group">
                        <label for="uom_symbol">Symbol/Singkatan</label>
                        <input type="text" class="form-control" id="uom_symbol" name="symbol" 
                               placeholder="Contoh: g, ml, pcs" maxlength="10">
                        <small class="text-muted">Opsional - singkatan untuk satuan</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan Satuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    let itemCounter = parseInt('{{ $delivery->items->count() }}');
    let formChanged = false;
    
    // Track form changes
    function trackFormChanges() {
        $('#deliveryForm input, #deliveryForm select, #deliveryForm textarea').on('change input', function() {
            formChanged = true;
        });
    }
    
    // Warning before leaving page
    function setupPageLeaveWarning() {
        $(window).on('beforeunload', function(e) {
            if (formChanged) {
                const message = 'Perubahan belum tersimpan. Apakah Anda yakin ingin meninggalkan halaman ini?';
                e.returnValue = message;
                return message;
            }
        });
        
        // Handle navigation links
        $('a:not([href^="#"]):not([target="_blank"])').on('click', function(e) {
            if (formChanged) {
                e.preventDefault();
                const href = $(this).attr('href');
                
                Swal.fire({
                    title: 'Perubahan Belum Tersimpan',
                    text: 'Anda memiliki perubahan yang belum tersimpan. Apa yang ingin Anda lakukan?',
                    icon: 'warning',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: 'Simpan & Lanjutkan',
                    denyButtonText: 'Buang Perubahan',
                    cancelButtonText: 'Tetap di Halaman',
                    confirmButtonColor: '#28a745',
                    denyButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Save form first
                        $('#deliveryForm').off('submit').submit();
                    } else if (result.isDenied) {
                        // Discard changes and navigate
                        formChanged = false;
                        window.location.href = href;
                    }
                    // If cancelled, do nothing (stay on page)
                });
            }
        });
    }
    
    // Initialize Select2
    $('.select2').select2({
        placeholder: function() {
            return $(this).data('placeholder') || 'Pilih...';
        },
        allowClear: true
    });
    
    // Initialize Select2 for UOM
    function initializeUnitSelect2(element) {
        element.select2({
            placeholder: '-- Pilih Satuan --',
            allowClear: true,
            ajax: {
                url: "{{ route('sample-deliveries.search-uom') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            },
            language: {
                noResults: function (params) {
                    const searchTerm = params && params.term ? params.term : '';
                    return $('<span>Tidak ditemukan. <a href="#" class="add-new-uom" data-search="' + searchTerm + '">Tambah satuan baru?</a></span>');
                }
            },
            escapeMarkup: function (markup) {
                return markup;
            }
        });
    }
    
    // Initialize existing formula selects
    $('.formula-select').each(function() {
        $(this).select2({
            placeholder: '-- Pilih Formula --',
            allowClear: true,
            ajax: {
                url: "{{ route('sample-deliveries.search-formula') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            }
        });
    });
    
    // Add item function
    function addItem() {
        itemCounter++;
        const itemHtml = [
            '<tr data-item="' + itemCounter + '">',
                '<td>',
                    '<select class="form-control formula-select" name="items[' + (itemCounter-1) + '][formula_id]" required>',
                        '<option value="">-- Pilih Formula --</option>',
                    '</select>',
                '</td>',
                '<td>',
                    '<input type="text" class="form-control formula-date" readonly>',
                '</td>',
                '<td>',
                    '<input type="text" class="form-control product-name" readonly>',
                '</td>',
                '<td>',
                    '<select class="form-control unit-select" name="items[' + (itemCounter-1) + '][unit_id]" required>',
                        '<option value="">-- Pilih Satuan --</option>',
                    '</select>',
                '</td>',
                '<td>',
                    '<input type="number" class="form-control" name="items[' + (itemCounter-1) + '][netto_custom]" step="0.01" min="0.01" placeholder="0.00" required>',
                '</td>',
                '<td>',
                    '<input type="number" class="form-control" name="items[' + (itemCounter-1) + '][qty_send]" min="1" placeholder="1" required>',
                '</td>',
                '<td>',
                    '<input type="text" class="form-control" name="items[' + (itemCounter-1) + '][remark_item]" placeholder="Keterangan...">',
                '</td>',
                '<td>',
                    '<button type="button" class="btn btn-danger btn-xs remove-item" title="Hapus">',
                        '<i class="fa fa-trash"></i>',
                    '</button>',
                '</td>',
            '</tr>'
        ].join('');
        
        $('#items-container').append(itemHtml);
        
        // Initialize Select2 for new formula select
        const newSelect = $('tr[data-item="' + itemCounter + '"] .formula-select');
        newSelect.select2({
            placeholder: '-- Pilih Formula --',
            allowClear: true,
            ajax: {
                url: "{{ route('sample-deliveries.search-formula') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            }
        });
        
        // Track changes for new elements
        $('tr[data-item="' + itemCounter + '"] input, tr[data-item="' + itemCounter + '"] select').on('change input', function() {
            formChanged = true;
        });
        
        // Initialize Select2 for unit select
        const unitSelect = $('tr[data-item="' + itemCounter + '"] .unit-select');
        initializeUnitSelect2(unitSelect);
        
        // Handle formula selection
        newSelect.on('select2:select', function (e) {
            const data = e.params.data;
            const row = $(this).closest('tr');
            
            row.find('.formula-date').val(data.formula_date);
            row.find('.product-name').val(data.product_name);
            
            // Auto-select unit if available
            if (data.unit_id) {
                const unitSelect = row.find('.unit-select');
                
                // Add the unit option if it doesn't exist
                if (unitSelect.find('option[value="' + data.unit_id + '"]').length === 0) {
                    // Create new option with unit data
                    const unitText = data.unit; // This is the unit from formula
                    const newOption = new Option(unitText, data.unit_id, true, true);
                    unitSelect.append(newOption);
                }
                
                // Select the unit
                unitSelect.val(data.unit_id).trigger('change');
            }
        });
        
        newSelect.on('select2:clear', function (e) {
            const row = $(this).closest('tr');
            row.find('.formula-date').val('');
            row.find('.product-name').val('');
            
            // Clear unit selection but keep the Select2 functionality
            const unitSelect = row.find('.unit-select');
            unitSelect.val(null).trigger('change');
        });
    }
    
    // Remove item function
    $(document).on('click', '.remove-item', function() {
        if ($('#items-container tr').length > 1) {
            $(this).closest('tr').remove();
            reindexItems();
            formChanged = true;
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Minimal harus ada 1 item dalam surat jalan.'
            });
        }
    });
    
    // Reindex items after removal
    function reindexItems() {
        $('#items-container tr').each(function(index) {
            $(this).attr('data-item', index + 1);
            $(this).find('select[name*="formula_id"]').attr('name', 'items[' + index + '][formula_id]');
            $(this).find('select[name*="unit_id"]').attr('name', 'items[' + index + '][unit_id]');
            $(this).find('input[name*="netto_custom"]').attr('name', 'items[' + index + '][netto_custom]');
            $(this).find('input[name*="qty_send"]').attr('name', 'items[' + index + '][qty_send]');
            $(this).find('input[name*="remark_item"]').attr('name', 'items[' + index + '][remark_item]');
        });
        itemCounter = $('#items-container tr').length;
    }
    
    // Handle add new UOM click
    $(document).on('click', '.add-new-uom', function(e) {
        e.preventDefault();
        const searchTerm = $(this).data('search');
        
        Swal.fire({
            title: 'Satuan Tidak Ditemukan',
            text: 'Satuan "' + searchTerm + '" tidak ditemukan. Apakah Anda ingin menambahkan satuan baru?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Tambah',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                // Pre-fill modal with search term
                $('#uom_name').val(searchTerm);
                $('#uom_symbol').val('');
                $('#addUomModal').modal('show');
                
                // Store current select element for later use
                $('#addUomModal').data('target-select', $('.select2-container--open').prev('select'));
            }
        });
    });
    
    // Handle UOM form submission
    $('#addUomForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: "{{ route('sample-deliveries.store-uom') }}",
            method: 'POST',
            data: $(this).serialize() + '&_token={{ csrf_token() }}',
            success: function(response) {
                $('#addUomModal').modal('hide');
                
                // Get target select element
                const targetSelect = $('#addUomModal').data('target-select');
                
                if (targetSelect && targetSelect.length) {
                    // Add new option to select
                    const newOption = new Option(response.uom.text, response.uom.id, true, true);
                    targetSelect.append(newOption).trigger('change');
                    
                    // Clear Select2 cache
                    targetSelect.select2('destroy');
                    initializeUnitSelect2(targetSelect);
                    targetSelect.val(response.uom.id).trigger('change');
                }
                
                // Reset form
                $('#addUomForm')[0].reset();
                
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = xhr.responseJSON.errors;
                    message = Object.values(errors).flat().join('\n');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            }
        });
    });
    
    // Add item button click
    $('#add-item-btn').on('click', function() {
        addItem();
    });
    
    // Initialize existing unit selects
    $('.unit-select').each(function() {
        initializeUnitSelect2($(this));
    });
    
    // Form validation
    $('#deliveryForm').on('submit', function(e) {
        let isValid = true;
        let errorMessage = '';
        
        // Check if at least one item exists
        if ($('#items-container tr').length === 0) {
            isValid = false;
            errorMessage = 'Minimal harus ada 1 item dalam surat jalan.';
        }
        
        // Check if all items have formula selected
        $('#items-container tr').each(function() {
            const formulaSelect = $(this).find('.formula-select');
            if (!formulaSelect.val()) {
                isValid = false;
                errorMessage = 'Semua item harus memiliki formula yang dipilih.';
                formulaSelect.focus();
                return false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Validasi Error',
                text: errorMessage
            });
        } else {
            // Form is valid, allow submission and disable warning
            formChanged = false;
        }
    });
    
    // Initialize tracking and warnings
    trackFormChanges();
    setupPageLeaveWarning();
});
</script>
@endpush