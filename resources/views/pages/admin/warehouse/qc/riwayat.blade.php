@extends('layouts.admin.app')
@section('title', 'Riwayat Quality Control')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Riwayat Quality Control</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                {{-- Filter --}}
                <form method="GET" action="{{ route('warehouse.qc.riwayat') }}" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group" style="margin-right:8px;">
                        <select name="warehouses_category" class="form-control">
                            <option value="">Semua Jenis Gudang</option>
                            @foreach(['Gudang Bahan Baku', 'Gudang Bahan Pengemas', 'Gudang Produk Jadi'] as $cat)
                                <option value="{{ $cat }}" {{ request('warehouses_category') == $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <select name="status_qc" class="form-control">
                            <option value="">Semua Status</option>
                            @foreach(['Release', 'Tolak'] as $s)
                                <option value="{{ $s }}" {{ request('status_qc') == $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_from" class="form-control"
                               value="{{ request('date_from') }}" placeholder="Dari Tanggal">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_to" class="form-control"
                               value="{{ request('date_to') }}" placeholder="Sampai Tanggal">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="text" name="search" class="form-control"
                               value="{{ request('search') }}" placeholder="Cari batch / item...">
                    </div>
                    <button type="submit" class="btn btn-default" style="margin-right:4px;">
                        <i class="fa fa-search"></i> Filter
                    </button>
                    <a href="{{ route('warehouse.qc.riwayat') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Nama Item</th>
                                <th>Jenis Gudang</th>
                                <th>Tanggal Masuk</th>
                                <th>Qty Total</th>
                                <th>Status QC</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stocks as $stock)
                            @php
                                $badgeMap = [
                                    'Release' => 'success',
                                    'Tolak'   => 'danger',
                                ];
                                $badge = $badgeMap[$stock->status_qc] ?? 'default';
                            @endphp
                            <tr>
                                <td>{{ $stock->batch_number }}</td>
                                <td>{{ optional($stock->item)->ingredient_name ?? '-' }}</td>
                                <td>{{ $stock->warehouses_category ?? '-' }}</td>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                                <td>{{ fmt_qty($stock->qty_total) }} {{ uom_lowest_label($stock->uom) }}</td>
                                <td>
                                    <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                </td>
                                <td>{{ $stock->last_updated ? \Carbon\Carbon::parse($stock->last_updated)->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada riwayat QC.</td>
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
