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
                <form method="GET" action="{{ route('ppic.material-check.history') }}" style="margin-bottom:16px;">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group" style="width:100%;">
                                <label class="sr-only">Tanggal Dari</label>
                                <input type="date" name="date_from" class="form-control"
                                    placeholder="Tanggal Dari" value="{{ request('date_from') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group" style="width:100%;">
                                <label class="sr-only">Tanggal Sampai</label>
                                <input type="date" name="date_to" class="form-control"
                                    placeholder="Tanggal Sampai" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group" style="width:100%;">
                                <label class="sr-only">Nomor PO</label>
                                <input type="text" name="po_number" class="form-control"
                                    placeholder="Nomor PO" value="{{ request('po_number') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group" style="width:100%;">
                                <label class="sr-only">Nama Produk</label>
                                <input type="text" name="product_name" class="form-control"
                                    placeholder="Nama Produk" value="{{ request('product_name') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group" style="width:100%;">
                                <label class="sr-only">Status Booking</label>
                                <select name="booking_status" class="form-control">
                                    <option value="">-- Semua Status --</option>
                                    <option value="Hanya Cek" {{ request('booking_status') === 'Hanya Cek' ? 'selected' : '' }}>Hanya Cek</option>
                                    <option value="Ada Booking Aktif" {{ request('booking_status') === 'Ada Booking Aktif' ? 'selected' : '' }}>Ada Booking Aktif</option>
                                    <option value="Selesai" {{ request('booking_status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Filter
                            </button>
                            <a href="{{ route('ppic.material-check.history') }}" class="btn btn-default">
                                <i class="fa fa-times"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal Cek</th>
                                <th>Nomor PO</th>
                                <th>Produk</th>
                                <th>Qty Produksi</th>
                                <th>Total Produksi</th>
                                <th>Bahan</th>
                                <th>Status Booking</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($checks as $i => $check)
                            @php
                                $cukup  = $check->details->where('status_ketersediaan', 'CUKUP')->count();
                                $kurang = $check->details->where('status_ketersediaan', 'KURANG')->count();
                                $bookingStatus = $check->booking_status;
                                $badgeClass = match($bookingStatus) {
                                    'Ada Booking Aktif' => 'warning',
                                    'Selesai'           => 'success',
                                    default             => 'default',
                                };
                                $brandN  = $check->poItem && $check->poItem->product && $check->poItem->product->brand
                                    ? $check->poItem->product->brand->brand_name : null;
                                $prodN   = $check->poItem && $check->poItem->product
                                    ? $check->poItem->product->name : '-';
                                $prodDisplay = $brandN ? $brandN . ' ' . $prodN : $prodN;

                                // Format angka: hilangkan trailing zeros
                                $fmtQty   = ($v = (float)$check->qty_produksi) == floor($v)
                                    ? number_format($v, 0, ',', '.') : rtrim(number_format($v, 3, ',', '.'), '0');
                                $fmtTotal = ($v = (float)$check->total_produksi) == floor($v)
                                    ? number_format($v, 0, ',', '.') : rtrim(number_format($v, 3, ',', '.'), '0');
                            @endphp
                            <tr>
                                <td>{{ $checks->firstItem() + $i }}</td>
                                <td>{{ $check->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $check->purchaseOrder ? $check->purchaseOrder->po_number : '-' }}</td>
                                <td>{{ $prodDisplay }}</td>
                                <td>{{ $fmtQty }}</td>
                                <td>{{ $fmtTotal }}</td>
                                <td>
                                    <span class="badge" style="background-color:#5cb85c;" title="CUKUP">{{ $cukup }}</span>
                                    /
                                    <span class="badge" style="background-color:#d9534f;" title="KURANG">{{ $kurang }}</span>
                                </td>
                                <td>
                                    <span class="label label-{{ $badgeClass }}">{{ $bookingStatus }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('ppic.material-check.show', $check->id) }}"
                                       class="btn btn-info btn-xs">
                                        <i class="fa fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    Tidak ada riwayat sesi cek.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="text-center">
                    {{ $checks->appends(request()->query())->links() }}
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
