@extends('layouts.admin.app')
@section('title', 'Stok Gudang Produk Jadi')
@section('content')
<style>
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading" style="cursor:pointer;" data-toggle="collapse" data-target="#filter-collapse">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian <span class="caret"></span></h3>
            </div>
            <div class="panel-body collapse{{ request()->anyFilled(['status_qc', 'date_from', 'date_to', 'search']) ? ' in' : '' }}" id="filter-collapse">
                <form method="GET" action="{{ route('warehouse.gudang-pj.index') }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status QC</label>
                                <select name="status_qc" class="form-control">
                                    <option value="">Semua Status QC</option>
                                    @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                        <option value="{{ $s }}" {{ request('status_qc') == $s ? 'selected' : '' }}>{{ $s }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Dari Tanggal</label>
                                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Sampai Tanggal</label>
                                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Cari</label>
                                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari batch / produk...">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Cari</button>
                            <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-default"><i class="fa fa-times"></i> Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Stok Gudang Produk Jadi</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-pj.create') }}" class="btn btn-sm btn-white">
                        <i class="fa fa-plus"></i> Tambah Produk Jadi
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

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Nama Produk</th>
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
                                                  && now()->startOfDay()->diffInDays($stock->expiry_date, false) <= 3;
                                $qcStatus       = $stock->qc_status_display;
                                $canRelease     = $stock->canReleaseManually();
                                $badgeMap = [
                                    'Release'   => 'success',
                                    'Check QC'  => 'warning',
                                    'Tolak'     => 'danger',
                                    'Karantina' => 'info',
                                ];
                                $badge = $badgeMap[$qcStatus] ?? 'default';
                            @endphp
                            <tr>
                                <td>
                                    {{ $stock->batch_number }}
                                    @if($isExpired)
                                        <span style="color:#a00;font-weight:600;">KADALUWARSA</span>
                                    @endif
                                </td>
                                <td>{{ $stock->produk_label ?? '-' }}</td>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @if($stock->expiry_date)
                                        <span>
                                            {{ $stock->expiry_date->format('m/y') }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_total) }} {{ uom_lowest_label($stock->uom) }}</td>
                                <td>
                                    {{ fmt_qty($stock->qty_available) }}
                                    @if($stock->qty_available <= 0 && $canRelease)
                                        <span class="label label-danger">STOK HABIS</span>
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_reserved) }}</td>
                                <td>
                                    <span class="label label-{{ $badge }}">{{ $qcStatus }}</span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fa fa-gear"></i> Aksi <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right">
                                            <li><a href="{{ route('warehouse.gudang-pj.show', $stock) }}"><i class="fa fa-eye"></i> Detail</a></li>
                                            <li><a href="{{ route('warehouse.gudang-pj.edit', $stock) }}"><i class="fa fa-edit"></i> Edit</a></li>
                                            <li class="divider"></li>
                                            <li>
                                                <a href="#" onclick="event.preventDefault(); if(confirm('Yakin hapus batch {{ $stock->batch_number }}? Data dihapus sementara (soft delete) dan riwayat tetap tersimpan.')){ document.getElementById('delete-pj-{{ $stock->id }}').submit(); }">
                                                    <i class="fa fa-trash text-danger"></i> <span class="text-danger">Hapus</span>
                                                </a>
                                                <form id="delete-pj-{{ $stock->id }}" action="{{ route('warehouse.gudang-pj.destroy', $stock) }}" method="POST" style="display:none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            </li>
                                            @if($stock->item_type === 'FinishGoodItem')
                                            <li class="divider"></li>
                                            <li>
                                                <a href="{{ route('warehouse.gudang-pj.keluar-dus.page', $stock) }}">
                                                    <i class="fa fa-sign-out"></i> Pengeluaran
                                                </a>
                                            </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Belum ada data stok produk jadi.</td>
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
