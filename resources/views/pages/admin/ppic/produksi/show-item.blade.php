@extends('layouts.admin.app')
@section('title', $page)
@php
    $prod = $item->production;
    $check = $check ?? $prod?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? 'gr';
    $prodDate = $prod?->production_date ?? $item->production_date;
    $fmt = function($v) {
        $v = (float) $v;
        if ($v == (int)$v) {
            return number_format($v, 0, ',', '.');
        }
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    };
    $statusTexts = ['pending' => 'Pending', 'planned' => 'Direncanakan', 'in_progress' => 'Diproses', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
    $statusLabels = ['pending' => 'label-default', 'planned' => 'label-info', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'rejected' => 'label-danger'];
    $statusIcons = ['pending' => 'fa-hourglass-half', 'planned' => 'fa-calendar-check-o', 'in_progress' => 'fa-cogs', 'completed' => 'fa-check-circle', 'rejected' => 'fa-times-circle'];
    $productName = ($poItem && $poItem->product)
        ? (($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name)
        : '-';
    $qtyGr = in_array($uom, ['kg', 'L']) ? $item->qty : $item->qty * 1000;
    $machineName = $item->machine?->machine_name ?? $prod?->machine?->machine_name ?? '-';
    $statusLabel = $statusLabels[$item->status] ?? 'label-default';
    $statusIcon = $statusIcons[$item->status] ?? 'fa-question-circle';
    $statusText = $statusTexts[$item->status] ?? $item->status;
@endphp
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-cube"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">

                {{-- Header info singkat --}}
                <div class="row" style="margin-bottom:14px;">
                    <div class="col-md-4 col-sm-4">
                        <div style="padding:10px 12px;background:#f5f8fb;border-left:4px solid #3c8dbc;border-radius:4px;">
                            <small class="text-muted"><i class="fa fa-barcode"></i> No. Batch</small>
                            <div style="font-size:20px;font-weight:bold;color:#2c3e50;">{{ $item->batch_no }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-4">
                        <div style="padding:10px 12px;background:#f5f8fb;border-left:4px solid #27ae60;border-radius:4px;">
                            <small class="text-muted"><i class="fa fa-tag"></i> Produk</small>
                            <div style="font-size:14px;font-weight:bold;color:#2c3e50;">{{ $productName }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-4">
                        <div style="padding:10px 12px;background:#f5f8fb;border-left:4px solid #f39c12;border-radius:4px;">
                            <small class="text-muted"><i class="fa fa-wrench"></i> Mesin</small>
                            <div style="font-size:14px;font-weight:bold;color:#2c3e50;">{{ $machineName }}</div>
                        </div>
                    </div>
                </div>

                {{-- Stat boxes --}}
                <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                    <div class="small-box text-center" style="flex:1 1 170px;background:#eaf4fb;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:24px;font-weight:bold;color:#2980b9;"><i class="fa fa-industry" style="font-size:18px;"></i> {{ $fmt($prod?->qty_production ?? 0) }}</div>
                        <div style="font-size:11px;color:#666;">Qty Produksi (unit)</div>
                    </div>
                    <div class="small-box text-center" style="flex:1 1 170px;background:#fdeef0;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:24px;font-weight:bold;color:#c0392b;">
                            @if($check && $check->overhead_type !== 'None')
                                {{ $check->overhead_type === 'Persentase' ? $fmt($check->overhead_value) . ' %' : $fmt($check->overhead_value) . ' ' . $uom }}
                            @else
                                -
                            @endif
                        </div>
                        <div style="font-size:11px;color:#666;">Overhead</div>
                    </div>
                    <div class="small-box text-center" style="flex:1 1 170px;background:#eafaf1;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:20px;font-weight:bold;color:#27ae60;white-space:nowrap;"><i class="fa fa-balance-scale" style="font-size:16px;"></i> {{ $fmt($prod?->total_production ?? 0) }} gr <span style="font-weight:normal;color:#bbb;">/</span> {{ $fmt($item->qty) }} kg</div>
                        <div style="font-size:11px;color:#666;">Total Produksi / Qty Batch</div>
                    </div>
                    <div class="small-box text-center" style="flex:1 1 170px;background:#fef9e7;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:24px;font-weight:bold;color:#f39c12;"><i class="fa fa-cubes" style="font-size:18px;"></i> {{ $fmt($prod?->total_lot ?? 0) }}</div>
                        <div style="font-size:11px;color:#666;">Total Lot</div>
                    </div>
                </div>

                {{-- Detail 2 kolom --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-info">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-industry"></i> Info Produksi &amp; Produk</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-hover" style="margin-bottom:0;">
                                    <tbody>
                                        <tr>
                                            <td style="width:40%;padding-left:16px;"><i class="fa fa-file-text-o text-primary" style="width:22px;"></i> No. Produksi</td>
                                            <td><strong>{{ $prod?->production_no ?? '-' }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-shopping-cart text-primary" style="width:22px;"></i> No. PO</td>
                                            <td><strong>{{ $check?->purchaseOrder?->po_number ?? '-' }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-building-o text-primary" style="width:22px;"></i> Customer</td>
                                            <td>{{ $check?->purchaseOrder?->customer?->full_name ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-flask text-primary" style="width:22px;"></i> No. Formula</td>
                                            <td>{{ $check?->formula?->formula_no ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-cube text-primary" style="width:22px;"></i> Netto</td>
                                            <td>{{ $fmt($prod?->netto ?? 0) }} {{ $uom }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-list-ol text-primary" style="width:22px;"></i> Qty PO</td>
                                            <td>{{ $fmt($prod?->qty_po ?? 0) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-cubes"></i> Info Batch</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-hover" style="margin-bottom:0;">
                                    <tbody>
                                        <tr>
                                            <td style="width:40%;padding-left:16px;"><i class="fa fa-barcode text-success" style="width:22px;"></i> No. Batch</td>
                                            <td><strong>{{ $item->batch_no }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-weight text-success" style="width:22px;"></i> Qty (kg)</td>
                                            <td>{{ $fmt($item->qty) }} kg</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-balance-scale text-success" style="width:22px;"></i> Qty ({{ $uom }})</td>
                                            <td>{{ $fmt($qtyGr) }} {{ $uom }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-calendar text-success" style="width:22px;"></i> Tanggal Produksi</td>
                                            <td>{{ $item->production_date ? date('d/m/Y', strtotime($item->production_date)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-clock-o text-success" style="width:22px;"></i> Expired Date</td>
                                            <td>{{ $item->expired_date ? date('d/m/Y', strtotime($item->expired_date)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-cog text-success" style="width:22px;"></i> Status</td>
                                            <td>
                                                <span class="label {{ $statusLabel }}">
                                                    <i class="fa {{ $statusIcon }}"></i> {{ $statusText }}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Informasi lainnya --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-warning">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-info-circle"></i> Informasi Lainnya</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-hover" style="margin-bottom:0;">
                                    <tbody>
                                        <tr>
                                            <td style="width:40%;padding-left:16px;"><i class="fa fa-calendar text-warning" style="width:22px;"></i> Tanggal Produksi</td>
                                            <td>{{ $prodDate ? date('d/m/Y', strtotime($prodDate)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-percent text-warning" style="width:22px;"></i> Overhead</td>
                                            <td>
                                                @if($check && $check->overhead_type !== 'None')
                                                    {{ $check->overhead_type === 'Persentase' ? $fmt($check->overhead_value) . ' %' : $fmt($check->overhead_value) . ' ' . $uom }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-clock-o text-warning" style="width:22px;"></i> Tgl Mulai Penimbangan</td>
                                            <td>{{ $item->penimbangan_started_at ? date('d/m/Y H:i', strtotime($item->penimbangan_started_at)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-hourglass-half text-warning" style="width:22px;"></i> Waktu Pengerjaan</td>
                                            <td>
                                                @php $dm = (int)$item->penimbangan_durasi_menit; @endphp
                                                @if($dm > 0)
                                                    @php $h = intdiv($dm, 60); $m = $dm % 60; @endphp
                                                    {{ $h > 0 ? $h . ' jam ' : '' }}{{ $m }} menit
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-check-square-o text-warning" style="width:22px;"></i> Status Penimbangan</td>
                                            <td>
                                                @php
                                                    $st = $item->penimbangan_status ?? 'draft';
                                                    $pLabels = [
                                                        'draft'       => ['label' => 'Draft',       'class' => 'label-default'],
                                                        'diproses'    => ['label' => 'Diproses',    'class' => 'label-warning'],
                                                        'menunggu_qc' => ['label' => 'Menunggu QC', 'class' => 'label-info'],
                                                        'revisi'      => ['label' => 'Revisi',      'class' => 'label-danger'],
                                                        'karantina'   => ['label' => 'Karantina',   'class' => 'label-warning'],
                                                        'pending'     => ['label' => 'Ditunda',     'class' => 'label-default'],
                                                        'release'     => ['label' => 'Release',     'class' => 'label-success'],
                                                        'reject'      => ['label' => 'Reject',      'class' => 'label-danger'],
                                                    ];
                                                    $s = $pLabels[$st] ?? ['label' => 'Draft', 'class' => 'label-default'];
                                                @endphp
                                                <span class="label {{ $s['class'] }}">{{ $s['label'] }}</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-user text-warning" style="width:22px;"></i> Dibuat Oleh</td>
                                            <td>{{ $prod?->creator?->name ?? '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-sticky-note-o"></i> Catatan</h4>
                            </div>
                            <div class="panel-body">
                                @if($prod?->notes)
                                    <p style="margin:0;">{{ $prod->notes }}</p>
                                @else
                                    <p style="margin:0;color:#999;"><i class="fa fa-minus-circle"></i> Tidak ada catatan</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bahan Baku --}}
                @if(isset($bahanBaku) && $bahanBaku->isNotEmpty())
                <div class="panel panel-success" style="margin-top:12px;">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-list"></i> Bahan Baku</h4>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th style="width:30px;">No</th>
                                        <th>Nama Bahan</th>
                                        <th>Supplier</th>
                                        <th>No. Batch BB</th>
                                        <th>Qty Dibutuhkan</th>
                                        <th>Qty Ditimbang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bahanBaku as $i => $bb)
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>{{ $bb['nama_bahan'] }}</td>
                                        <td>{{ $bb['supplier'] }}</td>
                                        <td>{{ $bb['batch_no'] }}</td>
                                        <td>{{ $fmt($bb['qty']) }} {{ $bb['uom'] }}</td>
                                        <td>
                                            @if($bb['qty_actual'] !== null)
                                                {{ $fmt($bb['qty_actual']) }} {{ $bb['uom'] }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                <div style="margin-top:12px;">
                    <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
