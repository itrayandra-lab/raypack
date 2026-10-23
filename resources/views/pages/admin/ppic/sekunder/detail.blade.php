@extends('layouts.admin.app')
@section('title', $page)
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
    $sl = $statusLabels[$sekunder?->status] ?? ['label' => 'Draft', 'class' => 'label-default'];
    $canEdit = auth()->user()->can('ppic.produksi.update');

    $durasi = '';
    if ($sekunder && $sekunder->activities->count()) {
        $workSeconds = 0;
        $lastStart = null;
        foreach ($sekunder->activities->sortBy('started_at') as $act) {
            if (in_array($act->activity, ['START', 'RESUME'])) {
                $lastStart = $act->started_at;
            } elseif (in_array($act->activity, ['PENDING', 'FINISH']) && $lastStart) {
                $workSeconds += $act->started_at->diffInSeconds($lastStart, true);
                $lastStart = null;
            }
        }
        if ($lastStart && in_array($sekunder->status, ['draft', 'proses'])) {
            $workSeconds += (int) now()->diffInSeconds($lastStart, true);
        }
        if ($workSeconds > 0) {
            $jam = intdiv($workSeconds, 3600);
            $menit = intdiv($workSeconds % 3600, 60);
            $durasi = ($jam > 0 ? $jam . ' jam ' : '') . $menit . ' menit';
        }
    }

    $totalHandoverQty = $filling ? $filling->handovers->sum('qty') : 0;
    $totalDiterima = $filling ? $filling->handovers->where('status', 'diterima')->sum('qty') : 0;

    $gudangJadiQty = $sekunder && $sekunder->productionItem
        ? \App\Models\Stock::where('item_type', 'FinishGoodItem')
            ->where('item_id', $item->id)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->sum('qty_total')
        : 0;
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produk</h4></div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                    <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                    <tr><th>Netto</th><td>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</td></tr>
                    <tr><th>Status Filling</th><td>{{ $filling?->status ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-clock-o"></i> Waktu Pengerjaan</h4></div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:160px;">Status Produksi</th><td><span class="label {{ $sl['class'] }}" style="font-size:12px;">{{ $sl['label'] }}</span></td></tr>
                    <tr><th>Tanggal Mulai</th><td>{{ $sekunder?->tanggal_mulai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_mulai)) : '-' }}</td></tr>
                    <tr><th>Tanggal Selesai</th><td>{{ $sekunder?->tanggal_selesai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_selesai)) : '-' }}</td></tr>
                    <tr><th>Durasi</th><td>{{ $durasi ?: '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

@if($sekunder)
<div class="row">
    <div class="col-md-6">
        <div class="panel panel-primary">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-tasks"></i> Data Pengerjaan Sekunder</h4></div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:160px;">Jenis Dus</th><td>{{ $sekunder->jenis_dus ?? '-' }}</td></tr>
                    <tr><th>Qty/Dus</th><td>{{ $sekunder->qty_per_dus ? number_format($sekunder->qty_per_dus, 0, ',', '.') : '-' }}</td></tr>
                    <tr><th>Qty Dikerjakan</th><td>{{ $sekunder->qty_dikerjakan ? number_format($sekunder->qty_dikerjakan, 0, ',', '.') . ' pcs' : '-' }}</td></tr>
                    <tr><th>Produk Packing</th><td>{{ $sekunder->qty_produk_packing ?? '-' }}</td></tr>
                    <tr><th>Sample Pertinggal</th><td>{{ $sekunder->sample_pertinggal ?? '-' }}</td></tr>
                    <tr><th>Operator</th><td>{{ $sekunder->operator ?? '-' }}</td></tr>
                    <tr><th>Keterangan</th><td>{{ $sekunder->keterangan ?? '-' }}</td></tr>
                    <tr><th>Gudang Produk Jadi</th>
                        <td>
                            @if($gudangJadiQty > 0)
                                <span class="label label-success" style="font-size:11px;"><i class="fa fa-check"></i> Dikirim {{ number_format($gudangJadiQty, 0, ',', '.') }} pcs</span>
                            @else
                                <span class="label label-default">Belum dikirim</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        @if($sekunder->activities && $sekunder->activities->count())
        <div class="panel panel-default">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Aktivitas</h4></div>
            <div class="panel-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style="width:30px;">#</th>
                            <th>Aktivitas</th>
                            <th>Catatan</th>
                            <th>Waktu</th>
                            <th>Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sekunder->activities->sortBy('started_at') as $i => $act)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                @if($act->activity === 'START')
                                    <span class="label label-primary">Mulai</span>
                                @elseif($act->activity === 'PENDING')
                                    <span class="label label-warning">Ditunda</span>
                                @elseif($act->activity === 'RESUME')
                                    <span class="label label-info">Lanjut</span>
                                @elseif($act->activity === 'FINISH')
                                    <span class="label label-success">Selesai</span>
                                @else
                                    <span class="label label-default">{{ $act->activity }}</span>
                                @endif
                            </td>
                            <td>{{ $act->note ?? '-' }}</td>
                            <td>{{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }}</td>
                            <td>{{ $act->creator?->name ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info">Data sekunder belum tersedia untuk item ini.</div>
    </div>
</div>
@endif

<div class="panel-group" id="accordionPenerimaanLabel" style="margin-bottom:0;">

@if($filling && $filling->handovers->count())
<div class="panel panel-success">
    <div class="panel-heading">
        <h4 class="panel-title">
            <a data-toggle="collapse" data-parent="#accordionPenerimaanLabel" href="#collapsePenerimaan">
                <i class="fa fa-inbox"></i> Penerimaan Barang / Box dari Filling
            </a>
        </h4>
    </div>
    <div id="collapsePenerimaan" class="panel-collapse collapse in">
        <div class="panel-body">
            <div class="row" style="margin-bottom:15px;">
                <div class="col-sm-4">
                    <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                        <div style="font-size:24px;font-weight:bold;color:#337ab7;">{{ number_format($totalHandoverQty, 0, ',', '.') }}</div>
                        <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Total Diserahkan (pcs)</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                        <div style="font-size:24px;font-weight:bold;color:#f0ad4e;">{{ number_format($totalHandoverQty - $totalDiterima, 0, ',', '.') }}</div>
                        <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Menunggu Diterima (pcs)</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                        <div style="font-size:24px;font-weight:bold;color:#5cb85c;">{{ number_format($totalDiterima, 0, ',', '.') }}</div>
                        <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Diterima (pcs)</div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>{{ $filling->metode_transfer === 'box' ? 'Box' : 'Jam' }}</th>
                            <th>Qty (pcs)</th>
                            <th>Status</th>
                            <th>Dari</th>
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
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada data penyerahan</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

@if($sekunder && $sekunder->boxes->count())
<div class="panel panel-warning">
    <div class="panel-heading">
        <h4 class="panel-title">
            <a data-toggle="collapse" data-parent="#accordionPenerimaanLabel" href="#collapseLabelDus">
                <i class="fa fa-cubes"></i> Label Dus
            </a>
        </h4>
    </div>
    <div id="collapseLabelDus" class="panel-collapse collapse">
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
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sekunder->boxes->sortBy('box_number') as $i => $box)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><strong>{{ $box->box_code }}</strong></td>
                            <td>{{ $box->batch_number }}</td>
                            <td>{{ $box->product_name }}</td>
                            <td>{{ $fmt($box->total_units) }}</td>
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
                                    <span class="label label-info">Dikirim</span>
                                @endif
                            </td>
                            <td>{{ $box->creator?->name ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

</div>

@endsection
