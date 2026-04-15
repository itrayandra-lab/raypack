@extends('layouts.admin.app')
@section('title', 'Daftar PO Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Daftar Purchase Order — Bahan Pengemas</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Filter --}}
                <form method="GET" action="{{ route('warehouse.gudang-bk.pembelian') }}" class="form-inline" style="margin-bottom:15px;">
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
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari No. PO...">
                    </div>
                    <button type="submit" class="btn btn-default" style="margin-right:4px;">
                        <i class="fa fa-search"></i> Filter
                    </button>
                    <a href="{{ route('warehouse.gudang-bk.pembelian') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>No. PO</th>
                                <th>Supplier</th>
                                <th>Tanggal PO</th>
                                <th>Status</th>
                                <th width="12%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pos as $po)
                            <tr>
                                <td>{{ $loop->iteration + ($pos->currentPage() - 1) * $pos->perPage() }}</td>
                                <td>{{ $po->po_number }}</td>
                                <td>{{ optional($po->supplier)->supplier_name ?? optional($po->supplier)->full_name ?? '-' }}</td>
                                <td>{{ $po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @php
                                        $statusLabel = $po->status ?? (optional($po->statusOrder)->name ?? '-');
                                        $statusBadge = match(strtolower($statusLabel)) {
                                            'approved', 'disetujui' => 'success',
                                            'pending', 'menunggu'   => 'warning',
                                            'rejected', 'ditolak'   => 'danger',
                                            default                  => 'default',
                                        };
                                    @endphp
                                    <span class="label label-{{ $statusBadge }}">{{ $statusLabel }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('warehouse.gudang-bk.create', ['po_id' => $po->id]) }}"
                                       class="btn btn-xs btn-primary">
                                        <i class="fa fa-inbox"></i> Terima
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Tidak ada data Purchase Order.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $pos->links() }}

            </div>
        </div>
    </div>
</div>
@endsection
