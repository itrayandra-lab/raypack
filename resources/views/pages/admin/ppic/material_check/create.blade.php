@extends('layouts.admin.app')
@section('title', $page)
@section('content')
    <div class="row">
        <div class="col-md-12 ">

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0" style="margin:0;padding-left:18px;">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- PO Info Panel --}}
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title"><i class="fa fa-info-circle"></i> Informasi Purchase Order</h3>
                </div>
                <div class="panel-body">
                    <table class="table table-bordered" style="margin-bottom:0;">
                        <tr>
                            <th width="25%">Nomor PO</th>
                            <td>{{ $po->po_number }}</td>
                            <th width="25%">Nama Customer</th>
                            <td>{{ $po->customer ? $po->customer->full_name : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Nama Produk</th>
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
                            <th>Qty PO</th>
                            <td id="qty-po-display">
                                @php
                                    $qtyVal = (float) $poItem->qty;
                                    $qtyFmt =
                                        $qtyVal == floor($qtyVal)
                                            ? number_format($qtyVal, 0, ',', '.')
                                            : rtrim(number_format($qtyVal, 3, ',', '.'), '0');
                                @endphp
                                <strong>{{ $qtyFmt }}</strong> pcs
                            </td>
                        </tr>
                        <tr>
                            <th>Netto Produk</th>
                            <td>
                                @php
                                    $nettoVal = (float) $poItem->netto;
                                    $nettoFmt =
                                        $nettoVal == floor($nettoVal)
                                            ? number_format($nettoVal, 0, ',', '.')
                                            : rtrim(number_format($nettoVal, 3, ',', '.'), '0');
                                @endphp
                                <strong id="netto-display">{{ $nettoFmt }}</strong>
                                gr
                            </td>
                            <th>Nomor Formulasi</th>
                            <td>
                                @if ($formula)
                                    {{ $formula->formula_no }}
                                    <button type="button" class="btn btn-info btn-xs" id="btn-spec-modal"
                                        style="margin-left:6px;">
                                        <i class="fa fa-eye"></i> Lihat Spesifikasi
                                    </button>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Accordion: Riwayat PO & Sesi Pengecekan --}}
            <div class="panel-group" style="margin-bottom:16px;">
                {{-- Riwayat PO Produk/Formulasi --}}
                <div class="panel" id="repeat-po-panel"
                    style="display:none;margin-bottom:0;border-color:#3c8dbc;border-radius:4px 4px 0 0;overflow:hidden;">
                    <div class="panel-heading" data-toggle="collapse" href="#repeat-po-collapse"
                        style="padding:8px 15px;background-color:#3c8dbc;border-color:#3c8dbc;cursor:pointer;">
                        <h4 class="panel-title" style="font-size:13px;color:#ffffff;" id="repeat-po-title">
                            <i class="fa fa-spinner fa-spin"></i> Memuat riwayat PO…
                            <i class="fa fa-chevron-down pull-right" style="margin-top:2px;"></i>
                        </h4>
                    </div>
                    <div id="repeat-po-collapse" class="panel-collapse collapse">
                        <div class="panel-body" style="padding:8px 15px;" id="repeat-po-body"></div>
                    </div>
                </div>

                {{-- Existing Checks --}}
                @if ($existingChecks->isNotEmpty())
                @php
                    $fmtQty = function ($val) {
                        $val = (float) $val;
                        return $val == floor($val)
                            ? number_format($val, 0, ',', '.')
                            : rtrim(number_format($val, 3, ',', '.'), '0');
                    };
                    $totalCheckedQty = $existingChecks->sum('qty_produksi');
                    $poQty = (float) $poItem->qty;
                    $remainingQty = max(0, $poQty - $totalCheckedQty);
                    $allSelesai = $existingChecks->every(fn($c) => $c->booking_status === 'Selesai');
                @endphp
                <div class="panel panel-warning" style="margin-bottom:0;border-radius:0 0 4px 4px;overflow:hidden;">
                    <div class="panel-heading" data-toggle="collapse" href="#existing-checks-collapse"
                        style="padding:8px 15px;cursor:pointer;">
                        <h4 class="panel-title" style="font-size:13px;">
                            <i class="fa fa-exclamation-triangle"></i>
                            PO ini sudah memiliki <strong>{{ $existingChecks->count() }} sesi pengecekan</strong>
                            <i class="fa fa-chevron-down pull-right"></i>
                        </h4>
                    </div>
                    <div id="existing-checks-collapse" class="panel-collapse collapse">
                        <div class="panel-body" style="padding:8px 15px;">
                        <table class="table table-condensed table-bordered" style="margin-bottom:10px;font-size:12px;">
                            <tr>
                                <th style="text-align:center;width:25%;">Qty PO</th>
                                <th style="text-align:center;width:25%;">Total Dicek</th>
                                <th style="text-align:center;width:25%;">Sisa</th>
                                <th style="text-align:center;width:25%;">Status</th>
                            </tr>
                            <tr>
                                <td style="text-align:center;"><strong>{{ $fmtQty($poQty) }}</strong> pcs</td>
                                <td style="text-align:center;"><strong>{{ $fmtQty($totalCheckedQty) }}</strong> pcs</td>
                                <td style="text-align:center;"><strong>{{ $fmtQty($remainingQty) }}</strong> pcs</td>
                                <td style="text-align:center;">
                                    @if ($allSelesai)
                                        <span class="badge badge-success">Semua Selesai</span>
                                    @else
                                        <span class="badge badge-warning">Belum Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
                            <table class="table table-condensed table-bordered"
                                style="margin-bottom:0;font-size:12px;min-width:700px;">
                                <thead>
                                    <tr>
                                        <th style="text-align:center;width:8%;">Sesi</th>
                                        <th style="width:14%;white-space:nowrap;">Tanggal Cek</th>
                                        <th style="text-align:right;width:10%;white-space:nowrap;">Qty Dicek</th>
                                        <th style="width:16%;">Progress Booking</th>
                                        <th style="text-align:center;width:12%;">Status</th>
                                        <th style="text-align:center;width:12%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($existingChecks as $i => $ec)
                                        @php
                                            $total = $formula && $formula->details ? $formula->details->count() : 0;
                                            $bookingStatus = $ec->booking_status;
                                            $activeReserves = $ec->reserves->where('status', '!=', 'Cancelled');
                                            $terbooking = $activeReserves->pluck('stock.item_id')->unique()->count();
                                            $progressPercent = $total > 0 ? min(100, round(($terbooking / $total) * 100)) : 0;
                                            $progressColor = $progressPercent >= 100 ? '#5cb85c' : ($progressPercent > 0 ? '#f0ad4e' : '#6c757d');

                                            if ($bookingStatus === 'Selesai') {
                                                $statusBadge = '<span class="badge badge-success">Selesai</span>';
                                            } elseif ($bookingStatus === 'Ada Booking Aktif') {
                                                $statusBadge = '<span class="badge badge-warning">Booking Aktif</span>';
                                            } else {
                                                $statusBadge = '<span class="badge badge-secondary" style="background:#6c757d;color:#fff;">Belum Booking</span>';
                                            }
                                        @endphp
                                        <tr>
                                            <td style="text-align:center;"><strong>Check {{ $i + 1 }}</strong></td>
                                            <td style="white-space:nowrap;">
                                                {{ $ec->created_at->format('d/m/Y H:i') }}
                                            </td>
                                            <td style="text-align:right;white-space:nowrap;">
                                                <strong>{{ $fmtQty($ec->qty_produksi) }}</strong> pcs
                                            </td>
                                            <td>
                                                <div
                                                    style="display:flex;align-items:center;gap:8px;">
                                                    <div
                                                        style="flex:1;height:10px;background:#eee;border-radius:5px;overflow:hidden;min-width:60px;">
                                                        <div
                                                            style="height:100%;width:{{ $progressPercent }}%;background:{{ $progressColor }};">
                                                        </div>
                                                    </div>
                                                    <small style="white-space:nowrap;color:#666;">
                                                        {{ $terbooking }}/{{ $total }}
                                                    </small>
                                                </div>
                                            </td>
                                            <td style="text-align:center;">{!! $statusBadge !!}</td>
                                            <td style="text-align:center;">
                                                <a href="{{ route('ppic.material-check.show', $ec->id) }}"
                                                    class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Detail</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
        {{-- Warnings --}}
        @if (!$poItem->formula_id || !$formula)
            <div class="col-md-12">
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong> Produk ini belum memiliki formulasi. Hubungi tim R&D untuk melengkapi
                    data
                    formulasi.
                </div>
            </div>
        @elseif($formula->status !== 'release')
            <div class="col-md-12">
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong> Formulasi produk ini belum berstatus Release. Pengecekan kebutuhan bahan
                    baku
                    tidak dapat dilakukan.
                </div>
            </div>
        @else
            <div class="col-md-4">
                @if (isset($formula->total_percentage) && $formula->total_percentage != 100)
                    <div class="alert alert-warning">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>Perhatian:</strong> Total persentase formulasi adalah
                        {{ number_format($formula->total_percentage, 2) }}%, bukan 100%.
                        Hasil perhitungan mungkin tidak akurat. Hubungi tim R&D.
                    </div>
                @endif

                {{-- Input Form --}}
                <div class="panel panel-primary">
                    <div class="panel-heading">
                        <h3 class="panel-title">{{ $page }}</h3>
                    </div>
                    <div class="panel-body">

                        <form action="{{ route('ppic.material-check.store') }}" method="POST" id="form-cek">
                            @csrf
                            <input type="hidden" name="po_item_id" value="{{ $poItem->id }}">

                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group @error('qty_produksi') has-error @enderror">
                                        <label>Qty Produksi <span class="text-danger">*</span></label>
                                        <input type="number" name="qty_produksi" id="qty_produksi" class="form-control"
                                            required step="0.001" min="0.001" value="{{ old('qty_produksi') }}"
                                            placeholder="Masukkan qty produksi">
                                        @error('qty_produksi')
                                            <span class="help-block">{{ $message }}</span>
                                        @enderror
                                        <small class="text-muted">Qty PO: {{ $qtyFmt }} pcs</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group @error('overhead_type') has-error @enderror">
                                        <label>Jenis Overhead</label>
                                        <select name="overhead_type" id="overhead_type" class="form-control">
                                            <option value="None"
                                                {{ old('overhead_type', 'None') === 'None' ? 'selected' : '' }}>None
                                            </option>
                                            <option value="Persentase"
                                                {{ old('overhead_type') === 'Persentase' ? 'selected' : '' }}>
                                                Persentase (%)</option>
                                            <option value="Nominal"
                                                {{ old('overhead_type') === 'Nominal' ? 'selected' : '' }}>Nominal
                                            </option>
                                        </select>
                                        @error('overhead_type')
                                            <span class="help-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group @error('overhead_value') has-error @enderror">
                                        <label>Nilai Overhead</label>
                                        <div class="input-group">
                                            <input type="number" name="overhead_value" id="overhead_value"
                                                class="form-control" step="0.001" min="0"
                                                value="{{ old('overhead_value', 0) }}" placeholder="0">
                                            <span class="input-group-addon" id="overhead-unit-label">-</span>
                                        </div>
                                        @error('overhead_value')
                                            <span class="help-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group @error('notes') has-error @enderror">
                                        <label>Catatan</label>
                                        <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
                                        @error('notes')
                                            <span class="help-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Real-time Preview --}}
                            <div class="panel panel-info" id="preview-panel" style="display:none;">
                                <div class="panel-heading">
                                    <h4 class="panel-title"><i class="fa fa-calculator"></i> Preview Kalkulasi Total
                                        Produksi</h4>
                                </div>
                                <div class="panel-body">
                                    <table class="table table-condensed" style="margin-bottom:0;">
                                        <tr>
                                            <td width="40%">Qty Produksi</td>
                                            <td><span id="prev-qty">0</span> pcs</td>
                                        </tr>
                                        <tr>
                                            <td>Netto Produk</td>
                                            <td><span id="prev-netto">{{ $nettoFmt }}</span>
                                                gr</td>
                                        </tr>
                                        <tr>
                                            <td>Overhead</td>
                                            <td><span id="prev-overhead">0</span></td>
                                        </tr>
                                        <tr>
                                            <th>Total Produksi</th>
                                            <th><span id="prev-total" class="text-primary"
                                                    style="font-size:16px;">0</span> gr</th>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <div class="row" style="margin-top:16px;">
                                <div class="col-md-12">
                                    <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default">
                                        <i class="fa fa-arrow-left"></i> Kembali
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Simpan Pengecekan
                                    </button>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
            <div class="col-md-8">
                @if ($formula && $formula->details->isNotEmpty())
                    <div class="panel panel-default">
                        <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                            <h3 class="panel-title"><i class="fa fa-calculator"></i> Kalkulator Kebutuhan Bahan Baku Realtime Untuk
                                {{ $formula->formula_no }}</h3>
                            <div style="display:flex;gap:6px;">
                                <button type="button" class="btn btn-success btn-sm" id="btn-capture">
                                    <i class="fa fa-camera"></i> Capture
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" id="btn-calc-print">
                                    <i class="fa fa-print"></i> Print PDF
                                </button>
                            </div>
                        </div>
                        <div class="panel-body">
                            <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th>Nama Bahan Baku</th>
                                        <th style="width:10%;">Persentase (%)</th>
                                        <th style="width:15%;">Kebutuhan</th>
                                        <th style="width:15%;">Sisa Stok</th>
                                        <th style="width:10%;">Status</th>
                                        <th style="width:15%;">Kekurangan</th>
                                    </tr>
                                </thead>
                                <tbody id="preview-tbody">
                                    @foreach ($formula->details as $detail)
                                        <tr data-detail-id="{{ $detail->id }}"
                                            data-ingredient-id="{{ $detail->ingredient_master_id }}"
                                            data-percentage="{{ (float) $detail->percentage }}">
                                            <td>{{ $loop->iteration }}</td>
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
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Modal Spesifikasi Formulasi --}}
        <div class="modal fade" id="modal-spec" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Spesifikasi Formulasi</h4>
                    </div>
                    <div class="modal-body">
                        <div id="spec-loading" class="text-center" style="padding:40px;">
                            <i class="fa fa-spinner fa-spin fa-2x"></i>
                            <p>Memuat data...</p>
                        </div>
                        <div id="spec-content" style="display:none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-striped table-condensed" style="margin-bottom:0;">
                                        <tr>
                                            <th style="width:35%;">No. Formula</th>
                                            <td id="spec-formula-no"></td>
                                        </tr>
                                        <tr>
                                            <th>Nama Produk</th>
                                            <td id="spec-product-name"></td>
                                        </tr>
                                        </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-striped table-condensed" style="margin-bottom:0;">
                                        <tr>
                                            <th>Status</th>
                                            <td id="spec-status"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <hr>
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title">Spesifikasi Fisik</h4>
                                </div>
                                <div class="panel-body" style="padding:0;">
                                    <table class="table table-bordered" style="margin-bottom:0;">
                                        <tr>
                                            <th style="width:20%;background:#f8f9fa;">Warna</th>
                                            <td id="spec-color"></td>
                                        </tr>
                                        <tr>
                                            <th style="background:#f8f9fa;">Bentuk</th>
                                            <td id="spec-form-types"></td>
                                        </tr>
                                        <tr>
                                            <th style="background:#f8f9fa;">Bau</th>
                                            <td id="spec-odor"></td>
                                        </tr>
                                        <tr>
                                            <th style="background:#f8f9fa;">Kemasan</th>
                                            <td id="spec-packaging"></td>
                                        </tr>
                                        <tr>
                                            <th style="background:#f8f9fa;">Homogenitas</th>
                                            <td id="spec-homogeneity"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title">Parameter Uji</h4>
                                </div>
                                <div class="panel-body" style="padding:0;">
                                    <table class="table table-bordered" style="margin-bottom:0;">
                                        <thead style="background:#343a40;color:#fff;">
                                            <tr>
                                                <th colspan="2">Parameter Uji</th>
                                                <th style="width:30%;">Standar</th>
                                                <th style="width:30%;">Hasil Pemeriksaan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="2" style="background:#f8f9fa;"><strong>pH</strong></td>
                                                <td id="spec-ph-std"></td>
                                                <td id="spec-ph-result"></td>
                                            </tr>
                                            <tr>
                                                <td rowspan="5" style="vertical-align:middle;background:#f8f9fa;">
                                                    <strong>Viskositas</strong>
                                                </td>
                                                <td style="background:#f8f9fa;"><strong>Rotor</strong></td>
                                                <td id="spec-vis-rotor-std"></td>
                                                <td id="spec-vis-rotor-result"></td>
                                            </tr>
                                            <tr>
                                                <td style="background:#f8f9fa;"><strong>Revs</strong></td>
                                                <td id="spec-revs-std"></td>
                                                <td id="spec-revs-result"></td>
                                            </tr>
                                            <tr>
                                                <td style="background:#f8f9fa;"><strong>Time</strong></td>
                                                <td id="spec-vis-time-std"></td>
                                                <td id="spec-vis-time-result"></td>
                                            </tr>
                                            <tr>
                                                <td style="background:#f8f9fa;"><strong>Angel</strong></td>
                                                <td id="spec-angle-std"></td>
                                                <td id="spec-angle-result"></td>
                                            </tr>
                                            <tr>
                                                <td style="background:#f8f9fa;"><strong>Range</strong></td>
                                                <td id="spec-range-std"></td>
                                                <td id="spec-range-result"></td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="background:#f8f9fa;"><strong>Berat
                                                        Jenis</strong>
                                                </td>
                                                <td id="spec-density-std"></td>
                                                <td id="spec-density-result"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div id="spec-note-wrap" style="display:none;">
                                <div class="well"><strong>Catatan:</strong><br><span id="spec-note"></span></div>
                            </div>
                        </div>
                        <div id="spec-not-found" style="display:none;" class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> Belum ada spesifikasi untuk formulasi ini.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Capture Result --}}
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
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script>
        var QTY_PO = {{ $poItem->qty }};
        var NETTO = {{ $poItem->netto }};

        function formatNum(val) {
            val = parseFloat(val) || 0;
            if (val % 1 === 0) {
                return val.toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
            }
            var str = val.toFixed(3).replace('.', ',');
            str = str.replace(/,?0+$/, '');
            var parts = str.split(',');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return parts.join(',');
        }

        function updatePreview() {
            var qty = parseFloat($('#qty_produksi').val()) || 0;
            var overheadType = $('#overhead_type').val();
            var overheadVal = parseFloat($('#overhead_value').val()) || 0;
            var base = qty * NETTO;
            var total = base;
            var overheadDesc = 'None';

            if (overheadType === 'Persentase') {
                total = base * (1 + overheadVal / 100);
                overheadDesc = overheadVal + '%';
            } else if (overheadType === 'Nominal') {
                total = base + overheadVal;
                overheadDesc = formatNum(overheadVal);
            }

            $('#prev-qty').text(formatNum(qty));
            $('#prev-overhead').text(overheadDesc);
            $('#prev-total').text(formatNum(total));

            if (qty > 0) {
                $('#preview-panel').show();
            } else {
                $('#preview-panel').hide();
            }
        }

        function updateOverheadUnit() {
            var type = $('#overhead_type').val();
            if (type === 'Persentase') {
                $('#overhead-unit-label').text('%');
                $('#overhead_value').attr('max', 100);
            } else if (type === 'Nominal') {
                $('#overhead-unit-label').text('gr');
                $('#overhead_value').removeAttr('max');
            } else {
                $('#overhead-unit-label').text('-');
                $('#overhead_value').removeAttr('max');
            }
            updatePreview();
        }

        (function () {
            var panel = $('#repeat-po-panel');
            if (!panel.length) return;

            var PAGE_SIZE = 10;
            var allPos = [];
            var page = 1;
            var totalPages = 1;

            function esc(s) {
                return $('<div>').text(s == null ? '' : String(s)).html();
            }

            function renderRows() {
                var start = (page - 1) * PAGE_SIZE;
                var slice = allPos.slice(start, start + PAGE_SIZE);
                var rows = '';

                $.each(slice, function (i, p) {
                    var s = (p.status || '').toLowerCase();
                    var stColor = s.indexOf('selesai') === 0 ? '#5cb85c' : (s.indexOf('proses') === 0 ? '#f0ad4e' : '#337ab7');
                    var verifBadge = p.status_verif === 'VERIFIED_FORM'
                        ? '<span class="label label-success" style="font-size:10px;">Terverifikasi</span>'
                        : (p.status_verif
                            ? '<span class="label label-warning" style="font-size:10px;">Verifikasi RND</span>'
                            : '<span class="text-muted">-</span>');
                    if (p.verif_note) {
                        verifBadge += '<div style="margin-top:4px;font-size:10px;font-style:italic;color:#3c763d;background:#f0f9ec;border-left:3px solid #5cb85c;padding:3px 8px;border-radius:0 3px 3px 0;white-space:normal;text-align:left;"><i class="fa fa-quote-left" style="margin-right:4px;opacity:.6;"></i>' + esc(p.verif_note) + '</div>';
                    }
                    var nettoVal = parseFloat(p.netto) || 0;
                    var nettoFmt = nettoVal % 1 === 0 ? formatNum(nettoVal) : ('' + nettoVal).replace('.', ',');

                    var notifHtml = '<span class="text-muted">-</span>';
                    if (p.notif_status) {
                        var ns = p.notif_status.toLowerCase();
                        var nColor = ns.indexOf('selesai') === 0 ? '#5cb85c' : (ns.indexOf('proses') === 0 ? '#f0ad4e' : '#999');
                        notifHtml = '<span class="label label-default" style="font-size:10px;background:' + nColor + ';color:#fff;">' + esc(p.notif_status) + '</span>';
                        var sub = [];
                        if (p.notif_no) sub.push(esc(p.notif_no));
                        if (p.notif_date) sub.push(esc(p.notif_date));
                        if (sub.length) notifHtml += '<div style="font-size:10px;color:#888;">' + sub.join(' · ') + '</div>';
                    }

                    rows += '<tr' + (p.is_current ? ' style="background-color:#fcf8e3;"' : '') + '>';
                    rows += '<td style="white-space:nowrap;"><a href="' + p.url + '" target="_blank"><i class="fa fa-file-text-o"></i> ' + esc(p.po_number) + '</a>' +
                        (p.is_current
                            ? ' <span class="label label-success" style="font-size:10px;"><i class="fa fa-hand-o-left"></i> PO ini</span>'
                            : ' <span class="label label-default" style="font-size:10px;background:' + stColor + ';color:#fff;">' + esc(p.status) + '</span>') + '</td>';
                    rows += '<td style="text-align:center;white-space:nowrap;"><span class="label label-default" style="font-size:10px;">' + esc(p.kategori || '-') + '</span></td>';
                    rows += '<td style="white-space:nowrap;">' + esc(p.po_date) + '</td>';
                    rows += '<td style="text-align:right;white-space:nowrap;"><strong>' + formatNum(p.qty) + '</strong> pcs</td>';
                    rows += '<td style="text-align:right;white-space:nowrap;">' + nettoFmt + ' ' + esc(p.uom || '') + '</td>';
                    rows += '<td>' + esc(p.produk) + '</td>';
                    rows += '<td style="white-space:nowrap;">' + (p.formula_no ? '<strong>' + esc(p.formula_no) + '</strong>' : '<span class="text-muted">-</span>') + '</td>';
                    rows += '<td style="text-align:center;">' + verifBadge + '</td>';
                    rows += '<td>' + notifHtml + '</td>';
                    rows += '</tr>';
                });

                if (allPos.length === 0) {
                    rows = '<tr><td colspan="9" class="text-muted" style="text-align:center;">Tidak ada data</td></tr>';
                }

                $('#repeat-po-tbody').html(rows);
                $('#repeat-po-pageinfo').text(
                    allPos.length === 0 ? '-' :
                    'Menampilkan ' + (start + 1).toLocaleString('id-ID') + '\u2013' +
                    Math.min(start + PAGE_SIZE, allPos.length).toLocaleString('id-ID') + ' dari ' +
                    allPos.length.toLocaleString('id-ID') + ' PO'
                );
                $('#repeat-po-pagecur').text(page + '/' + totalPages);
                $('#repeat-po-prev').prop('disabled', page <= 1);
                $('#repeat-po-next').prop('disabled', page >= totalPages);
            }

            $.getJSON('{{ route('ppic.material-check.repeat-orders') }}', { po_item_id: {{ $poItem->id }} })
                .done(function (res) {
                    if (!res || !res.match_by || !res.pos || !res.pos.length) {
                        return;
                    }

                    var totalPos = Number(res.pos.length);
                    var titleText = totalPos > 1
                        ? '<i class="fa fa-repeat"></i> <strong>Repeat Order</strong> &mdash; produk/formulasi ini tercatat di <strong>' + totalPos.toLocaleString('id-ID') + ' PO</strong>'
                        : '<i class="fa fa-repeat"></i> <strong>Repeat Order</strong> &mdash; belum ada riwayat PO lain untuk produk/formulasi ini';
                    $('#repeat-po-title').html(titleText +
                        '<i class="fa fa-chevron-down pull-right" style="margin-top:2px;"></i>'
                    );

                    var html =
                        '<div style="max-height:320px;overflow:auto;-webkit-overflow-scrolling:touch;border:1px solid #ddd;">' +
                        '<table class="table table-condensed table-bordered" style="margin-bottom:0;font-size:12px;min-width:900px;">' +
                        '<thead><tr>' +
                        '<th style="width:20%;position:sticky;top:0;background:#f4f6f7;z-index:2;white-space:nowrap;">No PO</th>' +
                        '<th style="width:6%;text-align:center;position:sticky;top:0;background:#f4f6f7;z-index:2;">Kat.</th>' +
                        '<th style="width:8%;position:sticky;top:0;background:#f4f6f7;z-index:2;white-space:nowrap;">Tanggal</th>' +
                        '<th style="width:7%;text-align:right;position:sticky;top:0;background:#f4f6f7;z-index:2;white-space:nowrap;">Qty</th>' +
                        '<th style="width:8%;text-align:right;position:sticky;top:0;background:#f4f6f7;z-index:2;white-space:nowrap;">Netto</th>' +
                        '<th style="position:sticky;top:0;background:#f4f6f7;z-index:2;">Produk</th>' +
                        '<th style="width:12%;position:sticky;top:0;background:#f4f6f7;z-index:2;white-space:nowrap;">Formulasi</th>' +
                        '<th style="width:8%;text-align:center;position:sticky;top:0;background:#f4f6f7;z-index:2;">Verif</th>' +
                        '<th style="width:11%;position:sticky;top:0;background:#f4f6f7;z-index:2;">Notif</th>' +
                        '</tr></thead><tbody id="repeat-po-tbody"></tbody>' +
                        '</table></div>';

                    html +=
                        '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;flex-wrap:wrap;gap:6px;">' +
                        '<small class="text-muted" id="repeat-po-pageinfo"></small>' +
                        '<div style="display:flex;align-items:center;gap:4px;">' +
                        '<button type="button" class="btn btn-default btn-xs" id="repeat-po-prev"><i class="fa fa-chevron-left"></i></button>' +
                        '<span style="font-size:12px;padding:0 6px;" id="repeat-po-pagecur"></span>' +
                        '<button type="button" class="btn btn-default btn-xs" id="repeat-po-next"><i class="fa fa-chevron-right"></i></button>' +
                        '</div></div>';

                    $('#repeat-po-body').html(html);

                    allPos = res.pos || [];
                    totalPages = Math.max(1, Math.ceil(allPos.length / PAGE_SIZE));
                    page = 1;
                    renderRows();

                    $('#repeat-po-prev').on('click', function () { if (page > 1) { page--; renderRows(); } });
                    $('#repeat-po-next').on('click', function () { if (page < totalPages) { page++; renderRows(); } });

                    panel.show();
                    $('#repeat-po-collapse').addClass('in');
                })
                .fail(function () {
                    panel.css('border-color', '#f39c12');
                    panel.find('.panel-heading').css({'background-color': '#f39c12', 'border-color': '#f39c12'});
                    $('#repeat-po-title').html('<i class="fa fa-exclamation-triangle"></i> Gagal memuat riwayat PO<i class="fa fa-chevron-down pull-right" style="margin-top:2px;"></i>');
                    panel.show();
                });
        })();

        var previewTimer = null;

        function calculatePreview() {
            var qty = parseFloat($('#qty_produksi').val()) || 0;
            if (qty <= 0) {
                $('#preview-tbody tr').each(function() {
                    $(this).find('.col-kebutuhan, .col-stok, .col-status, .col-kekurangan').text('-');
                });
                return;
            }

            $('#preview-tbody tr').each(function() {
                $(this).find('.col-kebutuhan, .col-stok, .col-status, .col-kekurangan').html('<i class="fa fa-spinner fa-pulse text-muted"></i>');
            });

            $.get('{{ route('ppic.material-check.calculate-preview') }}', {
                po_item_id: '{{ $poItem->id }}',
                qty_produksi: qty,
                overhead_type: $('#overhead_type').val(),
                overhead_value: parseFloat($('#overhead_value').val()) || 0,
            }, function(res) {
                if (!res.success) return;

                $('#preview-tbody tr').each(function() {
                    var id = $(this).data('detail-id');
                    var detail = res.details.find(function(d) { return d.id == id; });
                    if (!detail) return;

                    var fmt = function(v) { return formatNum(v); };

                    var namaCell = $(this).find('.col-nama');
                    namaCell.find('.badge-sample').remove();
                    if (detail.is_sample) {
                        namaCell.find('strong').after(' <span class="badge badge-sample" style="background:#8e44ad;color:#fff;font-size:9px;vertical-align:middle;margin-left:4px;">SAMPLE</span>');
                    }

                    $(this).find('.col-kebutuhan').text(detail.qty_kebutuhan_formatted + ' gr');

                    if (detail.is_unlimited) {
                        $(this).find('.col-stok').html('<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>');
                    } else if (detail.stok_gudang > 0) {
                        $(this).find('.col-stok').html('<span class="text-success">' + detail.stok_gudang_formatted + ' gr</span>');
                    } else {
                        $(this).find('.col-stok').html('<span class="text-muted">' + detail.stok_gudang_formatted + ' gr</span>');
                    }

                    if (detail.status_ketersediaan === 'CUKUP') {
                        $(this).find('.col-status').html('<span class="label label-success">CUKUP</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-success">0 gr</span>');
                    } else {
                        $(this).find('.col-status').html('<span class="label label-danger">KURANG</span>');
                        $(this).find('.col-kekurangan').html('<span class="text-danger">' + detail.selisih_kekurangan_formatted + ' gr</span>');
                    }
                });
            });
        }

        function debouncedPreview() {
            updatePreview();
            clearTimeout(previewTimer);
            $('#preview-tbody tr').each(function() {
                $(this).find('.col-kebutuhan, .col-stok, .col-status, .col-kekurangan').html('<i class="fa fa-spinner fa-pulse text-muted"></i>');
            });
            previewTimer = setTimeout(calculatePreview, 600);
        }

        $(document).ready(function() {
            updateOverheadUnit();

            $('#qty_produksi, #overhead_value').on('input', debouncedPreview);
            $('#overhead_type').on('change', function() {
                updateOverheadUnit();
                debouncedPreview();
            });

            $('#form-cek').on('submit', function(e) {
                var qty = parseFloat($('#qty_produksi').val()) || 0;
                if (qty > QTY_PO) {
                    if (!confirm('Qty produksi (' + formatNum(qty) + ') melebihi qty PO (' + formatNum(
                            QTY_PO) + ' pcs). Apakah Anda yakin ingin melanjutkan?')) {
                        e.preventDefault();
                    }
                }
            });

            $('#btn-spec-modal').on('click', function() {
                var formulaId = {{ $formula ? $formula->id : 'null' }};
                if (!formulaId) return;

                $('#spec-loading').show();
                $('#spec-content').hide();
                $('#spec-not-found').hide();
                $('#modal-spec').modal('show');

                $.get('{{ route('ppic.material-check.get-formula-spec', ':id') }}'.replace(':id',
                    formulaId), function(res) {
                    $('#spec-loading').hide();

                    if (res.success) {
                        var f = res.formula;
                        var s = res.specification;

                        $('#spec-formula-no').text(f.formula_no || '-');
                        $('#spec-product-name').text(f.product_name || '-');
                        if (s && s.status_label) {
                            $('#spec-status').html('<span class="badge ' + (s.status_color || '') +
                                '">' + s.status_label + '</span>');
                        } else {
                            $('#spec-status').text('-');
                        }

                        if (s) {
                            $('#spec-color').text(s.color || '-');
                            $('#spec-form-types').text(s.form_types || '-');
                            $('#spec-odor').text(s.odor || '-');
                            $('#spec-packaging').text(s.packaging_type ? s.packaging_type
                                .package_name : '-');
                            $('#spec-homogeneity').text(s.homogeneity || '-');

                            $('#spec-ph-std').text(s.ph_standard || '-');
                            $('#spec-ph-result').text(s.ph_result || '-');
                            $('#spec-vis-rotor-std').text(s.viscosity_standard_rotor || '-');
                            $('#spec-vis-rotor-result').text(s.viscosity_result_rotor || '-');
                            $('#spec-revs-std').text(s.revs_standard || '-');
                            $('#spec-revs-result').text(s.revs_result || '-');
                            $('#spec-vis-time-std').text(s.viscosity_time_standard || '-');
                            $('#spec-vis-time-result').text(s.viscosity_time_result || '-');
                            $('#spec-angle-std').text(s.angle_standard || '-');
                            $('#spec-angle-result').text(s.angle_result || '-');
                            $('#spec-range-std').text(s.range_standard || '-');
                            $('#spec-range-result').text(s.range_result || '-');
                            $('#spec-density-std').text(s.density_standard || '-');
                            $('#spec-density-result').text(s.density_result || '-');

                            if (s.note) {
                                $('#spec-note').text(s.note);
                                $('#spec-note-wrap').show();
                            } else {
                                $('#spec-note-wrap').hide();
                            }

                            $('#spec-content').show();
                        } else {
                            $('#spec-not-found').show();
                        }
                    } else {
                        $('#spec-not-found').show();
                    }
                }).fail(function() {
                    $('#spec-loading').hide();
                    $('#spec-not-found').show();
                });
            });

            $('#btn-calc-print').on('click', function() {
                var qty = $('#qty_produksi').val();
                if (!qty || parseFloat(qty) <= 0) {
                    alert('Isi Qty Produksi terlebih dahulu.');
                    return;
                }
                var overheadType = $('#overhead_type').val();
                var overheadValue = $('#overhead_value').val() || 0;
                var url = '{{ route('ppic.material-check.calculator-print') }}'
                    + '?po_item_id={{ $poItem->id }}'
                    + '&qty_produksi=' + encodeURIComponent(qty)
                    + '&overhead_type=' + encodeURIComponent(overheadType)
                    + '&overhead_value=' + encodeURIComponent(overheadValue);
                window.open(url, '_blank');
            });

            var capturedCanvas = null;

            $('#btn-capture').on('click', function() {
                var qty = $('#qty_produksi').val();
                if (!qty || parseFloat(qty) <= 0) {
                    alert('Isi Qty Produksi terlebih dahulu.');
                    return;
                }

                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Capturing...');
                $('#capture-image').attr('src', '');
                $('#modal-capture').modal('show');
                $('#capture-loading').show();
                $('#capture-result').hide();

                setTimeout(function() {
                    var poRows = $('.panel:has(.panel-title:contains("Informasi Purchase Order")) .table tr');
                    var productName = poRows.eq(1).find('td').eq(0).text().trim();
                    var nettoText = $.trim(poRows.eq(2).find('td').eq(0).text());
                    var formulaNo = poRows.eq(2).find('td').eq(1).text().replace(/Lihat Spesifikasi/i, '').trim();

                    var calcPanel = btn.closest('.panel');
                    var calcTable = calcPanel.find('table').clone(true, true);
                    calcTable.find('.fa-building').remove();
                    calcTable.find('.btn, .badge-sample, button').remove();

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
                        '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;width:120px;">Nama Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + productName + '</td></tr>' +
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
