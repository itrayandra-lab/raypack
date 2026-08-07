@extends('layouts.admin.app')
@section('title', 'Detail Stok Gudang Ruahan')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Detail Stok Gudang Ruahan</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th style="width:160px;">Batch Number</th><td>{{ $stock->batch_number }}</td></tr>
                            <tr><th>Produk</th><td>{{ $stock->produk_label_no_netto }}</td></tr>
                            <tr><th>Tanggal Masuk</th><td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td></tr>
                            <tr><th>Exp. Date</th><td>{{ $stock->expiry_date ? $stock->expiry_date->format('m/y') : '-' }}</td></tr>
                            <tr><th>Gudang</th><td>{{ optional($stock->warehouse)->wh_name ?? '-' }}</td></tr>
                            <tr><th>Status QC</th><td><span class="label label-{{ $stock->status_qc === 'Release' ? 'success' : 'warning' }}">{{ $stock->status_qc }}</span></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th style="width:160px;">Berat Total</th><td>{{ fmt_qty($stock->qty_total) }} gr</td></tr>
                            <tr><th>Berat Tersedia</th><td>{{ fmt_qty($stock->qty_available) }} gr</td></tr>
                            <tr><th>Berat Reserved</th><td>{{ fmt_qty($stock->qty_reserved) }} gr</td></tr>
                            @if($stock->note)
                            <tr><th>Catatan</th><td>{{ $stock->note }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>

                <h4 style="margin-top:20px;">Riwayat Mutasi Stok</h4>
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Tipe Mutasi</th>
                            <th>Berat</th>
                            <th>Referensi</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $m)
                        <tr>
                            <td>{{ $m->transaction_date ? $m->transaction_date->format('d/m/Y') : '-' }}</td>
                            <td>{{ $m->movement_type }}</td>
                            <td>{{ fmt_qty($m->qty_change) }} gr</td>
                            <td>{{ $m->reference_no ?? '-' }}</td>
                            <td>{{ $m->notes ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center">Belum ada mutasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if($activeReserves->count() > 0)
                <h4 style="margin-top:20px;">Reservasi Aktif</h4>
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Jumlah</th>
                            <th>Pemesan</th>
                            <th>Tanggal</th>
                            <th>Referensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeReserves as $r)
                        <tr>
                            <td>{{ fmt_qty($r->qty_number) }} gr</td>
                            <td>{{ $r->requester?->name ?? '-' }}</td>
                            <td>{{ $r->created_at->format('d/m/Y') }}</td>
                            <td>{{ $r->reference_no ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif

            </div>
        </div>
    </div>
</div>
@endsection
