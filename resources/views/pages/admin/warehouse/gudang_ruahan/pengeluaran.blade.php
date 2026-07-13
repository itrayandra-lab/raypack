@extends('layouts.admin.app')
@section('title', 'Pengeluaran Stok Ruahan')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Pengeluaran Stok Ruahan</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke Stok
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

                <h4>Booking / Pengeluaran Ruahan</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Batch</th>
                                <th>Produk</th>
                                <th>Berat Dipesan</th>
                                <th>Pemesan</th>
                                <th>Referensi</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reserves as $reserve)
                            <tr>
                                <td>{{ $reserve->stock->batch_number ?? '-' }}</td>
                                <td>{{ optional($reserve->stock->item)->name ?? '-' }}</td>
                                <td>{{ fmt_qty($reserve->qty_number) }} {{ uom_lowest_label($reserve->stock->uom) }}</td>
                                <td>{{ $reserve->requester?->name ?? '-' }}</td>
                                <td>{{ $reserve->reference_no ?? '-' }}</td>
                                <td>{{ $reserve->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <form method="POST" action="{{ route('warehouse.gudang-ruahan.keluar') }}" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="reserve_id" value="{{ $reserve->id }}">
                                        <input type="hidden" name="qty" value="{{ $reserve->qty_number }}">
                                        <input type="hidden" name="reference_no" value="{{ $reserve->reference_no ?? 'RELEASE-' . $reserve->id }}">
                                        <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Release {{ fmt_qty($reserve->qty_number) }} {{ uom_lowest_label($reserve->stock->uom) }}?')">
                                            <i class="fa fa-check"></i> Release
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center">Tidak ada booking pending.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <hr>
                <h4>Pengeluaran Langsung</h4>
                <form method="POST" action="{{ route('warehouse.gudang-ruahan.keluar') }}" class="form-inline">
                    @csrf
                    <div class="form-group" style="margin-right:8px;">
                        <select name="stock_id" class="form-control" required>
                            <option value="">Pilih Stok</option>
                            @foreach($stocks as $s)
                            <option value="{{ $s->id }}">{{ $s->batch_number }} - {{ optional($s->item)->name ?? '-' }} ({{ fmt_qty($s->qty_available) }} {{ uom_lowest_label($s->uom) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="number" name="qty" class="form-control" placeholder="Berat" step="0.001" min="0.001" required>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="text" name="reference_no" class="form-control" placeholder="No. Referensi" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-arrow-right"></i> Keluarkan</button>
                </form>

            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    $('select[name="stock_id"]').select2({width:'300px'});
});
</script>
@endpush
@endsection
