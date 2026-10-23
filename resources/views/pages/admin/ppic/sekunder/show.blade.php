@extends('layouts.admin.app')
@section('title', $page)
@section('back-url', route('ppic.sekunder.index'))
@section('content')
@php
    $prod = $item->production;
    $filling = $item->filling;
    $uomSymbol = $prod?->uom?->symbol ?? 'gr';
    $nettoLabel = $prod?->netto ?? 0;

    $statusLabels = [
        'draft'  => ['label' => 'Draft',   'class' => 'label-default'],
        'pending'=> ['label' => 'Ditunda', 'class' => 'label-info'],
        'proses' => ['label' => 'Diproses','class' => 'label-warning'],
        'selesai'=> ['label' => 'Selesai', 'class' => 'label-success'],
    ];
    $sl = $statusLabels[$sekunder->status] ?? $statusLabels['draft'];
    $canEdit = auth()->user()->can('ppic.produksi.update');

    $workSeconds = $totalPendingTime + $elapsedSeconds;
    $durasi = '';
    if ($workSeconds > 0) {
        $jam = intdiv($workSeconds, 3600);
        $menit = intdiv($workSeconds % 3600, 60);
        $durasi = ($jam > 0 ? $jam . ' jam ' : '') . $menit . ' menit';
    }

    $totalHandoverQty = $filling ? $filling->handovers->sum('qty') : 0;
    $totalDiterima = $filling ? $filling->handovers->where('status', 'diterima')->sum('qty') : 0;

    $jenisDusOptions = ['Master Dus Besar', 'Master Dus Kecil'];

    $qtyKerja = (float) ($sekunder->qty_dikerjakan ?? 0);
    $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
    $pctKerja = $totalDiterima > 0 ? min(100, (int) round($qtyKerja / $totalDiterima * 100)) : 0;
    $pctLabel = $qtyKerja > 0 ? min(100, (int) round($labeledQty / $qtyKerja * 100)) : 0;
    $pctKirim = $qtyKerja > 0 ? min(100, (int) round($terkirimGudang / $qtyKerja * 100)) : 0;
@endphp

<style>
    .sek-detail .hero {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;
        padding: 22px 26px; border-radius: 10px; color: #fff; margin-bottom: 20px;
        background: linear-gradient(135deg, #5b7a9d, #3b5a7d); box-shadow: 0 2px 8px rgba(0,0,0,.08);
    }
    .sek-detail .hero.hero-draft { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }
    .sek-detail .hero.hero-pending { background: linear-gradient(135deg, #5bc0de, #31b0d5); }
    .sek-detail .hero.hero-proses { background: linear-gradient(135deg, #f5b041, #e67e22); }
    .sek-detail .hero.hero-selesai { background: linear-gradient(135deg, #2ecc71, #27ae60); }
    .sek-detail .hero .hero-badge {
        display: inline-block; background: rgba(255,255,255,.92); color: #333; font-weight: 700;
        font-size: 11px; text-transform: uppercase; letter-spacing: .5px;
        padding: 3px 10px; border-radius: 20px; margin-bottom: 6px;
    }
    .sek-detail .hero .hero-title { font-size: 22px; font-weight: 800; margin: 0; line-height: 1.2; }
    .sek-detail .hero .hero-sub { margin: 2px 0 0; font-size: 13px; opacity: .92; }
    .sek-detail .hero .hero-meta { display: flex; flex-wrap: wrap; gap: 10px 26px; }
    .sek-detail .hero .hero-meta .hm { font-size: 12px; }
    .sek-detail .hero .hero-meta .hm b { display: block; font-size: 14px; font-weight: 700; }

    .sek-detail .kpi-card {
        background: #fff; border: 1px solid #e8e8e8; border-radius: 8px; padding: 14px 16px;
        margin-bottom: 20px; position: relative; border-left: 4px solid #337ab7;
    }
    .sek-detail .kpi-card.k-blue { border-left-color: #337ab7; }
    .sek-detail .kpi-card.k-orange { border-left-color: #f0ad4e; }
    .sek-detail .kpi-card.k-green { border-left-color: #27ae60; }
    .sek-detail .kpi-card.k-purple { border-left-color: #8e44ad; }
    .sek-detail .kpi-card .k-icon { position: absolute; right: 14px; top: 14px; font-size: 22px; color: #d5dbe0; }
    .sek-detail .kpi-card .k-label { font-size: 11px; text-transform: uppercase; letter-spacing: .4px; color: #8a8a8a; font-weight: 600; }
    .sek-detail .kpi-card .k-value { font-size: 24px; font-weight: 800; color: #333; line-height: 1.2; }
    .sek-detail .kpi-card .k-sub { font-size: 11px; color: #aaa; margin-top: 2px; }

    .sek-detail .progress { margin-bottom: 0; }
    .sek-detail .progress-row { margin-bottom: 14px; }
    .sek-detail .progress-row:last-child { margin-bottom: 0; }
    .sek-detail .progress-head { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px; }
    .sek-detail .progress-head .p-title { font-weight: 600; color: #555; }
    .sek-detail .progress-head .p-pct { font-weight: 700; }

    .sek-detail .panel { border-radius: 8px; }
    .sek-detail .panel-heading { border-radius: 7px 7px 0 0; }
    .sek-detail .info-table td { padding: 8px 10px; vertical-align: middle; }
    .sek-detail .info-table td:first-child { width: 160px; color: #888; font-size: 12px; }

    .sek-detail .timeline { position: relative; padding: 0; list-style: none; margin: 0; }
    .sek-detail .timeline:before {
        content: ''; position: absolute; left: 16px; top: 8px; bottom: 8px; width: 2px; background: #e4e7ea;
    }
    .sek-detail .timeline .tl-item { position: relative; padding-left: 48px; padding-bottom: 20px; }
    .sek-detail .timeline .tl-item:last-child { padding-bottom: 0; }
    .sek-detail .timeline .tl-dot {
        position: absolute; left: 8px; top: 0; width: 18px; height: 18px; border-radius: 50%;
        border: 3px solid #fff; box-shadow: 0 0 0 2px #d5dbe0; display: flex; align-items: center; justify-content: center;
    }
    .sek-detail .timeline .tl-dot.d-start { background: #337ab7; }
    .sek-detail .timeline .tl-dot.d-pending { background: #f0ad4e; }
    .sek-detail .timeline .tl-dot.d-resume { background: #5bc0de; }
    .sek-detail .timeline .tl-dot.d-finish { background: #27ae60; }
    .sek-detail .timeline .tl-title { font-weight: 700; font-size: 13px; color: #333; }
    .sek-detail .timeline .tl-time { font-size: 11px; color: #999; }
    .sek-detail .timeline .tl-note { font-size: 12px; color: #666; margin-top: 2px; }
</style>

<div class="sek-detail">

    {{-- HERO STATUS --}}
    <div class="hero hero-{{ $sekunder->status }}">
        <div>
            <span class="hero-badge"><i class="fa fa-circle" style="font-size:8px;vertical-align:middle;"></i> {{ $sl['label'] }}</span>
            <h2 class="hero-title">{{ $item->batch_no ?? '-' }}</h2>
            <p class="hero-sub">
                {{ $namaProduk ?: '-' }}
                @if($nettoLabel) · {{ $fmt($nettoLabel) }} {{ $uomSymbol }} @endif
                · No. Produksi {{ $prod?->production_no ?? '-' }}
            </p>
        </div>
        <div class="hero-meta">
            <div class="hm"><b>Mulai</b>{{ $sekunder->tanggal_mulai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_mulai)) : '-' }}</div>
            <div class="hm"><b>Selesai</b>{{ $sekunder->tanggal_selesai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_selesai)) : '-' }}</div>
            <div class="hm"><b>Durasi</b>{{ $durasi ?: '-' }}</div>
            <div class="hm"><b>Operator</b>{{ $sekunder->operator ?: ($sekunder->creator?->name ?? '-') }}</div>
        </div>
    </div>

    {{-- KPI CARDS --}}
    <div class="row">
        <div class="col-md-3 col-sm-6">
            <div class="kpi-card k-blue">
                <i class="fa fa-inbox k-icon"></i>
                <div class="k-label">Total Diterima</div>
                <div class="k-value">{{ number_format($totalDiterima, 0, ',', '.') }}</div>
                <div class="k-sub">dari {{ number_format($totalHandoverQty, 0, ',', '.') }} pcs diserahkan</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-card k-orange">
                <i class="fa fa-cubes k-icon"></i>
                <div class="k-label">Qty Dikerjakan</div>
                <div class="k-value">{{ number_format($qtyKerja, 0, ',', '.') }}</div>
                <div class="k-sub">pcs</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-card k-green">
                <i class="fa fa-tag k-icon"></i>
                <div class="k-label">Dus Dilabel</div>
                <div class="k-value">{{ number_format($labeledDus, 0, ',', '.') }}</div>
                <div class="k-sub">{{ number_format($labeledQty, 0, ',', '.') }} pcs</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-card k-purple">
                <i class="fa fa-archive k-icon"></i>
                <div class="k-label">Terkirim ke Gudang</div>
                <div class="k-value">{{ number_format($terkirimGudang, 0, ',', '.') }}</div>
                <div class="k-sub">pcs</div>
            </div>
        </div>
    </div>

    {{-- PROGRESS --}}
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-bar-chart"></i> Progress</h4></div>
                <div class="panel-body">
                    <div class="progress-row">
                        <div class="progress-head"><span class="p-title">Pengerjaan ({{ number_format($qtyKerja, 0, ',', '.') }} / {{ number_format($totalDiterima, 0, ',', '.') }} pcs)</span><span class="p-pct">{{ $pctKerja }}%</span></div>
                        <div class="progress"><div class="progress-bar progress-bar-warning" style="width: {{ $pctKerja }}%;"></div></div>
                    </div>
                    <div class="progress-row">
                        <div class="progress-head"><span class="p-title">Label Dibuat ({{ number_format($labeledQty, 0, ',', '.') }} / {{ number_format($qtyKerja, 0, ',', '.') }} pcs)</span><span class="p-pct">{{ $pctLabel }}%</span></div>
                        <div class="progress"><div class="progress-bar progress-bar-success" style="width: {{ $pctLabel }}%;"></div></div>
                    </div>
                    <div class="progress-row">
                        <div class="progress-head"><span class="p-title">Terkirim Gudang ({{ number_format($terkirimGudang, 0, ',', '.') }} / {{ number_format($qtyKerja, 0, ',', '.') }} pcs)</span><span class="p-pct">{{ $pctKirim }}%</span></div>
                        <div class="progress"><div class="progress-bar" style="width: {{ $pctKirim }}%; background:#8e44ad;"></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- INFO PRODUK + WAKTU PENGERJAAN --}}
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-info">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produk</h4></div>
                <div class="panel-body" style="padding:0;">
                    <table class="table table-bordered table-condensed info-table" style="margin:0;">
                        <tr><th>No. Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                        <tr><th>Produk</th><td>{{ $namaProduk ?: '-' }}</td></tr>
                        <tr><th>Netto</th><td>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</td></tr>
                        <tr><th>No. Produksi</th><td>{{ $prod?->production_no ?? '-' }}</td></tr>
                        <tr><th>Status Filling</th><td>{{ $filling?->status ?? '-' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-info">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-clock-o"></i> Waktu Pengerjaan</h4></div>
                <div class="panel-body" style="padding:0;">
                    <table class="table table-bordered table-condensed info-table" style="margin:0;">
                        <tr><th>Status Produksi</th><td><span class="label {{ $sl['class'] }}" style="font-size:12px;">{{ $sl['label'] }}</span></td></tr>
                        <tr><th>Tanggal Mulai</th><td>{{ $sekunder->tanggal_mulai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_mulai)) : '-' }}</td></tr>
                        <tr><th>Tanggal Selesai</th><td>{{ $sekunder->tanggal_selesai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_selesai)) : '-' }}</td></tr>
                        <tr><th>Durasi</th><td>{{ $durasi ?: '-' }}</td></tr>
                        <tr><th>Operator Sistem</th><td>{{ $sekunder->creator?->name ?? '-' }}</td></tr>
                        <tr><th>Operator Produksi</th><td>{{ $sekunder->operator ?? '-' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if($filling && $filling->handovers->count())
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-success">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-inbox"></i> Penerimaan Barang / Box dari Filling</h4></div>
                <div class="panel-body">
                    <div class="row" style="margin-bottom:15px;">
                        <div class="col-sm-4">
                            <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                                <div style="font-size:24px;font-weight:bold;color:#337ab7;" id="sumTotal">{{ number_format($totalHandoverQty, 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Total Diserahkan (pcs)</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                                <div style="font-size:24px;font-weight:bold;color:#f0ad4e;" id="sumMenunggu">{{ number_format($totalHandoverQty - $totalDiterima, 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Menunggu Diterima (pcs)</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                                <div style="font-size:24px;font-weight:bold;color:#5cb85c;" id="sumDiterima">{{ number_format($totalDiterima, 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Diterima (pcs)</div>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="tabel-handover" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ $filling->metode_transfer === 'box' ? 'Box' : 'Jam' }}</th>
                                    <th>Qty (pcs)</th>
                                    <th>Status</th>
                                    <th>Dari</th>
                                    @if($canEdit)
                                    <th style="width:80px;">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($filling->handovers as $ho)
                                <tr>
                                    <td><strong>{{ $filling->metode_transfer === 'box' ? ($ho->box_no ?? '-') : ($ho->jam_kirim ? date('H:i', strtotime($ho->jam_kirim)) : '-') }}</strong></td>
                                    <td>{{ number_format($ho->qty, 0, ',', '.') }}</td>
                                    <td>
                                        @if($ho->status === 'menunggu_sekunder')
                                            <span class="label label-warning">Menunggu</span>
                                        @else
                                            <span class="label label-success">Diterima</span>
                                        @endif
                                    </td>
                                    <td>{{ $ho->creator?->name ?? '-' }}</td>
                                    @if($canEdit)
                                    <td>
                                        <button type="button" class="btn btn-xs btn-terima-handover {{ $ho->status === 'diterima' ? 'btn-default' : 'btn-success' }}"
                                                data-handover-id="{{ $ho->id }}"
                                                data-status="{{ $ho->status }}"
                                                data-url="{{ route('ppic.filling.handover.terima', [$item->id, $ho->id]) }}">
                                            <i class="fa {{ $ho->status === 'diterima' ? 'fa-check' : 'fa-check-circle-o' }}"></i>
                                            {{ $ho->status === 'diterima' ? 'Diterima' : 'Terima' }}
                                        </button>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr><td colspan="{{ $canEdit ? 5 : 4 }}" class="text-center text-muted">Belum ada data penyerahan</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-tasks"></i> Data Pengerjaan Sekunder</h4></div>
                <div class="panel-body">
                    <form id="form-sekunder" method="POST" action="{{ route('ppic.sekunder.update', $item->id) }}">
                        @csrf
                        <input type="hidden" name="action_type" id="action_type" value="save">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Jenis Dus</label>
                                    @if($canEdit && $sekunder->status !== 'pending')
                                    <select name="jenis_dus" class="form-control">
                                        <option value="">- Pilih -</option>
                                        @foreach($jenisDusOptions as $opt)
                                        <option value="{{ $opt }}" {{ $sekunder->jenis_dus === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                    @else
                                    <input type="text" class="form-control" value="{{ $sekunder->jenis_dus ?? '-' }}" readonly>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Qty/Dus</label>
                                    <input type="number" name="qty_per_dus" class="form-control" value="{{ $sekunder->qty_per_dus }}" min="0" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Operator</label>
                                    <input type="text" name="operator" class="form-control" value="{{ $sekunder->operator }}" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Qty Dikerjakan (pcs)</label>
                                    <input type="number" name="qty_dikerjakan" class="form-control" value="{{ $sekunder->qty_dikerjakan }}" min="0" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Produk Packing (Dus)</label>
                                    <input type="text" name="qty_produk_packing" class="form-control" value="{{ $sekunder->qty_produk_packing }}" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Sample PerTinggal</label>
                                    <input type="text" name="sample_pertinggal" class="form-control" value="{{ $sekunder->sample_pertinggal }}" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="2" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>{{ $sekunder->keterangan }}</textarea>
                                </div>
                            </div>
                        </div>
                    </form>
                    <div style="margin-top:15px;">
                        @if($canEdit && $sekunder->status === 'draft')
                            <form method="POST" action="{{ route('ppic.sekunder.mulai', $item->id) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-primary"><i class="fa fa-play"></i> Mulai Proses</button>
                            </form>
                        @elseif($canEdit && $sekunder->status === 'proses')
                            <button type="submit" class="btn btn-primary" data-action="save"><i class="fa fa-save"></i> Simpan Data</button>
                            <button type="button" class="btn btn-warning" data-action="pending"><i class="fa fa-pause"></i> Tunda</button>
                            <button type="button" class="btn btn-success" data-action="selesai"><i class="fa fa-check"></i> Selesaikan</button>
                        @elseif($canEdit && $sekunder->status === 'pending')
                            <form method="POST" action="{{ route('ppic.sekunder.lanjut-proses', $item->id) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-success"><i class="fa fa-play"></i> Lanjutkan Proses</button>
                            </form>
                        @elseif($canEdit && $sekunder->status === 'selesai')
                            <button type="submit" class="btn btn-primary" data-action="save"><i class="fa fa-save"></i> Simpan Data</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($sekunder && $sekunder->boxes->count())
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-warning">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Label Dus
                    <span class="pull-right" style="font-weight:normal;font-size:12px;">{{ $sekunder->boxes->count() }} dus · {{ number_format((float) $sekunder->boxes->sum('total_units'), 0, ',', '.') }} pcs</span>
                </h4></div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:30px;">#</th>
                                    <th>ID Dus</th>
                                    <th>No. Batch</th>
                                    <th>Produk</th>
                                    <th>Qty/Dus</th>
                                    <th>Packaging</th>
                                    <th>No. Dus</th>
                                    <th>Status QC</th>
                                    <th>Status Gudang</th>
                                    <th>Dibuat Oleh</th>
                                    @if($canEdit)
                                    <th style="width:50px;">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sekunder->boxes->sortBy('box_number') as $i => $box)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td><strong>{{ $box->box_code }}</strong></td>
                                    <td>{{ $box->batch_number }}</td>
                                    <td>{{ $box->product_name }}</td>
                                    <td>
                                        @if($canEdit && $box->packaging_type !== 'inner_box')
                                        <input type="number" class="form-control input-sm edit-qty-box" data-box-id="{{ $box->id }}" data-url="{{ route('ppic.sekunder.box.update-qty', [$item->id, $box->id]) }}" value="{{ (float) $box->total_units }}" min="1" step="0.01">
                                        @else
                                        {{ $fmt($box->total_units) }}
                                        @endif
                                    </td>
                                    <td>
                                        @if($box->packaging_type === 'inner_box')
                                        <span class="label label-info">Inner Box</span>
                                        <div class="text-muted" style="font-size:11px;">{{ $box->packaging_summary }}</div>
                                        @else
                                        <span class="label label-default">Direct</span>
                                        @endif
                                    </td>
                                    <td>{{ $box->box_number }}</td>
                                    <td>
                                        @if($box->qc_status === 'check_qc')
                                            <span class="label label-warning">Check QC</span>
                                        @elseif($box->qc_status === 'qc_pass')
                                            <span class="label label-success">QC Pass</span>
                                        @else
                                            <span class="label label-danger">QC Fail</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($box->warehouse_status === 'draft')
                                            <span class="label label-default">Draft</span>
                                        @else
                                            <span class="label label-info">{{ $box->warehouse_status_label }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $box->creator?->name ?? '-' }}</td>
                                    @if($canEdit)
                                    <td>
                                        <button type="button" class="btn btn-danger btn-xs btn-delete-box" data-url="{{ route('ppic.sekunder.box.destroy', [$item->id, $box->id]) }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                    @endif
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- RIWAYAT AKTIVITAS --}}
    @if($sekunder->activities && $sekunder->activities->count())
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Aktivitas</h4></div>
                <div class="panel-body">
                    <ul class="timeline">
                        @foreach($sekunder->activities->sortBy('started_at') as $act)
                        @php
                            $tClass = 'd-default';
                            $tTitle = $act->activity;
                            if ($act->activity === 'START') { $tClass = 'd-start'; $tTitle = 'Mulai Proses'; }
                            elseif ($act->activity === 'PENDING') { $tClass = 'd-pending'; $tTitle = 'Ditunda'; }
                            elseif ($act->activity === 'RESUME') { $tClass = 'd-resume'; $tTitle = 'Lanjut Proses'; }
                            elseif ($act->activity === 'FINISH') { $tClass = 'd-finish'; $tTitle = 'Selesai'; }
                        @endphp
                        <li class="tl-item">
                            <span class="tl-dot {{ $tClass }}"></span>
                            <div class="tl-title">{{ $tTitle }}</div>
                            <div class="tl-time"><i class="fa fa-clock-o"></i> {{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }} · {{ $act->creator?->name ?? '-' }}</div>
                            @if($act->note)
                            <div class="tl-note"><i class="fa fa-comment-o"></i> {{ $act->note }}</div>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>

@push('scripts')
<script>
$(function () {
    let actionUrls = {
        save: '{{ route('ppic.sekunder.update', $item->id) }}',
        pending: '{{ route('ppic.sekunder.pending', $item->id) }}',
        selesai: '{{ route('ppic.sekunder.selesai', $item->id) }}',
    };

    $('[data-action]').on('click', function () {
        let action = $(this).data('action');
        let btn = $(this);
        let form = $('#form-sekunder');

        if (action === 'pending') {
            Swal.fire({
                title: 'Tunda Proses Sekunder?',
                input: 'text',
                inputPlaceholder: 'Alasan ditunda (opsional)',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tunda',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#f0ad4e',
                preConfirm: function (note) {
                    return new Promise(function (resolve) {
                        submitAction(action, btn, form, note);
                        resolve();
                    });
                },
                allowOutsideClick: false
            });
            return;
        }

        if (action === 'selesai' && !confirm('Selesaikan proses sekunder?')) return;

        submitAction(action, btn, form);
    });

    function submitAction(action, btn, form, note) {
        $('#action_type').val(action);
        let data = form.serialize();
        if (note !== undefined) {
            data += '&note=' + encodeURIComponent(note);
        }
        let originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + btn.text().trim());

        $.ajax({
            url: actionUrls[action],
            method: 'POST',
            data: data,
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Berhasil.', showConfirmButton: false, timer: 1500 });
                btn.prop('disabled', false).html(originalHtml);
                if (action === 'selesai' || action === 'pending' || action === 'save') {
                    setTimeout(function () { location.reload(); }, 1500);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(originalHtml);
                let msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON?.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON?.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonText: 'OK' });
            }
        });
    }

    $('.btn-terima-handover').on('click', function () {
        let btn = $(this);
        let url = btn.data('url');
        let row = btn.closest('tr');
        let currentStatus = btn.data('status');
        let newStatus = currentStatus === 'diterima' ? 'menunggu_sekunder' : 'diterima';

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: url,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: newStatus
            },
            success: function (res) {
                if (res.success) {
                    btn.data('status', newStatus);
                    if (newStatus === 'diterima') {
                        row.find('td').eq(2).html('<span class="label label-success">Diterima</span>');
                        btn.removeClass('btn-success').addClass('btn-default')
                            .html('<i class="fa fa-check"></i> Diterima');
                    } else {
                        row.find('td').eq(2).html('<span class="label label-warning">Menunggu</span>');
                        btn.removeClass('btn-default').addClass('btn-success')
                            .html('<i class="fa fa-check-circle-o"></i> Terima');
                    }
                    btn.prop('disabled', false);
                    updateSummary();
                }
            },
            error: function () {
                alert('Gagal mengubah status penerimaan.');
                btn.prop('disabled', false).html(currentStatus === 'diterima'
                    ? '<i class="fa fa-check"></i> Diterima'
                    : '<i class="fa fa-check-circle-o"></i> Terima');
            }
        });
    });

    function updateSummary() {
        let total = 0, diterima = 0;
        $('#tabel-handover tbody tr').each(function () {
            let qtyText = $(this).find('td').eq(1).text().replace(/\./g, '');
            let qty = parseInt(qtyText) || 0;
            total += qty;
            if ($(this).find('td').eq(2).find('.label-success').length) {
                diterima += qty;
            }
        });
        let menunggu = total - diterima;

        $('#sumTotal').text(total.toLocaleString('id-ID'));
        $('#sumMenunggu').text(menunggu.toLocaleString('id-ID'));
        $('#sumDiterima').text(diterima.toLocaleString('id-ID'));
    }

    $(document).on('change', '.edit-qty-box', function () {
        let input = $(this);
        let url = input.data('url');
        let totalUnits = parseFloat(input.val()) || 0;
        $.ajax({
            url: url,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                total_units: totalUnits
            },
            dataType: 'json',
            success: function (res) {
                input.removeClass('has-error').addClass('has-success');
                setTimeout(function () { input.removeClass('has-success'); }, 2000);
            },
            error: function (xhr) {
                input.addClass('has-error');
                let msg = 'Gagal mengupdate qty dus.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonText: 'OK' });
            }
        });
    });

    $(document).on('click', '.btn-delete-box', function () {
        let btn = $(this);
        let url = btn.data('url');
        Swal.fire({
            title: 'Hapus Label Dus?',
            text: 'Data label dus akan dihapus secara permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
                $.ajax({
                    url: url,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Label dus berhasil dihapus.', showConfirmButton: false, timer: 1500 });
                        setTimeout(function () { location.reload(); }, 1500);
                    },
                    error: function () {
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Gagal menghapus label dus.', confirmButtonText: 'OK' });
                        btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                    }
                });
            }
        });
    });
});
</script>
@endpush
@endsection
