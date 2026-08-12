@extends('layouts.admin.app')
@section('title', 'Booking Stok PPIC')
@section('content')

{{-- Modal Booking --}}
<div class="modal fade" id="modalBooking" tabindex="-1" role="dialog" aria-labelledby="modalBookingLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('warehouse.ppic.booking.store') }}" method="POST">
                @csrf
                <input type="hidden" name="stock_id" id="modal_stock_id">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="modalBookingLabel">Form Booking Stok</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Batch Number</label>
                        <input type="text" id="modal_batch_display" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Item</label>
                        <input type="text" id="modal_item_display" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Qty Tersedia</label>
                        <input type="text" id="modal_qty_display" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Qty Booking <span class="text-danger">*</span></label>
                        <input type="number" name="qty" class="form-control" min="0.001" step="0.001"
                            value="{{ old('qty') }}" required placeholder="Masukkan jumlah booking">
                    </div>
                    <div class="form-group">
                        <label>No. Referensi Produksi <span class="text-danger">*</span></label>
                        <input type="text" name="reference_no" class="form-control"
                            value="{{ old('reference_no') }}" required placeholder="Contoh: PRD-2024-001">
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3"
                            placeholder="Keterangan tambahan (opsional)">{{ old('keterangan') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-bookmark"></i> Booking
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">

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
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <ul class="mb-0">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Section 1: Stok Tersedia --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Stok Tersedia untuk Booking</h3>
            </div>
            <div class="panel-body">

                {{-- Filter --}}
                <form method="GET" action="{{ route('warehouse.ppic.booking') }}" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group" style="margin-right:8px;">
                        <label style="margin-right:4px;">Jenis Gudang:</label>
                        <select name="warehouses_category" class="form-control">
                            <option value="">Semua (BB & BK)</option>
                            <option value="BB" {{ request('warehouses_category') == 'BB' ? 'selected' : '' }}>BB - Bahan Baku</option>
                            <option value="BK" {{ request('warehouses_category') == 'BK' ? 'selected' : '' }}>BK - Bahan Pengemas</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-default" style="margin-right:4px;">
                        <i class="fa fa-search"></i> Filter
                    </button>
                    <a href="{{ route('warehouse.ppic.booking') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Item</th>
                                <th>Jenis Gudang</th>
                                <th>Supplier</th>
                                <th>Qty Tersedia</th>
                                <th>Satuan</th>
                                <th>Exp. Date</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stocks as $stock)
                            @php
                                $isExpiringSoon = $stock->expiry_date
                                    && !$stock->expiry_date->isPast()
                                    && now()->startOfDay()->diffInDays($stock->expiry_date, false) <= 3;
                            @endphp
                            <tr>
                                <td>{{ $stock->batch_number }}</td>
                                <td>{{ optional($stock->item)->ingredient_name ?? '-' }}</td>
                                <td>
                                    <span class="label label-{{ $stock->warehouses_category === 'BB' ? 'info' : 'warning' }}">
                                        {{ $stock->warehouses_category }}
                                    </span>
                                </td>
                                <td>{{ optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-' }}</td>
                                <td>{{ fmt_qty($stock->qty_available) }}</td>
                                <td>{{ uom_lowest_label($stock->uom) ?? '-' }}</td>
                                <td>
                                    @if($stock->expiry_date)
                                        <span class="{{ $isExpiringSoon ? 'text-warning' : '' }}">
                                            {{ $stock->expiry_date->format('d/m/Y') }}
                                            @if($isExpiringSoon)
                                                <i class="fa fa-exclamation-triangle text-warning" title="Segera kadaluwarsa"></i>
                                            @endif
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="btn btn-xs btn-primary btn-booking"
                                        data-stock-id="{{ $stock->id }}"
                                        data-batch="{{ $stock->batch_number }}"
                                        data-item="{{ optional($stock->item)->ingredient_name ?? '-' }}"
                                        data-qty="{{ fmt_qty($stock->qty_available) }} {{ uom_lowest_label($stock->uom) ?? '' }}"
                                        data-toggle="modal" data-target="#modalBooking">
                                        <i class="fa fa-bookmark"></i> Booking
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    Tidak ada stok tersedia untuk booking.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $stocks->appends(request()->except('stocks_page'))->links() }}

            </div>
        </div>

        {{-- Section 3: Booking Aktif --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Booking Aktif Saya</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Item</th>
                                <th>Qty Booking</th>
                                <th>Referensi</th>
                                <th>Keterangan</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bookings as $booking)
                            <tr>
                                <td>{{ optional($booking->stock)->batch_number ?? '-' }}</td>
                                <td>{{ optional(optional($booking->stock)->item)->ingredient_name ?? '-' }}</td>
                                <td>
                                    {{ fmt_qty($booking->qty_number) }}
                                    {{ uom_lowest_label(optional($booking->stock)->uom) ?? '' }}
                                </td>
                                <td>{{ $booking->reference_no }}</td>
                                <td>{{ $booking->keterangan ?? '-' }}</td>
                                <td>{{ $booking->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <span class="label label-warning">{{ $booking->status }}</span>
                                </td>
                                <td>
                                    <form action="{{ route('warehouse.ppic.booking.cancel', $booking) }}"
                                        method="POST"
                                        onsubmit="return confirm('Batalkan booking ini?')">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-danger">
                                            <i class="fa fa-times"></i> Batalkan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    Belum ada booking aktif.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $bookings->appends(request()->except('bookings_page'))->links() }}

            </div>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('.btn-booking').on('click', function () {
        var btn = $(this);
        $('#modal_stock_id').val(btn.data('stock-id'));
        $('#modal_batch_display').val(btn.data('batch'));
        $('#modal_item_display').val(btn.data('item'));
        $('#modal_qty_display').val(btn.data('qty'));
    });
});
</script>
@endpush
