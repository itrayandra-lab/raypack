@extends('layouts.admin.app')
@section('title', 'Stok Gudang Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Stok Gudang Bahan Pengemas</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-bk.create') }}" class="btn btn-sm btn-success">
                        <i class="fa fa-plus"></i> Terima Bahan Pengemas
                    </a>
                </div>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Filter --}}
                <form method="GET" action="{{ route('warehouse.gudang-bk.index') }}" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group" style="margin-right:8px;">
                        <select name="status_qc" class="form-control">
                            <option value="">Semua Status QC</option>
                            @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                <option value="{{ $s }}" {{ request('status_qc') == $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <select name="supplier_id" class="form-control">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                                    {{ $sup->supplier_name ?? $sup->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" placeholder="Dari Tanggal">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" placeholder="Sampai Tanggal">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari batch / item...">
                    </div>
                    <button type="submit" class="btn btn-default" style="margin-right:4px;">
                        <i class="fa fa-search"></i> Filter
                    </button>
                    <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Item</th>
                                <th>Supplier</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                                <th>Qty Total</th>
                                <th>Qty Tersedia</th>
                                <th>Qty Reserved</th>
                                <th>Status QC</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stocks as $stock)
                            @php
                                $isExpired      = $stock->expiry_date && $stock->expiry_date->isPast();
                                $isExpiringSoon = $stock->expiry_date && !$isExpired
                                                  && $stock->expiry_date->diffInDays(now()) <= 30;
                                $badgeMap = [
                                    'Release'  => 'success',
                                    'Check QC' => 'warning',
                                    'Tolak'    => 'danger',
                                    'Karantina'=> 'info',
                                ];
                                $badge = $badgeMap[$stock->status_qc] ?? 'default';
                            @endphp
                            <tr>
                                <td>
                                    {{ $stock->batch_number }}
                                    @if($isExpired)
                                        <span class="label label-danger">KADALUWARSA</span>
                                    @endif
                                </td>
                                <td>{{ optional($stock->item)->ingredient_name ?? '-' }}</td>
                                <td>{{ optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-' }}</td>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @if($stock->expiry_date)
                                        <span class="{{ $isExpiringSoon ? 'text-warning' : '' }}">
                                            {{ $stock->expiry_date->format('d/m/Y') }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_total) }} {{ uom_lowest_label($stock->uom) }}</td>
                                <td>
                                    {{ fmt_qty($stock->qty_available) }}
                                    @if($stock->qty_available <= 0 && $stock->status_qc === 'Release')
                                        <span class="label label-danger">STOK HABIS</span>
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_reserved) }}</td>
                                <td>
                                    <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('warehouse.gudang-bk.show', $stock) }}" class="btn btn-xs btn-info">
                                        <i class="fa fa-eye"></i> Detail
                                    </a>
                                    <a href="{{ route('warehouse.gudang-bk.edit', $stock) }}" class="btn btn-xs btn-warning">
                                        <i class="fa fa-pencil"></i> Edit
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">Belum ada data stok bahan pengemas.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $stocks->links() }}

            </div>
        </div>
    </div>
</div>
@endsection
