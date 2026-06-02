@extends('layouts.admin.app')
@section('title', 'Riwayat Pergerakan Stok')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Laporan Riwayat Pergerakan Stok</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.stock-movement.index', array_merge(request()->query(), ['export' => 1])) }}"
                       class="btn btn-sm btn-success">
                        <i class="fa fa-file-excel-o"></i> Export Excel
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
                <form method="GET" action="{{ route('warehouse.stock-movement.index') }}" class="form-inline mb-3" style="flex-wrap:wrap; gap:6px;">
                    <div class="form-group mr-2">
                        <label class="sr-only">Dari Tanggal</label>
                        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" placeholder="Dari Tanggal">
                    </div>
                    <div class="form-group mr-2">
                        <label class="sr-only">Sampai Tanggal</label>
                        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" placeholder="Sampai Tanggal">
                    </div>
                    <div class="form-group mr-2">
                        <label class="sr-only">Kategori Gudang</label>
                        <select name="warehouses_category" class="form-control">
                            <option value="">Semua Gudang</option>
                            @foreach($warehouseCategories as $cat)
                                <option value="{{ $cat }}" {{ request('warehouses_category') == $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mr-2">
                        <label class="sr-only">Jenis Movement</label>
                        <select name="movement_type" class="form-control">
                            <option value="">Semua Jenis</option>
                            @foreach($movementTypes as $type)
                                <option value="{{ $type }}" {{ request('movement_type') == $type ? 'selected' : '' }}>
                                    {{ $type }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mr-2">
                        <label class="sr-only">Cari</label>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}"
                               placeholder="Cari batch / nama item...">
                    </div>
                    <button type="submit" class="btn btn-default mr-1"><i class="fa fa-search"></i> Filter</button>
                    <a href="{{ route('warehouse.stock-movement.index') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>Batch Number</th>
                                <th>Nama Item</th>
                                <th>Kategori Gudang</th>
                                <th>Jenis Movement</th>
                                <th>Qty Perubahan</th>
                                <th>Satuan</th>
                                <th>No. Referensi</th>
                                <th>Catatan</th>
                                <th>Dibuat Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $movement)
                            @php
                                $typeColors = [
                                    'Masuk'     => 'success',
                                    'Keluar'    => 'danger',
                                    'Sampling'  => 'warning',
                                    'Reject'    => 'danger',
                                    'Stok Awal' => 'info',
                                ];
                                $badge = $typeColors[$movement->movement_type] ?? 'default';
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration + ($movements->currentPage() - 1) * $movements->perPage() }}</td>
                                <td>{{ $movement->transaction_date ? $movement->transaction_date->format('d/m/Y') : '-' }}</td>
                                <td><code>{{ $movement->batch_number ?? '-' }}</code></td>
                                <td>{{ optional($movement->stock?->item)->ingredient_name ?? '-' }}</td>
                                <td>{{ $movement->stock?->warehouses_category ?? '-' }}</td>
                                <td>
                                    <span class="label label-{{ $badge }}">{{ $movement->movement_type }}</span>
                                </td>
                                <td class="{{ $movement->qty_change < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $movement->qty_change > 0 ? '+' : '' }}{{ fmt_qty($movement->qty_change) }}
                                </td>
                                <td>{{ optional($movement->stock?->uom)->name ?? '-' }}</td>
                                <td>{{ $movement->reference_no ?? '-' }}</td>
                                <td>{{ $movement->notes ?? '-' }}</td>
                                <td>{{ optional($movement->creator)->name ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted">Belum ada data pergerakan stok.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $movements->links() }}

            </div>
        </div>
    </div>
</div>
@endsection
