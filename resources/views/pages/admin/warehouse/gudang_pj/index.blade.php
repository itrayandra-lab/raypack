@extends('layouts.admin.app')
@section('title', 'Stok Gudang Produk Jadi')
@section('content')
<style>
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading" style="cursor:pointer;" data-toggle="collapse" data-target="#filter-collapse">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian <span class="caret"></span></h3>
            </div>
            <div class="panel-body collapse{{ request()->anyFilled(['status_qc', 'date_from', 'date_to', 'search']) ? ' in' : '' }}" id="filter-collapse">
                <form method="GET" action="{{ route('warehouse.gudang-pj.index') }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status QC</label>
                                <select name="status_qc" class="form-control">
                                    <option value="">Semua Status QC</option>
                                    @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                        <option value="{{ $s }}" {{ request('status_qc') == $s ? 'selected' : '' }}>{{ $s }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Dari Tanggal</label>
                                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Sampai Tanggal</label>
                                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Cari</label>
                                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari batch / produk...">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Cari</button>
                            <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-default"><i class="fa fa-times"></i> Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Stok Gudang Produk Jadi</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-pj.create') }}" class="btn btn-sm btn-success">
                        <i class="fa fa-plus"></i> Tambah Produk Jadi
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

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch Number</th>
                                <th>Nama Produk</th>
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
                                        <span style="color:#a00;font-weight:600;">KADALUWARSA</span>
                                    @endif
                                </td>
                                <td>{{ $stock->produk_label ?? '-' }}</td>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @if($stock->expiry_date)
                                        <span>
                                            {{ $stock->expiry_date->format('m/y') }}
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
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fa fa-gear"></i> Aksi <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right">
                                            <li><a href="{{ route('warehouse.gudang-pj.show', $stock) }}"><i class="fa fa-eye"></i> Detail</a></li>
                                            <li><a href="{{ route('warehouse.gudang-pj.edit', $stock) }}"><i class="fa fa-edit"></i> Edit</a></li>
                                            @if($stock->status_qc === 'Release' && $stock->qty_available > 0 && !$isExpired)
                                            <li class="divider"></li>
                                            <li>
                                                <a href="#" class="btn-keluar-sebagian"
                                                   data-stock-id="{{ $stock->id }}"
                                                   data-batch="{{ $stock->batch_number }}"
                                                   data-item="{{ $stock->produk_label ?? '-' }}"
                                                   data-qty="{{ $stock->qty_available }}"
                                                   data-uom="{{ uom_lowest_label($stock->uom) }}">
                                                    <i class="fa fa-sign-out"></i> Keluar (Sebagian)
                                                </a>
                                            </li>
                                            <li>
                                                <a href="#" class="btn-keluar-semua"
                                                   data-stock-id="{{ $stock->id }}"
                                                   data-stock="{{ $stock->batch_number }}"
                                                   data-qty="{{ $stock->qty_available }}">
                                                    <i class="fa fa-sign-out"></i> Keluar Semua
                                                </a>
                                            </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Belum ada data stok produk jadi.</td>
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
            <form action="{{ route('warehouse.gudang-pj.keluar') }}" method="POST">
                @csrf
                <input type="hidden" name="stock_id" id="modal_stock_id">
                <input type="hidden" id="modal_qty_raw">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-sign-out"></i> Pengeluaran Produk Jadi</h4>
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
                        <div class="input-group">
                            <input type="number" name="qty" id="modal_qty" class="form-control"
                                   step="0.001" min="0.001" required placeholder="Masukkan jumlah">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-info" id="btn-ambil-semua">
                                    <i class="fa fa-copy"></i> Ambil Semua
                                </button>
                            </span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nomor Referensi <span class="text-danger">*</span></label>
                        <input type="text" name="reference_no" class="form-control"
                               required placeholder="Contoh: DO-001 / SPK-001">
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
    $(document).on('click', '.btn-keluar-sebagian', function () {
        var btn = $(this);
        $('#modal_stock_id').val(btn.data('stock-id'));
        $('#modal_batch').val(btn.data('batch'));
        $('#modal_item').val(btn.data('item'));
        var qty = btn.data('qty');
        var uom = btn.data('uom');
        $('#modal_qty_available').val(qty + ' ' + uom);
        $('#modal_qty_raw').val(qty);
        $('#modal_qty').val('');
        $('#modalKeluar').modal('show');
    });

    $('#btn-ambil-semua').on('click', function () {
        var qty = $('#modal_qty_raw').val();
        $('#modal_qty').val(qty);
    });

    $(document).on('click', '.btn-keluar-semua', function () {
        var btn = $(this);
        var stockId = btn.data('stock-id');
        var batch = btn.data('stock');
        var qty = btn.data('qty');
        if (!confirm('Yakin ingin mengeluarkan semua stok batch ' + batch + ' (qty: ' + qty + ')?')) return;
        $.ajax({
            url: '{{ route("warehouse.gudang-pj.keluar") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                stock_id: stockId,
                qty: qty,
                reference_no: 'LANGSUNG/' + batch
            },
            success: function (res) {
                if (res.success) {
                    location.reload();
                } else {
                    alert(res.message || 'Gagal');
                }
            },
            error: function (xhr) {
                var msg = 'Gagal memproses pengeluaran';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                }
                alert(msg);
            }
        });
    });
});
</script>
@endpush
