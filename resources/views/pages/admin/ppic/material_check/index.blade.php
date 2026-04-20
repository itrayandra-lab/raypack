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

                {{-- Filter Form --}}
                <form method="GET" action="{{ route('ppic.material-check.index') }}" style="margin-bottom: 16px;">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="text" name="po_number" class="form-control"
                                    placeholder="Nomor PO" value="{{ request('po_number') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="text" name="customer_name" class="form-control"
                                    placeholder="Nama Customer" value="{{ request('customer_name') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="text" name="product_name" class="form-control"
                                    placeholder="Nama Produk" value="{{ request('product_name') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="date" name="date_from" class="form-control"
                                    placeholder="Tanggal Dari" value="{{ request('date_from') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="date" name="date_to" class="form-control"
                                    placeholder="Tanggal Sampai" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Filter
                            </button>
                            <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default">
                                <i class="fa fa-times"></i> Reset
                            </a>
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
                                <th>Nama Produk</th>
                                <th>Qty PO</th>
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
                                    <td>{{ $item->product ? $item->product->name : '-' }}</td>
                                    <td>{{ number_format($item->qty, 0, ',', '.') }}</td>
                                    <td>
                                        @php
                                            $statusName = $po->statusOrder ? $po->statusOrder->name : '-';
                                            $statusClass = match(strtolower($statusName)) {
                                                'open', 'aktif'   => 'label-success',
                                                'closed', 'selesai' => 'label-default',
                                                'cancelled', 'batal' => 'label-danger',
                                                'on progress', 'proses' => 'label-warning',
                                                default => 'label-info',
                                            };
                                        @endphp
                                        <span class="label {{ $statusClass }}">{{ $statusName }}</span>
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
                                    <td colspan="8" class="text-center text-muted">
                                        <i class="fa fa-inbox"></i> Tidak ada data PO Finish Good.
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
