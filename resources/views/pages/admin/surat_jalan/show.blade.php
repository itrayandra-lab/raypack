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
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-text-o"></i> Detail Surat Jalan
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>No. Surat Jalan:</strong> {{ $delivery->sj_no }}
                    <span class="pull-right">
                        @php
                            $statusBadges = [
                                'draft'    => ['Belum Dikirim', 'label-default'],
                                'released' => ['Sebagian Dikirim', 'label-warning'],
                                'sent'     => ['Terkirim', 'label-success'],
                            ];
                            [$statusLabel, $statusClass] = $statusBadges[$delivery->status] ?? [$delivery->status, 'label-default'];
                        @endphp
                        <span class="label {{ $statusClass }}">{{ $statusLabel }}</span>
                    </span>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr>
                                <th width="35%">Tanggal Surat Jalan</th>
                                <td>{{ $delivery->delivery_date ? $delivery->delivery_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori</th>
                                <td>{{ $delivery->category ? $delivery->category->name . ' (' . $delivery->category->code . ')' : '-' }}</td>
                            </tr>
                            <tr>
                                <th>No. PO</th>
                                <td>{{ $delivery->po ? $delivery->po->po_number : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal PO</th>
                                <td>{{ $delivery->po_date ? $delivery->po_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr>
                                <th width="35%">Customer</th>
                                <td>{{ $delivery->customer ? $delivery->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nama Penerima</th>
                                <td>{{ $delivery->receiver_name ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>No. Telepon</th>
                                <td>{{ $delivery->phone_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Alamat Pengiriman</th>
                                <td>
                                    @if($delivery->address_name)
                                        <strong>{{ $delivery->address_name }}</strong><br>
                                    @endif
                                    {{ $delivery->delivery_address ?: '-' }}
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($delivery->note)
                <div class="form-group">
                    <label>Catatan:</label>
                    <blockquote class="blockquote-reverse" style="margin-bottom:0;">
                        {{ $delivery->note }}
                    </blockquote>
                </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Nama Barang</th>
                                <th>No. NA</th>
                                @if($delivery->category && $delivery->category->code === 'FG')
                                <th class="text-right">Qty PO</th>
                                @endif
                                <th class="text-right">Qty</th>
                                @if($delivery->category && $delivery->category->code === 'FG')
                                <th class="text-right">Qty Dikirim</th>
                                <th class="text-right">Sisa</th>
                                @endif
                                <th>No. Batch</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($delivery->items as $i => $item)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $item->nama_produk }}</td>
                                <td>{{ $item->na_number ?: '-' }}</td>
                                @if($delivery->category && $delivery->category->code === 'FG')
                                <td class="text-right">{{ $item->qty_po !== null ? number_format($item->qty_po, 0, ',', '.') : '-' }}</td>
                                @endif
                                <td class="text-right">{{ number_format($item->qty, 0, ',', '.') }}</td>
                                @if($delivery->category && $delivery->category->code === 'FG')
                                @php
                                    $dispatched = (float) $item->qty_dispatched;
                                    $sisa = max((float) $item->qty - $dispatched, 0);
                                @endphp
                                <td class="text-right">{{ number_format($dispatched, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($sisa, 0, ',', '.') }}</td>
                                @endif
                                <td>{{ $item->batch_no ?: '-' }}</td>
                                <td>{{ $item->keterangan ?: '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Tidak ada item.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($delivery->category && $delivery->category->code === 'FG' && $delivery->movements->isNotEmpty())
                <div class="form-group">
                    <label>Riwayat Pengeluaran Barang (Gudang Produk Jadi):</label>
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Tanggal</th>
                                <th>Batch</th>
                                <th>Referensi</th>
                                <th class="text-right">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($delivery->movements as $i => $mv)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $mv->transaction_date ? $mv->transaction_date->format('d/m/Y') : '-' }}</td>
                                <td>{{ $mv->batch_number ?: '-' }}</td>
                                <td>{{ $mv->reference_no ?: '-' }}</td>
                                <td class="text-right">{{ number_format(abs($mv->qty_change), 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                @if($delivery->category && $delivery->category->code === 'FG' && $unlinkedMovements->isNotEmpty())
                <div class="form-group">
                    <label>Pengeluaran Gudang Belum Tertaut (keluar tanpa No. SJ):</label>
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Tanggal</th>
                                <th>Batch</th>
                                <th>Referensi</th>
                                <th class="text-right">Qty</th>
                                <th style="width:130px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($unlinkedMovements as $i => $mv)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $mv->transaction_date ? $mv->transaction_date->format('d/m/Y') : '-' }}</td>
                                <td>{{ $mv->batch_number ?: '-' }}</td>
                                <td>{{ $mv->reference_no ?: '-' }}</td>
                                <td class="text-right">{{ number_format(abs($mv->qty_change), 0, ',', '.') }}</td>
                                <td class="text-center">
                                    @can('edit surat jalan')
                                    <form action="{{ route('surat-jalan.link-movement', [$delivery->id, $mv->id]) }}"
                                        method="POST"
                                        onsubmit="return confirm('Tautkan pengeluaran {{ abs($mv->qty_change) }} pcs ({{ $mv->batch_number }}) ke {{ $delivery->sj_no }}?')">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-primary">
                                            <i class="fa fa-link"></i> Tautkan
                                        </button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <small class="text-muted">
                        Tautkan pengeluaran yang sudah keluar dari gudang (tanpa No. SJ) ke surat jalan ini agar
                        qty terkirim dan riwayat pengeluaran terisi.
                    </small>
                </div>
                @endif

                <div class="form-group">
                    @can('print surat jalan')
                    <a href="{{ route('surat-jalan.print', $delivery->id) }}" target="_blank" class="btn btn-primary">
                        <i class="fa fa-print"></i> Cetak Surat Jalan
                    </a>
                    @endcan
                    @can('edit surat jalan')
                    <a href="{{ route('surat-jalan.edit', $delivery->id) }}" class="btn btn-warning">
                        <i class="fa fa-pencil"></i> Edit
                    </a>
                    @endcan
                    <a href="{{ route('surat-jalan.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection
