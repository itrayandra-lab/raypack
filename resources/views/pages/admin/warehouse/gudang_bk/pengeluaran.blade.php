@extends('layouts.admin.app')
@section('title', 'Pengeluaran Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- Daftar Booking Pending --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Booking Pending — Gudang Bahan Pengemas</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Batch</th>
                                <th>Item</th>
                                <th>Supplier</th>
                                <th>Qty Booking</th>
                                <th>Requester</th>
                                <th>Referensi</th>
                                <th>Keterangan</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reserves as $reserve)
                            <tr>
                                <td>{{ $loop->iteration + ($reserves->currentPage() - 1) * $reserves->perPage() }}</td>
                                <td>{{ optional($reserve->stock)->batch_number ?? '-' }}</td>
                                <td>{{ optional(optional($reserve->stock)->item)->ingredient_name ?? '-' }}</td>
                                <td>{{ optional(optional($reserve->stock)->supplier)->supplier_name ?? optional(optional($reserve->stock)->supplier)->full_name ?? '-' }}</td>
                                <td>
                                    {{ fmt_qty($reserve->qty_number) }}
                                    {{ uom_lowest_label(optional($reserve->stock)->uom) }}
                                </td>
                                <td>{{ optional($reserve->requester)->name ?? '-' }}</td>
                                <td>{{ $reserve->reference_no ?? '-' }}</td>
                                <td>{{ $reserve->keterangan ?? '-' }}</td>
                                <td>{{ $reserve->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <button type="button" class="btn btn-xs btn-danger btn-proses-keluar"
                                            data-reserve-id="{{ $reserve->id }}"
                                            data-batch="{{ optional($reserve->stock)->batch_number }}"
                                            data-qty="{{ $reserve->qty_number }}">
                                        <i class="fa fa-sign-out"></i> Proses Keluar
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">Tidak ada booking pending.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $reserves->links() }}
            </div>
        </div>

        {{-- Form Pengeluaran Langsung RND --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Pengeluaran Langsung (RND)</h3>
            </div>
            <div class="panel-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.gudang-bk.keluar') }}" method="POST" id="form-keluar">
                    @csrf
                    <input type="hidden" name="reserve_id" id="input-reserve-id">
                    <input type="hidden" name="stock_id" id="input-stock-id">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pilih Stok</label>
                                <select name="stock_id_direct" id="select-stock-direct" class="form-control select2">
                                    <option value="">-- Pilih Batch --</option>
                                    @foreach($stocks as $stock)
                                        <option value="{{ $stock->id }}">
                                            {{ $stock->batch_number }} — {{ optional($stock->item)->ingredient_name }}
                                            (Tersedia: {{ fmt_qty($stock->qty_available) }} {{ uom_lowest_label($stock->uom) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jumlah <span class="text-danger">*</span></label>
                                <input type="number" name="qty" id="input-qty" class="form-control"
                                       step="0.001" min="0.001" value="{{ old('qty') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nomor Referensi <span class="text-danger">*</span></label>
                                <input type="text" name="reference_no" id="input-reference" class="form-control"
                                       value="{{ old('reference_no') }}" placeholder="No. referensi permintaan RND" required>
                            </div>
                        </div>
                        <div class="col-md-1">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-danger btn-block" id="btn-submit-keluar">
                                    <i class="fa fa-sign-out"></i> Keluar
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('#select-stock-direct').select2({ placeholder: '-- Pilih Batch --', allowClear: true });

    // Proses keluar dari booking
    $('.btn-proses-keluar').on('click', function () {
        var reserveId = $(this).data('reserve-id');
        var batch     = $(this).data('batch');
        var qty       = $(this).data('qty');

        if (!confirm('Proses pengeluaran untuk batch ' + batch + ' sejumlah ' + qty + '?')) return;

        $('#input-reserve-id').val(reserveId);
        $('#input-stock-id').val('');
        $('#input-qty').val(qty);
        $('#select-stock-direct').val('').trigger('change');
        $('#form-keluar').submit();
    });

    // Pengeluaran langsung: set stock_id dari select
    $('#select-stock-direct').on('change', function () {
        $('#input-stock-id').val($(this).val());
        $('#input-reserve-id').val('');
    });
});
</script>
@endpush
@endsection
