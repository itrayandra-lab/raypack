@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row" style="margin-bottom:15px;">
    <div class="col-md-12">
        <div class="status-filter-container">
            <div class="status-nav-wrapper">
                <ul class="status-nav">
                    <li class="status-item">
                        <a href="{{ route('ppic.penimbangan.qc.index', ['status' => 'all']) }}" class="status-link {{ $statusFilter === 'all' ? 'active' : '' }}">
                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                            <div class="status-info">
                                <span class="status-label">Semua QC</span>
                                <span class="status-count">{{ $totalCount }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.penimbangan.qc.index', ['status' => 'menunggu_qc']) }}" class="status-link {{ $statusFilter === 'menunggu_qc' ? 'active' : '' }}">
                            <span class="status-icon bg-info"><i class="fa fa-clock-o"></i></span>
                            <div class="status-info">
                                <span class="status-label">Menunggu QC</span>
                                <span class="status-count">{{ $statusCounts['menunggu_qc'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.penimbangan.qc.index', ['status' => 'karantina']) }}" class="status-link {{ $statusFilter === 'karantina' ? 'active' : '' }}">
                            <span class="status-icon bg-warning"><i class="fa fa-exclamation-triangle"></i></span>
                            <div class="status-info">
                                <span class="status-label">Karantina</span>
                                <span class="status-count">{{ $statusCounts['karantina'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.penimbangan.qc.index', ['status' => 'release']) }}" class="status-link {{ $statusFilter === 'release' ? 'active' : '' }}">
                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                            <div class="status-info">
                                <span class="status-label">Release</span>
                                <span class="status-count">{{ $statusCounts['release'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.penimbangan.qc.index', ['status' => 'reject']) }}" class="status-link {{ $statusFilter === 'reject' ? 'active' : '' }}">
                            <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                            <div class="status-info">
                                <span class="status-label">Reject</span>
                                <span class="status-count">{{ $statusCounts['reject'] }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>No. Batch</th>
                                <th>Produk</th>
                                <th>Total Produksi</th>
                                <th>No. Formula</th>
                                <th>Tanggal Penimbangan</th>
                                <th>Status</th>
                                <th style="width:80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $i => $item)
                            @php
                                $prod = $item->production;
                                $check = $prod?->check;
                                $poItem = $check?->poItem;
                                $uomSymbol = $check?->uom?->symbol ?? $prod?->uom?->symbol ?? 'gr';
                                $netto = $prod?->netto ?? 0;
                                $productName = null;
                                if ($poItem && $poItem->product) {
                                    $productName = ($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name;
                                } elseif ($prod && $prod->product) {
                                    $productName = ($prod->product->brand->brand_name ?? '') . ' ' . $prod->product->name;
                                }
                                $formulaNo = $check?->formula?->formula_no ?? $prod?->formula?->formula_no;
                            @endphp
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td><strong>{{ $item->batch_no }}</strong></td>
                                <td>
                                    {{ $productName ?? '-' }}
                                    @if($netto > 0) {{ $fmt($netto) }} {{ $uomSymbol }} @endif
                                </td>
                                <td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uomSymbol }}</td>
                                <td>{{ $formulaNo ?? '-' }}</td>
                                <td>{{ $item->penimbangan?->started_at ? date('d/m/Y', strtotime($item->penimbangan->started_at)) : '-' }}</td>
                                <td>
                                    @php
                                        $statusLabels = [
                                            'revisi'    => ['label' => 'Revisi',    'class' => 'label-warning'],
                                            'karantina' => ['label' => 'Karantina', 'class' => 'label-warning'],
                                            'release'   => ['label' => 'Release',   'class' => 'label-success'],
                                            'reject'    => ['label' => 'Reject',    'class' => 'label-danger'],
                                        ];
                                        $qc = $item->penimbangan?->status_qc;
                                        $s = $qc ? ($statusLabels[$qc] ?? ['label' => 'Revisi', 'class' => 'label-warning']) : ['label' => 'Draft', 'class' => 'label-default'];
                                    @endphp
                                    <span class="label {{ $s['class'] }}">{{ $s['label'] }}</span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('ppic.penimbangan.qc.detail', $item->id) }}" class="btn btn-info btn-xs"><i class="fa fa-search"></i> Detail</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Tidak ada data penimbangan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .status-nav-wrapper {
        overflow-x: auto;
        padding-bottom: 10px;
    }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
        gap: 12px;
        min-width: max-content;
    }
    .status-item { flex: 1; }
    .status-link {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        text-decoration: none !important;
        transition: all 0.2s ease-in-out;
    }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active {
        border-color: #337ab7;
        background: #f4f8fb;
        border-width: 2px;
    }
    .status-icon {
        width: 32px; height: 32px; border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        margin-right: 12px; color: #fff; font-size: 14px;
    }
    .bg-gray { background-color: #808b96; }
    .bg-info { background-color: #3498db; }
    .bg-warning { background-color: #f39c12; }
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .status-info { display: flex; flex-direction: column; }
    .status-label {
        font-size: 11px; color: #888; font-weight: 600;
        text-transform: uppercase; line-height: 1; margin-bottom: 4px;
    }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
</style>
@endpush