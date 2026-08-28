@extends('layouts.admin.app')
@section('title', $page)
@include('pages.admin.ppic.material_check.partials._styles')
@section('content')
<style>
    .editable-view:hover { background:#fff8e1; border-color:#e67e22 !important; transition:all .2s; }
    .breakdown-toggle:hover { opacity:.7; }
    .breakdown-arrow { display:inline-block; transition:transform .2s; }
    .breakdown-arrow.open { transform:rotate(90deg); }
    .has-breakdown-row td { border-bottom: 1px solid #e8daf5 !important; }
    .breakdown-sub-row td { border-bottom: 1px solid #f0e6f9 !important; }
</style>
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
                $mcNetto = $mcNettoVal == floor($mcNettoVal)
                    ? number_format($mcNettoVal, 0, ',', '.')
                    : rtrim(number_format($mcNettoVal, 3, ',', '.'), '0');
                $mcQtyVal = (float) $data->qty_produksi;
                $mcQty = $mcQtyVal == floor($mcQtyVal)
                    ? number_format($mcQtyVal, 0, ',', '.')
                    : rtrim(number_format($mcQtyVal, 3, ',', '.'), '0');
                $mcFormula = $formula ? $formula->formula_no : '-';
                $mcPo = $po ? $po->po_number : '-';
                $mcPrintUrl = route('ppic.material-check.calculator-print')
                    . '?po_item_id=' . $data->po_item_id
                    . '&qty_produksi=' . $data->qty_produksi
                    . '&overhead_type=' . urlencode($data->overhead_type ?? 'None')
                    . '&overhead_value=' . (float) ($data->overhead_value ?? 0);
            @endphp

            {{-- Header Info Panel --}}
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div
                    style="padding:8px 12px;background:#eef4fb;border-bottom:2px solid #c5d9ed;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                    <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button type="button" class="btn btn-success btn-sm" id="btn-capture"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);"
                            data-produk="{{ $mcProduk }}"
                            data-netto="{{ $mcNetto }}"
                            data-formula="{{ $mcFormula }}"
                            data-qty="{{ $mcQty }}"
                            data-ponumber="{{ $mcPo }}">
                            <i class="fa fa-camera"></i> Capture
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-calc-print"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);">
                            <i class="fa fa-print"></i> Print PDF
                        </button>
                        <button type="button" class="btn btn-default btn-sm" id="btn-lihat-riwayat"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-history"></i> Riwayat Perubahan Bahan
                        </button>
                        <span style="width:1px;height:20px;background:#c5d9ed;margin-left:4px;"></span>
                        <button type="button" class="btn btn-warning btn-sm" id="btn-edit-show" style="box-shadow:0 1px 3px rgba(0,0,0,.12);">
                            <i class="fa fa-edit"></i> Edit
                        </button>
                        <button type="button" class="btn btn-success btn-sm" id="btn-save-show" style="display:none;box-shadow:0 1px 3px rgba(0,0,0,.12);">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <button type="button" class="btn btn-default btn-sm" id="btn-cancel-show" style="display:none;box-shadow:0 1px 3px rgba(0,0,0,.12);">
                            <i class="fa fa-times"></i> Batal
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-delete-show" style="box-shadow:0 1px 3px rgba(0,0,0,.12);">
                            <i class="fa fa-trash"></i> Hapus
                        </button>
                        <form id="form-delete-show" method="POST" style="display:none;">
                            @csrf
                            @method('DELETE')
                        </form>
                        <form id="form-delete-show" method="POST" style="display:none;">
                            @csrf
                            @method('DELETE')
                        </form>
                    </div>
                </div>
                <div class="panel-body">
                    <table class="table table-bordered">
                        <tr>
                            <th width="20%">Nomor PO</th>
                            <td>{{ $po->po_number }}</td>
                            <th width="20%">Nama Produk</th>
                            <td>
                                @php
                                    $brandN =
                                        $poItem->product && $poItem->product->brand
                                            ? $poItem->product->brand->brand_name
                                            : null;
                                    $prodN = $poItem->product ? $poItem->product->name : '-';
                                    echo $brandN ? $brandN . ' ' . $prodN : $prodN;
                                @endphp
                            </td>
                        </tr>
                        <tr>
                            <th>Qty Produksi</th>
                            <td>
                                <span id="view-qty" class="editable-view" style="cursor:pointer;border-bottom:1px dashed #f39c12;padding:2px 6px;display:inline-block;" title="Klik Edit untuk mengubah">
                                    <i class="fa fa-pencil text-warning" style="font-size:10px;margin-right:4px;"></i>{{ fmtNum($data->qty_produksi) }} pcs
                                </span>
                                <div id="edit-qty" style="display:none;background:#fffbe6;padding:6px 10px;border-radius:4px;border:1px solid #f39c12;">
                                    <input type="number" id="input-qty" class="form-control input-sm" style="width:150px;display:inline-block;" step="0.001" min="0.001" value="{{ (float) $data->qty_produksi }}">
                                    <small class="text-muted">pcs</small>
                                </div>
                            </td>
                            <th>Overhead</th>
                            <td>
                                <span id="view-overhead" class="editable-view" style="cursor:pointer;border-bottom:1px dashed #f39c12;padding:2px 6px;display:inline-block;" title="Klik Edit untuk mengubah">
                                    <i class="fa fa-pencil text-warning" style="font-size:10px;margin-right:4px;"></i>
                                    @if ($data->overhead_type === 'None' || $data->overhead_value == 0)
                                        <span class="text-muted">Tidak ada overhead</span>
                                    @elseif($data->overhead_type === 'Persentase')
                                        {{ fmtNum($data->overhead_value) }}%
                                    @else
                                        {{ fmtNum($data->overhead_value) }} {{ $data->uom ? $data->uom->symbol : 'gr' }}
                                    @endif
                                </span>
                                <div id="edit-overhead" style="display:none;background:#fffbe6;padding:6px 10px;border-radius:4px;border:1px solid #f39c12;">
                                    <select id="input-overhead-type" class="form-control input-sm" style="width:140px;display:inline-block;">
                                        <option value="None" {{ $data->overhead_type === 'None' ? 'selected' : '' }}>None</option>
                                        <option value="Persentase" {{ $data->overhead_type === 'Persentase' ? 'selected' : '' }}>Persentase</option>
                                        <option value="Nominal" {{ $data->overhead_type === 'Nominal' ? 'selected' : '' }}>Nominal</option>
                                    </select>
                                    <input type="number" id="input-overhead-value" class="form-control input-sm" style="width:120px;display:inline-block;" step="0.001" min="0" value="{{ (float) $data->overhead_value }}">
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th>Total Produksi</th>
                            <td><strong class="text-primary" id="view-total">{{ fmtNum($data->total_produksi) }}</strong>
                                {{ $data->uom ? $data->uom->symbol : 'gr' }}</td>
                            <th>Tanggal Cek</th>
                            <td>{{ $data->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        <tr>
                            <th>Formulasi</th>
                            <td>
                                <strong>{{ $formula ? $formula->formula_no : '-' }}</strong>
                            </td>
                            <th>Dibuat Oleh</th>
                            <td>{{ $data->creator ? $data->creator->name : '-' }}</td>
                        </tr>
                        <tr>
                            <th style="vertical-align:top;">Catatan</th>
                            <td colspan="3">
                                <textarea id="notes-textarea" class="form-control" rows="3" style="resize:vertical;">{{ $data->notes }}</textarea>
                                <small id="notes-saved" class="text-muted" style="display:none;">Tersimpan</small>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Ringkasan --}}
            <div class="row" id="ringkasan-row" style="margin-bottom:16px;display:none;">
                <div class="col-md-4">
                    <div class="panel panel-success" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <h2 style="margin:0;color:#3c763d;" id="jumlah-cukup">0</h2>
                            <p style="margin:4px 0 0;">Bahan Baku <strong>CUKUP</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel panel-danger" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <h2 style="margin:0;color:#a94442;" id="jumlah-kurang">0</h2>
                            <p style="margin:4px 0 0;">Bahan Baku <strong>KURANG</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel panel-success" id="panel-produksi" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <i id="icon-produksi" class="fa fa-check-circle" style="font-size:32px;color:#3c763d;"></i>
                            <p style="margin:4px 0 0;" id="text-produksi"><strong>Produksi Dapat Dimulai</strong></p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kalkulator Kebutuhan Bahan Baku Realtime --}}
            <div class="row">
                <div class="col-md-12">
                    @if ($formula && $formula->details->isNotEmpty())
                        <div class="panel panel-default">
                            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                                <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Bahan Baku</h3>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-pr"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian <span class="badge" id="bulk-pr-count" style="background:#fff;color:#f39c12;">0</span></button>
                                    <button type="button" class="btn btn-success btn-sm" id="btn-bulk-booking"><i class="fa fa-bookmark"></i> Ajukan Booking <span class="badge" id="bulk-booking-count" style="background:#fff;color:#00a65a;">0</span></button>
                                    <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-pr"><i class="fa fa-times"></i> Batalkan Pengajuan <span class="badge" id="bulk-cancel-pr-count" style="background:#fff;color:#dd4b39;">0</span></button>
                                    <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-booking"><i class="fa fa-unlock"></i> Batalkan Booking <span class="badge" id="bulk-cancel-booking-count" style="background:#fff;color:#dd4b39;">0</span></button>
                                    <button type="button" class="btn btn-info btn-sm" id="btn-bulk-konfirmasi"><i class="fa fa-comments"></i> Konfirmasi Gudang <span class="badge" id="bulk-konfirmasi-count" style="background:#fff;color:#31708f;">0</span></button>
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
                                                <th style="width:17%;"><i class="fa fa-cubes"></i> Sisa Stok {{ $data->uom ? $data->uom->symbol : 'gr' }}</th>
                                                <th style="width:9%;"><i class="fa fa-info-circle"></i> Status</th>
                                                <th style="width:11%;"><i class="fa fa-exclamation-triangle"></i> Kekurangan</th>
                                                <th class="col-aksi" style="width:13%;"><i class="fa fa-gears"></i> Aksi</th>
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
                                                    data-supplier-id="{{ $detail->supplier_id ?? '' }}"
                                                    data-uom="gr"
                                                    @if($hasBreakdown) data-has-breakdown="1" @endif
                                                    class="@if($hasBreakdown) has-breakdown-row @endif">
                                                    <td>
                                                    {{ $loop->iteration }}
                                                    @if($hasBreakdown)
                                                        <span class="breakdown-toggle" data-master-id="{{ $masterId }}" style="cursor:pointer;color:#6f42c1;margin-left:4px;" title="Lihat komponen breakdown">
                                                            <i class="fa fa-chevron-right breakdown-arrow open" style="transition:transform .2s;"></i>
                                                        </span>
                                                    @endif
                                                    </td>
                                                    <td class="col-nama">
                                                    <strong>{{ $detail->ingredientMaster ? $detail->ingredientMaster->name : '-' }}</strong>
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
                                                @if($hasBreakdown)
                                                    @foreach($breakdownMap[$masterId] as $techBreakdown)
                                                        @foreach($techBreakdown['breakdowns'] as $bd)
                                                    <tr class="breakdown-sub-row" data-master-id="{{ $masterId }}" style="background:#f9f5ff;">
                                                        <td></td>
                                                        <td class="col-nama" style="padding-left:40px;">
                                                            <span style="color:#6f42c1;margin-right:4px;font-weight:bold;">↳</span>
                                                            <strong style="color:#6f42c1;">{{ strtoupper($bd['child_name']) }}</strong>
                                                            <br><small class="text-muted"><i class="fa fa-building"></i> {{ $bd['child_supplier'] }}</small>
                                                        </td>
                                                        <td>
                                                            <strong>{{ rtrim(rtrim(number_format($bd['percentage'], 3, ',', '.'), '0'), ',') }}%</strong>
                                                        </td>
                                                        <td class="col-kebutuhan">{{ fmt_qty($bd['kebutuhan']) }} gr</td>
                                                        <td class="col-stok">
                                                            @if($bd['stok_tersedia'] > 0)
                                                                <span class="text-success">{{ fmt_qty($bd['stok_tersedia']) }} gr</span>
                                                            @else
                                                                <span class="text-muted">0 gr</span>
                                                            @endif
                                                        </td>
                                                        <td class="col-status">
                                                            @if($bd['status'] === 'CUKUP')
                                                                <span class="label label-success">CUKUP</span>
                                                            @else
                                                                <span class="label label-danger">KURANG</span>
                                                            @endif
                                                        </td>
                                                        <td class="col-kekurangan">
                                                            @if($bd['kekurangan'] > 0)
                                                                <span class="text-danger">{{ fmt_qty($bd['kekurangan']) }} gr</span>
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td class="col-aksi">
                                                            @if($bd['status'] === 'KURANG' && $bd['kekurangan'] > 0)
                                                                <div style="display:flex;gap:3px;align-items:center;">
                                                                    @if($bd['pr_submitted'])
                                                                        <button type="button" class="btn btn-info btn-xs btn-pr-progress"
                                                                            data-pr-item-id="{{ $bd['pr_item_id'] }}"
                                                                            data-nama="{{ strtoupper($bd['child_name']) }}"
                                                                            title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>
                                                                        @if(!$bd['po_sent'])
                                                                            <button type="button" class="btn btn-danger btn-xs btn-batalkan"
                                                                                data-detail-id="{{ -$bd['child_id'] }}"><i class="fa fa-times"></i> Batalkan</button>
                                                                        @endif
                                                                        <button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang"
                                                                            data-detail-id="{{ -$bd['child_id'] }}"
                                                                            data-nama="{{ strtoupper($bd['child_name']) }}"
                                                                            data-qty="{{ $bd['kekurangan'] }}"
                                                                            data-qty-kebutuhan="{{ $bd['kebutuhan'] }}"
                                                                            data-stok-tersedia="{{ $bd['stok_tersedia'] ?? 0 }}"
                                                                            data-supplier="{{ $bd['child_supplier'] }}"
                                                                            title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> Konfirmasi Gudang</button>
                                                                    @else
                                                                        <button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang"
                                                                            data-detail-id="{{ -$bd['child_id'] }}"
                                                                            data-nama="{{ strtoupper($bd['child_name']) }}"
                                                                            data-qty="{{ $bd['kekurangan'] }}"
                                                                            data-qty-kebutuhan="{{ $bd['kebutuhan'] }}"
                                                                            data-stok-tersedia="{{ $bd['stok_tersedia'] ?? 0 }}"
                                                                            data-supplier="{{ $bd['child_supplier'] }}"
                                                                            title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> Konfirmasi Gudang</button>
                                                                        <button type="button" class="btn btn-warning btn-xs btn-ajukan"
                                                                            data-detail-id="{{ -$bd['child_id'] }}"
                                                                            data-supplier-id=""
                                                                            data-qty="{{ $bd['kekurangan'] }}"
                                                                            data-nama="{{ strtoupper($bd['child_name']) }}"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian</button>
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

{{-- ===== MODAL CAPTURE RESULT ===== --}}
<div class="modal fade" id="modal-capture" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-camera"></i> Hasil Capture Kalkulator</h4>
            </div>
            <div class="modal-body text-center" style="max-height:70vh;overflow-y:auto;">
                <div id="capture-loading" class="text-center" style="padding:40px;">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                    <p>Memproses...</p>
                </div>
                <div id="capture-result" style="display:none;">
                    <img id="capture-image" src="" alt="Capture Result" style="max-width:100%;border:1px solid #ddd;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.1);">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="btn-capture-download">
                    <i class="fa fa-download"></i> Download
                </button>
                <button type="button" class="btn btn-info" id="btn-capture-copy">
                    <i class="fa fa-copy"></i> Copy Image
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script>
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

        // Breakdown toggle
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
                        namaCell.find('strong').after(' <span class="badge badge-sample" style="background:#8e44ad;color:#fff;font-size:9px;vertical-align:middle;margin-left:4px;">SAMPLE</span>');
                    }

                    $(this).find('.col-kebutuhan').text(detail.qty_kebutuhan_formatted + ' gr');

                    var stokHtml = '';
                    if (detail.is_unlimited) {
                        stokHtml = '<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>';
                        $(this).find('.col-stok').html(stokHtml);
                    } else if (detail.is_booked) {
                        stokHtml = '';
                        if (detail.booked_pending_qty > 0) {
                            stokHtml += '<span class="text-success"><i class="fa fa-lock"></i> <strong>' + detail.booked_pending_qty_formatted + ' gr dibooking</strong></span>';
                            if (detail.booked_pending_details && detail.booked_pending_details.length > 0) {
                                $.each(detail.booked_pending_details, function(bi, bd) {
                                    stokHtml += '<br><small class="text-muted" style="font-size:10px;">' + bd.batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                                });
                            }
                        }
                        if (detail.booked_consumed_qty > 0) {
                            if (stokHtml) stokHtml += '<br>';
                            stokHtml += '<span class="text-info"><i class="fa fa-check-circle"></i> <strong>' + detail.booked_consumed_qty_formatted + ' gr diturunkan</strong></span>';
                            if (detail.booked_consumed_details && detail.booked_consumed_details.length > 0) {
                                $.each(detail.booked_consumed_details, function(bi, bd) {
                                    stokHtml += '<br><small class="text-muted" style="font-size:10px;">' + bd.batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                                });
                            }
                        }
                        $(this).find('.col-stok').html(stokHtml);
                    } else if (detail.is_partially_booked) {
                        stokHtml = '';
                        if (detail.booked_pending_qty > 0) {
                            stokHtml += '<span class="text-success"><i class="fa fa-lock"></i> <strong>' + detail.booked_pending_qty_formatted + ' gr dibooking</strong></span>';
                            $.each(detail.booked_pending_details || [], function(bi, bd) {
                                stokHtml += '<br><small class="text-muted" style="font-size:10px;">' + bd.batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                            });
                        }
                        if (detail.booked_consumed_qty > 0) {
                            if (stokHtml) stokHtml += '<br>';
                            stokHtml += '<span class="text-info"><i class="fa fa-check-circle"></i> <strong>' + detail.booked_consumed_qty_formatted + ' gr diturunkan</strong></span>';
                            $.each(detail.booked_consumed_details || [], function(bi, bd) {
                                stokHtml += '<br><small class="text-muted" style="font-size:10px;">' + bd.batch_number + ' — ' + bd.qty_formatted + ' gr</small>';
                            });
                        }
                        if (detail.stok_gudang > 0) {
                            if (stokHtml) stokHtml += '<br>';
                            stokHtml += '<span class="text-success">Sisa gudang: ' + detail.stok_gudang_formatted + '</span>';
                        }
                        $(this).find('.col-stok').html(stokHtml);
                    } else if (detail.stok_gudang > 0) {
                        stokHtml = '<span class="text-success">' + detail.stok_gudang_formatted + '</span>';
                        $(this).find('.col-stok').html(stokHtml);
                    } else {
                        $(this).find('.col-stok').html('<span class="text-muted">' + detail.stok_gudang_formatted + '</span>');
                    }

                    if (detail.is_booked) {
                        $(this).find('.col-status').html('<span class="label label-success">SUDAH DIBOOKING</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-muted">-</span>');
                        if (detail.booked_consumed_qty > 0) {
                            $(this).find('.col-aksi').html('<span class="text-muted"><i class="fa fa-check-circle text-info"></i> Telah diturunkan</span>');
                        } else {
                            $(this).find('.col-aksi').html(
                                '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' + id + '"><i class="fa fa-times"></i> Batal Booking</button>'
                            );
                        }
                    } else if (detail.is_partially_booked) {
                        var statusPartialHtml = '<span class="label label-info">BOOKING SEBAGIAN</span>';
                        if (detail.pr_submitted) {
                            statusPartialHtml = '<span class="label label-warning">DIAJUKAN</span> <span class="label label-info">BOOKING SEBAGIAN</span>';
                        }
                        $(this).find('.col-status').html(statusPartialHtml);
                        $(this).find('.col-kekurangan').html(detail.selisih_kekurangan > 0 ? '<span class="text-danger">' + detail.selisih_kekurangan_formatted + '</span>' : '<span class="text-muted">-</span>');

                        var suppIdPartial = $(this).data('supplier-id');
                        var namaPartial = $(this).find('strong').first().text().trim();
                        var suppNamePartial = detail.supplier || '-';
                        var maxTopUp = detail.sisa_kebutuhan !== null && detail.sisa_kebutuhan !== undefined ? detail.sisa_kebutuhan : detail.selisih_kekurangan;
                        if (detail.stok_gudang !== null && detail.stok_gudang !== undefined) {
                            maxTopUp = Math.min(maxTopUp, detail.stok_gudang);
                        }
                        var aksiHtml = '<div style="display:flex;gap:3px;align-items:center;flex-wrap:wrap;">';
                        aksiHtml += '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' + id + '"><i class="fa fa-times"></i> Batal Booking</button>';
                        if (detail.stok_gudang > 0) {
                            aksiHtml += '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + id + '" data-max="' + maxTopUp + '" data-stok="' + (detail.stok_gudang || 0) + '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking</button>';
                        }
                        if (!detail.pr_submitted && detail.selisih_kekurangan > 0) {
                            aksiHtml += '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' + id + '" data-supplier-id="' + suppIdPartial + '" data-qty="' + detail.selisih_kekurangan + '" data-nama="' + namaPartial + '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ? '<span class="badge">' + detail.pr_count + '</span> ' : '') + 'Ajukan Pembelian</button>';
                        }
                        if (detail.selisih_kekurangan > 0) {
                            aksiHtml += '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + id + '" data-nama="' + namaPartial + '" data-qty="' + detail.selisih_kekurangan + '" data-qty-kebutuhan="' + detail.qty_kebutuhan + '" data-stok-tersedia="' + (detail.stok_gudang || 0) + '" data-supplier="' + suppNamePartial + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail.action_requests && detail.action_requests.total ? '<span class="badge">' + detail.action_requests.total + '</span> ' : '') + 'Konfirmasi Gudang</button>';
                        }
                        if (detail.pr_submitted) {
                            aksiHtml += '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' + detail.pr_item_id + '" data-nama="' + namaPartial + '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>';
                            if (!detail.po_sent) {
                                aksiHtml += '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' + id + '"><i class="fa fa-times"></i> Batalkan</button>';
                            }
                        }
                        aksiHtml += '</div>';
                        $(this).find('.col-aksi').html(aksiHtml);
                    } else if (detail.pr_submitted && detail.status_ketersediaan === 'CUKUP') {
                        $(this).find('.col-status').html('<span class="label label-warning">DIAJUKAN</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-muted">-</span>');
                        $(this).find('.col-aksi').html(
                            '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + id + '" title="Bahan sudah ready di gudang, silakan booking"><i class="fa fa-bookmark"></i> Ajukan Booking</button>'
                        );
                    } else if (detail.pr_submitted) {
                        $(this).find('.col-status').html('<span class="label label-warning">DIAJUKAN</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-danger">' + detail.selisih_kekurangan_formatted + '</span>');
                        var namaPr = $(this).find('strong').first().text().trim();
                        var suppNamePr = detail.supplier || '-';
                        var btnBatalkan = detail.po_sent ? '' :
                            '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' + id + '"><i class="fa fa-times"></i> Batalkan</button>';
                        var maxBookingSebagian = Math.min(detail.qty_kebutuhan || 0, detail.stok_gudang || 0);
                        var btnBookingSebagian = (detail.stok_gudang > 0 && !detail.is_unlimited) ?
                            '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + id + '" data-max="' + maxBookingSebagian + '" data-stok="' + detail.stok_gudang + '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking Sebagian</button>' : '';
                        var btnKonfirmasi = detail.selisih_kekurangan > 0 ?
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + id + '" data-nama="' + namaPr + '" data-qty="' + detail.selisih_kekurangan + '" data-qty-kebutuhan="' + detail.qty_kebutuhan + '" data-stok-tersedia="' + (detail.stok_gudang || 0) + '" data-supplier="' + suppNamePr + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail.action_requests && detail.action_requests.total ? '<span class="badge">' + detail.action_requests.total + '</span> ' : '') + 'Konfirmasi Gudang</button>' : '';
                        $(this).find('.col-aksi').html(
                            '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' + detail.pr_item_id + '" data-nama="' + namaPr + '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>' +
                            btnBatalkan +
                            btnBookingSebagian +
                            btnKonfirmasi +
                            '</div>'
                        );
                    } else if (detail.is_unlimited || detail.status_ketersediaan === 'CUKUP') {
                        $(this).find('.col-status').html('<span class="label label-success">' + (detail.is_unlimited ? 'UNLIMITED' : 'CUKUP') + '</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-muted">-</span>');
                        if (detail.is_unlimited) {
                            $(this).find('.col-aksi').html('<span class="text-muted">-</span>');
                        } else {
                            $(this).find('.col-aksi').html(
                                '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + id + '"><i class="fa fa-bookmark"></i> Booking</button>'
                            );
                        }
                    } else {
                        $(this).find('.col-status').html('<span class="label label-danger">KURANG</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-danger">' + detail.selisih_kekurangan_formatted + '</span>');

                        var stokHtml = '<span class="text-danger">' + detail.stok_gudang_formatted + '</span>';
                        $(this).find('.col-stok').html(stokHtml);

                        var suppId = $(this).data('supplier-id');
                        var suppName = detail.supplier || '-';
                        var qtyKek = detail.selisih_kekurangan;
                        var nama = $(this).find('strong').first().text().trim();
                        var maxBookingSebagian = Math.min(detail.qty_kebutuhan || 0, detail.stok_gudang || 0);
                        $(this).find('.col-aksi').html(
                            '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + id + '" data-nama="' + nama + '" data-qty="' + qtyKek + '" data-qty-kebutuhan="' + detail.qty_kebutuhan + '" data-stok-tersedia="' + detail.stok_gudang + '" data-supplier="' + suppName + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail.action_requests && detail.action_requests.total ? '<span class="badge">' + detail.action_requests.total + '</span> ' : '') + 'Konfirmasi Gudang</button>' +
                            (detail.stok_gudang > 0 ? '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + id + '" data-max="' + maxBookingSebagian + '" data-stok="' + detail.stok_gudang + '" title="Booking semua stok yang tersedia"><i class="fa fa-bookmark"></i> Booking Sebagian</button>' : '') +
                            '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' + id + '" data-supplier-id="' + suppId + '" data-qty="' + qtyKek + '" data-nama="' + nama + '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ? '<span class="badge">' + detail.pr_count + '</span> ' : '') + 'Ajukan Pembelian</button>' +
                            '</div>'
                        );
                    }
                });

                // Update breakdown sub-rows and parent actions from AJAX response
                $('#preview-tbody tr.has-breakdown-row').each(function() {
                    var parentRow = $(this);
                    var detailId = parentRow.data('detail-id');
                    var detail = res.details.find(function(d) { return d.id == detailId; });
                    if (!detail || !detail.breakdown) return;

                    var masterId = parentRow.data('ingredient-id');
                    var bp = detail.breakdown.parent;
                    var bc = detail.breakdown.children;

                    // Update parent row status & kekurangan using parent data
                    if (bp.status_ketersediaan === 'KURANG') {
                        parentRow.find('.col-status').html('<span class="label label-danger">KURANG</span>');
                        parentRow.find('.col-kekurangan').html('<span class="text-danger">' + bp.selisih_kekurangan_formatted + '</span>');
                    } else if (bp.is_unlimited || bp.status_ketersediaan === 'CUKUP') {
                        parentRow.find('.col-status').html('<span class="label label-success">' + (bp.is_unlimited ? 'UNLIMITED' : 'CUKUP') + '</span>');
                        parentRow.find('.col-kekurangan').html('<span class="text-muted">-</span>');
                    }

                    // Update parent row action buttons
                    var suppId = parentRow.data('supplier-id');
                    var nama = parentRow.find('strong').first().text().trim();
                    var aksiHtml = '';
                    if (bp.status_ketersediaan === 'KURANG') {
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + detailId + '" data-nama="' + nama + '" data-qty="' + bp.selisih_kekurangan + '" data-qty-kebutuhan="' + bp.qty_kebutuhan + '" data-stok-tersedia="' + (bp.stok_gudang || 0) + '" data-supplier="' + (detail.supplier || '-') + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail.action_requests && detail.action_requests.total ? '<span class="badge">' + detail.action_requests.total + '</span> ' : '') + 'Konfirmasi Gudang</button>' +
                            '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' + detailId + '" data-supplier-id="' + suppId + '" data-qty="' + bp.selisih_kekurangan + '" data-nama="' + nama + '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ? '<span class="badge">' + detail.pr_count + '</span> ' : '') + 'Ajukan Pembelian</button>' +
                            '</div>';
                    } else if (bp.is_booked) {
                        if (bp.booked_consumed_qty > 0) {
                            aksiHtml = '<span class="text-muted"><i class="fa fa-check-circle text-info"></i> Telah diturunkan</span>';
                        } else {
                            aksiHtml = '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' + detailId + '"><i class="fa fa-times"></i> Batal Booking</button>';
                        }
                    } else if (bp.is_partially_booked) {
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;flex-wrap:wrap;">';
                        aksiHtml += '<button type="button" class="btn btn-danger btn-xs btn-batal-booking" data-detail-id="' + detailId + '"><i class="fa fa-times"></i> Batal Booking</button>';
                        if ((bp.stok_gudang || 0) > 0) {
                            aksiHtml += '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + detailId + '" title="Booking stok tersedia"><i class="fa fa-bookmark"></i> Booking</button>';
                        }
                        if (!bp.pr_submitted && bp.selisih_kekurangan > 0) {
                            aksiHtml += '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' + detailId + '" data-supplier-id="' + suppId + '" data-qty="' + bp.selisih_kekurangan + '" data-nama="' + nama + '"><i class="fa fa-shopping-cart"></i> ' + (detail.pr_count > 0 ? '<span class="badge">' + detail.pr_count + '</span> ' : '') + 'Ajukan Pembelian</button>';
                        }
                        if (bp.selisih_kekurangan > 0) {
                            aksiHtml += '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + detailId + '" data-nama="' + nama + '" data-qty="' + bp.selisih_kekurangan + '" data-qty-kebutuhan="' + bp.qty_kebutuhan + '" data-stok-tersedia="' + (bp.stok_gudang || 0) + '" data-supplier="' + (detail.supplier || '-') + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail.action_requests && detail.action_requests.total ? '<span class="badge">' + detail.action_requests.total + '</span> ' : '') + 'Konfirmasi Gudang</button>';
                        }
                        aksiHtml += '</div>';
                    } else if (bp.pr_submitted && bp.status_ketersediaan === 'CUKUP') {
                        aksiHtml = '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + detailId + '" title="Bahan sudah ready di gudang, silakan booking"><i class="fa fa-bookmark"></i> Ajukan Booking</button>';
                    } else if (bp.pr_submitted) {
                        var btnKonfirmasiPr = bp.selisih_kekurangan > 0 ?
                            '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + detailId + '" data-nama="' + nama + '" data-qty="' + bp.selisih_kekurangan + '" data-qty-kebutuhan="' + bp.qty_kebutuhan + '" data-stok-tersedia="' + (bp.stok_gudang || 0) + '" data-supplier="' + (detail.supplier || '-') + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + (detail.action_requests && detail.action_requests.total ? '<span class="badge">' + detail.action_requests.total + '</span> ' : '') + 'Konfirmasi Gudang</button>' : '';
                        aksiHtml = '<div style="display:flex;gap:3px;align-items:center;">' +
                            '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' + bp.pr_item_id + '" data-nama="' + nama + '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>';
                        if (!bp.po_sent) {
                            aksiHtml += '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' + detailId + '"><i class="fa fa-times"></i> Batalkan</button>';
                        }
                        aksiHtml += btnKonfirmasiPr + '</div>';
                    } else if (bp.status_ketersediaan === 'CUKUP') {
                        aksiHtml = '<button type="button" class="btn btn-success btn-xs btn-booking" data-detail-id="' + detailId + '"><i class="fa fa-bookmark"></i> Booking</button>';
                    }
                    parentRow.find('.col-aksi').html(aksiHtml);

                    // Remove existing breakdown sub-rows for this parent
                    $('#preview-tbody tr.breakdown-sub-row[data-master-id="' + masterId + '"]').remove();

                    // Insert new breakdown sub-rows after the parent row
                    var insertAfter = parentRow;
                    var isOpen = breakdownOpenState[masterId] !== false;
                    $.each(bc, function(i, bd) {
                        var statusClass = bd.status === 'CUKUP' ? 'success' : 'danger';
                        var stokDisplay = bd.is_unlimited
                            ? '<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>'
                            : (bd.stock > 0 ? '<span class="text-success">' + bd.stock_formatted + ' gr</span>' : '<span class="text-muted">0</span>');
                        var childDetailId = -bd.child_ingredient_id;
                        var childAksi = '';
                        if (bd.status === 'KURANG' && bd.kekurangan > 0) {
                            if (bd.pr_submitted) {
                                var badgeHtml = bd.action_requests && bd.action_requests.total ? '<span class="badge">' + bd.action_requests.total + '</span> ' : '';
                                childAksi = '<div style="display:flex;gap:3px;align-items:center;">' +
                                    '<button type="button" class="btn btn-info btn-xs btn-pr-progress" data-pr-item-id="' + bd.pr_item_id + '" data-nama="' + bd.child_name.toUpperCase() + '" title="Lihat Progress"><i class="fa fa-history"></i> Progress</button>';
                                if (!bd.po_sent) {
                                    childAksi += '<button type="button" class="btn btn-danger btn-xs btn-batalkan" data-detail-id="' + childDetailId + '"><i class="fa fa-times"></i> Batalkan</button>';
                                }
                                childAksi += '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + childDetailId + '" data-nama="' + bd.child_name.toUpperCase() + '" data-qty="' + bd.kekurangan + '" data-qty-kebutuhan="' + bd.kebutuhan + '" data-stok-tersedia="' + (bd.stock || 0) + '" data-supplier="' + bd.child_supplier + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + badgeHtml + 'Konfirmasi Gudang</button>' +
                                    '</div>';
                            } else {
                                var badgeHtml = bd.action_requests && bd.action_requests.total ? '<span class="badge">' + bd.action_requests.total + '</span> ' : '';
                                var prBadgeHtml = bd.pr_count > 0 ? '<span class="badge">' + bd.pr_count + '</span> ' : '';
                                childAksi = '<div style="display:flex;gap:3px;align-items:center;">' +
                                    '<button type="button" class="btn btn-info btn-xs btn-konfirmasi-gudang" data-detail-id="' + childDetailId + '" data-nama="' + bd.child_name.toUpperCase() + '" data-qty="' + bd.kekurangan + '" data-qty-kebutuhan="' + bd.kebutuhan + '" data-stok-tersedia="' + (bd.stock || 0) + '" data-supplier="' + bd.child_supplier + '" title="Konfirmasi ke Gudang"><i class="fa fa-comments"></i> ' + badgeHtml + 'Konfirmasi Gudang</button>' +
                                    '<button type="button" class="btn btn-warning btn-xs btn-ajukan" data-detail-id="' + childDetailId + '" data-supplier-id="" data-qty="' + bd.kekurangan + '" data-nama="' + bd.child_name.toUpperCase() + '"><i class="fa fa-shopping-cart"></i> ' + prBadgeHtml + 'Ajukan Pembelian</button>' +
                                    '</div>';
                            }
                        }
                        var subRow = $(
                            '<tr class="breakdown-sub-row" data-master-id="' + masterId + '" style="background:#f9f5ff;' + (isOpen ? '' : 'display:none;') + '">' +
                                '<td></td>' +
                                '<td class="col-nama" style="padding-left:40px;">' +
                                    '<span style="color:#6f42c1;margin-right:4px;font-weight:bold;">↳</span>' +
                                    '<strong style="color:#6f42c1;">' + bd.child_name.toUpperCase() + '</strong>' +
                                    '<br><small class="text-muted"><i class="fa fa-building"></i> ' + bd.child_supplier + '</small>' +
                                '</td>' +
                                '<td><strong>' + formatNum(bd.percentage) + '%</strong></td>' +
                                '<td class="col-kebutuhan">' + bd.kebutuhan_formatted + ' gr</td>' +
                                '<td class="col-stok">' + stokDisplay + '</td>' +
                                '<td class="col-status"><span class="label label-' + statusClass + '">' + bd.status + '</span></td>' +
                                '<td class="col-kekurangan">' + (bd.kekurangan > 0 ? '<span class="text-danger">' + bd.kekurangan_formatted + ' gr</span>' : '<span class="text-muted">-</span>') + '</td>' +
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

                var cukup = res.details.filter(function(d) { return d.status_ketersediaan === 'CUKUP'; }).length;
                var kurang = res.details.filter(function(d) { return d.status_ketersediaan === 'KURANG'; }).length;
                var eligiblePr = res.details.filter(function(d) { return d.status_ketersediaan === 'KURANG' && !d.pr_submitted; }).length;
                var eligibleBooking = res.details.filter(function(d) { return (d.status_ketersediaan === 'CUKUP' || d.status_ketersediaan === 'KURANG') && !d.is_unlimited && !d.is_booked && d.stok_gudang > 0; }).length;
                var eligibleCancelPr = res.details.filter(function(d) { return d.pr_submitted && !d.po_sent && d.status_ketersediaan !== 'CUKUP'; }).length;
                var eligibleCancelBooking = res.details.filter(function(d) { return d.booked_pending_qty > 0; }).length;
                var eligibleKonfirmasi = res.details.filter(function(d) { return d.status_ketersediaan === 'KURANG'; }).length;
                $('#bulk-pr-count').text(eligiblePr);
                $('#bulk-booking-count').text(eligibleBooking);
                $('#bulk-cancel-pr-count').text(eligibleCancelPr);
                $('#bulk-cancel-booking-count').text(eligibleCancelBooking);
                $('#bulk-konfirmasi-count').text(eligibleKonfirmasi);
                $('#jumlah-cukup').text(cukup);
                $('#jumlah-kurang').text(kurang);
                if (kurang === 0) {
                    $('#panel-produksi').removeClass('panel-danger').addClass('panel-success');
                    $('#icon-produksi').removeClass('fa-times-circle text-danger').addClass('fa-check-circle text-success').css('color', '#3c763d');
                    $('#text-produksi').html('<strong>Produksi Dapat Dimulai</strong>');
                } else {
                    $('#panel-produksi').removeClass('panel-success').addClass('panel-danger');
                    $('#icon-produksi').removeClass('fa-check-circle text-success').addClass('fa-times-circle text-danger').css('color', '#a94442');
                    $('#text-produksi').html('<strong>Produksi Belum Dapat Dimulai</strong>');
                }
                $('#ringkasan-row').show();
                lastPreviewData = res;
            });
        }

        // ===== BULK ACTIONS =====
        $('#btn-bulk-pr').on('click', function() {
            if (!lastPreviewData || !lastPreviewData.details) {
                Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
                return;
            }
            var eligible = lastPreviewData.details.filter(function(d) {
                return d.status_ketersediaan === 'KURANG' && !d.pr_submitted;
            });
            if (eligible.length === 0) {
                Swal.fire('Info', 'Tidak ada item yang perlu diajukan pembelian.', 'info');
                return;
            }

            var tbody = $('#bulk-pr-tbody').empty();
            $.each(eligible, function(i, d) {
                var previewRow = $('#preview-tbody tr[data-detail-id="' + d.id + '"]');
                var suppId = previewRow.data('supplier-id') || '';
                var tr = $('<tr>');
                tr.append('<td>' + (i + 1) + '</td>');
                tr.append('<td><input type="hidden" name="items[' + i + '][detail_id]" value="' + d.id + '"><strong>' + d.nama_bahan + '</strong></td>');
                tr.append('<td>' + d.selisih_kekurangan_formatted + ' gr</td>');
                tr.append('<td><input type="number" name="items[' + i + '][qty]" class="form-control input-sm" value="' + d.selisih_kekurangan + '" step="0.001" min="0.001" style="width:120px;" required></td>');
                tr.append('<td><select name="items[' + i + '][supplier_id]" class="form-control input-sm bulk-pr-supplier" style="width:100%;" data-ing-master-id="' + (d.ingredient_master_id || '') + '" data-selected-supplier="' + suppId + '"><option value="">-- Pilih --</option></select></td>');
                tbody.append(tr);
            });

            $('#modal-bulk-pr').modal('show');
            // Load suppliers via AJAX for each row
            $('.bulk-pr-supplier').each(function() {
                var sel = $(this);
                var ingMasterId = sel.data('ing-master-id');
                if (ingMasterId) {
                    $.get('{{ route("ppic.material-check.get-suppliers", $data->id) }}', {
                        ingredient_master_id: ingMasterId
                    }, function(res) {
                        if (res.suppliers) {
                            $.each(res.suppliers, function(j, s) {
                                sel.append('<option value="' + s.id + '">' + s.text + '</option>');
                            });
                            var selected = sel.data('selected-supplier');
                            if (selected && res.suppliers.some(function(s) { return s.id == selected; })) {
                                sel.val(selected);
                            } else if (res.suppliers.length === 1) {
                                sel.val(res.suppliers[0].id);
                            }
                        }
                    });
                }
            });
        });

        $('#btn-bulk-booking').on('click', function() {
            if (!lastPreviewData || !lastPreviewData.details) {
                Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
                return;
            }
            var eligible = lastPreviewData.details.filter(function(d) {
                return (d.status_ketersediaan === 'CUKUP' || d.status_ketersediaan === 'KURANG') && !d.is_unlimited && !d.is_booked && d.stok_gudang > 0;
            });
            if (eligible.length === 0) {
                Swal.fire('Info', 'Tidak ada item yang bisa dibooking.', 'info');
                return;
            }

            var uom = lastPreviewData.uom || 'gr';
            var tbody = $('#bulk-booking-tbody').empty();
            $.each(eligible, function(i, d) {
                var targetQty = (d.status_ketersediaan === 'CUKUP' && !d.is_partially_booked) ? parseFloat(d.qty_kebutuhan) : Math.min(parseFloat(d.selisih_kekurangan) || 0, parseFloat(d.stok_gudang) || 0);
                targetQty = parseFloat(targetQty.toFixed(3));
                var tr = $('<tr data-detail-id="' + d.id + '" data-ing-master-id="' + (d.ingredient_master_id || '') + '" data-qty-kebutuhan="' + targetQty + '">');
                tr.append('<td class="bulk-idx">' + (i + 1) + '</td>');
                tr.append('<td><strong>' + d.nama_bahan + '</strong></td>');
                tr.append('<td class="bulk-kebutuhan">' + formatNum(targetQty) + ' ' + uom + '</td>');
                tr.append('<td class="bulk-batch-info"><span class="text-muted"><i class="fa fa-spinner fa-pulse"></i> Mencari batch...</span></td>');
                tr.append('<td class="bulk-qty"></td>');
                tr.append('<td class="bulk-sisa"></td>');
                tr.append('<td class="bulk-status"><span class="label label-warning">Pending</span></td>');
                tbody.append(tr);
            });

            var modal = $('#modal-bulk-booking');
            modal.modal('show');
            $('#btn-submit-bulk-booking').prop('disabled', true);

            // Cascade each item sequentially
            var idx = 0;
            var totalDetail = eligible.length;
            function cascadeNext() {
                if (idx >= totalDetail) {
                    $('#bulk-booking-loading').hide();
                    $('#btn-submit-bulk-booking').prop('disabled', false);
                    return;
                }
                var row = tbody.find('tr').eq(idx);
                var detailId = row.data('detail-id');
                var ingMasterId = row.data('ing-master-id');
                var qtyKebutuhan = row.data('qty-kebutuhan');

                $.get('{{ route("ppic.material-check.get-batches-cascade") }}', {
                    ingredient_master_id: ingMasterId
                }, function(res) {
                    if (res.success === false || !res.batches || res.batches.length === 0) {
                        row.find('.bulk-batch-info').html('<span class="text-danger">Batch tidak tersedia</span>');
                        row.find('.bulk-status').html('<span class="label label-danger">Gagal</span>');
                        idx++;
                        cascadeNext();
                        return;
                    }

                    var allBatches = res.batches;
                    var remaining = qtyKebutuhan;
                    var dataBatches = [];
                    var batchInfo = '';
                    var totalTaken = 0;

                    for (var bi = 0; bi < allBatches.length && remaining > 0; bi++) {
                        var b = allBatches[bi];
                        var avail = parseFloat(b.qty_available) || 0;
                        if (avail <= 0) continue;

                        var take = Math.min(avail, remaining);
                        take = parseFloat(take.toFixed(3));
                        if (take <= 0) continue;

                        if (dataBatches.length > 0) batchInfo += '<br>';
                        var bn = b.text.split(' —')[0];
                        batchInfo += '<small>' + bn + ' — ' + formatNum(take) + ' ' + uom + '</small>';
                        dataBatches.push({ stock_id: b.id, qty: take });
                        totalTaken += take;
                        remaining -= take;
                        remaining = parseFloat(remaining.toFixed(3));
                    }

                    row.find('.bulk-batch-info').html(batchInfo || '<span class="text-danger">Tidak ada batch</span>');
                    row.find('.bulk-qty').text(formatNum(totalTaken) + ' ' + uom);

                    var sisaStok = 0;
                    if (dataBatches.length > 0) {
                        var lastStockId = dataBatches[dataBatches.length - 1].stock_id;
                        var lastBatch = null;
                        for (var bi = 0; bi < allBatches.length; bi++) {
                            if (parseInt(allBatches[bi].id) === parseInt(lastStockId)) {
                                lastBatch = allBatches[bi];
                                break;
                            }
                        }
                        if (lastBatch) {
                            var lastAvail = parseFloat(lastBatch.qty_available) || 0;
                            var lastTaken = dataBatches[dataBatches.length - 1].qty;
                            sisaStok = lastAvail - lastTaken;
                        }
                    }

                    if (remaining > 0) {
                        row.find('.bulk-sisa').html('<span class="text-warning">Kurang ' + formatNum(remaining) + ' ' + uom + '</span>');
                        row.find('.bulk-status').html('<span class="label label-warning">Kurang</span>');
                    } else {
                        row.find('.bulk-sisa').text(formatNum(sisaStok) + ' ' + uom);
                        row.find('.bulk-status').html('<span class="label label-success">Siap</span>');
                    }
                    row.data('batches', dataBatches);
                }).always(function() {
                    idx++;
                    cascadeNext();
                });
            }

            $('#bulk-booking-loading').show();
            cascadeNext();
        });

        // Bulk PR form submit
        $('#form-bulk-pr').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('[type="submit"]');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

            $.ajax({
                url: '{{ route("ppic.material-check.bulk-purchase-request", $data->id) }}',
                method: 'POST',
                data: form.serialize(),
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Berhasil', res.message, 'success').then(function() {
                            $('#modal-bulk-pr').modal('hide');
                            calculatePreview();
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Ajukan Semua');
                }
            });
        });

        // Bulk Booking form submit
        $('#form-bulk-booking').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('[type="submit"]');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

            var items = [];
            $('#bulk-booking-tbody tr').each(function() {
                var row = $(this);
                var batches = row.data('batches');
                var detailId = row.data('detail-id');
                if (batches && batches.length > 0) {
                    items.push({
                        formula_detail_id: detailId,
                        batches: batches
                    });
                }
            });

            if (items.length === 0) {
                Swal.fire('Info', 'Tidak ada item siap untuk dibooking.', 'info');
                btn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
                return;
            }

            $.ajax({
                url: '{{ route("ppic.material-check.bulk-booking", $data->id) }}',
                method: 'POST',
                data: JSON.stringify({
                    _token: '{{ csrf_token() }}',
                    items: items,
                    keterangan: form.find('[name="keterangan"]').val()
                }),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Berhasil', res.message, 'success').then(function() {
                            $('#modal-bulk-booking').modal('hide');
                            calculatePreview();
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
                }
            });
        });

        // ===== BULK CANCEL =====
        $('#btn-bulk-cancel-pr').on('click', function() {
            if (!lastPreviewData || !lastPreviewData.details) {
                Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
                return;
            }
            var eligible = lastPreviewData.details.filter(function(d) {
                return d.pr_submitted && !d.po_sent && d.status_ketersediaan !== 'CUKUP';
            });
            if (eligible.length === 0) {
                Swal.fire('Info', 'Tidak ada pengajuan yang bisa dibatalkan.', 'info');
                return;
            }

            var list = '<ul>';
            $.each(eligible, function(i, d) {
                list += '<li>' + d.nama_bahan + '</li>';
            });
            list += '</ul>';

            $('#bulk-cancel-title').html('<i class="fa fa-times"></i> Batalkan Pengajuan Pembelian');
            $('#bulk-cancel-info').html('<i class="fa fa-exclamation-triangle"></i> <strong>' + eligible.length + ' pengajuan</strong> berikut akan dibatalkan:');
            $('#bulk-cancel-items').html(list);
            $('#form-bulk-cancel').data('type', 'pr');
            $('#form-bulk-cancel').data('detail-ids', eligible.map(function(d) { return d.id; }));
            $('#btn-submit-bulk-cancel').html('<i class="fa fa-times"></i> Ya, Batalkan Semua');
            $('#modal-bulk-cancel').modal('show');
        });

        $('#btn-bulk-cancel-booking').on('click', function() {
            if (!lastPreviewData || !lastPreviewData.details) {
                Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
                return;
            }
            var eligible = lastPreviewData.details.filter(function(d) {
                return d.booked_pending_qty > 0;
            });
            if (eligible.length === 0) {
                Swal.fire('Info', 'Tidak ada booking yang bisa dibatalkan.', 'info');
                return;
            }

            var list = '<ul>';
            $.each(eligible, function(i, d) {
                list += '<li>' + d.nama_bahan + '</li>';
            });
            list += '</ul>';

            $('#bulk-cancel-title').html('<i class="fa fa-unlock"></i> Batalkan Booking Massal');
            $('#bulk-cancel-info').html('<i class="fa fa-exclamation-triangle"></i> <strong>' + eligible.length + ' booking</strong> berikut akan dibatalkan dan stok dikembalikan ke gudang:');
            $('#bulk-cancel-items').html(list);
            $('#form-bulk-cancel').data('type', 'booking');
            $('#form-bulk-cancel').data('detail-ids', eligible.map(function(d) { return d.id; }));
            $('#btn-submit-bulk-cancel').html('<i class="fa fa-unlock"></i> Ya, Batalkan Booking');
            $('#modal-bulk-cancel').modal('show');
        });

        $('#form-bulk-cancel').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var type = form.data('type');
            var detailIds = form.data('detail-ids');
            var btn = form.find('[type="submit"]');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

            var url = type === 'pr'
                ? '{{ route("ppic.material-check.bulk-cancel-purchase-request", $data->id) }}'
                : '{{ route("ppic.material-check.bulk-cancel-booking", $data->id) }}';

            $.ajax({
                url: url,
                method: 'POST',
                data: JSON.stringify({
                    _token: '{{ csrf_token() }}',
                    detail_ids: detailIds
                }),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Berhasil', res.message, 'success').then(function() {
                            $('#modal-bulk-cancel').modal('hide');
                            calculatePreview();
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="fa fa-times"></i> Ya, Batalkan Semua');
                }
            });
        });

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

        $('#btn-delete-show').on('click', function() {
            if (!lastPreviewData || !lastPreviewData.details) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Belum Siap',
                    text: 'Tunggu data selesai dimuat, lalu coba lagi.',
                    confirmButtonText: 'OK'
                });
                return;
            }

            var hasPr = lastPreviewData.details.some(function(d) { return d.pr_submitted; });
            var hasBooking = lastPreviewData.details.some(function(d) { return d.is_booked || d.booked_pending_qty > 0; });
            var hasConsumed = lastPreviewData.details.some(function(d) { return d.booked_consumed_qty > 0; });

            if (hasPr || hasBooking || hasConsumed) {
                var reasons = [];
                if (hasPr) reasons.push('pengajuan pembelian aktif');
                if (hasBooking) reasons.push('booking stok aktif');
                if (hasConsumed) reasons.push('bahan sudah diturunkan');
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Dapat Dihapus',
                    html: 'Cek ini tidak bisa dihapus karena masih memiliki:<br><br>' +
                        '<div style="text-align:left;display:inline-block;">' +
                        reasons.map(function(r) { return '<i class="fa fa-times text-danger"></i> ' + r; }).join('<br>') +
                        '</div><br><br>' +
                        'Batalkan semua pengajuan/booking terlebih dahulu.',
                    confirmButtonText: 'OK'
                });
                return;
            }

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
                    $('#form-delete-show').attr('action', '{{ route('ppic.material-check.destroy', $data->id) }}');
                    $('#form-delete-show').submit();
                }
            });
        });

        function hasActiveConstraints() {
            if (!lastPreviewData || !lastPreviewData.details) return false;
            return lastPreviewData.details.some(function(d) {
                return d.pr_submitted || d.is_booked || d.booked_pending_qty > 0 || d.booked_consumed_qty > 0;
            });
        }

        $('#btn-edit-show').on('click', function() {
            if (hasActiveConstraints()) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Dapat Diedit',
                    text: 'Tidak bisa mengubah qty produksi karena masih ada booking aktif atau pengajuan pembelian. Batalkan terlebih dahulu.',
                    confirmButtonText: 'OK'
                });
                return;
            }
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
                        else if (type === 'Nominal') ohText = formatNum(val) + ' {{ $data->uom ? $data->uom->symbol : 'gr' }}';
                        $('#view-overhead').html(type === 'None' ? '<span class="text-muted">' + ohText + '</span>' : ohText);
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

        $(document).on('click', '.btn-ajukan', function() {
            var id = $(this).data('detail-id');
            var suppId = $(this).data('supplier-id');
            var qty = $(this).data('qty');
            var nama = $(this).data('nama');
            $('#ajukan-detail-id').val(id);
            $('#ajukan-nama-title').text(nama);
            $('#ajukan-kekurangan-info').text(formatNum(qty));
            $('#ajukan-qty').val(qty);

            var ingId = $(this).closest('tr').data('ingredient-id');
            $('#ajukan-supplier').empty().append('<option value="">-- Pilih Supplier (Opsional) --</option>');
            if (ingId) {
                $.get('{{ route('ppic.material-check.get-suppliers', $data->id) }}', { ingredient_master_id: ingId }, function(res) {
                    if (res.suppliers && res.suppliers.length) {
                        $.each(res.suppliers, function(i, s) {
                            $('#ajukan-supplier').append('<option value="' + s.id + '">' + s.text + '</option>');
                        });
                        if (suppId) $('#ajukan-supplier').val(suppId);
                    }
                });
            }

            $('#form-ajukan').attr('action', '{{ route('ppic.material-check.create-purchase-request', $data->id) }}');
            $('#modal-ajukan').modal('show');
        });

        $(document).on('click', '.btn-konfirmasi-gudang', function() {
            var id = $(this).data('detail-id');
            var nama = $(this).data('nama');
            var qty = $(this).data('qty');
            var qtyKebutuhan = $(this).data('qty-kebutuhan');
            var stokTersedia = $(this).data('stok-tersedia');
            var supplier = $(this).data('supplier') || '-';
            $('#konfirmasi-detail-id').val(id);
            $('#konfirmasi-nama-bahan').text(nama);
            $('#konfirmasi-qty').text(formatNum(qty) + ' gr');
            $('#konfirmasi-qty-hidden').val(qty);
            $('#konfirmasi-notes').val('Mohon cek ketersediaan bahan berikut:\n\n*Bahan:* ' + nama + '\n*Supplier:* ' + supplier + '\n*Kebutuhan:* ' + formatNum(qtyKebutuhan) + ' gr\n*Kekurangan:* ' + formatNum(qty) + ' gr\n*Stok tersedia saat ini:* ' + formatNum(stokTersedia) + ' gr\n*Produk:* {{ $_prodDisplayModal }}\n*PO:* {{ $_poN }}\n\nTolong cek segera.');

            var $sel = $('#konfirmasi-receiver');
            $sel.empty().append('<option value="">-- Pilih Penerima --</option>');
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $sel.select2({
                dropdownParent: $('#modal-konfirmasi-gudang'),
                placeholder: '-- Pilih Penerima --',
                minimumInputLength: 0,
                ajax: {
                    url: '{{ route('discussion.users-by-division') }}',
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return { division_code: 'WHS', search: params.term, page: params.page || 1 };
                    },
                    processResults: function(res) {
                        return { results: res.results, pagination: res.pagination };
                    },
                    cache: true,
                },
            });

            // Cek status pengajuan yang sudah ada
            var $statusEl = $('#konfirmasi-status');
            $statusEl.hide().empty();
            $.get('{{ route("discussion.action-request.status") }}', {
                context_type: '{{ addslashes(get_class($data)) }}',
                context_id: '{{ $data->id }}',
                detail_id: id,
            }, function(res) {
                if (res.actions && res.actions.length) {
                    var html = '<div style="border:1px solid #ddd;border-radius:4px;padding:8px;margin-bottom:8px;font-size:12px;background:#f9f9f9;">' +
                        '<div style="font-weight:700;margin-bottom:4px;"><i class="fa fa-history"></i> Riwayat Pengajuan</div>';
                    $.each(res.actions, function(i, a) {
                        var label, color;
                        if (a.status === 'pending') { label = '⏳ Menunggu konfirmasi'; color = '#f39c12'; }
                        else if (a.status === 'approved') { label = '✅ Ada'; color = '#27ae60'; }
                        else if (a.status === 'rejected') { label = '❌ Tidak Ada'; color = '#e74c3c'; }
                        else { label = '🚫 Dibatalkan'; color = '#999'; }
                        html += '<div style="border-left:3px solid ' + color + ';padding:4px 8px;margin-bottom:4px;background:#fff;border-radius:2px;">' +
                            '<div style="font-weight:600;color:' + color + ';">' + label + '</div>' +
                            '<div style="color:#666;">oleh ' + $('<span>').text(a.requester_name || '').html() + ' • ' + a.created_at + '</div>' +
                            (a.keterangan ? '<div style="color:#555;font-size:11px;white-space:normal;"><b>Keterangan:</b> ' + $('<span>').text(a.keterangan).html() + '</div>' : '') +
                            (a.resolved_by_name ? '<div style="color:#666;font-size:11px;">Direspon oleh ' + $('<span>').text(a.resolved_by_name).html() + (a.resolved_at ? ' • ' + a.resolved_at : '') + '</div>' : '') +
                            '</div>';
                    });
                    html += '</div>';
                    $statusEl.html(html).show();
                }
            });
            $('#modal-konfirmasi-gudang').modal('show');
        });

        $('#form-konfirmasi-gudang').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('button[type="submit"]');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

            var receiverId = $('#konfirmasi-receiver').val();
            if (!receiverId) {
                Swal.fire('Peringatan', 'Pilih penerima terlebih dahulu', 'warning');
                btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim');
                return;
            }

            $.ajax({
                url: '{{ route('discussion.action-request.send') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    receiver_id: receiverId,
                    context_type: '{{ addslashes(get_class($data)) }}',
                    context_id: '{{ $data->id }}',
                    action_type: 'warehouse_material_check',
                    notes: form.find('textarea[name="notes"]').val(),
                    detail_id: $('#konfirmasi-detail-id').val(),
                    qty_kebutuhan: $('#konfirmasi-qty-hidden').val(),
                    prod_display: $('#konfirmasi-prod-display').val(),
                    po_number: $('#konfirmasi-po').val(),
                },
                success: function(res) {
                    if (res.success) {
                        $('#modal-konfirmasi-gudang').modal('hide');
                        Swal.fire('Berhasil', 'Pesan berhasil dikirim ke gudang', 'success');
                    }
                },
                error: function(xhr) {
                    var msg = 'Terjadi kesalahan.';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim');
                },
            });
        });

        $('#form-ajukan').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('button[type="submit"]');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengajukan...');
            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                success: function(res) {
                    if (res.success) {
                        $('#modal-ajukan').modal('hide');
                        Swal.fire('Berhasil', res.message, 'success');
                        calculatePreview();
                    }
                },
                error: function(xhr) {
                    var msg = 'Terjadi kesalahan.';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Ajukan Pembelian');
                }
            });
        });

        $(document).on('click', '.btn-batalkan', function() {
            var id = $(this).data('detail-id');
            var btn = $(this);
            Swal.fire({
                title: 'Batalkan Pengajuan?',
                text: 'Pengajuan pembelian untuk bahan ini akan dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dd4b39',
                confirmButtonText: 'Ya, Batalkan!',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                preConfirm: function() {
                    return new Promise(function(resolve, reject) {
                        $.post('{{ route('ppic.material-check.cancel-purchase-request', $data->id) }}', {
                            _token: '{{ csrf_token() }}',
                            detail_id: id
                        }, function(res) {
                            resolve(res);
                        }).fail(function(xhr) {
                            var msg = 'Terjadi kesalahan.';
                            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                            Swal.showValidationMessage(msg);
                            reject(msg);
                        });
                    });
                },
                allowOutsideClick: function() { return !Swal.isLoading(); }
            }).then(function(result) {
                if (result.isConfirmed && result.value && result.value.success) {
                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i>');
                    Swal.fire('Berhasil', result.value.message, 'success');
                    calculatePreview();
                }
            });
        });

        // ===== BOOKING (multi-batch alokasi) =====
        var bookingIngredientId = null;
        var bookingKebutuhan = 0;

        function updateBookingTotal() {
            var total = 0;
            $('#booking-batch-rows .batch-qty').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            var kebutuhan = bookingKebutuhan;
            var sisa = parseFloat((kebutuhan - total).toFixed(3));
            $('#booking-total-alokasi').text(total.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));

            var $status = $('#booking-status');
            if (total === 0) {
                $status.html('').hide();
            } else if (sisa > 0) {
                $status.html(
                    '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Masih kurang <strong>' +
                    sisa.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) +
                    '</strong> — tambah batch lain</span>'
                ).show();
            } else if (sisa < 0) {
                $status.html(
                    '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> Kelebihan <strong>' +
                    Math.abs(sisa).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) +
                    '</strong></span>'
                ).show();
            } else {
                $status.html(
                    '<span class="text-success"><i class="fa fa-check-circle"></i> Tepat sesuai kebutuhan <strong>' +
                    kebutuhan.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + '</strong></span>'
                ).show();
            }
        }

        function updateBatchHint($row, qtyAvail, qtyInput, uom) {
            var $hint = $row.find('.batch-qty-hint');
            if (!qtyAvail) { $hint.html(''); return; }
            var sisa = parseFloat((qtyAvail - qtyInput).toFixed(3));
            if (sisa < 0) {
                $hint.html('<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Melebihi stok batch! Sisa stok: <strong>0 ' + uom + '</strong></span>');
            } else {
                $hint.html('<span class="text-muted"><i class="fa fa-cubes"></i> Sisa stok: <strong>' + sisa.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + ' ' + uom + '</strong></span>');
            }
        }

        function reindexBookingRows() {
            $('#booking-batch-rows .batch-row').each(function(i) {
                $(this).find('[name^="batches["]').each(function() {
                    $(this).attr('name', $(this).attr('name').replace(/batches\[\d+\]/, 'batches[' + i + ']'));
                });
                $(this).find('.batch-select-ajax').attr('data-row-idx', i);
                var isOnly = $('#booking-batch-rows .batch-row').length === 1;
                $(this).find('.btn-remove-batch-row').prop('disabled', isOnly);
            });
        }

        function getSisaBooking() {
            var total = 0;
            $('#booking-batch-rows .batch-qty').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            return Math.max(0, parseFloat((bookingKebutuhan - total).toFixed(3)));
        }

        function cascadeNextBooking(afterStockId) {
            $.ajax({
                url: '{{ route('ppic.material-check.get-batches-cascade') }}',
                data: { ingredient_master_id: bookingIngredientId },
                dataType: 'json',
                success: function(res) {
                    if (!res.batches || res.batches.length === 0) return;
                    var allBatches = res.batches;
                    var nextIdx = -1;
                    for (var i = 0; i < allBatches.length; i++) {
                        if (parseInt(allBatches[i].id) === parseInt(afterStockId)) { nextIdx = i + 1; break; }
                    }
                    if (nextIdx < 0 || nextIdx >= allBatches.length) return;

                    var nextBatch = allBatches[nextIdx];
                    var rowCount = $('#booking-batch-rows .batch-row').length;
                    var uomSymbol = $('#form-booking').data('uom') || '';

                    var optionsHtml = '';
                    for (var j = 0; j < allBatches.length; j++) {
                        var b = allBatches[j];
                        var sel = parseInt(b.id) === parseInt(nextBatch.id) ? ' selected' : '';
                        optionsHtml += '<option value="' + b.id + '"' + sel + '>' + b.text + '</option>';
                    }

                    var html =
                        '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                        '<div class="row">' +
                        '<div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                        '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
                        '<select name="batches[' + rowCount + '][stock_id]" class="form-control batch-select-cascade" required>' +
                        optionsHtml +
                        '</select></div></div>' +
                        '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                        '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                        '<div class="input-group">' +
                        '<input type="number" name="batches[' + rowCount + '][qty]" class="form-control batch-qty" step="0.001" min="0.001" required placeholder="0" value="">' +
                        '<span class="input-group-addon">' + uomSymbol + '</span></div></div>' +
                        '<div class="col-md-1" style="padding-top:22px;">' +
                        '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris"><i class="fa fa-times"></i></button></div></div></div>';

                    $('#booking-batch-rows').append(html);
                    $('#booking-batch-rows .btn-remove-batch-row').prop('disabled', false);
                    reindexBookingRows();

                    var $newSelect = $('#booking-batch-rows .batch-row:last .batch-select-cascade');
                    if ($newSelect.data('select2')) $newSelect.select2('destroy');
                    $newSelect.select2({ placeholder: '-- Pilih Batch --', allowClear: true, dropdownParent: $('#modal-booking') });

                    var $newRow = $('#booking-batch-rows .batch-row:last');
                    var $newQty = $newRow.find('.batch-qty');
                    var newAvail = parseFloat(nextBatch.qty_available) || 0;
                    var totalLain = 0;
                    $('#form-booking').find('.batch-qty').not($newQty).each(function() {
                        totalLain += parseFloat($(this).val()) || 0;
                    });
                    var sisa = Math.max(0, parseFloat((bookingKebutuhan - totalLain).toFixed(3)));

                    $newRow.attr('data-qty-available', newAvail);
                    var autoQty = Math.min(newAvail, sisa);
                    autoQty = parseFloat(autoQty.toFixed(3));
                    $newQty.val(autoQty > 0 ? autoQty : '');
                    updateBatchHint($newRow, newAvail, autoQty, uomSymbol);
                    updateBookingTotal();

                    if (newAvail > 0 && sisa > newAvail) {
                        cascadeNextBooking(nextBatch.id);
                    }
                }
            });
        }

        function initBookingSelect2($select, selectedStockId) {
            if ($select.data('select2')) $select.select2('destroy');
            $select.select2({
                ajax: {
                    url: '{{ route('ppic.material-check.get-batches') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            ingredient_master_id: bookingIngredientId,
                            search: params.term,
                            page: params.page || 1,
                            selected_stock_id: params.term ? '' : (selectedStockId || '')
                        };
                    },
                    processResults: function(data, params) {
                        params.page = params.page || 1;
                        return { results: data.results, pagination: { more: data.pagination.more } };
                    },
                    cache: true
                },
                placeholder: '-- Pilih Batch --',
                allowClear: true,
                minimumInputLength: 0,
                templateResult: function(data) {
                    if (data.loading) return data.text;
                    if (data.is_empty) return $('<span style="color:#a94442;"><i class="fa fa-ban"></i> ' + data.text + '</span>');
                    return $('<span>' + data.text + '</span>');
                },
                language: { searching: function() { return 'Mencari...'; }, noResults: function() { return 'Tidak ada hasil'; }, loadingMore: function() { return 'Memuat lebih banyak...'; } }
            }).on('select2:selecting', function(e) {
                if (e.params.args.data.is_empty) { e.preventDefault(); Swal.fire({ icon: 'warning', title: 'Stok Habis', text: 'Batch ' + e.params.args.data.batch_number + ' sudah tidak memiliki stok tersedia.', confirmButtonColor: '#f39c12' }); }
            }).on('select2:select', function(e) {
                var data = e.params.data;
                var qtyAvail = parseFloat(data.qty_available) || 0;
                var $row = $(this).closest('.batch-row');
                var $qtyInput = $row.find('.batch-qty');
                var uom = $('#form-booking').data('uom') || '';

                $row.attr('data-qty-available', qtyAvail);

                var totalLain = 0;
                $('#form-booking').find('.batch-qty').not($qtyInput).each(function() { totalLain += parseFloat($(this).val()) || 0; });
                var sisa = Math.max(0, parseFloat((bookingKebutuhan - totalLain).toFixed(3)));

                var autoQty = Math.min(qtyAvail, sisa);
                autoQty = parseFloat(autoQty.toFixed(3));
                $qtyInput.val(autoQty > 0 ? autoQty : '');

                updateBatchHint($row, qtyAvail, autoQty, uom);
                updateBookingTotal();

                if (qtyAvail > 0 && sisa > qtyAvail) {
                    cascadeNextBooking(data.id);
                }
            }).on('select2:clear', function() {
                var $row = $(this).closest('.batch-row');
                $row.removeAttr('data-qty-available');
                $row.find('.batch-qty').val('');
                $row.find('.batch-qty-hint').html('');
                updateBookingTotal();
            });
        }

        $(document).on('click', '.btn-booking', function() {
            var detailId = $(this).data('detail-id');
            var row = $(this).closest('tr');
            var nama = row.find('strong').first().text().trim();
            bookingIngredientId = row.data('ingredient-id');
            bookingKebutuhan = parseFloat(row.find('.col-kebutuhan').text().replace(/\./g, '').replace(',', '.')) || 0;
            var btnMax = parseFloat($(this).data('max'));
            if (!isNaN(btnMax) && btnMax > 0) {
                bookingKebutuhan = Math.min(bookingKebutuhan, btnMax);
            }
            var stok;
            var btnStok = parseFloat($(this).data('stok'));
            if (!isNaN(btnStok)) {
                stok = btnStok;
            } else {
                var stokText = row.find('.col-stok').text().replace(/[^\d,]/g, '').replace(',', '.');
                stok = parseFloat(stokText) || 0;
            }
            var uom = row.data('uom') || '';

            $('#booking-nama-title').text(nama);
            $('#booking-detail-id').val(detailId);
            $('#booking-kebutuhan-info').text(formatNum(bookingKebutuhan));
            $('#booking-sisa-stok-info').text(formatNum(stok));
            $('#booking-total-alokasi').text('0');
            $('#booking-status').html('').hide();
            $('#form-booking').data('qty-kebutuhan', bookingKebutuhan);
            $('#form-booking').data('uom', uom);
            $('.uom-label').text(uom);

            var produk = $('#form-booking').data('produk') || '';
            $('#form-booking').find('textarea[name="keterangan"]').val('Booking dari PPIC untuk ' + produk);

            $('#booking-batch-rows').html(
                '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                '<div class="row"><div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
                '<select class="form-control batch-select-ajax" name="batches[0][stock_id]" data-row-idx="0" required>' +
                '<option value="">-- Pilih Batch --</option></select></div></div>' +
                '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                '<div class="input-group">' +
                '<input type="number" class="form-control batch-qty" name="batches[0][qty]" step="0.001" min="0.001" required placeholder="0">' +
                '<span class="input-group-addon">' + uom + '</span></div>' +
                '<small class="batch-qty-hint" style="font-size:11px;"></small></div></div>' +
                '<div class="col-md-1" style="padding-top:22px;">' +
                '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" disabled><i class="fa fa-times"></i></button>' +
                '</div></div></div>'
            );

            $('#modal-booking').modal('show');
        });

        $('#modal-booking').on('shown.bs.modal', function() {
            var $modal = $(this);
            var $select = $('#booking-batch-rows .batch-row:first .batch-select-ajax');
            var $firstRow = $('#booking-batch-rows .batch-row:first');
            var $qtyInput = $firstRow.find('.batch-qty');
            var uom = $('#form-booking').data('uom') || '';

            $.ajax({
                url: '{{ route('ppic.material-check.get-batches-cascade') }}',
                data: { ingredient_master_id: bookingIngredientId },
                dataType: 'json',
                success: function(res) {
                    if (!res.batches || res.batches.length === 0) return;

                    var allBatches = res.batches;
                    var firstBatch = allBatches[0];

                    if ($select.data('select2')) $select.select2('destroy');

                    var optionsHtml = '';
                    for (var j = 0; j < allBatches.length; j++) {
                        var b = allBatches[j];
                        var sel = parseInt(b.id) === parseInt(firstBatch.id) ? ' selected' : '';
                        optionsHtml += '<option value="' + b.id + '"' + sel + '>' + b.text + '</option>';
                    }
                    $select.html(optionsHtml);

                    $select.select2({ placeholder: '-- Pilih Batch --', allowClear: true, dropdownParent: $modal });

                    var firstAvail = parseFloat(firstBatch.qty_available) || 0;
                    var autoQty = Math.min(firstAvail, bookingKebutuhan);
                    autoQty = parseFloat(autoQty.toFixed(3));
                    $firstRow.attr('data-qty-available', firstAvail);
                    $qtyInput.val(autoQty > 0 ? autoQty : '');
                    updateBatchHint($firstRow, firstAvail, autoQty, uom);
                    updateBookingTotal();

                    if (firstAvail > 0 && bookingKebutuhan > firstAvail) {
                        cascadeNextBooking(firstBatch.id);
                    }
                }
            });
        });

        $('#modal-booking').on('hidden.bs.modal', function() {
            $('#booking-batch-rows .batch-row select').each(function() {
                if ($(this).data('select2')) $(this).select2('destroy');
            });
            $('#form-booking')[0].reset();
            $('#booking-batch-rows').html(
                '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                '<div class="row"><div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                '<select class="form-control batch-select-ajax" name="batches[0][stock_id]" data-row-idx="0">' +
                '<option value="">-- Pilih Batch --</option></select></div></div>' +
                '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                '<div class="input-group">' +
                '<input type="number" class="form-control batch-qty" name="batches[0][qty]" step="0.001" min="0.001" placeholder="0">' +
                '<span class="input-group-addon uom-label"></span></div>' +
                '<small class="batch-qty-hint" style="font-size:11px;"></small></div></div>' +
                '<div class="col-md-1" style="padding-top:22px;">' +
                '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" disabled><i class="fa fa-times"></i></button>' +
                '</div></div></div>'
            );
            $('#booking-total-alokasi').text('0');
            $('#booking-status').html('').hide();
        });

        $(document).on('click', '.btn-add-batch-row', function() {
            var rowCount = $('#booking-batch-rows .batch-row').length;
            var uomSymbol = $('#form-booking').data('uom') || '';
            var sisaQty = getSisaBooking();

            var html =
                '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                '<div class="row"><div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
                '<select name="batches[' + rowCount + '][stock_id]" class="form-control batch-select-ajax" data-row-idx="' + rowCount + '" required>' +
                '<option value="">-- Pilih Batch --</option></select></div></div>' +
                '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                '<div class="input-group">' +
                '<input type="number" name="batches[' + rowCount + '][qty]" class="form-control batch-qty" step="0.001" min="0.001" required placeholder="0" value="' + (sisaQty > 0 ? sisaQty : '') + '">' +
                '<span class="input-group-addon">' + uomSymbol + '</span></div>' +
                '<small class="text-info batch-qty-hint" style="font-size:11px;">' + (sisaQty > 0 ? '<i class="fa fa-info-circle"></i> Sisa kebutuhan: ' + sisaQty.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + ' ' + uomSymbol : '') + '</small></div></div>' +
                '<div class="col-md-1" style="padding-top:22px;">' +
                '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris"><i class="fa fa-times"></i></button></div></div></div>';

            $('#booking-batch-rows').append(html);
            var $newSelect = $('#booking-batch-rows .batch-row:last .batch-select-ajax');
            initBookingSelect2($newSelect);
            $('#booking-batch-rows .btn-remove-batch-row').prop('disabled', false);
            updateBookingTotal();
        });

        $(document).on('click', '.btn-remove-batch-row', function() {
            var $row = $(this).closest('.batch-row');
            $row.find('select').each(function() { if ($(this).data('select2')) $(this).select2('destroy'); });
            $row.remove();
            reindexBookingRows();
            updateBookingTotal();
            if ($('#booking-batch-rows .batch-row').length === 1) {
                $('#booking-batch-rows .btn-remove-batch-row').prop('disabled', true);
            }
        });

        $(document).on('input change', '.batch-qty', function() {
            var $row = $(this).closest('.batch-row');
            var qtyAvail = parseFloat($row.attr('data-qty-available')) || 0;
            var qtyInput = parseFloat($(this).val()) || 0;
            var uom = $('#form-booking').data('uom') || '';
            if (qtyAvail > 0) updateBatchHint($row, qtyAvail, qtyInput, uom);
            updateBookingTotal();
        });

        $('#form-booking').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('button[type="submit"]');

            var allValid = true;
            form.find('.batch-select-ajax, .batch-select-cascade').each(function() {
                if (!$(this).val()) { allValid = false; return false; }
            });
            if (!allValid) {
                Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Pilih stok bahan baku untuk semua baris.', confirmButtonColor: '#f39c12' });
                return;
            }

            var formData = form.serialize();
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Booking...');
            $.ajax({
                url: '{{ route('ppic.material-check.booking-multi', $data->id) }}',
                method: 'POST',
                data: formData,
                success: function(res) {
                    if (res.success) {
                        $('#modal-booking').modal('hide');
                        Swal.fire('Berhasil', res.message, 'success');
                        calculatePreview();
                    }
                },
                error: function(xhr) {
                    var msg = 'Terjadi kesalahan.';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    Swal.fire('Error', msg, 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking');
                }
            });
        });

        $(document).on('click', '.btn-batal-booking', function() {
            var id = $(this).data('detail-id');
            Swal.fire({
                title: 'Batalkan Booking?',
                text: 'Booking untuk bahan ini akan dibatalkan dan stok dikembalikan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dd4b39',
                confirmButtonText: 'Ya, Batalkan!',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                preConfirm: function() {
                    return new Promise(function(resolve, reject) {
                        $.post('{{ route('ppic.material-check.cancel-booking', $data->id) }}', {
                            _token: '{{ csrf_token() }}',
                            formula_detail_id: id
                        }, function(res) {
                            resolve(res);
                        }).fail(function(xhr) {
                            var msg = 'Terjadi kesalahan.';
                            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                            Swal.showValidationMessage(msg);
                            reject(msg);
                        });
                    });
                },
                allowOutsideClick: function() { return !Swal.isLoading(); }
            }).then(function(result) {
                if (result.isConfirmed && result.value && result.value.success) {
                    Swal.fire('Berhasil', result.value.message, 'success');
                    calculatePreview();
                }
            });
        });

        // ===== PR PROGRESS TREE =====
        $(document).on('click', '.btn-pr-progress', function() {
            var prItemId = $(this).data('pr-item-id');
            var nama = $(this).data('nama');

            $('#pr-progress-item-name').text('— ' + nama);
            $('#pr-progress-body').html(
                '<div class="text-center" style="padding:30px;">' +
                '<i class="fa fa-spinner fa-spin fa-2x text-muted"></i>' +
                '<p class="text-muted" style="margin-top:10px;">Memuat data...</p>' +
                '</div>'
            );
            $('#modal-pr-progress').modal('show');

            $.ajax({
                url: '{{ route('ppic.material-check.get-pr-progress') }}',
                type: 'GET',
                data: { pr_item_id: prItemId },
                dataType: 'json',
                success: function(response) {
                    if (!response.success) {
                        $('#pr-progress-body').html('<div class="alert alert-danger">Gagal memuat data.</div>');
                        return;
                    }

                    var html = '<div class="pr-progress-tree">';
                    $.each(response.steps, function(i, step) {
                        var statusClass = step.status || 'pending';
                        html += '<div class="pr-progress-step ' + statusClass + '">';
                        html += '<div class="pr-step-icon"><i class="fa ' + step.icon + '"></i></div>';
                        html += '<div class="pr-step-content">';
                        html += '<p class="step-title">' + step.title + '</p>';
                        html += '<p class="step-subtitle">' + step.subtitle + '</p>';
                        html += '<p class="step-detail">' + step.detail + '</p>';

                        if (step.batches && step.batches.length > 0) {
                            html += '<div class="pr-step-batches">';
                            $.each(step.batches, function(j, batch) {
                                var cls = batch.status.replace(' ', '-');
                                html += '<span class="batch-item ' + cls + '">';
                                html += '<strong>' + batch.batch + '</strong> — ' + batch.qty;
                                if (batch.expiry !== '-') html += ' &nbsp;·&nbsp; Kadaluarsa: ' + batch.expiry;
                                html += ' &nbsp;<span style="font-size:10px;font-weight:600;">' + (batch.label || batch.status) + '</span>';
                                html += '</span>';
                            });
                            html += '</div>';
                        }

                        html += '</div></div>';
                    });
                    html += '</div>';
                    $('#pr-progress-body').html(html);
                },
                error: function() {
                    $('#pr-progress-body').html('<div class="alert alert-danger">Gagal memuat data progress.</div>');
                }
            });
        });

        $(document).ready(function() {
            calculatePreview();

            $('#notes-textarea').on('input', function() {
                clearTimeout(notesTimer);
                notesTimer = setTimeout(autoSaveNotes, 800);
            });

            $('#btn-lihat-riwayat').on('click', function() {
                $('#riwayat-body').html('<div class="text-center" style="padding:30px;"><i class="fa fa-spinner fa-spin fa-2x text-muted"></i><p class="text-muted" style="margin-top:10px;">Memuat data...</p></div>');
                $('#modal-riwayat').modal('show');
                $.get('{{ route("ppic.material-check.detail-history", $data->id) }}', function(data) {
                    if (!data || data.length === 0) {
                        $('#riwayat-body').html('<div class="alert alert-info" style="margin:0;">Belum ada riwayat perubahan.</div>');
                        return;
                    }
                    var html = '<table class="table table-condensed table-hover" style="margin:0;"><thead><tr><th>#</th><th>Perubahan</th><th>User</th><th>Waktu</th></tr></thead><tbody>';
                    $.each(data, function(i, r) {
                        html += '<tr>' +
                            '<td>' + (i + 1) + '</td>' +
                            '<td>' + r.deskripsi + '</td>' +
                            '<td>' + r.user + '</td>' +
                            '<td style="white-space:nowrap;">' + r.waktu + '</td>' +
                            '</tr>';
                    });
                    html += '</tbody></table>';
                    $('#riwayat-body').html(html);
                }).fail(function() {
                    $('#riwayat-body').html('<div class="alert alert-danger" style="margin:0;">Gagal memuat riwayat.</div>');
            });
        });

        // ── BULK KONFIRMASI GUDANG ──────────────────────────────────────
        $('#btn-bulk-konfirmasi').on('click', function() {
            if (!lastPreviewData || !lastPreviewData.details) {
                Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
                return;
            }
            var eligible = lastPreviewData.details.filter(function(d) {
                return d.status_ketersediaan === 'KURANG';
            });
            if (eligible.length === 0) {
                Swal.fire('Info', 'Tidak ada item yang perlu dikonfirmasi ke gudang.', 'info');
                return;
            }

            var tbody = $('#bulk-konfirmasi-tbody').empty();
            $.each(eligible, function(i, d) {
                var statusTxt = '<span class="text-muted"><i class="fa fa-clock-o"></i> Belum dikonfirmasi</span>';
                if (d.action_requests && d.action_requests.total > 0) {
                    statusTxt = '<span class="text-warning"><i class="fa fa-comment"></i> ' + d.action_requests.total + ' pengajuan</span>';
                }
                var supplierName = d.supplier || '-';
                tbody.append('<tr>' +
                    '<td>' + (i + 1) + '</td>' +
                    '<td><input type="hidden" name="items[' + i + '][detail_id]" value="' + d.id + '"><input type="hidden" name="items[' + i + '][nama]" value="' + $('<span>').text(d.nama_bahan || '').html() + '"><input type="hidden" name="items[' + i + '][supplier]" value="' + $('<span>').text(supplierName).html() + '"><input type="hidden" name="items[' + i + '][qty]" value="' + d.selisih_kekurangan + '"><input type="hidden" name="items[' + i + '][qty_kebutuhan]" value="' + d.qty_kebutuhan + '"><input type="hidden" name="items[' + i + '][stok_tersedia]" value="' + d.stok_gudang + '"><strong>' + $('<span>').text(d.nama_bahan || '').html() + '</strong></td>' +
                    '<td>' + formatNum(d.selisih_kekurangan) + ' gr</td>' +
                    '<td>' + statusTxt + '</td>' +
                    '</tr>');
            });

            var $sel = $('#bulk-konfirmasi-receiver');
            $sel.empty().append('<option value="">-- Pilih Penerima --</option>');
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $sel.select2({
                dropdownParent: $('#modal-bulk-konfirmasi'),
                placeholder: '-- Pilih Penerima --',
                minimumInputLength: 0,
                ajax: {
                    url: '{{ route('discussion.users-by-division') }}',
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return { division_code: 'WHS', search: params.term, page: params.page || 1 };
                    },
                    processResults: function(res) {
                        return { results: res.results, pagination: res.pagination };
                    },
                    cache: true,
                },
            });

            $('#modal-bulk-konfirmasi').modal('show');
        });

        $('#form-bulk-konfirmasi').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $('#btn-submit-bulk-konfirmasi');
            var receiverId = $('#bulk-konfirmasi-receiver').val();
            if (!receiverId) {
                Swal.fire('Peringatan', 'Pilih penerima terlebih dahulu', 'warning');
                return;
            }

            var items = [];
            $form.find('input[name^="items"]').each(function() {
                var name = $(this).attr('name');
                var match = name.match(/items\[(\d+)\]\[(\w+)\]/);
                if (match) {
                    var idx = match[1];
                    var key = match[2];
                    if (!items[idx]) items[idx] = {};
                    items[idx][key] = $(this).val();
                }
            });
            items = items.filter(Boolean);

            if (items.length === 0) {
                Swal.fire('Peringatan', 'Tidak ada item yang dipilih.', 'warning');
                return;
            }

            var notesTemplate = $('#bulk-konfirmasi-notes-template').val();

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

            var sent = 0;
            var errors = 0;
            var sendNext = function(i) {
                if (i >= items.length) {
                    var msg = sent + ' pesan berhasil dikirim';
                    if (errors > 0) msg += ', ' + errors + ' gagal';
                    Swal.fire(sent > 0 ? 'Berhasil' : 'Gagal', msg, sent > 0 ? 'success' : 'error');
                    $btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim Semua');
                    if (sent > 0) {
                        $('#modal-bulk-konfirmasi').modal('hide');
                    }
                    return;
                }
                var item = items[i];
                var notes = notesTemplate
                    .replace(/\{nama_bahan\}/g, item.nama)
                    .replace(/\{supplier\}/g, item.supplier || '-')
                    .replace(/\{qty_kebutuhan\}/g, formatNum(parseFloat(item.qty_kebutuhan)))
                    .replace(/\{qty\}/g, formatNum(parseFloat(item.qty)))
                    .replace(/\{stok_tersedia\}/g, formatNum(parseFloat(item.stok_tersedia)));

                $.ajax({
                    url: '{{ route('discussion.action-request.send') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        receiver_id: receiverId,
                        context_type: '{{ addslashes(get_class($data)) }}',
                        context_id: '{{ $data->id }}',
                        action_type: 'warehouse_material_check',
                        notes: notes,
                        detail_id: item.detail_id,
                        qty_kebutuhan: item.qty,
                        prod_display: $('#konfirmasi-prod-display').val(),
                        po_number: $('#konfirmasi-po').val(),
                        silent: i < items.length - 1 ? 1 : 0,
                    },
                    success: function(res) {
                        if (res.success) sent++;
                        else errors++;
                    },
                    error: function() { errors++; },
                    complete: function() { sendNext(i + 1); },
                });
            };
            sendNext(0);
        });

        // ===== CAPTURE & PRINT (kalkulator) =====
        var capturedCanvas = null;

        $('#btn-calc-print').on('click', function() {
            window.open('{!! $mcPrintUrl !!}', '_blank');
        });

        $('#btn-capture').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Capturing...');
            $('#capture-image').attr('src', '');
            $('#modal-capture').modal('show');
            $('#capture-loading').show();
            $('#capture-result').hide();

            setTimeout(function() {
                var productName = btn.data('produk') || '-';
                var nettoText = btn.data('netto') || '0';
                var formulaNo = btn.data('formula') || '-';
                var qtyText = btn.data('qty') || '0';
                var poNumber = btn.data('ponumber') || '-';

                var calcTable = $('#tbl-detail-mc').clone(true, true);
                calcTable.find('.btn, button').remove();
                calcTable.find('.fa-building').remove();
                calcTable.find('th.col-aksi').remove();
                calcTable.find('td.col-aksi').remove();
                calcTable.find('input').each(function() {
                    var val = $(this).val() || '0';
                    $(this).replaceWith('<span style="font-weight:600;">' + val + '</span>');
                });

                var temp = $('<div>').css({
                    'width': '800px',
                    'padding': '20px',
                    'background': '#fff',
                    'font-family': 'Arial, sans-serif',
                    'font-size': '12px',
                    'color': '#333',
                    'position': 'absolute',
                    'left': '-9999px',
                    'top': '0'
                }).appendTo('body');

                temp.append('<h2 style="margin:0 0 4px 0;font-size:16px;">Kalkulator Kebutuhan Bahan Baku</h2>');
                temp.append('<div style="font-size:11px;color:#666;margin-bottom:12px;border-bottom:2px solid #333;padding-bottom:8px;">Formula: ' + formulaNo + '</div>');

                var infoHtml =
                    '<table style="width:100%;border-collapse:collapse;margin-bottom:12px;font-size:12px;">' +
                    '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;width:120px;">Nomor PO</td><td style="padding:4px 8px;border:1px solid #ddd;">' + poNumber + '</td></tr>' +
                    '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Nama Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + productName + '</td></tr>' +
                    '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Qty Produksi</td><td style="padding:4px 8px;border:1px solid #ddd;">' + qtyText + '</td></tr>' +
                    '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Netto Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + nettoText + '</td></tr>' +
                    '</table>';
                temp.append(infoHtml);
                temp.append(calcTable);

                html2canvas(temp[0], {
                    scale: 2,
                    useCORS: true,
                    backgroundColor: '#ffffff',
                    logging: false
                }).then(function(canvas) {
                    capturedCanvas = canvas;
                    $('#capture-image').attr('src', canvas.toDataURL('image/png'));
                    $('#capture-loading').hide();
                    $('#capture-result').show();
                }).catch(function(err) {
                    $('#modal-capture').modal('hide');
                    alert('Gagal mengambil screenshot: ' + err.message);
                }).finally(function() {
                    temp.remove();
                    btn.prop('disabled', false).html('<i class="fa fa-camera"></i> Capture');
                });
            }, 100);
        });

        $('#btn-capture-download').on('click', function() {
            if (!capturedCanvas) return;
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Download...');

            setTimeout(function() {
                var link = document.createElement('a');
                link.download = 'Kalkulator_Kebutuhan_{{ str_replace("/", "_", $formula?->formula_no ?? "formula") }}_' + new Date().toISOString().slice(0, 10) + '.png';
                link.href = capturedCanvas.toDataURL('image/png');
                link.click();
                btn.prop('disabled', false).html('<i class="fa fa-download"></i> Download');
            }, 100);
        });

        $('#btn-capture-copy').on('click', function() {
            if (!capturedCanvas) return;
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Copy...');

            setTimeout(function() {
                capturedCanvas.toBlob(function(blob) {
                    try {
                        navigator.clipboard.write([
                            new ClipboardItem({ 'image/png': blob })
                        ]).then(function() {
                            btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                            alert('Gambar berhasil disalin ke clipboard.');
                        }).catch(function() {
                            btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                            alert('Gagal menyalin gambar. Coba gunakan tombol Download.');
                        });
                    } catch (e) {
                        btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                        alert('Browser tidak mendukung copy image. Gunakan tombol Download.');
                    }
                });
            }, 100);
        });
    });
    </script>
@endpush
