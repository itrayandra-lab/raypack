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
.info-box .info-label { font-weight: 600; color: #555; margin-bottom: 5px; }
.info-box .info-value { font-size: 15px; color: #333; }
.mode-btn { cursor: pointer; }
.mode-btn.active { font-weight: 600; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title">Buat Pengeluaran Bahan Baku</h3>
                <a href="{{ route('warehouse.gudang-bb.pengeluaran') }}" class="btn btn-sm btn-default">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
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
                        <ul style="margin-bottom:0;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Toggle Mode --}}
                <div class="btn-group" style="margin-bottom:20px;" role="group">
                    <button type="button" class="btn btn-default mode-btn active" id="btn-mode-reserve" onclick="setMode('reserve')">
                        <i class="fa fa-bookmark"></i> Dari Booking PPIC
                    </button>
                    <button type="button" class="btn btn-default mode-btn" id="btn-mode-direct" onclick="setMode('direct')">
                        <i class="fa fa-cubes"></i> Langsung dari Stok
                    </button>
                </div>

                <form action="{{ route('warehouse.gudang-bb.pengeluaran.store') }}" method="POST" id="form-pengeluaran">
                    @csrf
                    <input type="hidden" name="mode" id="input-mode" value="{{ old('mode', 'reserve') }}">

                    {{-- ===== MODE: DARI RESERVE ===== --}}
                    <div id="section-reserve">
                        @if($reserves->isEmpty())
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i>
                                Tidak ada booking PPIC yang menunggu pengeluaran.
                            </div>
                        @else
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Pilih Booking PPIC <span class="text-danger">*</span></label>
                                    <select name="reserve_id" id="reserve-select" class="form-control select2-reserve" style="width:100%">
                                        <option value="">-- Pilih Booking --</option>
                                        @foreach($reserves as $reserve)
                                        @php
                                            $stock    = $reserve->stock;
                                            $itemName = $stock && $stock->item ? $stock->item->ingredient_name : '-';
                                            $batch    = $stock ? $stock->batch_number : '-';
                                            $qty      = rtrim(rtrim(number_format($reserve->qty_number, 3, '.', ','), '0'), '.');
                                            $uomSym   = $stock && $stock->uom ? uom_lowest_label($stock->uom) : '';
                                        @endphp
                                        <option value="{{ $reserve->id }}"
                                            data-batch="{{ $batch }}"
                                            data-item="{{ $itemName }}"
                                            data-supplier="{{ $stock && $stock->supplier ? $stock->supplier->supplier_name : '-' }}"
                                            data-qty="{{ $reserve->qty_number }}"
                                            data-qty-display="{{ $qty }}"
                                            data-uom="{{ $uomSym }}"
                                            data-reference="{{ $reserve->reference_no }}"
                                            data-requester="{{ $reserve->requester ? $reserve->requester->name : '-' }}"
                                            {{ old('reserve_id') == $reserve->id ? 'selected' : '' }}>
                                            {{ $batch }} — {{ $itemName }} ({{ $qty }} {{ $uomSym }}) · Ref: {{ $reserve->reference_no }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tanggal <span class="text-danger">*</span></label>
                                    <input type="date" name="transaction_date" class="form-control"
                                           value="{{ old('transaction_date', date('Y-m-d')) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Nomor Referensi <span class="text-danger">*</span></label>
                                    <input type="text" name="reference_no" id="ref-reserve" class="form-control"
                                           value="{{ old('reference_no') }}"
                                           placeholder="Nomor SPK / WO" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Keterangan</label>
                                    <input type="text" name="notes" class="form-control"
                                           value="{{ old('notes') }}" placeholder="Opsional">
                                </div>
                            </div>
                        </div>

                        {{-- Info booking yang dipilih --}}
                        <div id="reserve-info" style="display:none;">
                            <div class="info-box">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="info-label">Batch</div>
                                        <div class="info-value" id="r-batch">-</div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="info-label">Nama Barang</div>
                                        <div class="info-value" id="r-item">-</div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="info-label">Supplier</div>
                                        <div class="info-value" id="r-supplier">-</div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="info-label">Dibooking Oleh</div>
                                        <div class="info-value" id="r-requester">-</div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="info-label">Qty Booking</div>
                                        <div class="info-value text-primary" style="font-size:18px;font-weight:bold;" id="r-qty">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row" id="reserve-qty-row" style="display:none;">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Qty Keluar <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" name="qty" id="qty-reserve" class="form-control"
                                               step="0.001" min="0.001" placeholder="0" required>
                                        <span class="input-group-addon" id="r-uom-label">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- ===== MODE: LANGSUNG DARI STOK ===== --}}
                    <div id="section-direct" style="display:none;">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal <span class="text-danger">*</span></label>
                                    <input type="date" name="transaction_date" class="form-control"
                                           value="{{ old('transaction_date', date('Y-m-d')) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Nomor Referensi <span class="text-danger">*</span></label>
                                    <input type="text" name="reference_no" id="ref-direct" class="form-control"
                                           value="{{ old('reference_no') }}"
                                           placeholder="Contoh: SPK-001, WO-001">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Pilih Stok / Batch <span class="text-danger">*</span></label>
                                    <select name="stock_id" id="stock-select" class="form-control select2-stock" style="width:100%">
                                        <option value="">-- Pilih Batch --</option>
                                        @foreach($stocks as $stock)
                                        @php
                                            $uomSymbol  = uom_lowest_label($stock->uom);
                                            $qtySmall   = rtrim(rtrim(number_format($stock->qty_available, 3, '.', ','), '0'), '.');
                                            $qtyLarge   = '';
                                            $uomLarge   = '';
                                            if (strtolower($uomSymbol) === 'ml') {
                                                $qtyLarge = rtrim(rtrim(number_format($stock->qty_available / 1000, 3, '.', ','), '0'), '.');
                                                $uomLarge = 'L';
                                            } elseif (strtolower($uomSymbol) === 'gr') {
                                                $qtyLarge = rtrim(rtrim(number_format($stock->qty_available / 1000, 3, '.', ','), '0'), '.');
                                                $uomLarge = 'Kg';
                                            }
                                            $displayText = $qtySmall . ' ' . $uomSymbol . ($qtyLarge ? ' / ' . $qtyLarge . ' ' . $uomLarge : '');
                                        @endphp
                                        <option value="{{ $stock->id }}"
                                            data-batch="{{ $stock->batch_number }}"
                                            data-item="{{ optional($stock->item)->ingredient_name }}"
                                            data-supplier="{{ optional($stock->supplier)->supplier_name }}"
                                            data-qty="{{ $stock->qty_available }}"
                                            data-qty-small="{{ $qtySmall }}"
                                            data-qty-large="{{ $qtyLarge }}"
                                            data-uom-small="{{ $uomSymbol }}"
                                            data-uom-large="{{ $uomLarge }}"
                                            data-expiry="{{ $stock->expiry_date ? $stock->expiry_date->format('d/m/Y') : '-' }}"
                                            {{ old('stock_id') == $stock->id ? 'selected' : '' }}>
                                            {{ $stock->batch_number }} — {{ optional($stock->item)->ingredient_name }} ({{ $displayText }})
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Info stok yang dipilih --}}
                        <div id="stock-info" style="display:none;">
                            <div class="info-box">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="info-label">Batch</div>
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
                                        <div class="info-value text-success" style="font-size:18px;font-weight:bold;" id="info-qty">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row" id="direct-qty-row" style="display:none;">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Qty Keluar <span class="text-danger">*</span></label>
                                    <input type="number" name="qty_display" id="qty-input" class="form-control"
                                           step="0.001" min="0.001" placeholder="0">
                                    <input type="hidden" name="qty" id="qty-hidden">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Satuan <span class="text-danger">*</span></label>
                                    <select id="uom-select" class="form-control">
                                        <option value="">Pilih stok terlebih dahulu</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Keterangan</label>
                                    <input type="text" name="notes" class="form-control"
                                           value="{{ old('notes') }}" placeholder="Opsional">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:10px;">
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

    // ── Init Select2 ──────────────────────────────────────────────────────────
    $('.select2-reserve').select2({ placeholder: 'Pilih Booking', allowClear: true, language: { noResults: function() { return 'Tidak ada hasil'; } } });
    $('.select2-stock').select2({ placeholder: 'Pilih Batch', allowClear: true, language: { noResults: function() { return 'Tidak ada hasil'; } } });

    // ── Toggle Mode ───────────────────────────────────────────────────────────
    window.setMode = function(mode) {
        $('#input-mode').val(mode);
        if (mode === 'reserve') {
            $('#section-reserve').show();
            $('#section-direct').hide();
            $('#btn-mode-reserve').addClass('active btn-primary').removeClass('btn-default');
            $('#btn-mode-direct').removeClass('active btn-primary').addClass('btn-default');
            // Hapus required dari field direct
            $('#stock-select').removeAttr('required');
            $('#qty-input').removeAttr('required');
        } else {
            $('#section-reserve').hide();
            $('#section-direct').show();
            $('#btn-mode-reserve').removeClass('active btn-primary').addClass('btn-default');
            $('#btn-mode-direct').addClass('active btn-primary').removeClass('btn-default');
            // Hapus required dari field reserve
            $('#reserve-select').removeAttr('required');
            $('#qty-reserve').removeAttr('required');
        }
    };

    // Set mode awal
    setMode('{{ old("mode", "reserve") }}');

    // ── Mode Reserve: pilih booking ───────────────────────────────────────────
    $('#reserve-select').on('change', function() {
        var opt = $(this).find('option:selected');
        if (!opt.val()) {
            $('#reserve-info').hide();
            $('#reserve-qty-row').hide();
            return;
        }
        $('#r-batch').text(opt.data('batch'));
        $('#r-item').text(opt.data('item'));
        $('#r-supplier').text(opt.data('supplier'));
        $('#r-requester').text(opt.data('requester'));
        var qty     = parseFloat(opt.data('qty')) || 0;
        var uom     = opt.data('uom');
        var qtyDisp = opt.data('qty-display');
        $('#r-qty').text(qtyDisp + ' ' + uom);
        $('#r-uom-label').text(uom);
        $('#qty-reserve').val(qtyDisp);
        // Auto-fill referensi dari booking
        if (!$('#ref-reserve').val()) {
            $('#ref-reserve').val(opt.data('reference'));
        }
        $('#reserve-info').slideDown();
        $('#reserve-qty-row').slideDown();
    });

    // ── Mode Direct: pilih stok ───────────────────────────────────────────────
    var maxQty = 0, uomSmallest = '', uomLargest = '', qtySmallest = 0, qtyLargest = 0;

    $('#stock-select').on('change', function() {
        var opt = $(this).find('option:selected');
        if (!opt.val()) {
            $('#stock-info').slideUp();
            $('#direct-qty-row').slideUp();
            $('#uom-select').empty().append('<option value="">Pilih stok terlebih dahulu</option>');
            return;
        }
        $('#info-batch').text(opt.data('batch'));
        $('#info-item').text(opt.data('item'));
        $('#info-supplier').text(opt.data('supplier'));
        $('#info-expiry').text(opt.data('expiry'));

        uomSmallest = opt.data('uom-small');
        uomLargest  = opt.data('uom-large');
        qtySmallest = parseFloat(String(opt.data('qty-small')).replace(/,/g, '')) || 0;
        qtyLargest  = parseFloat(String(opt.data('qty-large')).replace(/,/g, '')) || 0;
        maxQty      = parseFloat(opt.data('qty')) || 0;

        var displayText = qtySmallest + ' ' + uomSmallest + (uomLargest ? ' / ' + qtyLargest + ' ' + uomLargest : '');
        $('#info-qty').text(displayText);

        var uomSel = $('#uom-select').empty();
        if (uomLargest) {
            uomSel.append('<option value="large">' + uomLargest + '</option>');
            uomSel.append('<option value="small">' + uomSmallest + '</option>');
            uomSel.val('large');
        } else {
            uomSel.append('<option value="small">' + uomSmallest + '</option>');
            uomSel.val('small');
        }
        uomSel.trigger('change');

        $('#stock-info').slideDown();
        $('#direct-qty-row').slideDown();
    });

    $('#uom-select').on('change', function() {
        var sel = $(this).val();
        if (sel === 'large') {
            $('#qty-input').attr('max', qtyLargest).data('max-display', qtyLargest).data('conversion', 1000);
        } else {
            $('#qty-input').attr('max', qtySmallest).data('max-display', qtySmallest).data('conversion', 1);
        }
        $('#qty-input').val('');
        $('#qty-hidden').val('');
    });

    $('#qty-input').on('input', function() {
        var val  = parseFloat($(this).val()) || 0;
        var conv = parseFloat($(this).data('conversion')) || 1;
        $('#qty-hidden').val(val * conv);
        var maxDisp = $(this).data('max-display');
        if (maxDisp && val > maxDisp) {
            $(this).val(maxDisp);
            $('#qty-hidden').val(maxQty);
        }
    });

    // ── Submit validation ─────────────────────────────────────────────────────
    $('#form-pengeluaran').on('submit', function(e) {
        var mode = $('#input-mode').val();
        if (mode === 'reserve') {
            if (!$('#reserve-select').val()) {
                e.preventDefault();
                alert('Pilih booking PPIC terlebih dahulu.');
                return false;
            }
            if (!$('#qty-reserve').val() || parseFloat($('#qty-reserve').val()) <= 0) {
                e.preventDefault();
                alert('Qty harus lebih dari 0.');
                return false;
            }
        } else {
            if (!$('#stock-select').val()) {
                e.preventDefault();
                alert('Pilih stok terlebih dahulu.');
                return false;
            }
            if (!$('#qty-hidden').val() || parseFloat($('#qty-hidden').val()) <= 0) {
                e.preventDefault();
                alert('Qty harus lebih dari 0.');
                return false;
            }
        }
    });

    // Trigger jika ada old value
    @if(old('reserve_id'))
        $('#reserve-select').val('{{ old("reserve_id") }}').trigger('change');
    @endif
    @if(old('stock_id'))
        $('#stock-select').val('{{ old("stock_id") }}').trigger('change');
    @endif
});
</script>
@endpush
