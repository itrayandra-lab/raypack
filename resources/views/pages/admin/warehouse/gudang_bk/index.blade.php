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
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Supplier</label>
                            <select id="filter-supplier" class="form-control select2" style="width:100%">
                                <option value="">Semua Supplier</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->supplier_name ?? $sup->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Sumber</label>
                            <select id="filter-source" class="form-control">
                                <option value="">Semua Sumber</option>
                                <option value="po">Dari PO</option>
                                <option value="manual">Manual</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Status QC</label>
                            <select id="filter-status-qc" class="form-control">
                                <option value="">Semua Status</option>
                                @foreach(['Check QC', 'Release', 'Tolak', 'Karantina'] as $s)
                                    <option value="{{ $s }}">{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Dari Tanggal</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Sampai Tanggal</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                <i class="fa fa-times"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Stok Gudang Bahan Pengemas</h3>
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

                <div style="margin-bottom: 15px;">
                    <a href="{{ route('warehouse.gudang-bk.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Tambah BK Manual
                    </a>
                </div>

                <div class="table-responsive">
                    <table id="stock-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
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
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Pengeluaran --}}
<div class="modal fade" id="modalKeluar" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <input type="hidden" id="modal_mode" value="direct">
            <input type="hidden" id="modal_stock_id">

            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-sign-out"></i> Pengeluaran Bahan Pengemas</h4>
            </div>

            <div class="modal-body">
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-4">
                        <small class="text-muted">Batch</small>
                        <div><strong id="modal_batch">-</strong></div>
                    </div>
                    <div class="col-md-5">
                        <small class="text-muted">Item</small>
                        <div><strong id="modal_item">-</strong></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Qty Tersedia</small>
                        <div><strong class="text-success" id="modal_qty_available">-</strong></div>
                    </div>
                </div>

                <hr style="margin:10px 0 14px;">

                <div class="btn-group" style="margin-bottom:14px;" role="group">
                    <button type="button" class="btn btn-sm btn-primary" id="btn-modal-direct" onclick="setModalMode('direct')">
                        <i class="fa fa-cubes"></i> Langsung
                    </button>
                    <button type="button" class="btn btn-sm btn-default" id="btn-modal-reserve" onclick="setModalMode('reserve')">
                        <i class="fa fa-bookmark"></i> Dari Booking PPIC
                        <span class="badge" id="badge-reserve-count" style="display:none;background:#f39c12;">0</span>
                    </button>
                </div>

                {{-- Section: Langsung --}}
                <div id="section-modal-direct">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Qty Keluar <span class="text-danger">*</span></label>
                                <input type="number" id="modal_qty_direct"
                                       class="form-control" step="0.001" min="0.001" placeholder="0">
                                <small class="text-muted" id="modal_qty_hint_direct"></small>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label>Nomor Referensi <span class="text-danger">*</span></label>
                                <input type="text" id="modal_ref_direct"
                                       class="form-control" placeholder="SPK-001 / WO-001">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section: Dari Reserve --}}
                <div id="section-modal-reserve" style="display:none;">
                    <div id="reserve-loading" class="text-center text-muted" style="padding:10px;display:none;">
                        <i class="fa fa-spinner fa-spin"></i> Memuat booking...
                    </div>
                    <div id="reserve-empty" class="alert alert-info" style="display:none;">
                        <i class="fa fa-info-circle"></i> Tidak ada booking PPIC pending untuk batch ini.
                    </div>
                    <div id="reserve-list" style="display:none;">
                        <div class="form-group">
                            <label>Nomor Referensi <span class="text-danger">*</span></label>
                            <input type="text" id="modal_ref_reserve" class="form-control"
                                   placeholder="SPK-001 / WO-001">
                        </div>
                        <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                            <thead>
                                <tr style="background:#f5f5f5;">
                                    <th style="width:32px;">
                                        <input type="checkbox" id="check-all-reserves" title="Pilih semua">
                                    </th>
                                    <th>Referensi Booking</th>
                                    <th>Dibooking Oleh</th>
                                    <th>Qty Booking</th>
                                    <th style="width:130px;">Qty Keluar <span class="text-danger">*</span></th>
                                </tr>
                            </thead>
                            <tbody id="reserve-tbody"></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Total Keluar:</strong></td>
                                    <td id="total-booking-qty" class="text-muted">-</td>
                                    <td><strong class="text-primary" id="total-keluar-qty">0</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                        <small class="text-muted">
                            <i class="fa fa-info-circle"></i>
                            Qty keluar bisa diubah bebas. Jika lebih kecil dari qty booking, sisa dikembalikan ke stok.
                        </small>
                    </div>
                </div>

                <div id="keluar-alert" style="display:none;margin-top:10px;"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-submit-keluar">
                    <i class="fa fa-sign-out"></i> Proses Keluar
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    // Initialize Select2
    $('#filter-supplier').select2({
        placeholder: 'Pilih Supplier',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

    let filterSupplier = '';
    let filterSource = '';
    let filterStatusQc = '';
    let filterDateFrom = '';
    let filterDateTo = '';

    const table = $('#stock-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-bk.index') }}",
            data: function (d) {
                d.supplier_id = filterSupplier;
                d.source = filterSource;
                d.status_qc = filterStatusQc;
                d.date_from = filterDateFrom;
                d.date_to = filterDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_number_display', name: 'batch_number' },
            { data: 'item_name', name: 'packagingType.package_name' },
            { data: 'supplier_name', name: 'supplier.supplier_name' },
            { data: 'source_display', orderable: false, searchable: false },
            { data: 'date_in_display', name: 'date_in' },
            { data: 'expiry_date_display', name: 'expiry_date' },
            { data: 'qty_total_display', orderable: false, searchable: false },
            { data: 'qty_available_display', orderable: false, searchable: false },
            { data: 'qty_reserved_display', orderable: false, searchable: false },
            { data: 'status_qc_display', name: 'status_qc' },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[5, 'desc']], // Order by date_in descending
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada data stok bahan pengemas",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    $('#btn-filter').on('click', function () {
        filterSupplier = $('#filter-supplier').val();
        filterSource = $('#filter-source').val();
        filterStatusQc = $('#filter-status-qc').val();
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        // Reset form inputs
        $('#filter-supplier').val('').trigger('change');
        $('#filter-source').val('');
        $('#filter-status-qc').val('');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        
        // Reset filter variables
        filterSupplier = '';
        filterSource = '';
        filterStatusQc = '';
        filterDateFrom = '';
        filterDateTo = '';
        
        // Reload table
        table.ajax.reload();
    });

    // Handle modal pengeluaran
    $(document).on('click', '.btn-keluar', function () {
        var btn = $(this);
        $('#modal_stock_id').val(btn.data('stock-id'));
        $('#modal_batch').val(btn.data('batch'));
        $('#modal_item').val(btn.data('item'));
        $('#modal_qty_available').val(btn.data('qty') + ' ' + btn.data('uom'));
    });
});
</script>
@endpush
