@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                {{-- Info PO --}}
                <div class="alert alert-{{ $po->status === 'Return' ? 'warning' : 'info' }}" style="margin-bottom:16px;display:flex;align-items:center;justify-content:space-between">
                    <div>
                        <strong>Pesanan Pembelian:</strong> {{ $po->po_number }} &nbsp;|&nbsp;
                        <strong>Supplier:</strong> {{ $po->supplier?->full_name ?? '-' }} &nbsp;|&nbsp;
                        <strong>Tanggal PO:</strong> {{ $po->po_date->format('d/m/Y') }}
                        @if($po->status === 'Return')
                        &nbsp;|&nbsp; <span class="label label-warning"><i class="fa fa-undo"></i> Penerimaan Barang Pengganti dari Retur</span>
                        @endif
                    </div>
                    <button type="button" class="btn btn-sm btn-default" data-toggle="modal" data-target="#modalDetailPO">
                        <i class="fa fa-info-circle"></i> Detail Pesanan
                    </button>
                </div>

                <form action="{{ route('warehouse.penerimaan-po.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="procurement_order_id" value="{{ $po->id }}">

                    {{-- Info Umum Penerimaan --}}
                    <div class="row" style="margin-bottom:20px">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        @php
                                            $label = $wh->wh_name;
                                            if (stripos($wh->wh_name, 'Bahan Baku') !== false) {
                                                $label .= ' (Bahan Baku)';
                                            } elseif (stripos($wh->wh_name, 'Kemasan') !== false) {
                                                $label .= ' (Bahan Pengemas)';
                                            }
                                        @endphp
                                        <option value="{{ $wh->id }}" 
                                            {{ old('warehouse_id', $defaultWarehouseId ?? $po->warehouse_id) == $wh->id ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Default: Sesuai jenis item</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Terima <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control" 
                                    value="{{ old('date_in', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Referensi PO</label>
                                <input type="text" class="form-control" value="{{ $po->po_number }}" readonly style="background:#f5f5f5">
                            </div>
                        </div>
                    </div>

                    <hr>

                    <h4 style="margin-bottom:16px"><i class="fa fa-list"></i> Item Barang yang Diterima</h4>

                    @foreach($po->items as $idx => $item)
                    @php 
                        $isIngredient = $item->item_type === 'INGREDIENT';
                        $isPackaging = $item->item_type === 'PACKAGING';
                    @endphp
                    
                    @if(($isIngredient || $isPackaging) && $item->qty_sisa > 0)
                    <div class="panel panel-default" style="margin-bottom:16px">
                        <div class="panel-heading" style="background:#f5f5f5; padding:10px 15px">
                            <strong style="font-size:14px">#{{ $loop->iteration }}.
                                @if($isPackaging && $item->packagingType)
                                    {{ \App\Models\PackagingType::formatDisplayName($item->packagingType) }}
                                @else
                                    {{ $item->item_name }}
                                @endif
                            </strong>
                            <span class="pull-right text-muted" style="font-size:12px">
                                Sisa: <strong class="text-primary sisa-value">{{ rtrim(rtrim(number_format($item->qty_sisa, 3, '.', ''), '0'), '.') }} {{ $item->uom?->symbol }}</strong>
                            </span>
                        </div>
                        <div class="panel-body" style="padding:15px">
                            <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->id }}">
                            <input type="hidden" name="items[{{ $idx }}][item_type]" value="{{ $item->item_type }}">
                            <input type="hidden" name="items[{{ $idx }}][item_id]" value="{{ $item->item_id }}">
                            <input type="hidden" name="items[{{ $idx }}][item_name]" value="{{ $isPackaging && $item->packagingType ? \App\Models\PackagingType::formatDisplayName($item->packagingType) : $item->item_name }}">
                            <input type="hidden" name="items[{{ $idx }}][uom_id]" value="{{ $item->uom_id }}">
                            <input type="hidden" name="items[{{ $idx }}][uom_symbol]" value="{{ $item->uom?->symbol }}">

                            <div class="row">
                                {{-- KOLOM KIRI --}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kategori Item <span class="text-danger">*</span></label>
                                        <select name="items[{{ $idx }}][item_category]" class="form-control" required>
                                            <option value="">-- Pilih Kategori --</option>
                                            @if($isIngredient)
                                                @foreach($ingredientCategories as $cat)
                                                    @php $selectedCategory = old("items.{$idx}.item_category") ?: ($item->ingredientTechnical?->ingredientMaster?->dosage_form ?? ''); @endphp
                                                    <option value="{{ $cat }}" {{ $selectedCategory == $cat ? 'selected' : '' }}>
                                                        {{ $cat }}
                                                    </option>
                                                @endforeach
                                            @elseif($isPackaging)
                                                @foreach($packagingCategories as $cat)
                                                    <option value="{{ $cat }}" {{ old("items.{$idx}.item_category") == $cat ? 'selected' : '' }}>
                                                        {{ $cat }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>

                                    <div class="row">
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label>Jumlah Kemasan <span class="text-danger">*</span></label>
                                                <input type="number" name="items[{{ $idx }}][jumlah_kemasan]"
                                                    class="form-control jumlah-kemasan"
                                                    data-idx="{{ $idx }}"
                                                    value="{{ old("items.{$idx}.jumlah_kemasan", 1) }}"
                                                    min="1" required
                                                    placeholder="4">
                                                <small class="text-muted">Isi berapa drum/karung yang diterima</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="kemasan-list-{{ $idx }}" class="kemasan-list" data-idx="{{ $idx }}">
                                        {{-- JS akan generate input per kemasan di sini --}}
                                    </div>

                                    @if(!$isPackaging)
                                    <div class="form-group">
                                        <label>Upload COA</label>
                                        <input type="file" name="items[{{ $idx }}][coa_file]"
                                            class="form-control"
                                            accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF/Image max 10MB (opsional)</small>
                                    </div>
                                    @endif

                                </div>

                                {{-- KOLOM KANAN --}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanggal Kedaluwarsa</label>
                                        <input type="date" name="items[{{ $idx }}][expired_date]"
                                            class="form-control"
                                            value="{{ old("items.{$idx}.expired_date") }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Total Qty Terima</label>
                                        <div class="input-group">
                                            <input type="text" name="items[{{ $idx }}][qty_total]"
                                                class="form-control qty-total"
                                                id="qty-total-{{ $idx }}"
                                                readonly
                                                placeholder="0"
                                                style="background:#f5f5f5; font-weight:bold; font-size:15px">
                                            <span class="input-group-addon" id="qty-total-uom-{{ $idx }}">{{ $item->uom?->symbol }}</span>
                                        </div>
                                        <small class="text-muted">
                                            Sisa: <strong class="text-primary">{{ rtrim(rtrim(number_format($item->qty_sisa, 3, '.', ''), '0'), '.') }} {{ $item->uom?->symbol }}</strong>
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <textarea name="items[{{ $idx }}][notes]"
                                            class="form-control"
                                            rows="3"
                                            placeholder="Catatan tambahan (opsional)">{{ old("items.{$idx}.notes") }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->id }}">
                    <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $item->item_name }}">
                    <input type="hidden" name="items[{{ $idx }}][unit_id]" value="{{ $item->uom_id }}">
                    <input type="hidden" name="items[{{ $idx }}][qty]" value="0">
                    <input type="hidden" name="items[{{ $idx }}][netto]" value="">
                    @endif
                    @endforeach

                    <div style="margin-top:16px">
                        <a href="{{ route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        {{-- <button type="submit" class="btn btn-primary" id="btnSubmit"> --}}
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Penerimaan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

{{-- Modal Detail PO --}}
<div class="modal fade" id="modalDetailPO" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-file-text-o"></i> Detail Pesanan {{ $po->po_number }}</h4>
            </div>
            <div class="modal-body">
                <table class="table table-condensed table-bordered" style="margin:0">
                    <tr>
                        <th width="35%">No. PO</th>
                        <td><strong class="text-primary">{{ $po->po_number }}</strong></td>
                    </tr>
                    <tr>
                        <th>Supplier</th>
                        <td>{{ $po->supplier?->full_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal PO</th>
                        <td>{{ $po->po_date->format('d F Y') }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            @php $sm = \App\Models\ProcurementOrder::$statusMap[$po->status] ?? ['label' => $po->status, 'color' => 'default']; @endphp
                            <span class="badge badge-{{ $sm['color'] }}">{{ $sm['label'] }}</span>
                        </td>
                    </tr>
                    <tr>
                        <th>Tanggal Kirim</th>
                        <td>{{ $po->sent_date ? \Carbon\Carbon::parse($po->sent_date)->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Terima</th>
                        <td>{{ $po->received_date ? \Carbon\Carbon::parse($po->received_date)->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th>No. Surat Jalan</th>
                        <td>{{ $po->delivery_note ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Nama Pengirim</th>
                        <td>{{ $po->sender_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Lampiran Surat Jalan</th>
                        <td>
                            @if($po->delivery_attachment)
                                <a href="{{ asset('storage/' . $po->delivery_attachment) }}" target="_blank" class="btn btn-xs btn-info">
                                    <i class="fa fa-file"></i> Lihat File
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                    @if($po->delivery_notes)
                    <tr>
                        <th>Catatan Pengiriman</th>
                        <td>{{ $po->delivery_notes }}</td>
                    </tr>
                    @endif
                    @if($po->note)
                    <tr>
                        <th>Catatan PO</th>
                        <td>{{ $po->note }}</td>
                    </tr>
                    @endif
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    function getItemType(idx) {
        return $('input[name="items[' + idx + '][item_type]"]').val();
    }

    function getPrefix(itemType) {
        return itemType === 'PACKAGING' ? 'BK' : 'BB';
    }

    function fetchBatchCodes(idx, jumlah, callback) {
        var itemType = getItemType(idx);
        var prefix = getPrefix(itemType);
        var dateIn = $('input[name="date_in"]').val();

        $.ajax({
            url: '{{ route("warehouse.penerimaan-po.generate-batch-codes") }}',
            data: { prefix: prefix, jumlah: jumlah, date_in: dateIn },
            success: function(res) {
                callback(res.codes || []);
            },
            error: function() {
                callback([]);
            }
        });
    }

    // Generate input per kemasan
    function renderKemasan(idx, jumlah) {
        const $list = $('#kemasan-list-' + idx);
        const uomSymbol = $('#qty-total-uom-' + idx).text();

        $list.html('<div class="text-muted" style="padding:10px"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>');

        fetchBatchCodes(idx, jumlah, function(codes) {
            const sisa = getSisa(idx);

            var html = '<div class="row" style="margin-bottom:6px;font-weight:800;color:#d35400;padding:8px 15px;border-bottom:3px solid #f39c12;border-left:4px solid #e67e22;background:#fff8f0;border-radius:4px">' +
                '<div class="col-sm-12"><i class="fa fa-cubes" style="margin-right:6px"></i><strong>Daftar Kemasan</strong></div></div>';

            for (var i = 1; i <= jumlah; i++) {
                var lastItem = (i === jumlah);
                var borderLeft = lastItem ? '4px solid #27ae60;background:#f0faf4' : '1px solid #ddd';
                var extraLabel = lastItem ? ' <small class="text-muted">(otomatis)</small>' : '';
                var batchCode = (codes && codes[i - 1]) || '';

                html += '<div class="row" style="margin-bottom:4px;align-items:center;padding:4px 15px;border-left:' + borderLeft + '">' +
                    '<div class="col-xs-4" style="padding-right:4px">' +
                    '<input type="text" name="items[' + idx + '][kemasan][' + (i - 1) + '][batch_number]" ' +
                    'class="form-control input-sm" value="' + batchCode + '" ' +
                    'placeholder="Batch" style="font-family:monospace;font-weight:bold;font-size:12px">' +
                    '</div>' +
                    '<div class="col-xs-3" style="padding:0 4px;line-height:28px;white-space:nowrap"><strong>Kemasan ' + i + '</strong>' + extraLabel + '</div>' +
                    '<div class="col-xs-5" style="padding-left:4px"><div class="input-group input-group-sm">' +
                    '<input type="number" name="items[' + idx + '][kemasan][' + (i - 1) + '][qty]" ' +
                    'class="form-control qty-kemasan" data-idx="' + idx + '" ' +
                    'data-kemasan="' + i + '" data-jumlah="' + jumlah + '" data-last="' + (lastItem ? '1' : '0') + '" ' +
                    'min="0.001" step="0.001" required placeholder="0" style="font-weight:bold">' +
                    '<span class="input-group-addon">' + uomSymbol + '</span></div></div></div>';
            }

            $list.html(html);

            // Auto-distribute equally
            if (jumlah > 0 && sisa > 0) {
                var defaultQty = parseFloat((sisa / jumlah).toFixed(3));
                var sum = 0;
                $('.qty-kemasan[data-idx="' + idx + '"]').not('[data-last="1"]').each(function() {
                    $(this).val(defaultQty);
                    sum += defaultQty;
                });
                var lastQty = parseFloat((sisa - sum).toFixed(3));
                if (lastQty < 0.001) lastQty = 0.001;
                $('.qty-kemasan[data-idx="' + idx + '"][data-last="1"]').val(lastQty);
                calculateTotal(idx);
            }
        });
    }

    function getSisa(idx) {
        var sisaText = $('.panel[data-idx="' + idx + '"]').find('.sisa-value').text().trim();
        var parts = sisaText.split(' ');
        return parseFloat(parts[0]) || 0;
    }

    function calculateTotal(idx) {
        var total = 0;
        $('.qty-kemasan[data-idx="' + idx + '"]').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        var formatted = total > 0 ? parseFloat(total.toFixed(3)).toString() : '';
        $('#qty-total-' + idx).val(formatted);
    }

    function recalcLast(idx) {
        var sisa = getSisa(idx);
        var sum = 0;
        $('.qty-kemasan[data-idx="' + idx + '"]').not('[data-last="1"]').each(function() {
            sum += parseFloat($(this).val()) || 0;
        });
        var lastQty = parseFloat((sisa - sum).toFixed(3));
        if (lastQty < 0) lastQty = 0;
        if (lastQty > 0 && lastQty < 0.001) lastQty = 0.001;
        var $last = $('.qty-kemasan[data-idx="' + idx + '"][data-last="1"]');
        if ($last.length) {
            $last.val(lastQty > 0 ? lastQty : '');
            $last.css('color', lastQty <= 0 ? '#e74c3c' : '');
        }
        calculateTotal(idx);
    }

    $('.jumlah-kemasan').on('input change', function() {
        const idx = $(this).data('idx');
        const jumlah = parseInt($(this).val()) || 0;
        renderKemasan(idx, Math.max(1, jumlah));
    });

    $(document).on('input', '.qty-kemasan', function() {
        const $input = $(this);
        const idx = $input.data('idx');
        const isLast = $input.data('last') == '1';
        if (isLast) {
            calculateTotal(idx);
        } else {
            recalcLast(idx);
        }
    });

    $(document).on('change', '.qty-kemasan', function() {
        const idx = $(this).data('idx');
        calculateTotal(idx);
    });

    $('.jumlah-kemasan').each(function() {
        const idx = $(this).data('idx');
        const jumlah = parseInt($(this).val()) || 1;
        const $panel = $(this).closest('.panel');
        if ($panel.length) $panel.attr('data-idx', idx);
        renderKemasan(idx, Math.max(1, jumlah));
    });

    // Form Submit dengan konfirmasi jika ada field kosong
    $('form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $btnSubmit = $('#btnSubmit');
        
        // Cek field yang kosong
        let missingFields = [];
        
        // Cek setiap item yang aktif (hanya yang ditampilkan di panel)
        $('.panel-default').each(function() {
            const $panel = $(this);
            const itemName = $panel.find('.panel-heading strong').text().replace(/^#\d+\.\s*/, '');
            
            // Ambil index dari input procurement_order_item_id
            const itemIdInput = $panel.find('input[name*="[procurement_order_item_id]"]');
            if (itemIdInput.length === 0) return; // Skip jika bukan panel item
            
            const itemIndex = itemIdInput.attr('name').match(/\[(\d+)\]/)[1];
            const itemType = $('input[name="items[' + itemIndex + '][item_type]"]').val();
            
            // Cek kategori item
            const category = $panel.find('select[name="items[' + itemIndex + '][item_category]"]').val();
            if (!category) {
                missingFields.push('Kategori Item untuk "' + itemName + '"');
            }
            
            if (itemType !== 'PACKAGING') {
                // Cek tanggal kedaluwarsa (hanya untuk INGREDIENT)
                const expiredDate = $panel.find('input[name="items[' + itemIndex + '][expired_date]"]').val();
                if (!expiredDate) {
                    missingFields.push('Tanggal Kedaluwarsa untuk "' + itemName + '"');
                }
                
                // Cek COA file (hanya untuk INGREDIENT)
                const coaFile = $panel.find('input[name="items[' + itemIndex + '][coa_file]"]')[0];
                if (!coaFile || !coaFile.files || coaFile.files.length === 0) {
                    missingFields.push('Upload COA untuk "' + itemName + '"');
                }
            }
        });
        
        // Jika ada field yang kosong, tampilkan konfirmasi
        if (missingFields.length > 0) {
            let warningHtml = '<div style="text-align:left"><p><strong>Field berikut masih kosong:</strong></p><ul style="margin:10px 0; padding-left:20px">';
            missingFields.forEach(function(field) {
                warningHtml += '<li>' + field + '</li>';
            });
            warningHtml += '</ul><p style="margin-top:15px">Apakah Anda yakin ingin melanjutkan tanpa mengisi field tersebut?</p></div>';
            
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan!',
                html: warningHtml,
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Simpan Saja',
                cancelButtonText: 'Perbaiki Dulu',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    submitForm($form, $btnSubmit);
                }
            });
        } else {
            submitForm($form, $btnSubmit);
        }
    });
    
    // Submit form biasa (non-AJAX) untuk debug
    function submitForm($form, $btnSubmit) {
        $btnSubmit.prop('disabled', true);
        $btnSubmit.html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        // Submit form langsung (bukan AJAX) agar error Laravel tampil di halaman
        $form[0].submit();
    }
});
</script>
@endpush
