@extends('layouts.admin.app')
@section('title', $page)
@include('pages.admin.ppic.material_check.partials._styles')
@push('styles')
    <style>
        .editable-view:hover {
            background: #fff8e1;
            border-color: #e67e22 !important;
            transition: all .2s;
        }

        .breakdown-toggle:hover {
            opacity: .7;
        }

        .breakdown-arrow {
            display: inline-block;
            transition: transform .2s;
        }

        .breakdown-arrow.open {
            transform: rotate(90deg);
        }

        .has-breakdown-row td {
            border-bottom: 1px solid #e8daf5 !important;
        }

        .ingredient-link {
            color: #333;
            text-decoration: none;
            border-bottom: 1px dashed #337ab7;
            transition: all .2s;
        }
        .ingredient-link:hover {
            color: #23527c;
            background-color: #e8f4fd;
            border-bottom-color: #23527c;
        }

        .breakdown-sub-row td {
            border-bottom: 1px solid #f0e6f9 !important;
        }
    </style>
@endpush
@section('content')

    <div class="row">
        <div class="col-md-12">

            @if (session('success'))
                <script>
                    Swal.fire('Berhasil', '{{ session('success') }}', 'success');
                </script>
            @endif
            @if (session('error'))
                <script>
                    Swal.fire('Error', '{{ session('error') }}', 'error');
                </script>
            @endif

            @php
                if (!function_exists('fmtNum')) {
                    function fmtNum($val)
                    {
                        $val = (float) $val;
                        if ($val == floor($val)) {
                            return number_format($val, 0, ',', '.');
                        }
                        return rtrim(number_format($val, 3, ',', '.'), '0');
                    }
                }
            @endphp

            @php
                $mcBrandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : null;
                $mcProdN = $poItem->product ? $poItem->product->name : '-';
                $mcProduk = $mcBrandN ? $mcBrandN . ' ' . $mcProdN : $mcProdN;
                $mcNettoVal = (float) ($data->netto_produk ?? 0);
                $mcNetto =
                    $mcNettoVal == floor($mcNettoVal)
                        ? number_format($mcNettoVal, 0, ',', '.')
                        : rtrim(number_format($mcNettoVal, 3, ',', '.'), '0');
                $mcQtyVal = (float) $data->qty_produksi;
                $mcQty =
                    $mcQtyVal == floor($mcQtyVal)
                        ? number_format($mcQtyVal, 0, ',', '.')
                        : rtrim(number_format($mcQtyVal, 3, ',', '.'), '0');
                $mcFormula = $formula ? $formula->formula_no : '-';
                $mcPo = $po ? $po->po_number : '-';
                $mcPrintUrl =
                    route('ppic.material-check.calculator-print') .
                    '?po_item_id=' .
                    $data->po_item_id .
                    '&qty_produksi=' .
                    $data->qty_produksi .
                    '&overhead_type=' .
                    urlencode($data->overhead_type ?? 'None') .
                    '&overhead_value=' .
                    (float) ($data->overhead_value ?? 0);
            @endphp

            @include('pages.admin.ppic.material_check.partials._header_info')

            @include('pages.admin.ppic.material_check.partials._ringkasan')

            {{-- Kalkulator Kebutuhan Bahan Baku Realtime --}}
            <div class="row">
                <div class="col-md-12">
                    @if ($formula && $formula->details->isNotEmpty())
                        <div class="panel panel-default">
                            <div class="panel-heading"
                                style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                                <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Bahan Baku</h3>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-pr"><i
                                            class="fa fa-shopping-cart"></i> Ajukan Pembelian <span class="badge"
                                            id="bulk-pr-count" style="background:#fff;color:#f39c12;">0</span></button>
                                    <button type="button" class="btn btn-success btn-sm" id="btn-bulk-booking"><i
                                            class="fa fa-bookmark"></i> Ajukan Booking <span class="badge"
                                            id="bulk-booking-count" style="background:#fff;color:#00a65a;">0</span></button>
                                    <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-pr"><i
                                            class="fa fa-times"></i> Batalkan Pengajuan <span class="badge"
                                            id="bulk-cancel-pr-count"
                                            style="background:#fff;color:#dd4b39;">0</span></button>
                                    <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-booking"><i
                                            class="fa fa-unlock"></i> Batalkan Booking <span class="badge"
                                            id="bulk-cancel-booking-count"
                                            style="background:#fff;color:#dd4b39;">0</span></button>
                                    <button type="button" class="btn btn-info btn-sm" id="btn-bulk-konfirmasi"><i
                                            class="fa fa-comments"></i> Konfirmasi Gudang <span class="badge"
                                            id="bulk-konfirmasi-count"
                                            style="background:#fff;color:#31708f;">0</span></button>
                                </div>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="tbl-detail-mc" style="margin-bottom:0;">
                                        <thead>
                                            <tr style="background:#f5f5f5;">
                                                <th style="width:5%;">#</th>
                                                <th><i class="fa fa-flask"></i> Nama Bahan Baku</th>
                                                <th style="width:9%;"><i class="fa fa-percent"></i> (%)</th>
                                                <th style="width:13%;"><i class="fa fa-calculator"></i> Kebutuhan</th>
                                                <th style="width:17%;"><i class="fa fa-cubes"></i> Sisa Stok
                                                    {{ $data->uom ? $data->uom->symbol : 'gr' }}</th>
                                                <th style="width:9%;"><i class="fa fa-info-circle"></i> Status</th>
                                                <th style="width:11%;"><i class="fa fa-exclamation-triangle"></i>
                                                    Kekurangan</th>
                                                <th class="col-aksi" style="width:13%;"><i class="fa fa-gears"></i> Aksi
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody id="preview-tbody">
                                            @foreach ($formula->details as $detail)
                                                @php
                                                    $masterId = $detail->ingredient_master_id;
                                                    $hasBreakdown = isset($breakdownMap[$masterId]);
                                                @endphp
                                                <tr data-detail-id="{{ $detail->id }}"
                                                    data-ingredient-id="{{ $detail->ingredient_master_id }}"
                                                    data-percentage="{{ (float) $detail->percentage }}"
                                                    data-supplier-id="{{ $detail->supplier_id ?? '' }}" data-uom="gr"
                                                    @if ($hasBreakdown) data-has-breakdown="1" @endif
                                                    class="@if ($hasBreakdown) has-breakdown-row @endif">
                                                    <td>
                                                        {{ $loop->iteration }}
                                                        @if ($hasBreakdown)
                                                            <span class="breakdown-toggle"
                                                                data-master-id="{{ $masterId }}"
                                                                style="cursor:pointer;color:#6f42c1;margin-left:4px;"
                                                                title="Lihat komponen breakdown">
                                                                <i class="fa fa-chevron-right breakdown-arrow open"
                                                                    style="transition:transform .2s;"></i>
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="col-nama">
                                                        @php
                                                            $calcIngId = '';
                                                            $calcQty = 0;
                                                            if ($hasBreakdown && isset($breakdownMap[$masterId])) {
                                                                $calcIngId = $breakdownMap[$masterId][0]['technical_id'] ?? '';
                                                                $calcQty = \App\Helpers\QuantityFormatter::roundToTwoDecimals($data->total_produksi * $detail->percentage / 100);
                                                            }
                                                            $calcUrl = ($hasBreakdown && $calcIngId)
                                                                ? route('ppic.produksi.calculate-ingredient-antara') . '?ig=' . $calcIngId . '&qty=' . $calcQty . '&product=' . urlencode($mcProduk ?? '') . '&po=' . urlencode($mcPo ?? '')
                                                                : '#';
                                                        @endphp
                                                        @if ($hasBreakdown)
                                                            <a href="{{ $calcUrl }}" target="_blank" class="ingredient-link" title="Buka Kalkulator Ingredient">
                                                                <strong>{{ $detail->ingredientMaster ? $detail->ingredientMaster->name : '-' }}</strong>
                                                            </a>
                                                        @else
                                                            <strong>{{ $detail->ingredientMaster ? $detail->ingredientMaster->name : '-' }}</strong>
                                                        @endif
                                                        @if ($detail->supplier)
                                                            <br><small class="text-muted"><i class="fa fa-building"></i>
                                                                {{ $detail->supplier->full_name }}</small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ rtrim(rtrim(number_format((float) $detail->percentage, 3, ',', '.'), '0'), ',') }}%
                                                    </td>
                                                    <td class="col-kebutuhan">-</td>
                                                    <td class="col-stok">-</td>
                                                    <td class="col-status">-</td>
                                                    <td class="col-kekurangan">-</td>
                                                    <td class="col-aksi">-</td>
                                                </tr>
                                                @if ($hasBreakdown)
                                                    @foreach ($breakdownMap[$masterId] as $techBreakdown)
                                                        @foreach ($techBreakdown['breakdowns'] as $bd)
                                                            <tr class="breakdown-sub-row"
                                                                data-master-id="{{ $masterId }}"
                                                                style="background:#f9f5ff;">
                                                                <td></td>
                                                                <td class="col-nama" style="padding-left:40px;">
                                                                    <span
                                                                        style="color:#6f42c1;margin-right:4px;font-weight:bold;">↳</span>
                                                                    <strong
                                                                        style="color:#6f42c1;">{{ strtoupper($bd['child_name']) }}</strong>
                                                                    <br><small class="text-muted"><i
                                                                            class="fa fa-building"></i>
                                                                        {{ $bd['child_supplier'] }}</small>
                                                                </td>
                                                                <td>
                                                                    <strong>{{ rtrim(rtrim(number_format($bd['percentage'], 3, ',', '.'), '0'), ',') }}%</strong>
                                                                </td>
                                                                <td class="col-kebutuhan">{{ fmt_qty($bd['kebutuhan']) }}
                                                                    gr</td>
                                                                <td class="col-stok">
                                                                    @if ($bd['stok_tersedia'] > 0)
                                                                        <span
                                                                            class="text-success">{{ fmt_qty($bd['stok_tersedia']) }}
                                                                            gr</span>
                                                                    @else
                                                                        <span class="text-muted">0 gr</span>
                                                                    @endif
                                                                </td>
                                                                <td class="col-status">
                                                                    @if ($bd['status'] === 'CUKUP')
                                                                        <span class="label label-success">CUKUP</span>
                                                                    @else
                                                                        <span class="label label-danger">KURANG</span>
                                                                    @endif
                                                                </td>
                                                                <td class="col-kekurangan">
                                                                    @if ($bd['kekurangan'] > 0)
                                                                        <span
                                                                            class="text-danger">{{ fmt_qty($bd['kekurangan']) }}
                                                                            gr</span>
                                                                    @else
                                                                        -
                                                                    @endif
                                                                </td>
                                                                <td class="col-aksi">
                                                                    @if ($bd['status'] === 'KURANG' && $bd['kekurangan'] > 0)
                                                                        <div
                                                                            style="display:flex;gap:3px;align-items:center;">
                                                                            @if ($bd['pr_submitted'])
                                                                                <button type="button"
                                                                                    class="btn btn-info btn-xs btn-pr-progress"
                                                                                    data-pr-item-id="{{ $bd['pr_item_id'] }}"
                                                                                    data-nama="{{ strtoupper($bd['child_name']) }}"
                                                                                    title="Lihat Progress"><i
                                                                                        class="fa fa-history"></i>
                                                                                    Progress</button>
                                                                                @if (!$bd['po_sent'])
                                                                                    <button type="button"
                                                                                        class="btn btn-danger btn-xs btn-batalkan"
                                                                                        data-detail-id="{{ -$bd['child_id'] }}"><i
                                                                                            class="fa fa-times"></i>
                                                                                        Batalkan</button>
                                                                                @endif
                                                                                <button type="button"
                                                                                    class="btn btn-info btn-xs btn-konfirmasi-gudang"
                                                                                    data-detail-id="{{ -$bd['child_id'] }}"
                                                                                    data-nama="{{ strtoupper($bd['child_name']) }}"
                                                                                    data-qty="{{ $bd['kekurangan'] }}"
                                                                                    data-qty-kebutuhan="{{ $bd['kebutuhan'] }}"
                                                                                    data-stok-tersedia="{{ $bd['stok_tersedia'] ?? 0 }}"
                                                                                    data-supplier="{{ $bd['child_supplier'] }}"
                                                                                    title="Konfirmasi ke Gudang"><i
                                                                                        class="fa fa-comments"></i>
                                                                                    Konfirmasi Gudang</button>
                                                                            @else
                                                                                <button type="button"
                                                                                    class="btn btn-info btn-xs btn-konfirmasi-gudang"
                                                                                    data-detail-id="{{ -$bd['child_id'] }}"
                                                                                    data-nama="{{ strtoupper($bd['child_name']) }}"
                                                                                    data-qty="{{ $bd['kekurangan'] }}"
                                                                                    data-qty-kebutuhan="{{ $bd['kebutuhan'] }}"
                                                                                    data-stok-tersedia="{{ $bd['stok_tersedia'] ?? 0 }}"
                                                                                    data-supplier="{{ $bd['child_supplier'] }}"
                                                                                    title="Konfirmasi ke Gudang"><i
                                                                                        class="fa fa-comments"></i>
                                                                                    Konfirmasi Gudang</button>
                                                                                <button type="button"
                                                                                    class="btn btn-warning btn-xs btn-ajukan"
                                                                                    data-detail-id="{{ -$bd['child_id'] }}"
                                                                                    data-supplier-id=""
                                                                                    data-qty="{{ $bd['kekurangan'] }}"
                                                                                    data-nama="{{ strtoupper($bd['child_name']) }}"><i
                                                                                        class="fa fa-shopping-cart"></i>
                                                                                    Ajukan Pembelian</button>
                                                                            @endif
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-danger">
                            <i class="fa fa-exclamation-triangle"></i>
                            Formulasi tidak ditemukan atau belum release.
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
    </div>

    {{-- Modal Ajukan --}}
    @include('components.ppic-mc-ajukan', ['poItem' => $poItem])

    {{-- ===== MODAL BOOKING ===== --}}
    @include('components.ppic-mc-booking', ['poItem' => $poItem])

    {{-- ===== MODAL PR PROGRESS ===== --}}
    @include('components.ppic-mc-pr-progress')

    {{-- ===== MODAL BULK AJUKAN PEMBELIAN ===== --}}
    @include('components.ppic-mc-bulk-pr', ['poItem' => $poItem])

    {{-- ===== MODAL BULK BOOKING ===== --}}
    @include('components.ppic-mc-bulk-booking', ['poItem' => $poItem])

    {{-- ===== MODAL BULK CANCEL ===== --}}
    @include('components.ppic-mc-bulk-cancel')

    {{-- ===== MODAL BULK KONFIRMASI GUDANG ===== --}}
    @include('components.ppic-mc-bulk-konfirmasi', ['poItem' => $poItem, 'po' => $po ?? null])

    {{-- Modal Riwayat Perubahan Bahan --}}
    @include('components.ppic-mc-riwayat')

    {{-- ===== MODAL KONFIRMASI GUDANG ===== --}}
    @include('components.ppic-mc-konfirmasi-gudang', ['poItem' => $poItem, 'po' => $po ?? null])
    @php
        $_brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-';
        $_prodN = $poItem->product ? $poItem->product->name : '-';
        $_poN = $po ? $po->po_number : '-';
        $_prodDisplayModal = $_brandN . ' ' . $_prodN;
    @endphp

    @include('pages.admin.ppic.material_check.partials._capture_modal')

    {{-- ===== MODAL SYNC STOK ===== --}}
    <div class="modal fade" id="modal-sync-stok" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-lg" role="document" style="width:1100px;max-width:96%;">
            <div class="modal-content">
                <div class="modal-header" style="background:#fff;border-bottom:2px solid #17a2b8;padding:12px 20px;">
                    <h4 class="modal-title" style="margin:0;color:#17a2b8;font-weight:700;"><i class="fa fa-refresh"></i> Sync Stok — Material Check <span id="sync-check-id"></span></h4>
                    <button type="button" class="close" data-dismiss="modal" style="margin-top:-18px;font-size:22px;">&times;</button>
                </div>
                <div class="modal-body" style="padding:0;">
                    <div id="sync-loading" class="text-center" style="padding:40px;">
                        <i class="fa fa-spinner fa-spin fa-2x"></i>
                        <p style="margin-top:8px;">Memuat data...</p>
                    </div>
                    <div id="sync-content" style="display:none;">
                        <div style="padding:12px 20px;background:#fafcff;border-bottom:1px solid #e0e8f0;font-size:13px;">
                            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                                <tr>
                                    <td style="padding:4px 10px 4px 0;vertical-align:top;color:#555;font-weight:700;white-space:nowrap;width:160px;">Nomor PO</td>
                                    <td style="padding:4px 20px 4px 0;vertical-align:top;color:#222;white-space:nowrap;">: <span id="sync-po"></span></td>
                                    <td style="padding:4px 10px 4px 0;vertical-align:top;color:#555;font-weight:700;white-space:nowrap;width:160px;">Produk</td>
                                    <td style="padding:4px 0;vertical-align:top;color:#222;">: <span id="sync-produk"></span></td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 10px 4px 0;vertical-align:top;color:#555;font-weight:700;white-space:nowrap;">Qty Produksi</td>
                                    <td style="padding:4px 20px 4px 0;vertical-align:top;color:#222;white-space:nowrap;">: <span id="sync-qty"></span></td>
                                    <td style="padding:4px 10px 4px 0;vertical-align:top;color:#555;font-weight:700;white-space:nowrap;">Total Produksi</td>
                                    <td style="padding:4px 0;vertical-align:top;color:#222;white-space:nowrap;">: <span id="sync-total"></span></td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 10px 4px 0;vertical-align:top;color:#555;font-weight:700;white-space:nowrap;">Overhead</td>
                                    <td style="padding:4px 20px 4px 0;vertical-align:top;color:#222;white-space:nowrap;">: <span id="sync-overhead"></span></td>
                                    <td style="padding:4px 10px 4px 0;vertical-align:top;color:#555;font-weight:700;white-space:nowrap;">Formula</td>
                                    <td style="padding:4px 0;vertical-align:top;color:#222;white-space:nowrap;">: <span id="sync-formula"></span></td>
                                </tr>
                            </table>
                            <div id="sync-merge-info" style="margin-top:6px;padding:6px 10px;background:#fff3cd;border-left:3px solid #f0ad4e;color:#856404;font-weight:600;font-size:12px;display:none;border-radius:0 4px 4px 0;">
                                <i class="fa fa-link"></i> Merge Production — Batch: <span id="sync-batch"></span> |
                                Prod Total: <span id="sync-prod-total"></span> | Ratio: <span id="sync-ratio"></span>
                            </div>
                            <div id="sync-rekap" style="margin-top:8px;padding-top:8px;border-top:1px solid #e0e8f0;font-weight:700;color:#333;font-size:13px;"></div>
                        </div>
                        <div style="overflow-x:auto;overflow-y:auto;max-height:58vh;padding:0 10px 10px 10px;">
                            <table class="table table-bordered table-condensed table-hover" style="margin:0;font-size:12px;border-collapse:collapse;">
                                <thead>
                                    <tr style="background:#17a2b8;">
                                        <th style="width:38px;text-align:center;padding:7px 5px;border:1px solid #1492ad;color:#fff;">No</th>
                                        <th style="padding:7px 8px;border:1px solid #1492ad;color:#fff;">Bahan Baku</th>
                                        <th style="width:65px;text-align:center;padding:7px 5px;border:1px solid #1492ad;color:#fff;">%</th>
                                        <th style="width:100px;text-align:right;padding:7px 5px;border:1px solid #1492ad;color:#fff;">Kebutuhan</th>
                                        <th style="width:155px;text-align:left;padding:7px 8px;border:1px solid #1492ad;color:#fff;">Status</th>
                                        <th style="width:100px;text-align:right;padding:7px 5px;border:1px solid #1492ad;color:#fff;">Turun</th>
                                        <th style="padding:7px 8px;border:1px solid #1492ad;color:#fff;">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody id="sync-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="padding:10px 20px;border-top:1px solid #e0e8f0;background:#fafcff;">
                    <div id="sync-result" style="text-align:left;margin-bottom:8px;display:none;"></div>
                    <button type="button" class="btn btn-success btn-sm" id="btn-sync-eksekusi" style="display:none;">
                        <i class="fa fa-refresh"></i> Sync Sekarang
                    </button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal"><i class="fa fa-times"></i> Tutup</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    @include('pages.admin.ppic.material_check.partials._js_bulk_actions')
    @include('pages.admin.ppic.material_check.partials._js_booking')
    @include('pages.admin.ppic.material_check.partials._js_pr_progress')
    <script>
        // =====================================================================
        // GLOBAL VARIABLES & UTILITIES
        // Digunakan oleh semua JS lain (bulk actions, booking, dll)
        // =====================================================================
        var NETTO = {{ $data->netto_produk }};

        function formatNum(val) {
            val = parseFloat(val) || 0;

            // Cek apakah nilai sudah pas 2 desimal (tidak ada digit ke-3 dst)
            var rounded = Math.round(val * 100) / 100;
            if (Math.abs(val - rounded) < 0.00001) {
                // Sudah pas 2 desimal, gunakan nilai rounded
                val = rounded;
            } else {
                // Ada digit ke-3 atau lebih, bulatkan ke atas (ceil)
                val = Math.ceil(val * 100) / 100;
            }

            // Jika nilai bulat (tidak ada desimal), tampilkan tanpa desimal
            if (val % 1 === 0) {
                return val.toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
            }

            // Format dengan 2 desimal
            var str = val.toFixed(2).replace('.', ',');

            // Hapus trailing zeros
            str = str.replace(/,?0+$/, '');
            if (str.endsWith(',')) {
                str = str.slice(0, -1);
            }

            // Tambahkan thousand separator
            var parts = str.split(',');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return parts.join(',');
        }

        var lastPreviewData = null;

        // =====================================================================
        // BREAKDOWN TOGGLE
        // Expand/collapse sub-rows (child ingredients) per parent row
        // State saved in breakdownOpenState, restored after AJAX
        // =====================================================================
        var breakdownOpenState = {};
        $(document).on('click', '.breakdown-toggle', function() {
            var masterId = $(this).data('master-id');
            var $arrow = $(this).find('.breakdown-arrow');
            var $subRows = $('.breakdown-sub-row[data-master-id="' + masterId + '"]');
            var isOpen = $subRows.is(':visible');
            if (isOpen) {
                $subRows.hide();
                $arrow.removeClass('open');
                breakdownOpenState[masterId] = false;
            } else {
                $subRows.show();
                $arrow.addClass('open');
                breakdownOpenState[masterId] = true;
            }
        });

        // =====================================================================
        // CALCULATE PREVIEW
        // AJAX: hitung ulang kebutuhan, stok, booking, status per ingredient
        // Render parent rows + breakdown sub-rows + update ringkasan cards
        // Dependency: global lastPreviewData (used by bulk actions, booking, dll)
        // =====================================================================
        function calculatePreview() {
            var qty = parseFloat($('#input-qty').val()) || {{ $data->qty_produksi }};
            if (qty <= 0) return;

            $('#preview-tbody tr').each(function() {
                $(this).find('.col-kebutuhan, .col-stok, .col-status, .col-kekurangan').html(
                    '<i class="fa fa-spinner fa-pulse text-muted"></i>');
            });

            $.get('{{ route('ppic.material-check.calculate-preview') }}', {
                po_item_id: '{{ $poItem->id }}',
                check_id: '{{ $data->id }}',
                qty_produksi: qty,
                overhead_type: $('#input-overhead-type').val() || '{{ $data->overhead_type }}',
                overhead_value: parseFloat($('#input-overhead-value').val()) || {{ $data->overhead_value }},
            }, function(res) {
                if (!res.success) return;

                $('#preview-tbody tr').each(function() {
                    var id = $(this).data('detail-id');
                    var detail = res.details.find(function(d) {
                        return d.id == id;
                    });
                    if (!detail) return;

                    var fmt = function(v) {
                        return formatNum(v);
                    };

                    var namaCell = $(this).find('.col-nama');
                    namaCell.find('.badge-sample').remove();
                    if (detail.is_sample) {
                        namaCell.find('strong').after(
                            ' <span class="badge badge-sample" style="background:#8e44ad;color:#fff;font-size:9px;vertical-align:middle;margin-left:4px;">SAMPLE</span>'
                        );
                    }

                    $(this).find('.col-kebutuhan').text(detail.qty_kebutuhan_formatted + ' gr');

                    var stokHtml = '';
                    if (detail.is_unlimited) {
                        stokHtml =
                            '<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>';
                        $(this).find('.col-stok').html(stokHtml);
                    } else if (detail.is_booked) {
                        stokHtml = '';
                        if (detail.booked_pending_qty > 0) {
                            stokHtml += '<span class="text-success"><i class="fa fa-lock"></i> <strong>' +
                                detail.booked_pending_qty_formatted + ' gr dibooking</strong></span>';
                            if (detail.booked_pending_details && detail.booked_pending_details.length > 0) {
                                $.each(detail.booked_pending_details, function(bi, bd) {
                                    stokHtml +=
                                        '<br><small class="text-muted" style="font-size:10px;">' +
                                        bd.batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                                });
                            }
                        }
                        if (detail.booked_consumed_qty > 0) {
                            if (stokHtml) stokHtml += '<br>';
                            stokHtml +=
                                '<span class="text-info"><i class="fa fa-check-circle"></i> <strong>' +
                                detail.booked_consumed_qty_formatted + ' gr diturunkan</strong></span>';
                            if (detail.booked_consumed_details && detail.booked_consumed_details.length >
                                0) {
                                $.each(detail.booked_consumed_details, function(bi, bd) {
                                    stokHtml +=
                                        '<br><small class="text-muted" style="font-size:10px;">' +
                                        bd.batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                                });
                            }
                        }
                        $(this).find('.col-stok').html(stokHtml);
                    } else if (detail.is_partially_booked) {
                        stokHtml = '';
                        if (detail.booked_pending_qty > 0) {
                            stokHtml += '<span class="text-success"><i class="fa fa-lock"></i> <strong>' +
                                detail.booked_pending_qty_formatted + ' gr dibooking</strong></span>';
                            $.each(detail.booked_pending_details || [], function(bi, bd) {
                                stokHtml +=
                                    '<br><small class="text-muted" style="font-size:10px;">' + bd
                                    .batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                            });
                        }
                        if (detail.booked_consumed_qty > 0) {
                            if (stokHtml) stokHtml += '<br>';
                            stokHtml +=
                                '<span class="text-info"><i class="fa fa-check-circle"></i> <strong>' +
                                detail.booked_consumed_qty_formatted + ' gr diturunkan</strong></span>';
                            $.each(detail.booked_consumed_details || [], function(bi, bd) {
                                stokHtml +=
                                    '<br><small class="text-muted" style="font-size:10px;">' + bd
                                    .batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                            });
                        }
                        if (detail.stok_gudang > 0) {
                            if (stokHtml) stokHtml += '<br>';
                            stokHtml += '<span class="text-success">Sisa gudang: ' + detail
                                .stok_gudang_formatted + '</span>';
                        }
                        $(this).find('.col-stok').html(stokHtml);
                    } else if (detail.stok_gudang > 0) {
                        stokHtml = '<span class="text-success">' + detail.stok_gudang_formatted + '</span>';
                        $(this).find('.col-stok').html(stokHtml);
                    } else {
                        $(this).find('.col-stok').html('<span class="text-muted">' + detail
                            .stok_gudang_formatted + '</span>');
                    }

                    if (detail.is_booked) {
                        $(this).find('.col-status').html(
                            '<span class="label label-success">SUDAH DIBOOKING</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-muted">-</span>');
                        if (detail.booked_consumed_qty > 0) {
                            $(this).find('.col-aksi').html(
                                '<span class="text-muted"><i class="fa fa-check-circle text-info"></i> Telah diturunkan</span>'
                            );
                        } else {
                            $(this).find('.col-aksi').html(
                                '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' +
                                id + '"><i class="fa fa-times"></i> Batal Booking</button>'
                            );
                        }
                    } else if (detail.is_partially_booked) {
                        var statusPartialHtml = '<span class="label label-info">BOOKING SEBAGIAN</span>';
                        if (detail.pr_submitted) {
                            statusPartialHtml =
                                '<span class="label label-warning">DIAJUKAN</span> <span class="label label-info">BOOKING SEBAGIAN</span>';
                        }
                        $(this).find('.col-status').html(statusPartialHtml);
                        $(this).find('.col-kekurangan').html(detail.selisih_kekurangan > 0 ?
                            '<span class="text-danger">' + detail.selisih_kekurangan_formatted +
                            '</span>' : '<span class="text-muted">-</span>');

                        var suppIdPartial = $(this).data('supplier-id');
                        var namaPartial = $(this).find('strong').first().text().trim();
                        var suppNamePartial = detail.supplier || '-';
                        var maxTopUp = detail.sisa_kebutuhan !== null && detail.sisa_kebutuhan !==
                            undefined ? detail.sisa_kebutuhan : detail.selisih_kekurangan;
                        if (detail.stok_gudang !== null && detail.stok_gudang !== undefined) {
                            maxTopUp = Math.min(maxTopUp, detail.stok_gudang);
                        }
                        var aksiHtml =
                            '<div style="display:flex;gap:3px;align-items:center;flex-wrap:wrap;">';
                        aksiHtml +=
                            '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' +
                            id + '"><i class="fa fa-times"></i> Batal Booking</button>';
                        if (detail.stok_gudang > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                                id + '" data-max="' + maxTopUp + '" data-stok="' + (detail.stok_gudang ||
                                    0) +
                                '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking</button>';
                        }
                        if (!detail.pr_submitted && detail.selisih_kekurangan > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' +
                                id + '" data-supplier-id="' + suppIdPartial + '" data-qty="' + detail
                                .selisih_kekurangan + '" data-nama="' + namaPartial +
                                '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ?
                                    '<span class="badge">' + detail.pr_count + '</span> ' : '') +
                                'Ajukan Pembelian</button>';
                        }
                        if (detail.selisih_kekurangan > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                                id + '" data-nama="' + namaPartial + '" data-qty="' + detail
                                .selisih_kekurangan + '" data-qty-kebutuhan="' + detail.qty_kebutuhan +
                                '" data-stok-tersedia="' + (detail.stok_gudang || 0) + '" data-supplier="' +
                                suppNamePartial +
                                '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail
                                    .action_requests && detail.action_requests.total ?
                                    '<span class="badge">' + detail.action_requests.total + '</span> ' : ''
                                ) + 'Konfirmasi Gudang</button>';
                        }
                        if (detail.pr_submitted) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' +
                                detail.pr_item_id + '" data-nama="' + namaPartial +
                                '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>';
                            if (!detail.po_sent && detail.status_ketersediaan !== 'CUKUP') {
                                aksiHtml +=
                                    '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' +
                                    id + '"><i class="fa fa-times"></i> Batalkan</button>';
                            }
                        }
                        aksiHtml += '</div>';
                        $(this).find('.col-aksi').html(aksiHtml);
                    } else if (detail.pr_submitted && detail.status_ketersediaan === 'CUKUP') {
                        $(this).find('.col-status').html(
                            '<span class="label label-success">CUKUP</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-muted">-</span>');
                        $(this).find('.col-aksi').html(
                            '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                            id +
                            '" title="Bahan sudah ready di gudang, silakan booking"><i class="fa fa-bookmark"></i> Ajukan Booking</button>'
                        );
                    } else if (detail.pr_submitted) {
                        $(this).find('.col-status').html(
                            '<span class="label label-warning">DIAJUKAN</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-danger">' + detail
                            .selisih_kekurangan_formatted + '</span>');
                        var namaPr = $(this).find('strong').first().text().trim();
                        var suppNamePr = detail.supplier || '-';
                        var btnBatalkan = detail.po_sent ? '' :
                            '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' +
                            id + '"><i class="fa fa-times"></i> Batalkan</button>';
                        var maxBookingSebagian = Math.min(detail.qty_kebutuhan || 0, detail.stok_gudang ||
                            0);
                        var btnBookingSebagian = (detail.stok_gudang > 0 && !detail.is_unlimited) ?
                            '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                            id + '" data-max="' + maxBookingSebagian + '" data-stok="' + detail
                            .stok_gudang +
                            '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking Sebagian</button>' :
                            '';
                        var btnKonfirmasi = detail.selisih_kekurangan > 0 ?
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                            id + '" data-nama="' + namaPr + '" data-qty="' + detail.selisih_kekurangan +
                            '" data-qty-kebutuhan="' + detail.qty_kebutuhan + '" data-stok-tersedia="' + (
                                detail.stok_gudang || 0) + '" data-supplier="' + suppNamePr +
                            '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail
                                .action_requests && detail.action_requests.total ? '<span class="badge">' +
                                detail.action_requests.total + '</span> ' : '') +
                            'Konfirmasi Gudang</button>' : '';
                        $(this).find('.col-aksi').html(
                            '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' +
                            detail.pr_item_id + '" data-nama="' + namaPr +
                            '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>' +
                            btnBatalkan +
                            btnBookingSebagian +
                            btnKonfirmasi +
                            '</div>'
                        );
                    } else if (detail.is_unlimited || detail.status_ketersediaan === 'CUKUP') {
                        $(this).find('.col-status').html('<span class="label label-success">' + (detail
                            .is_unlimited ? 'UNLIMITED' : 'CUKUP') + '</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-muted">-</span>');
                        if (detail.is_unlimited) {
                            $(this).find('.col-aksi').html('<span class="text-muted">-</span>');
                        } else {
                            $(this).find('.col-aksi').html(
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                                id + '"><i class="fa fa-bookmark"></i> Booking</button>'
                            );
                        }
                    } else {
                        $(this).find('.col-status').html('<span class="label label-danger">KURANG</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-danger">' + detail
                            .selisih_kekurangan_formatted + '</span>');

                        var stokHtml = '<span class="text-danger">' + detail.stok_gudang_formatted +
                            '</span>';
                        $(this).find('.col-stok').html(stokHtml);

                        var suppId = $(this).data('supplier-id');
                        var suppName = detail.supplier || '-';
                        var qtyKek = detail.selisih_kekurangan;
                        var nama = $(this).find('strong').first().text().trim();
                        var maxBookingSebagian = Math.min(detail.qty_kebutuhan || 0, detail.stok_gudang ||
                            0);
                        $(this).find('.col-aksi').html(
                            '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                            id + '" data-nama="' + nama + '" data-qty="' + qtyKek +
                            '" data-qty-kebutuhan="' + detail.qty_kebutuhan + '" data-stok-tersedia="' +
                            detail.stok_gudang + '" data-supplier="' + suppName +
                            '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail
                                .action_requests && detail.action_requests.total ?
                                '<span class="badge">' + detail.action_requests.total + '</span> ' : ''
                            ) + 'Konfirmasi Gudang</button>' +
                            (detail.stok_gudang > 0 ?
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                                id + '" data-max="' + maxBookingSebagian + '" data-stok="' + detail
                                .stok_gudang +
                                '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking Sebagian</button>' :
                                '') +
                            '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' +
                            id + '" data-supplier-id="' + suppId + '" data-qty="' + qtyKek +
                            '" data-nama="' + nama + '"><i class="fa fa-shopping-cart"></i> ' + (detail
                                .pr_count > 0 ? '<span class="badge">' + detail.pr_count + '</span> ' :
                                '') + 'Ajukan Pembelian</button>' +
                            '</div>'
                        );
                    }
                });

                // Update breakdown sub-rows and parent actions from AJAX response
                $('#preview-tbody tr.has-breakdown-row').each(function() {
                    var parentRow = $(this);
                    var detailId = parentRow.data('detail-id');
                    var detail = res.details.find(function(d) {
                        return d.id == detailId;
                    });
                    if (!detail || !detail.breakdown) return;

                    var masterId = parentRow.data('ingredient-id');
                    var bp = detail.breakdown.parent;
                    var bc = detail.breakdown.children;

                    // Update parent row status & kekurangan using parent data
                    if (bp.status_ketersediaan === 'KURANG') {
                        parentRow.find('.col-status').html(
                            '<span class="label label-danger">KURANG</span>');
                        parentRow.find('.col-kekurangan').html('<span class="text-danger">' + bp
                            .selisih_kekurangan_formatted + '</span>');
                    } else if (bp.is_unlimited || bp.status_ketersediaan === 'CUKUP') {
                        parentRow.find('.col-status').html('<span class="label label-success">' + (bp
                            .is_unlimited ? 'UNLIMITED' : 'CUKUP') + '</span>');
                        parentRow.find('.col-kekurangan').html('<span class="text-muted">-</span>');
                    }

                    // Update parent row action buttons
                    var suppId = parentRow.data('supplier-id');
                    var nama = parentRow.find('strong').first().text().trim();
                    var aksiHtml = '';
                    if (bp.is_booked) {
                        if (bp.booked_consumed_qty > 0) {
                            aksiHtml =
                                '<span class="text-muted"><i class="fa fa-check-circle text-info"></i> Telah diturunkan</span>';
                        } else {
                            aksiHtml =
                                '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' +
                                detailId + '"><i class="fa fa-times"></i> Batal Booking</button>';
                        }
                    } else if (bp.is_partially_booked) {
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;flex-wrap:wrap;">';
                        aksiHtml +=
                            '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' +
                            detailId + '"><i class="fa fa-times"></i> Batal Booking</button>';
                        if ((bp.stok_gudang || 0) > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                                detailId +
                                '" title="Booking stok tersedia"><i class="fa fa-bookmark"></i> Booking</button>';
                        }
                        if (!bp.pr_submitted && bp.selisih_kekurangan > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' +
                                detailId + '" data-supplier-id="' + suppId + '" data-qty="' + bp
                                .selisih_kekurangan + '" data-nama="' + nama +
                                '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ?
                                    '<span class="badge">' + detail.pr_count + '</span> ' : '') +
                                'Ajukan Pembelian</button>';
                        }
                        if (bp.selisih_kekurangan > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                                detailId + '" data-nama="' + nama + '" data-qty="' + bp.selisih_kekurangan +
                                '" data-qty-kebutuhan="' + bp.qty_kebutuhan + '" data-stok-tersedia="' + (bp
                                    .stok_gudang || 0) + '" data-supplier="' + (detail.supplier || '-') +
                                '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail
                                    .action_requests && detail.action_requests.total ?
                                    '<span class="badge">' + detail.action_requests.total + '</span> ' : ''
                                ) + 'Konfirmasi Gudang</button>';
                        }
                        aksiHtml += '</div>';
                    } else if (bp.pr_submitted && bp.status_ketersediaan === 'CUKUP') {
                        aksiHtml =
                            '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                            detailId +
                            '" title="Bahan sudah ready di gudang, silakan booking"><i class="fa fa-bookmark"></i> Ajukan Booking</button>';
                    } else if (bp.pr_submitted) {
                        var btnKonfirmasiPr = bp.selisih_kekurangan > 0 ?
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                            detailId + '" data-nama="' + nama + '" data-qty="' + bp.selisih_kekurangan +
                            '" data-qty-kebutuhan="' + bp.qty_kebutuhan + '" data-stok-tersedia="' + (bp
                                .stok_gudang || 0) + '" data-supplier="' + (detail.supplier || '-') +
                            '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail
                                .action_requests && detail.action_requests.total ? '<span class="badge">' +
                                detail.action_requests.total + '</span> ' : '') +
                            'Konfirmasi Gudang</button>' : '';
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' +
                            bp.pr_item_id + '" data-nama="' + nama +
                            '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>';
                        if (!bp.po_sent) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' +
                                detailId + '"><i class="fa fa-times"></i> Batalkan</button>';
                        }
                        aksiHtml += btnKonfirmasiPr + '</div>';
                    } else if (bp.is_unlimited || bp.status_ketersediaan === 'CUKUP') {
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;">';
                        if (!bp.is_unlimited) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                                detailId + '"><i class="fa fa-bookmark"></i> Booking</button>';
                        }
                        aksiHtml += '</div>';
                    } else {
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;">';
                        if (bp.selisih_kekurangan > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                                detailId + '" data-nama="' + nama + '" data-qty="' + bp.selisih_kekurangan +
                                '" data-qty-kebutuhan="' + bp.qty_kebutuhan + '" data-stok-tersedia="' + (bp
                                    .stok_gudang || 0) + '" data-supplier="' + (detail.supplier || '-') +
                                '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail
                                    .action_requests && detail.action_requests.total ?
                                    '<span class="badge">' + detail.action_requests.total + '</span> ' : ''
                                ) + 'Konfirmasi Gudang</button>';
                        }
                        if ((bp.stok_gudang || 0) > 0 && !bp.is_unlimited) {
                            var maxBooking = Math.min(bp.qty_kebutuhan || 0, bp.stok_gudang || 0);
                            aksiHtml +=
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' +
                                detailId + '" data-max="' + maxBooking + '" data-stok="' + (bp.stok_gudang ||
                                    0) +
                                '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking Sebagian</button>';
                        }
                        if (!bp.pr_submitted && bp.selisih_kekurangan > 0) {
                            aksiHtml +=
                                '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' +
                                detailId + '" data-supplier-id="' + suppId + '" data-qty="' + bp
                                .selisih_kekurangan + '" data-nama="' + nama +
                                '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ?
                                    '<span class="badge">' + detail.pr_count + '</span> ' : '') +
                                'Ajukan Pembelian</button>';
                        }
                        aksiHtml += '</div>';
                    }
                    parentRow.find('.col-aksi').html(aksiHtml);

                    // Remove existing breakdown sub-rows for this parent
                    $('#preview-tbody tr.breakdown-sub-row[data-master-id="' + masterId + '"]').remove();

                    // Insert new breakdown sub-rows after the parent row
                    var insertAfter = parentRow;
                    var isOpen = breakdownOpenState[masterId] !== false;
                    $.each(bc, function(i, bd) {
                        var statusClass = bd.status === 'CUKUP' ? 'success' : 'danger';
                        var stokDisplay = bd.is_unlimited ?
                            '<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>' :
                            (bd.stock > 0 ? '<span class="text-success">' + bd.stock_formatted +
                                ' gr</span>' : '<span class="text-muted">0</span>');
                        var childAksi = '';
                        if (bd.pr_submitted) {
                            childAksi = '<div style="display:flex;gap:3px;align-items:center;">';
                            childAksi +=
                                '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' +
                                bd.pr_item_id + '" data-nama="' + bd.child_name.toUpperCase() +
                                '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>';
                            if (!bd.po_sent) {
                                childAksi +=
                                    '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' +
                                    detailId + '" data-child-ingredient-id="' + bd.child_ingredient_id +
                                    '"><i class="fa fa-times"></i> Batalkan</button>';
                            }
                            if (bd.selisih_kekurangan > 0) {
                                childAksi +=
                                    '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                                    detailId + '" data-child-ingredient-id="' + bd.child_ingredient_id +
                                    '" data-nama="' + bd.child_name.toUpperCase() +
                                    '" data-qty="' + (bd.kekurangan || 0) + '" data-qty-kebutuhan="' + bd
                                    .kebutuhan + '" data-stok-tersedia="' + (bd.stock || 0) +
                                    '" data-supplier="' + bd.child_supplier +
                                    '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' +
                                    (bd.action_requests && bd.action_requests.total ?
                                        '<span class="badge">' + bd.action_requests.total + '</span> ' : ''
                                    ) + 'Konfirmasi Gudang</button>';
                            }
                            childAksi += '</div>';
                        } else if (bd.status === 'CUKUP' || bd.is_unlimited) {
                            childAksi = '<div style="display:flex;gap:3px;align-items:center;">';
                            childAksi += '</div>';
                        } else {
                            childAksi = '<div style="display:flex;gap:3px;align-items:center;">';
                            if (bd.kekurangan > 0) {
                                childAksi +=
                                    '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' +
                                    detailId + '" data-child-ingredient-id="' + bd.child_ingredient_id +
                                    '" data-nama="' + bd.child_name.toUpperCase() +
                                    '" data-qty="' + (bd.kekurangan || 0) + '" data-qty-kebutuhan="' + bd
                                    .kebutuhan + '" data-stok-tersedia="' + (bd.stock || 0) +
                                    '" data-supplier="' + bd.child_supplier +
                                    '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' +
                                    (bd.action_requests && bd.action_requests.total ?
                                        '<span class="badge">' + bd.action_requests.total + '</span> ' : ''
                                    ) + 'Konfirmasi Gudang</button>';
                            }
                            childAksi += '</div>';
                        }
                        var subRow = $(
                            '<tr class="breakdown-sub-row" data-master-id="' + masterId +
                            '" style="background:#f9f5ff;' + (isOpen ? '' : 'display:none;') +
                            '">' +
                            '<td></td>' +
                            '<td class="col-nama" style="padding-left:40px;">' +
                            '<span style="color:#6f42c1;margin-right:4px;font-weight:bold;">↳</span>' +
                            '<strong style="color:#6f42c1;">' + bd.child_name.toUpperCase() +
                            '</strong>' +
                            '<br><small class="text-muted"><i class="fa fa-building"></i> ' + bd
                            .child_supplier + '</small>' +
                            '</td>' +
                            '<td><strong>' + formatNum(bd.percentage) + '%</strong></td>' +
                            '<td class="col-kebutuhan">' + bd.kebutuhan_formatted + ' gr</td>' +
                            '<td class="col-stok">' + stokDisplay + '</td>' +
                            '<td class="col-status"><span class="label label-' + statusClass +
                            '">' + bd.status + '</span></td>' +
                            '<td class="col-kekurangan">' + (bd.kekurangan > 0 ?
                                '<span class="text-danger">' + bd.kekurangan_formatted +
                                ' gr</span>' : '<span class="text-muted">-</span>') + '</td>' +
                            '<td class="col-aksi">' + childAksi + '</td>' +
                            '</tr>'
                        );
                        insertAfter.after(subRow);
                        insertAfter = subRow;
                    });
                    if (!isOpen) {
                        parentRow.find('.breakdown-arrow').removeClass('open');
                    }
                });

                var cukup = res.details.filter(function(d) {
                    return d.status_ketersediaan === 'CUKUP';
                }).length;
                var kurang = res.details.filter(function(d) {
                    return d.status_ketersediaan === 'KURANG';
                }).length;
                var eligiblePr = res.details.filter(function(d) {
                    return d.status_ketersediaan === 'KURANG' && !d.pr_submitted;
                }).length;
                var eligibleBooking = res.details.filter(function(d) {
                    return (d.status_ketersediaan === 'CUKUP' || d.status_ketersediaan === 'KURANG') && !d
                        .is_unlimited && !d.is_booked && d.stok_gudang > 0;
                }).length;
                var eligibleCancelPr = res.details.filter(function(d) {
                    return d.pr_submitted && !d.po_sent && d.status_ketersediaan !== 'CUKUP';
                }).length;
                var eligibleCancelBooking = res.details.filter(function(d) {
                    return d.booked_pending_qty > 0;
                }).length;
                var eligibleKonfirmasi = res.details.filter(function(d) {
                    return d.status_ketersediaan === 'KURANG';
                }).length;
                $('#bulk-pr-count').text(eligiblePr);
                $('#bulk-booking-count').text(eligibleBooking);
                $('#bulk-cancel-pr-count').text(eligibleCancelPr);
                $('#bulk-cancel-booking-count').text(eligibleCancelBooking);
                $('#bulk-konfirmasi-count').text(eligibleKonfirmasi);
                $('#jumlah-cukup').text(cukup);
                $('#jumlah-kurang').text(kurang);
                if (kurang === 0) {
                    $('#panel-produksi').removeClass('panel-danger').addClass('panel-success');
                    $('#icon-produksi').removeClass('fa-times-circle text-danger').addClass(
                        'fa-check-circle text-success').css('color', '#3c763d');
                    $('#text-produksi').html('<strong>Produksi Dapat Dimulai</strong>');
                } else {
                    $('#panel-produksi').removeClass('panel-success').addClass('panel-danger');
                    $('#icon-produksi').removeClass('fa-check-circle text-success').addClass(
                        'fa-times-circle text-danger').css('color', '#a94442');
                    $('#text-produksi').html('<strong>Produksi Belum Dapat Dimulai</strong>');
                }
                $('#ringkasan-row').show();
                lastPreviewData = res;
            });
        }

        // Init: hitung preview saat halaman dimuat
        calculatePreview();

        // =====================================================================
        // NOTES AUTO-SAVE
        // Auto-save catatan setiap 800ms debounce setelah user berhenti mengetik
        // =====================================================================
        var notesTimer = null;

        function autoSaveNotes() {
            var notes = $('#notes-textarea').val();
            $('#notes-saved').hide();
            $.post('{{ route('ppic.material-check.update-notes', $data->id) }}', {
                _token: '{{ csrf_token() }}',
                notes: notes
            }, function() {
                $('#notes-saved').show().fadeOut(3000);
            });
        }

        $('#notes-textarea').on('input', function() {
            clearTimeout(notesTimer);
            notesTimer = setTimeout(autoSaveNotes, 800);
        });

        // =====================================================================
        // CALC TOTAL
        // Hitung total berdasarkan qty, overhead type (Persentase/Nominal)
        // =====================================================================
        function calcTotal() {
            var qty = parseFloat($('#input-qty').val()) || 0;
            var type = $('#input-overhead-type').val();
            var val = parseFloat($('#input-overhead-value').val()) || 0;
            var netto = {{ $data->netto_produk }};
            var base = qty * netto;
            var total = base;
            if (type === 'Persentase') total = base * (1 + val / 100);
            else if (type === 'Nominal') total = base + val;
            $('#view-total').text(formatNum(total));
            return total;
        }

        // =====================================================================
        // DELETE CHECK
        // =====================================================================
        $('#btn-delete-show').on('click', function() {
            Swal.fire({
                title: 'Hapus Pengecekan?',
                text: 'Data pengecekan ini akan dihapus permanent.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dd4b39',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $('#form-delete-show').attr('action',
                        '{{ route('ppic.material-check.destroy', $data->id) }}');
                    $('#form-delete-show').submit();
                }
            });
        });

        // =====================================================================
        // btn-edit: toggle view/edit mode
        // btn-save: simpan perubahan, trigger calculatePreview()
        // btn-cancel: kembali ke view mode
        // Input change handlers: auto-update total + recalculate preview
        // Dependency: lastPreviewData, calculatePreview(), calcTotal(), formatNum()
        // =====================================================================

        $('#btn-edit-show').on('click', function() {
            $('#view-qty, #view-overhead').hide();
            $('#edit-qty, #edit-overhead').show();
            $('#btn-edit-show').hide();
            $('#btn-save-show, #btn-cancel-show').show();
        });

        $('#btn-cancel-show').on('click', function() {
            $('#edit-qty, #edit-overhead').hide();
            $('#view-qty, #view-overhead').show();
            $('#btn-save-show, #btn-cancel-show').hide();
            $('#btn-edit-show').show();
            $('#input-qty').val({{ (float) $data->qty_produksi }});
            $('#input-overhead-type').val('{{ $data->overhead_type }}');
            $('#input-overhead-value').val({{ (float) $data->overhead_value }});
            calcTotal();
        });

        $('#btn-save-show').on('click', function() {
            var qty = parseFloat($('#input-qty').val()) || 0;
            var type = $('#input-overhead-type').val();
            var val = parseFloat($('#input-overhead-value').val()) || 0;
            var total = calcTotal();

            $.ajax({
                url: '{{ route('ppic.material-check.update', $data->id) }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    qty_produksi: qty,
                    overhead_type: type,
                    overhead_value: val,
                    total_produksi: total,
                    netto_produk: {{ $data->netto_produk }}
                },
                success: function(res) {
                    if (res.success) {
                        $('#view-qty').text(formatNum(qty) + ' pcs');
                        var ohText = 'Tidak ada overhead';
                        if (type === 'Persentase') ohText = formatNum(val) + '%';
                        else if (type === 'Nominal') ohText = formatNum(val) +
                            ' {{ $data->uom ? $data->uom->symbol : 'gr' }}';
                        $('#view-overhead').html(type === 'None' ? '<span class="text-muted">' +
                            ohText + '</span>' : ohText);
                        $('#edit-qty, #edit-overhead').hide();
                        $('#view-qty, #view-overhead').show();
                        $('#btn-save-show, #btn-cancel-show').hide();
                        $('#btn-edit-show').show();
                        calculatePreview();
                        Swal.fire('Berhasil', 'Data berhasil diperbarui.', 'success');
                    }
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON?.message || 'Gagal memperbarui data.';
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tidak Dapat Disimpan',
                        text: msg,
                        confirmButtonText: 'OK'
                    });
                }
            });
        });

        $('#input-overhead-type').on('change', function() {
            if ($(this).val() === 'None') {
                $('#input-overhead-value').val(0);
            }
            calcTotal();
            var qty = parseFloat($('#input-qty').val()) || 0;
            if (qty > 0) calculatePreview();
        });
        $('#input-qty, #input-overhead-value').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }).on('input', function() {
            calcTotal();
            var qty = parseFloat($('#input-qty').val()) || 0;
            if (qty > 0) calculatePreview();
        });

        // =================================================================
        // SYNC STOK — modal popup
        // =================================================================
        $('#btn-sync-stok').on('click', function() {
            var checkId = $(this).data('check-id');
            $('#modal-sync-stok').modal('show');
            $('#sync-result').hide().empty();
            loadSyncData(checkId);
        });

        function loadSyncData(checkId) {
            $('#sync-loading').show();
            $('#sync-content').hide();
            $('#btn-sync-eksekusi').hide();
            $('#sync-tbody').empty();
            $('#sync-check-id').text('#' + checkId);

            $.ajax({
                url: '{{ route("ppic.material-check.sync-stock-data", $data->id) }}',
                method: 'GET',
                success: function(data) {
                    $('#sync-po').text(data.po_number);
                    $('#sync-produk').text(data.product_name);
                    $('#sync-qty').text(formatNum(data.qty_produksi) + ' pcs');
                    $('#sync-total').text(formatNum(data.total_produksi) + ' ' + data.uom);
                    $('#sync-overhead').text(data.overhead);
                    $('#sync-formula').text(data.formula_no);

                    if (data.merge) {
                        $('#sync-merge-info').show();
                        $('#sync-batch').text(data.batch);
                        $('#sync-prod-total').text(formatNum(data.prod_total) + ' ' + data.uom);
                        $('#sync-ratio').text(data.split_ratio + '%');
                    } else {
                        $('#sync-merge-info').hide();
                    }

                    var manual = 0, booking = 0, dibooking = 0, belum = 0;
                    var tbody = '';
                    data.rows.forEach(function(r) {
                        if (r.status === 'DITURUNKAN MANUAL') manual++;
                        else if (r.status === 'DITURUNKAN') booking++;
                        else if (r.status === 'DIBOOKING') dibooking++;
                        else belum++;

                        var rowClass = '';
                        if (r.status === 'DITURUNKAN MANUAL') rowClass = 'style="background:#e8f5e9;"';
                        else if (r.status === 'BELUM') rowClass = 'style="background:#ffebee;"';
                        else if (r.status === 'DIBOOKING') rowClass = 'style="background:#fffde7;"';
                        else rowClass = 'style="background:#ffffff;"';

                        tbody += '<tr ' + rowClass + '>'
                            + '<td style="text-align:center;padding:6px 5px;border:1px solid #e3e8ef;">' + r.no + '</td>'
                            + '<td style="padding:6px 8px;border:1px solid #e3e8ef;"><strong>' + r.bahan + '</strong></td>'
                            + '<td style="text-align:center;padding:6px 5px;border:1px solid #e3e8ef;">' + formatNum(r.pct) + '%</td>'
                            + '<td style="text-align:right;padding:6px 5px;font-family:Consolas,monospace;border:1px solid #e3e8ef;">' + formatNum(r.kebutuhan) + '</td>'
                            + '<td style="text-align:left;padding:6px 8px;border:1px solid #e3e8ef;"><span class="label '
                            + (r.status === 'DITURUNKAN MANUAL' ? 'label-success'
                                : r.status === 'DITURUNKAN' ? 'label-info'
                                : r.status === 'DIBOOKING' ? 'label-warning'
                                : 'label-danger') + '">' + r.status + '</span></td>'
                            + '<td style="text-align:right;padding:6px 5px;font-family:Consolas,monospace;font-weight:600;border:1px solid #e3e8ef;">' + (r.turun > 0 ? formatNum(r.turun) : '-') + '</td>'
                            + '<td style="padding:6px 8px;font-family:Consolas,monospace;font-size:11px;border:1px solid #e3e8ef;">' + (r.keterangan || '-') + '</td>'
                            + '</tr>';
                    });
                    $('#sync-tbody').html(tbody);

                    $('#sync-rekap').html(
                        'Rekap: ' + data.rows.length + ' bahan'
                        + ' | <span style="color:#2e7d32;">Manual: ' + manual + '</span>'
                        + ' | <span style="color:#0288d1;">Booking(diturunkan): ' + booking + '</span>'
                        + ' | <span style="color:#f57f17;">Dibooking(belum turun): ' + dibooking + '</span>'
                        + ' | <span style="color:#c62828;">Belum: ' + belum + '</span>'
                    );

                    if (manual > 0) {
                        $('#btn-sync-eksekusi').show();
                    }

                    $('#sync-loading').hide();
                    $('#sync-content').show();
                },
                error: function() {
                    $('#sync-loading').html('<p class="text-danger"><i class="fa fa-exclamation-triangle"></i> Gagal memuat data.</p>');
                }
            });
        }

        $('#btn-sync-eksekusi').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyinkron...');

            var url = '{{ route("ppic.material-check.sync-stock", $data->id) }}';
            var token = $('meta[name="csrf-token"]').attr('content');

            $.ajax({
                url: url,
                method: 'POST',
                data: {_token: token},
                success: function(res) {
                    var html = '<div style="padding:10px 12px;' +
                        'background:' + (res.success ? '#e8f5e9' : '#ffebee') + ';' +
                        'border-left:3px solid ' + (res.success ? '#2e7d32' : '#c62828') + ';' +
                        'border-radius:0 4px 4px 0;font-size:13px;color:#333;">';
                    html += '<i class="fa ' + (res.success ? 'fa-check-circle' : 'fa-exclamation-triangle') + '"></i> ';
                    html += res.message;

                    if (res.created && res.created.length) {
                        html += '<ul style="margin:6px 0 0 18px;padding:0;font-size:12px;line-height:1.7;">';
                        res.created.forEach(function(c) {
                            html += '<li>#R' + c.reserve_id + ' — ' + c.batch + ' (' + formatNum(c.qty) + ')</li>';
                        });
                        html += '</ul>';
                    }
                    html += '</div>';
                    $('#sync-result').html(html).show();

                    btn.prop('disabled', false)
                        .html('<i class="fa fa-refresh"></i> Sync Sekarang')
                        .hide();

                    loadSyncData('{{ $data->id }}');
                },
                error: function(xhr) {
                    var msg = 'Gagal melakukan sync.';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    $('#sync-result').html('<div style="padding:10px 12px;background:#ffebee;border-left:3px solid #c62828;border-radius:0 4px 4px 0;font-size:13px;color:#333;"><i class="fa fa-exclamation-triangle"></i> ' + msg + '</div>').show();
                    btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Sync Sekarang');
                }
            });
        });
    </script>
@endpush
