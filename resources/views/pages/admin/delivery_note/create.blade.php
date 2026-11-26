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
                <form id="deliveryForm" action="{{ route('delivery-note.store') }}" method="POST">
                    @csrf
                    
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
                                        <input type="text" class="form-control" value="{{ $sjNo }}" readonly>
                                        <small class="text-muted">Format: XXX/SJ/DDMMYY (nomor urut/SJ/tanggal, otomatis jadi 4 digit setelah 999). Nomor urut reset setiap tahun.</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="delivery_date">Tanggal Pengiriman <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="delivery_date" name="delivery_date" 
                                               value="{{ date('Y-m-d') }}" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="customer_id">Customer <span class="text-danger">*</span></label>
                                        <select class="form-control select2" id="customer_id" name="customer_id" required>
                                            <option value="">-- Pilih Customer --</option>
                                            @foreach($customers as $customer)
                                                <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Pilih customer akan otomatis mengisi nama penerima dan alamat pengiriman</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="delivery_address">Alamat Pengiriman <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="delivery_address" name="delivery_address" 
                                                  rows="3" placeholder="Masukkan alamat lengkap pengiriman sampel" required></textarea>
                                        <small class="text-muted">Alamat akan otomatis terisi saat memilih customer, dapat diedit sesuai kebutuhan</small>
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
                                            <th width="15%">Tanggal</th>
                                            <th width="20%">Nama Produk</th>
                                            <th width="10%">Netto (gram)</th>
                                            <th width="10%">Satuan</th>
                                            <th width="8%">Qty</th>
                                            <th width="10%">Keterangan</th>
                                            <th width="2%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="items-container">
                                        <!-- Items will be added here -->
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
                                                <option value="{{ $employee->id }}" 
                                                    {{ $currentEmployee && $currentEmployee->id == $employee->id ? 'selected' : '' }}>
                                                    {{ $employee->name }} - {{ $employee->division->nama_divisi ?? '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Default: Staff yang sedang login</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="receiver_name">Nama Penerima</label>
                                        <input type="text" class="form-control" id="receiver_name" name="receiver_name" 
                                               placeholder="Masukkan nama penerima di customer (opsional)">
                                        <small class="text-muted">Nama akan otomatis terisi dengan nama customer, dapat diedit jika penerima berbeda</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Simpan Surat Jalan
                        </button>
                        <a href="{{ route('delivery-note.index') }}" class="btn btn-default">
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
    let itemCounter = 0;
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
    
    // Handle customer selection for auto-fill
    $('#customer_id').on('select2:select', function (e) {
        const customerId = e.params.data.id;
        
        if (customerId) {
            $.ajax({
                url: "{{ route('delivery-note.get-customer-data') }}",
                method: 'GET',
                data: {
                    customer_id: customerId
                },
                success: function(response) {
                    // Auto-fill receiver name with customer name
                    if (response.customer_name && !$('#receiver_name').val()) {
                        $('#receiver_name').val(response.customer_name);
                    }
                    
                    // Auto-fill delivery address with customer address
                    if (response.customer_address && !$('#delivery_address').val()) {
                        $('#delivery_address').val(response.customer_address);
                    }
                    
                    // Auto-select sender (staff) based on customer's sales PIC
                    if (response.sales_employee_id) {
                        // Find if the sales_employee_id exists in sender dropdown
                        var senderOption = $('#sender_id option[value="' + response.sales_employee_id + '"]');
                        if (senderOption.length > 0) {
                            $('#sender_id').val(response.sales_employee_id).trigger('change');
                        }
                    }
                },
                error: function(xhr) {
                    console.log('Error getting customer data:', xhr.responseText);
                }
            });
        }
    });
    
    // Clear auto-filled data when customer is cleared
    $('#customer_id').on('select2:clear', function (e) {
        // Only clear if the fields haven't been manually modified
        if ($('#receiver_name').val() && !$('#receiver_name').data('manually-changed')) {
            $('#receiver_name').val('');
        }
        if ($('#delivery_address').val() && !$('#delivery_address').data('manually-changed')) {
            $('#delivery_address').val('');
        }
    });
    
    // Track manual changes to prevent auto-clear
    $('#receiver_name, #delivery_address').on('input', function() {
        $(this).data('manually-changed', true);
    });
    
    // Initialize Select2 for UOM
    function initializeUnitSelect2(element) {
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
                    '<input type="date" class="form-control item-date" name="items[' + (itemCounter-1) + '][date]">',
                '</td>',
                '<td>',
                    '<input type="text" class="form-control product-name" readonly>',
                '</td>',
                '<td>',
                    '<input type="number" class="form-control" name="items[' + (itemCounter-1) + '][netto_custom]" step="0.01" min="0.01" placeholder="0.00" required>',
                '</td>',
                '<td>',
                    '<select class="form-control unit-select" name="items[' + (itemCounter-1) + '][unit_id]" required>',
                        '<option value="">-- Pilih Satuan --</option>',
                    '</select>',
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
        
        const newSelect = $('tr[data-item="' + itemCounter + '"] .formula-select');
        newSelect.select2({
            placeholder: '-- Pilih Formula --',
            allowClear: true,
            ajax: {
                url: "{{ route('delivery-note.search-formula') }}",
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
            
            row.find('.item-date').val(data.formula_date_formatted);
            row.find('.product-name').val(data.product_name);
            
            // Auto-select unit if available
            if (data.unit_id) {
                const unitSelect = row.find('.unit-select');
                
                // Clear existing options first
                unitSelect.empty();
                
                // Add the unit option from formula
                const unitText = data.unit; // This contains the formatted unit text
                const newOption = new Option(unitText, data.unit_id, true, true);
                unitSelect.append(newOption);
                
                // Trigger change to update Select2 display
                unitSelect.trigger('change');
                
                // Re-initialize Select2 to allow searching for other units too
                setTimeout(function() {
                    unitSelect.select2('destroy');
                    initializeUnitSelect2(unitSelect);
                    unitSelect.val(data.unit_id).trigger('change');
                }, 100);
            }
        });
        
        newSelect.on('select2:clear', function (e) {
            const row = $(this).closest('tr');
            row.find('.item-date').val('');
            row.find('.product-name').val('');
            
            // Clear unit selection but keep the Select2 functionality
            const unitSelect = row.find('.unit-select');
            unitSelect.val(null).trigger('change');
        });
    }
    
    $(document).on('click', '.remove-item', function() {
        if ($('#items-container tr').length > 1) {
            $(this).closest('tr').remove();
            reindexItems();
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Minimal harus ada 1 item dalam surat jalan.'
            });
        }
    });
    
    function reindexItems() {
        $('#items-container tr').each(function(index) {
            $(this).attr('data-item', index + 1);
            $(this).find('select[name*="formula_id"]').attr('name', 'items[' + index + '][formula_id]');
            $(this).find('input[name*="date"]').attr({'name': 'items[' + index + '][date]', 'id': '', 'aria-describedby': ''});
            $(this).find('input[name*="netto_custom"]').attr('name', 'items[' + index + '][netto_custom]');
            $(this).find('select[name*="unit_id"]').attr('name', 'items[' + index + '][unit_id]');
            $(this).find('input[name*="qty_send"]').attr('name', 'items[' + index + '][qty_send]');
            $(this).find('input[name*="remark_item"]').attr('name', 'items[' + index + '][remark_item]');
        });
        itemCounter = $('#items-container tr').length;
    }
    
    $('#add-item-btn').on('click', function() {
        addItem();
    });
    
    $('.unit-select').each(function() {
        initializeUnitSelect2($(this));
    });
    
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
                $('#uom_name').val(searchTerm);
                $('#uom_symbol').val('');
                $('#addUomModal').modal('show');
                
                // Store current select element for later use
                $('#addUomModal').data('target-select', $('.select2-container--open').prev('select'));
            }
        });
    });
    
    $('#addUomForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: "{{ route('delivery-note.store-uom') }}",
            method: 'POST',
            data: $(this).serialize() + '&_token={{ csrf_token() }}',
            success: function(response) {
                $('#addUomModal').modal('hide');
                
                const targetSelect = $('#addUomModal').data('target-select');
                
                if (targetSelect && targetSelect.length) {
                    const newOption = new Option(response.uom.symbol + '-' + response.uom.name , response.uom.id, true, true);
                    targetSelect.append(newOption).trigger('change');
                    
                    targetSelect.select2('destroy');
                    initializeUnitSelect2(targetSelect);
                    targetSelect.val(response.uom.id).trigger('change');
                }
                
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
    
    $('#deliveryForm').on('submit', function(e) {
        let isValid = true;
        let errorMessage = '';
        let filledItems = 0;
        
        $('#items-container tr').each(function() {
            const formulaSelect = $(this).find('.formula-select');
            if (formulaSelect.val()) {
                filledItems++;
            }
        });
        
        if (filledItems === 0) {
            isValid = false;
            errorMessage = 'Minimal harus ada 1 item yang diisi dalam surat jalan.';
        }
        
        $('#items-container tr').each(function() {
            const formulaSelect = $(this).find('.formula-select');
            const nettoInput = $(this).find('input[name*="netto_custom"]');
            const qtyInput = $(this).find('input[name*="qty_send"]');
            const unitSelect = $(this).find('.unit-select');
            
            if (formulaSelect.val()) {
                if (!unitSelect.val()) {
                    isValid = false;
                    errorMessage = 'Semua item yang diisi harus memiliki satuan yang dipilih.';
                    unitSelect.focus();
                    return false;
                }
                if (!nettoInput.val() || parseFloat(nettoInput.val()) <= 0) {
                    isValid = false;
                    errorMessage = 'Semua item yang diisi harus memiliki netto yang valid.';
                    nettoInput.focus();
                    return false;
                }
                if (!qtyInput.val() || parseInt(qtyInput.val()) <= 0) {
                    isValid = false;
                    errorMessage = 'Semua item yang diisi harus memiliki qty yang valid.';
                    qtyInput.focus();
                    return false;
                }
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
            $('#items-container tr').each(function() {
                const formulaSelect = $(this).find('.formula-select');
                if (!formulaSelect.val()) {
                    $(this).remove();
                }
            });
            
            reindexItems();
            formChanged = false;
        }
    });
    
    trackFormChanges();
    setupPageLeaveWarning();
    
    $('#delivery_date').on('change', function() {
        const selectedDate = $(this).val();
        if (selectedDate) {
            const date = new Date(selectedDate);
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = String(date.getFullYear()).slice(-2);
            const dateFormat = day + month + year;
            
            const currentPreview = $('input[readonly]').val();
            const parts = currentPreview.split('/');
            if (parts.length === 3) {
                const newPreview = parts[0] + '/SJ/' + dateFormat;
                $('input[readonly]').val(newPreview);
            }
        }
    });
    
    addItem();
    addItem();
    addItem();
});
</script>
@endpush