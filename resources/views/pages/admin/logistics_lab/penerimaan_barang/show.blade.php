@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-10 col-md-offset-1">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title">{{ $page }}</h3>
                @php $color = $penerimaanBarang->status === 'confirmed' ? 'success' : 'warning'; @endphp
                <span class="badge badge-{{ $color }}" style="font-size:13px;padding:5px 12px;">
                    {{ $penerimaanBarang->status === 'confirmed' ? 'Dikonfirmasi' : 'Draft' }}
                </span>
            </div>
            <div class="panel-body">

                <table class="table table-bordered">
                    <tr>
                        <th width="25%">No Penerimaan</th>
                        <td>{{ $penerimaanBarang->receipt_number }}</td>
                        <th width="25%">Tanggal Masuk</th>
                        <td>{{ $penerimaanBarang->received_date->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <th>Tujuan</th>
                        <td>{{ $penerimaanBarang->destination }}</td>
                        <th>No Surat Jalan</th>
                        <td>{{ $penerimaanBarang->delivery_note ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Supplier</th>
                        <td>{{ $penerimaanBarang->supplier ? $penerimaanBarang->supplier->full_name : '-' }}</td>
                        <th>Customer</th>
                        <td>{{ $penerimaanBarang->customer ? $penerimaanBarang->customer->full_name : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Nama Pengirim</th>
                        <td>{{ $penerimaanBarang->sender_name ?? '-' }}</td>
                        <th>Dibuat Oleh</th>
                        <td>{{ $penerimaanBarang->creator ? $penerimaanBarang->creator->name : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Keterangan</th>
                        <td colspan="3">{{ $penerimaanBarang->notes ?? '-' }}</td>
                    </tr>
                    @if($penerimaanBarang->attachment_file)
                    <tr>
                        <th>Surat Jalan (File)</th>
                        <td colspan="3">
                            <a href="{{ Storage::url($penerimaanBarang->attachment_file) }}" target="_blank" class="btn btn-xs btn-info">
                                <i class="fa fa-paperclip"></i> Lihat File
                            </a>
                        </td>
                    </tr>
                    @endif
                </table>

                <h4 style="margin-top:20px;">Item Barang</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Deskripsi Barang</th>
                                <th>Netto</th>
                                <th>Satuan</th>
                                <th>Qty</th>
                                <th>Keterangan</th>
                                <th>Lampiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($penerimaanBarang->items as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->description }}</td>
                                <td>{{ $item->netto ? number_format($item->netto, 3) : '-' }}</td>
                                <td>{{ $item->unit ? $item->unit->symbol : '-' }}</td>
                                <td>{{ number_format($item->qty, 3) }}</td>
                                <td>{{ $item->notes ?? '-' }}</td>
                                <td>
                                    @if($item->attachment)
                                        <a href="{{ Storage::url($item->attachment) }}" target="_blank" class="btn btn-xs btn-info">
                                            <i class="fa fa-paperclip"></i> File
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">Tidak ada item</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
                    <a href="{{ route('penerimaan-barang.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    @can('edit penerimaan barang')
                        @if($penerimaanBarang->status === 'draft')
                        <a href="{{ route('penerimaan-barang.edit', $penerimaanBarang->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                        @endif
                    @endcan
                    @can('confirm penerimaan barang')
                        @if($penerimaanBarang->status === 'draft')
                        <form action="{{ route('penerimaan-barang.confirm', $penerimaanBarang->id) }}" method="POST"
                            onsubmit="return confirm('Konfirmasi penerimaan barang ini?')">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-check"></i> Konfirmasi
                            </button>
                        </form>
                        @endif
                    @endcan
                    @can('delete penerimaan barang')
                        @if($penerimaanBarang->status === 'draft')
                        <form action="{{ route('penerimaan-barang.destroy', $penerimaanBarang->id) }}" method="POST"
                            onsubmit="return confirm('Yakin hapus data ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="fa fa-trash"></i> Hapus
                            </button>
                        </form>
                        @endif
                    @endcan
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
