@extends('layouts.admin.app')
@section('title', 'Stok Gudang Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Stok Gudang Bahan Pengemas</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-bk.create') }}" class="btn btn-sm btn-success">
                        <i class="fa fa-plus"></i> Tambah Bahan Pengemas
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

                {{-- Filter --}}
                <form method="GET" action="{{ route('warehouse.gudang-bk.index') }}" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group" style="margin-right:8px;">
                        <select name="status_qc" class="form-control">
                            <option value="">Semua Status QC</option>
                            @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                <option value="{{ $s }}" {{ request('status_qc') == $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <select name="supplier_id" class="form-control">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                                    {{ $sup->supplier_name ?? $sup->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" placeholder="Dari Tanggal">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" placeholder="Sampai Tanggal">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari batch / item...">
                    </div>
                    <button type="submit" class="btn btn-default" style="margin-right:4px;">
                        <i class="fa fa-search"></i> Filter
                    </button>
                    <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-default">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Item</th>
                                <th>Supplier</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                                <th>Qty Total</th>
                                <th>Qty Tersedia</th>
                                <th>Qty Reserved</th>
                                <th>Status QC</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stocks as $stock)
                            @php
                                $isExpired      = $stock->expiry_date && $stock->expiry_date->isPast();
                                $isExpiringSoon = $stock->expiry_date && !$isExpired
                                                  && $stock->expiry_date->diffInDays(now()) <= 30;
                                $badgeMap = [
                                    'Release'  => 'success',
                                    'Check QC' => 'warning',
                                    'Tolak'    => 'danger',
                                    'Karantina'=> 'info',
                                ];
                                $badge = $badgeMap[$stock->status_qc] ?? 'default';
                            @endphp
                            <tr>
                                <td>
                                    {{ $stock->batch_number }}
                                    @if($isExpired)
                                        <span class="label label-danger">KADALUWARSA</span>
                                    @endif
                                </td>
                                <td>{{ optional($stock->item)->ingredient_name ?? '-' }}</td>
                                <td>{{ optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-' }}</td>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @if($stock->expiry_date)
                                        <span class="{{ $isExpiringSoon ? 'text-warning' : '' }}">
                                            {{ $stock->expiry_date->format('d/m/Y') }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_total) }} {{ uom_lowest_label($stock->uom) }}</td>
                                <td>
                                    {{ fmt_qty($stock->qty_available) }}
                                    @if($stock->qty_available <= 0 && $stock->status_qc === 'Release')
                                        <span class="label label-danger">STOK HABIS</span>
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_reserved) }}</td>
                                <td>
                                    <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('warehouse.gudang-bk.show', $stock) }}" class="btn btn-xs btn-info">
                                        <i class="fa fa-eye"></i> Detail
                                    </a>
                                    <a href="{{ route('warehouse.gudang-bk.edit', $stock) }}" class="btn btn-xs btn-warning">
                                        <i class="fa fa-pencil"></i> Edit
                                    </a>
                                    @if($stock->status_qc === 'Release' && $stock->qty_available > 0 && !$isExpired)
                                    <button type="button" class="btn btn-xs btn-danger btn-keluar"
                                            data-stock-id="{{ $stock->id }}"
                                            data-batch="{{ $stock->batch_number }}"
                                            data-item="{{ optional($stock->item)->ingredient_name }}"
                                            data-qty="{{ fmt_qty($stock->qty_available) }}"
                                            data-uom="{{ uom_lowest_label($stock->uom) }}"
                                            data-toggle="modal" data-target="#modalKeluar">
                                        <i class="fa fa-sign-out"></i> Keluar
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">Belum ada data stok bahan pengemas.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $stocks->links() }}

            </div>
        </div>
    </div>
</div>

{{-- Modal Pengeluaran Manual --}}
<div class="modal fade" id="modalKeluar" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('warehouse.gudang-bk.keluar') }}" method="POST">
                @csrf
                <input type="hidden" name="stock_id" id="modal_stock_id">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-sign-out"></i> Pengeluaran Bahan Pengemas</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Batch</label>
                        <input type="text" id="modal_batch" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Item</label>
                        <input type="text" id="modal_item" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Qty Tersedia</label>
                        <input type="text" id="modal_qty_available" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Qty Keluar <span class="text-danger">*</span></label>
                        <input type="number" name="qty" class="form-control"
                               step="0.001" min="0.001" required placeholder="Masukkan jumlah">
                    </div>
                    <div class="form-group">
                        <label>Nomor Referensi <span class="text-danger">*</span></label>
                        <input type="text" name="reference_no" class="form-control"
                               required placeholder="Contoh: REQ-001 / SPK-001">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-sign-out"></i> Proses Keluar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('.btn-keluar').on('click', function () {
        var btn = $(this);
        $('#modal_stock_id').val(btn.data('stock-id'));
        $('#modal_batch').val(btn.data('batch'));
        $('#modal_item').val(btn.data('item'));
        $('#modal_qty_available').val(btn.data('qty') + ' ' + btn.data('uom'));
    });
});
</script>
@endpush
