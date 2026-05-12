@extends('layouts.admin.app')
@section('title', 'Buat Pengeluaran Bahan Baku')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 34px; border: 1px solid #d2d6de; border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered { 
    line-height: 32px; padding-left: 12px; 
}
.select2-container--default .select2-selection--single .select2-selection__arrow { 
    height: 32px; 
}
.info-box {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 20px;
}
.info-box .info-label {
    font-weight: 600;
    color: #555;
    margin-bottom: 5px;
}
.info-box .info-value {
    font-size: 16px;
    color: #333;
}
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Buat Pengeluaran Bahan Baku</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-bb.pengeluaran') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <ul style="margin-bottom: 0;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.gudang-bb.pengeluaran.store') }}" method="POST" id="form-pengeluaran">
                    @csrf

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date" class="form-control" 
                                       value="{{ old('transaction_date', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nomor Referensi <span class="text-danger">*</span></label>
                                <input type="text" name="reference_no" class="form-control" 
                                       value="{{ old('reference_no') }}" 
                                       placeholder="Contoh: SPK-001, WO-001" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pilih Stok Bahan Baku <span class="text-danger">*</span></label>
                                <select name="stock_id" id="stock-select" class="form-control select2" style="width:100%" required>
                                    <option value="">-- Pilih Batch / Item --</option>
                                    @foreach($stocks as $stock)
                                        @php
                                            $qtyAvailable = $stock->qty_available;
                                            $uomSymbol = uom_lowest_label($stock->uom);
                                            
                                            // Format qty terkecil
                                            $qtySmallest = rtrim(rtrim(number_format($qtyAvailable, 3, '.', ','), '0'), '.');
                                            
                                            // Konversi ke satuan yang lebih besar
                                            $qtyLargest = '';
                                            $uomLargest = '';
                                            
                                            if (strtolower($uomSymbol) === 'ml') {
                                                $qtyLargest = rtrim(rtrim(number_format($qtyAvailable / 1000, 3, '.', ','), '0'), '.');
                                                $uomLargest = 'L';
                                            } elseif (strtolower($uomSymbol) === 'gr') {
                                                $qtyLargest = rtrim(rtrim(number_format($qtyAvailable / 1000, 3, '.', ','), '0'), '.');
                                                $uomLargest = 'Kg';
                                            }
                                            
                                            // Format display: "49.800 gr / 49.8 Kg"
                                            $displayText = $qtySmallest . ' ' . $uomSymbol;
                                            if ($qtyLargest && $uomLargest) {
                                                $displayText .= ' / ' . $qtyLargest . ' ' . $uomLargest;
                                            }
                                        @endphp
                                        <option value="{{ $stock->id }}" 
                                                data-batch="{{ $stock->batch_number }}"
                                                data-item="{{ optional($stock->item)->ingredient_name }}"
                                                data-supplier="{{ optional($stock->supplier)->supplier_name }}"
                                                data-qty="{{ $stock->qty_available }}"
                                                data-qty-smallest="{{ $qtySmallest }}"
                                                data-qty-largest="{{ $qtyLargest }}"
                                                data-uom-smallest="{{ $uomSymbol }}"
                                                data-uom-largest="{{ $uomLargest }}"
                                                data-display-text="{{ $displayText }}"
                                                data-expiry="{{ $stock->expiry_date ? $stock->expiry_date->format('d/m/Y') : '-' }}"
                                                {{ old('stock_id') == $stock->id ? 'selected' : '' }}>
                                            {{ $stock->batch_number }} - {{ optional($stock->item)->ingredient_name }} 
                                            ({{ $displayText }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Info Box untuk detail stok yang dipilih --}}
                    <div id="stock-info" style="display: none;">
                        <div class="info-box">
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="info-label">Batch Number</div>
                                    <div class="info-value" id="info-batch">-</div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-label">Nama Barang</div>
                                    <div class="info-value" id="info-item">-</div>
                                </div>
                                <div class="col-md-2">
                                    <div class="info-label">Supplier</div>
                                    <div class="info-value" id="info-supplier">-</div>
                                </div>
                                <div class="col-md-2">
                                    <div class="info-label">Exp. Date</div>
                                    <div class="info-value" id="info-expiry">-</div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-label">Qty Tersedia</div>
                                    <div class="info-value text-success" id="info-qty" style="font-size: 18px; font-weight: bold;">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Keluar <span class="text-danger">*</span></label>
                                <input type="number" name="qty_display" id="qty-input" class="form-control" 
                                       value="{{ old('qty_display') }}" 
                                       step="0.001" min="0.001" 
                                       placeholder="Masukkan jumlah" required>
                                <input type="hidden" name="qty" id="qty-hidden">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select id="uom-select" class="form-control" required>
                                    <option value="">Pilih stok terlebih dahulu</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <input type="text" name="notes" class="form-control" 
                                       value="{{ old('notes') }}"
                                       placeholder="Catatan (opsional)">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Pengeluaran
                        </button>
                        <a href="{{ route('warehouse.gudang-bb.pengeluaran') }}" class="btn btn-default">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('#stock-select').select2({
        placeholder: 'Pilih Batch / Item',
        allowClear: true,
        language: { 
            noResults: function() { return "Tidak ada hasil"; },
            searching: function() { return "Mencari..."; }
        }
    });

    let maxQty = 0;
    let uomSmallest = '';
    let uomLargest = '';
    let qtySmallest = 0;
    let qtyLargest = 0;

    // Handle stock selection
    $('#stock-select').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        
        if (selectedOption.val()) {
            // Show info box
            $('#stock-info').slideDown();
            
            // Fill info
            $('#info-batch').text(selectedOption.data('batch'));
            $('#info-item').text(selectedOption.data('item'));
            $('#info-supplier').text(selectedOption.data('supplier'));
            $('#info-expiry').text(selectedOption.data('expiry'));
            
            // Display qty in both units: "49.800 gr / 49.8 Kg"
            const displayText = selectedOption.data('display-text');
            $('#info-qty').text(displayText);
            
            // Get UOM info
            uomSmallest = selectedOption.data('uom-smallest');
            uomLargest = selectedOption.data('uom-largest');
            qtySmallest = parseFloat(selectedOption.data('qty-smallest').replace(/,/g, ''));
            qtyLargest = parseFloat(selectedOption.data('qty-largest').replace(/,/g, ''));
            
            // Set max qty (use original qty in smallest unit)
            maxQty = parseFloat(selectedOption.data('qty'));
            
            // Populate UOM dropdown
            const uomSelect = $('#uom-select');
            uomSelect.empty();
            
            if (uomLargest) {
                // Ada satuan besar dan kecil
                uomSelect.append('<option value="large">' + uomLargest + '</option>');
                uomSelect.append('<option value="small">' + uomSmallest + '</option>');
                uomSelect.val('large'); // Default ke satuan besar
            } else {
                // Hanya satuan kecil
                uomSelect.append('<option value="small">' + uomSmallest + '</option>');
                uomSelect.val('small');
            }
            
            // Trigger change untuk update max qty
            uomSelect.trigger('change');
            
        } else {
            // Hide info box
            $('#stock-info').slideUp();
            $('#uom-select').empty().append('<option value="">Pilih stok terlebih dahulu</option>');
            maxQty = 0;
            uomSmallest = '';
            uomLargest = '';
            $('#qty-input').removeAttr('max').val('');
        }
    });

    // Handle UOM selection change
    $('#uom-select').on('change', function() {
        const selectedUom = $(this).val();
        
        if (selectedUom === 'large') {
            // Set max untuk satuan besar
            $('#qty-input').attr('max', qtyLargest.toFixed(3));
            $('#qty-input').data('max-display', qtyLargest);
            $('#qty-input').data('conversion', 1000); // 1 Kg = 1000 gr, 1 L = 1000 ml
        } else if (selectedUom === 'small') {
            // Set max untuk satuan kecil
            $('#qty-input').attr('max', qtySmallest.toFixed(3));
            $('#qty-input').data('max-display', qtySmallest);
            $('#qty-input').data('conversion', 1); // Tidak ada konversi
        }
        
        // Clear input qty saat ganti satuan
        $('#qty-input').val('');
        $('#qty-hidden').val('');
    });

    // Validate qty on input and convert to smallest unit
    $('#qty-input').on('input', function() {
        const qtyDisplay = parseFloat($(this).val());
        const conversionFactor = parseFloat($(this).data('conversion')) || 1;
        
        if (!isNaN(qtyDisplay)) {
            // Convert to smallest unit
            const qtySmallestUnit = qtyDisplay * conversionFactor;
            $('#qty-hidden').val(qtySmallestUnit);
            
            // Validate
            const maxDisplayQty = $('#qty-input').data('max-display');
            if (maxDisplayQty && qtyDisplay > maxDisplayQty) {
                $(this).addClass('border-danger');
                alert('Qty tidak boleh melebihi qty tersedia (' + maxDisplayQty.toFixed(3) + ')');
                $(this).val(maxDisplayQty.toFixed(3));
                $('#qty-hidden').val(maxQty);
            } else {
                $(this).removeClass('border-danger');
            }
        }
    });

    // Form validation before submit
    $('#form-pengeluaran').on('submit', function(e) {
        const stockId = $('#stock-select').val();
        const uomSelected = $('#uom-select').val();
        const qtyDisplay = parseFloat($('#qty-input').val());
        const qtySmallest = parseFloat($('#qty-hidden').val());
        
        if (!stockId) {
            e.preventDefault();
            alert('Silakan pilih stok terlebih dahulu');
            return false;
        }
        
        if (!uomSelected) {
            e.preventDefault();
            alert('Silakan pilih satuan');
            return false;
        }
        
        if (!qtyDisplay || qtyDisplay <= 0) {
            e.preventDefault();
            alert('Qty harus lebih dari 0');
            return false;
        }
        
        if (!qtySmallest || qtySmallest <= 0) {
            e.preventDefault();
            alert('Qty tidak valid');
            return false;
        }
        
        const maxDisplayQty = $('#qty-input').data('max-display');
        if (maxDisplayQty && qtyDisplay > maxDisplayQty) {
            e.preventDefault();
            alert('Qty tidak boleh melebihi qty tersedia (' + maxDisplayQty.toFixed(3) + ')');
            return false;
        }
        
        return true;
    });

    // Trigger change if old value exists
    @if(old('stock_id'))
        $('#stock-select').trigger('change');
    @endif
});
</script>
@endpush
