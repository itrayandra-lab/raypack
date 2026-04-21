@extends('layouts.admin.app')
@section('title', $page)
@section('content')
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
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                {{-- Search Form --}}
                <form method="GET" action="{{ route('ppic.material-check.index') }}" style="margin-bottom: 16px;">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control"
                                    placeholder="Cari nomor PO, nama customer, atau nama produk..."
                                    value="{{ request('search') }}">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-search"></i> Cari
                                    </button>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            @if(request('search'))
                                <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default">
                                    <i class="fa fa-times"></i> Reset
                                </a>
                            @endif
                            <small class="text-muted" style="line-height: 34px; margin-left: 8px;">
                                Menampilkan PO <strong>Finish Good</strong> status <strong>Proses</strong>
                            </small>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Nomor PO</th>
                                <th>Tanggal PO</th>
                                <th>Nama Customer</th>
                                <th>Qty PO</th>
                                <th>Merek / Produk</th>
                                <th>Netto</th>
                                <th>Status PO</th>
                                <th style="width: 130px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $rowNum = $pos->firstItem(); @endphp
                            @forelse($pos as $po)
                                @foreach($po->items as $item)
                                <tr>
                                    <td>{{ $rowNum++ }}</td>
                                    <td>{{ $po->po_number ?? '-' }}</td>
                                    <td>{{ $po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $po->customer ? $po->customer->nama_customer : '-' }}</td>
                                    <td>{{ number_format($item->qty, 0, ',', '.') }}</td>
                                    <td>
                                        @php
                                            $brandName   = $item->product && $item->product->brand ? $item->product->brand->brand_name : null;
                                            $productName = $item->product ? $item->product->name : '-';
                                            $display     = $brandName ? $brandName . ' - ' . $productName : $productName;
                                        @endphp
                                        {{ $display }}
                                    </td>
                                    <td>
                                        @php
                                            $netto = (float) $item->netto;
                                            $nettoFormatted = $netto == floor($netto)
                                                ? number_format($netto, 0, ',', '.')
                                                : rtrim(number_format($netto, 3, ',', '.'), '0');
                                            $satuan = $item->uom ? $item->uom->symbol : '';
                                        @endphp
                                        {{ $nettoFormatted }} {{ $satuan }}
                                    </td>
                                    <td>
                                        @php
                                            $statusName = $po->statusOrder ? $po->statusOrder->name : '-';
                                        @endphp
                                        <span class="label label-warning">{{ $statusName }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('ppic.material-check.create', ['po_id' => $po->id]) }}"
                                           class="btn btn-primary btn-xs">
                                            <i class="fa fa-search"></i> Cek Kebutuhan
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">
                                        <i class="fa fa-inbox"></i> Tidak ada data PO Finish Good status Proses.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Bootstrap 3 Pagination --}}
                <div class="text-center">
                    {{ $pos->appends(request()->query())->links() }}
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
