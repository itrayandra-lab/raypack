@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view surat jalan')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-truck"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action" style="margin-bottom:15px;">
                    @can('create surat jalan')
                    <a href="{{ route('surat-jalan.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Surat Jalan Baru
                    </a>
                    @endcan
                </div>

                <form method="GET" action="{{ route('surat-jalan.index') }}" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group">
                        <input type="text" name="search" class="form-control" placeholder="Cari No. SJ / Customer..." value="{{ request('search') }}">
                    </div>
                    <div class="form-group">
                        <select name="category_code" class="form-control">
                            <option value="">-- Semua Kategori --</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->value }}" {{ request('category_code') == $cat->value ? 'selected' : '' }}>
                                {{ $cat->label() }} ({{ $cat->value }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                    </div>
                    <div class="form-group">
                        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
                    <a href="{{ route('surat-jalan.index') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive" id="sj-table-wrap">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th style="width:3%;">No</th>
                                <th style="width:24%;">Informasi Surat Jalan</th>
                                <th style="width:24%;">Informasi PO</th>
                                <th>Informasi Pengiriman</th>
                                <th class="text-center" style="width:5%;">Item</th>
                                <th style="width:8%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($deliveries as $delivery)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="font-weight-bold">{{ $delivery->sj_no }}</div>
                                    <div class="text-muted">
                                        <i class="fa fa-calendar"></i> {{ $delivery->delivery_date ? $delivery->delivery_date->format('d/m/Y') : '-' }}
                                    </div>
                                    <div class="text-muted">
                                        <i class="fa fa-tag"></i> {{ $delivery->category_label }}
                                    </div>
                                </td>
                                <td>
                                    <div><i class="fa fa-file-text-o text-muted"></i> {{ $delivery->po ? ($delivery->po->po_number ?: $delivery->po->so_number) : '-' }}</div>
                                    <div><i class="fa fa-user text-muted"></i> {{ $delivery->customer ? $delivery->customer->full_name : '-' }}</div>
                                    @if($delivery->po_date)
                                    <div class="text-muted">
                                        <i class="fa fa-calendar"></i> {{ $delivery->po_date->format('d/m/Y') }}
                                    </div>
                                    @endif
                                </td>
                                <td>
                                    <div>
                                        <i class="fa fa-phone text-muted"></i> {{ $delivery->receiver_name ?: '-' }}
                                        @if($delivery->phone_number)
                                        <span class="text-muted">({{ $delivery->phone_number }})</span>
                                        @endif
                                    </div>
                                    <div class="text-muted">
                                        <i class="fa fa-map-marker"></i> {{ $delivery->delivery_address ?: ($delivery->customer ? $delivery->customer->address : '-') }}
                                    </div>
                                </td>
                                <td class="text-center">{{ $delivery->items_count }}</td>
                                <td class="text-center">
                                    <div class="btn-group dropup">
                                        <button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fa fa-gear"></i> Aksi <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right">
                                            <li>
                                                <a href="{{ route('surat-jalan.show', $delivery->id) }}"><i class="fa fa-eye"></i> Lihat</a>
                                            </li>
                                            @can('print surat jalan')
                                            <li>
                                                <a href="{{ route('surat-jalan.print', $delivery->id) }}" target="_blank"><i class="fa fa-print"></i> Cetak</a>
                                            </li>
                                            @endcan
                                            @can('edit surat jalan')
                                            <li>
                                                <a href="{{ route('surat-jalan.edit', $delivery->id) }}"><i class="fa fa-pencil"></i> Edit</a>
                                            </li>
                                            @endcan
                                            @can('delete surat jalan')
                                            <li class="divider"></li>
                                            <li>
                                                <form action="{{ route('surat-jalan.destroy', $delivery->id) }}" method="POST"
                                                      onsubmit="return confirm('Hapus surat jalan ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-link btn-xs" style="width:100%; text-align:left; border:none; color:#d9534f;">
                                                        <i class="fa fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </li>
                                            @endcan
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada data surat jalan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="text-center">
                    {{ $deliveries->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('scripts')
<script>
$(function () {
    // Dropdown Aksi terpotong oleh .table-responsive (overflow) sehingga
    // tertimpa halaman: longgarkan overflow saat menu dibuka.
    $('#sj-table-wrap .btn-group')
        .on('show.bs.dropdown', function () {
            $(this).closest('.table-responsive').css({ 'overflow': 'visible', 'z-index': 50 });
            $(this).find('.dropdown-menu').css('z-index', 1050);
        })
        .on('hide.bs.dropdown', function () {
            $(this).closest('.table-responsive').css({ 'overflow': '', 'z-index': '' });
        });
});
</script>
@endpush
