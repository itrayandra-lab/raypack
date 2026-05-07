@extends('layouts.admin.app')
@section('title', 'Stok Gudang Bahan Pengemas')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 34px; border: 1px solid #d2d6de; border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
            </div>
            <div class="panel-body">
                <form method="GET" action="{{ route('warehouse.gudang-bk.index') }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="supplier_id" class="form-control select2" style="width:100%">
                                    <option value="">Semua Supplier</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                                            {{ $sup->supplier_name ?? $sup->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Sumber</label>
                                <select name="source" class="form-control">
                                    <option value="">Semua Sumber</option>
                                    <option value="po" {{ request('source') == 'po' ? 'selected' : '' }}>Dari PO</option>
                                    <option value="manual" {{ request('source') == 'manual' ? 'selected' : '' }}>Manual</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status QC</label>
                                <select name="status_qc" class="form-control">
                                    <option value="">Semua Status</option>
                                    @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                        <option value="{{ $s }}" {{ request('status_qc') == $s ? 'selected' : '' }}>{{ $s }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Dari Tanggal</label>
                                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Sampai Tanggal</label>
                                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Cari</label>
                                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Batch / item...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fa fa-search"></i> Filter
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @if(request()->hasAny(['supplier_id', 'source', 'status_qc', 'date_from', 'date_to', 'search']))
                    <div>
                        <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-default btn-sm">
                            <i class="fa fa-times"></i> Reset Filter
                        </a>
                    </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Stok Gudang Bahan Pengemas</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div style="margin-bottom: 15px;">
                    <a href="{{ route('warehouse.gudang-bk.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Tambah BK Manual
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Item</th>
                                <th>Supplier</th>
                                <th>Sumber</th>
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
                                    'Release'   => 'success',
                                    'Check QC'  => 'warning',
                                    'Tolak'     => 'danger',
                                    'Karantina' => 'info',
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
                                <td>{{ optional($stock->packagingType)->package_name ?? '-' }}</td>
                                <td>{{ optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-' }}</td>
                                <td>
                                    @if($stock->po_reference)
                                        <span style="color: #3c8dbc; font-style: italic;">{{ $stock->po_reference }}</span>
                                    @else
                                        <span style="color: #00a65a; font-style: italic;">Manual</span>
                                    @endif
                                </td>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @if($stock->expiry_date)
                                        <span class="{{ $isExpiringSoon ? 'text-warning font-weight-bold' : '' }}">
                                            {{ $stock->expiry_date->format('d/m/Y') }}
                                            @if($isExpiringSoon)
                                                <span class="label label-warning">Segera Exp</span>
                                            @endif
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_total) }} {{ uom_lowest_label($stock->uom) }}</td>
                                <td>
                                    {{ fmt_qty($stock->qty_available) }}
                                    @if($stock->qty_available <= 0 && $stock->status_qc === 'Release')
                                        <span class="label label-danger">HABIS</span>
                                    @endif
                                </td>
                                <td>{{ fmt_qty($stock->qty_reserved) }}</td>
                                <td>
                                    <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('warehouse.gudang-bk.show', $stock) }}" class="btn btn-xs btn-info">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a href="{{ route('warehouse.gudang-bk.edit', $stock) }}" class="btn btn-xs btn-warning">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    @if($stock->status_qc === 'Release' && $stock->qty_available > 0 && !$isExpired)
                                    <button type="button" class="btn btn-xs btn-danger btn-keluar"
                                            data-stock-id="{{ $stock->id }}"
                                            data-batch="{{ $stock->batch_number }}"
                                            data-item="{{ optional($stock->packagingType)->package_name }}"
                                            data-qty="{{ fmt_qty($stock->qty_available) }}"
                                            data-uom="{{ uom_lowest_label($stock->uom) }}"
                                            data-toggle="modal" data-target="#modalKeluar">
                                        <i class="fa fa-sign-out"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted">Belum ada data stok bahan pengemas.</td>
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({
        placeholder: 'Pilih Supplier',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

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
