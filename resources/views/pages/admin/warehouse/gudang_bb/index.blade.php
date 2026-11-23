@extends('layouts.admin.app')
@section('title', 'Stok Gudang Bahan Baku')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 34px; border: 1px solid #d2d6de; border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; }
.select2-container--default .select2-selection--multiple .select2-selection__choice {
    /* background-color: #3c8dbc; */
    /* border-color: #367fa9; */
    /* color: #fff; */
    /* padding: 1px 6px; */
    font-size: 12px;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #fff;
    margin-right: 4px;
}

.toggle-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
    font-size: 13px;
    color: #555;
    background: #f0f0f0;
    border: 1px solid #d2d6de;
    border-radius: 20px;
    padding: 5px 14px 5px 8px;
    transition: all .2s;
}
.toggle-switch:hover {
    border-color: #3c8dbc;
    background: #eef6fc;
}
.toggle-switch input { display: none; }
.toggle-track {
    width: 36px; height: 20px;
    background: #ccc;
    border-radius: 20px;
    position: relative;
    transition: background .25s;
    flex-shrink: 0;
}
.toggle-track::after {
    content: '';
    position: absolute;
    top: 2px; left: 2px;
    width: 16px; height: 16px;
    background: #fff;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
    transition: transform .25s;
}
.toggle-switch input:checked + .toggle-track {
    background: #00a65a;
}
.toggle-switch input:checked + .toggle-track::after {
    transform: translateX(16px);
}
.toggle-switch .toggle-label { font-weight: 500; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer" onclick="togglePanel(this, '#filter-body')">
                <h3 class="panel-title" style="margin:0"><i class="fa fa-filter"></i> Filter Pencarian</h3>
                <button type="button" class="btn btn-sm btn-default toggle-btn" style="padding:1px 8px;font-size:11px;pointer-events:none">
                    <i class="fa fa-chevron-down"></i> Buka Filter
                </button>
            </div>
            <div id="filter-body" class="panel-body" style="display:none">
                <div class="row">
                    <div class="col-md-3">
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
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Sumber</label>
                            <select id="filter-source" class="form-control">
                                <option value="">Semua Sumber</option>
                                <option value="po">Dari PO</option>
                                <option value="manual">Manual</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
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
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kondisi Stok</label>
                            <select id="filter-stock-condition" class="form-control">
                                <option value="">Semua Kondisi</option>
                                <option value="ready">Stok Ready</option>
                                <option value="reserved">Ada Booking</option>
                                <option value="habis">Stok Habis</option>
                                <option value="menipis">Stok Menipis</option>
                        <option value="expired">Kadaluarsa</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row" style="margin-top:6px">
                    <div class="col-md-2" id="filter-stock-threshold-wrap" style="display:none">
                        <div class="form-group">
                            <label>Kurang dari</label>
                            <input type="number" id="filter-stock-threshold" class="form-control" value="10" min="1" placeholder="Qty">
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
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Urutan</label>
                            <select id="filter-sort" class="form-control">
                                <option value="date_desc">Terbaru</option>
                                <option value="date_asc">Terlama</option>
                                <option value="name_asc">A-Z</option>
                                <option value="name_desc">Z-A</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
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

        {{-- Cetak Label Card --}}
        <div class="panel panel-light">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;cursor:pointer;" onclick="togglePanel(this, '#print-label-body')">
                <h3 class="panel-title" style="margin:0"><i class="fa fa-print"></i> Cetak Label Batch Bahan Baku</h3>
                <button type="button" class="btn btn-sm btn-default toggle-btn" style="padding:1px 8px;font-size:11px;pointer-events:none">
                    <i class="fa fa-chevron-down"></i> Buka Percetakan
                </button>
            </div>
            <div id="print-label-body" class="panel-body" style="display:none">
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Pilih Batch <small class="text-muted">(cari & multi-select)</small></label>
                            <select id="filter-batch-label" class="form-control" style="width:100%" multiple>
                                @foreach($batches as $b)
                                    <option value="{{ $b['id'] }}">{{ $b['text'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-print-label" class="btn btn-success btn-block">
                                <i class="fa fa-print"></i> Print Label
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Stok Gudang Bahan Baku</h3>
            </div>
            <div class="panel-body">

                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:15px;">
                    <div>
                        @can('wh-ing.stock.create')
                        <a href="{{ route('warehouse.gudang-bb.create') }}" class="btn btn-success">
                            <i class="fa fa-plus"></i> Tambah BB Manual
                        </a>
                        @endcan
                        <a href="{{ route('warehouse.gudang-bb.booking-releases') }}" class="btn btn-info">
                            <i class="fa fa-download"></i> Booking Releases
                            <span id="pending-booking-count" class="badge" style="background:#fff;color:#d73925;border:1px solid #d73925;">0</span>
                        </a>
                    </div>
                    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                        <label class="toggle-switch" style="margin:0;">
                            <input type="checkbox" id="filter-show-habis">
                            <span class="toggle-track"></span>
                            <span class="toggle-label">Tampilkan stok habis</span>
                        </label>
                        <label class="toggle-switch" style="margin:0;">
                            <input type="checkbox" id="filter-show-all">
                            <span class="toggle-track"></span>
                            <span class="toggle-label">Tampilkan semua (termasuk terhapus)</span>
                        </label>
                    </div>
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
            {{-- Tidak pakai <form> agar Parsley tidak ikut campur — submit via AJAX --}}
            <input type="hidden" id="modal_mode" value="direct">
            <input type="hidden" id="modal_stock_id">

            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-sign-out"></i> Pengeluaran Bahan Baku</h4>
            </div>

            <div class="modal-body">
                {{-- Info stok --}}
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

                {{-- Toggle mode --}}
                <div class="btn-group" style="margin-bottom:14px;" role="group">
                    <button type="button" class="btn btn-sm btn-primary" id="btn-modal-direct" onclick="setModalMode('direct')">
                        <i class="fa fa-cubes"></i> Langsung
                    </button>
                    {{-- <button type="button" class="btn btn-sm btn-default" id="btn-modal-reserve" onclick="setModalMode('reserve')">
                        <i class="fa fa-bookmark"></i> Dari Booking PPIC
                        <span class="badge" id="badge-reserve-count" style="display:none;background:#f39c12;">0</span>
                    </button> --}}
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
                                <label>Nomor Referensi</label>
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
                        <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                            <thead>
                                <tr style="background:#f5f5f5;">
                                    <th style="width:32px;">
                                        <input type="checkbox" id="check-all-reserves" title="Pilih semua">
                                    </th>
                                    <th>Nama Produk</th>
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
                            Qty keluar bisa diubah bebas (lebih besar atau lebih kecil dari booking). Kelebihan akan diambil dari stok tersedia.
                        </small>
                    </div>
                </div>

                {{-- Alert hasil --}}
                <div id="keluar-alert" style="display:none;margin-top:10px;"></div>

                <div class="row" style="margin-top:12px;">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Tanggal <span class="text-danger">*</span></label>
                            <input type="date" id="modal_transaction_date" class="form-control"
                                   value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Catatan <small class="text-muted">(opsional)</small></label>
                            <textarea id="modal_notes" class="form-control" rows="2" placeholder="Catatan pengeluaran..."></textarea>
                        </div>
                    </div>
                </div>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    // Toggle collapsible panels
    window.togglePanel = function(header, bodyId) {
        var $body = $(bodyId);
        var $btn = $(header).find('.toggle-btn');
        $body.slideToggle();
        $btn.find('i').toggleClass('fa-chevron-down fa-chevron-up');
        var txt = $btn.text().trim();
        if (bodyId === '#filter-body') {
            $btn.text(txt.indexOf('Buka') === 0 ? 'Tutup Filter' : 'Buka Filter');
        } else {
            $btn.text(txt.indexOf('Buka') === 0 ? 'Tutup Percetakan' : 'Buka Percetakan');
        }
    };

    // Initialize Select2
    $('#filter-supplier').select2({
        placeholder: 'Pilih Supplier',
        allowClear: true,
        language: { noResults: function() { return "Tidak ada hasil"; } }
    });

    $('#filter-batch-label').select2({
        placeholder: 'Cari batch...',
        allowClear: true,
        multiple: true,
        language: { noResults: function() { return "Tidak ada hasil"; } },
        width: '100%',
        minimumInputLength: 0,
        delay: 400,
        ajax: {
            url: '{{ route("warehouse.gudang-bb.search-batches") }}',
            dataType: 'json',
            data: function (params) {
                return { q: params.term || '', page: params.page || 1 };
            },
            processResults: function (data) {
                return { results: data.results, pagination: data.pagination };
            },
            cache: true
        }
    });

    // Print label batch
    $('#btn-print-label').on('click', function() {
        var ids = $('#filter-batch-label').val();
        if (!ids || ids.length === 0) {
            Swal.fire('Pilih Batch', 'Pilih minimal 1 batch untuk dicetak.', 'warning');
            return;
        }
        var url = '{{ route("warehouse.gudang-bb.print-label-batch") }}?ids[]=' + ids.join('&ids[]=');
        window.open(url, '_blank');
    });

    let filterSupplier = '';
    let filterSource = '';
    let filterStatusQc = '';
    let filterStockCondition = '';
    let filterStockThreshold = '';
    let filterDateFrom = '';
    let filterDateTo = '';
    let filterSort = 'date_desc';
    let filterShowHabis = '0';
    let filterShowAll = '{{ request()->boolean('show_all') ? '1' : '0' }}';
    $('#filter-show-all').prop('checked', filterShowAll === '1');

    // Toggle threshold input when "Stok Menipis" selected
    $('#filter-stock-condition').on('change', function () {
        $('#filter-stock-threshold-wrap').toggle($(this).val() === 'menipis');
    });

    const table = $('#stock-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-bb.index') }}",
            data: function (d) {
                d.supplier_id      = filterSupplier;
                d.source           = filterSource;
                d.status_qc        = filterStatusQc;
                d.stock_condition  = filterStockCondition;
                d.stock_threshold  = filterStockThreshold;
                d.date_from        = filterDateFrom;
                d.date_to          = filterDateTo;
                d.filter_sort      = filterSort;
                d.show_habis       = filterShowHabis;
                d.show_all         = filterShowAll;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_number_display', name: 'batch_number' },
            { data: 'item_name', name: 'item.ingredient_name' },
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
        order: [], // Order handled server-side via filter_sort
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Semua"]],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada data stok bahan baku",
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
        filterSupplier       = $('#filter-supplier').val();
        filterSource         = $('#filter-source').val();
        filterStatusQc       = $('#filter-status-qc').val();
        filterStockCondition = $('#filter-stock-condition').val();
        filterStockThreshold = $('#filter-stock-threshold').val();
        filterDateFrom       = $('#filter-date-from').val();
        filterDateTo         = $('#filter-date-to').val();
        filterSort           = $('#filter-sort').val();
        filterShowHabis      = $('#filter-show-habis').is(':checked') ? '1' : '0';
        filterShowAll    = $('#filter-show-all').is(':checked') ? '1' : '0';
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-supplier').val('').trigger('change');
        $('#filter-source').val('');
        $('#filter-status-qc').val('');
        $('#filter-stock-condition').val('').trigger('change');
        $('#filter-stock-threshold').val('10');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        $('#filter-sort').val('date_desc');
        $('#filter-show-habis').prop('checked', false);
        $('#filter-show-all').prop('checked', false);
        filterSupplier       = '';
        filterSource         = '';
        filterStatusQc       = '';
        filterStockCondition = '';
        filterStockThreshold = '';
        filterDateFrom       = '';
        filterDateTo         = '';
        filterSort           = 'date_desc';
        filterShowHabis      = '0';
        filterShowAll    = '0';
        $('#filter-batch-label').val(null).trigger('change');
        table.ajax.reload();
    });

    // Auto-reload when toggle stok habis checkbox changes
    $('#filter-show-habis').on('change', function () {
        filterShowHabis = $(this).is(':checked') ? '1' : '0';
        table.ajax.reload();
    });

    // Auto-reload when toggle "tampil semua stok" checkbox changes
    $('#filter-show-all').on('change', function () {
        filterShowAll = $(this).is(':checked') ? '1' : '0';
        table.ajax.reload();
    });

    // Pulihkan stok yang pernah dihapus (soft delete)
    $(document).on('click', '.btn-restore-stock', function () {
        var btn = $(this);
        var original = btn.html();
        var batch = btn.data('batch');

        Swal.fire({
            title: 'Pulihkan stok?',
            html: 'Batch <strong>' + batch + '</strong> akan dikembalikan ke daftar stok aktif.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fa fa-undo"></i> Ya, pulihkan',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then(function (result) {
            if (!result.isConfirmed) return;

            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

            fetch(btn.data('url'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                var contentType = response.headers.get('content-type') || '';
                if (contentType.indexOf('application/json') === -1) {
                    throw new Error('HTTP ' + response.status + ' — akses ditolak atau terjadi kesalahan server.');
                }
                return response.json().then(function (data) {
                    if (!response.ok) throw new Error(data.message || 'HTTP ' + response.status);
                    return data;
                });
            })
            .then(function (data) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: data.message,
                    showConfirmButton: false,
                    timer: 1800
                });
                table.ajax.reload(null, false);
            })
            .catch(function (error) {
                Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
            })
            .finally(function () {
                btn.prop('disabled', false).html(original);
            });
        });
    });

    // Handle modal pengeluaran
    $(document).on('click', '.btn-keluar', function () {
        var btn          = $(this);
        var stockId      = btn.data('stock-id');
        var uom          = btn.data('uom');
        var qtyAvail     = parseFloat(btn.data('qty')) || 0;
        var qtyReserved  = parseFloat(btn.data('qty-reserved')) || 0;
        var isUnlimited  = btn.data('is-unlimited') === '1';

        // Reset modal
        $('#modal_stock_id').val(stockId);
        $('#modal_batch').text(btn.data('batch'));
        $('#modal_item').text(btn.data('item'));
        if (isUnlimited) {
            $('#modal_qty_available').html('<span class="text-primary">Unlimited</span>');
            $('#modal_qty_hint_direct').text('Bahan unlimited, qty bebas');
            $('#modal_qty_direct').val('').removeAttr('max');
        } else {
            $('#modal_qty_available').text(btn.data('qty') + ' ' + uom);
            $('#modal_qty_hint_direct').text('Maks: ' + btn.data('qty') + ' ' + uom);
            $('#modal_qty_direct').val('').attr('max', qtyAvail);
        }
        $('#modal_ref_direct').val('');
        $('#modal_ref_reserve').val('');
        $('#modal_notes').val('');        $('#reserve-tbody').empty();
        $('#total-keluar-qty').text('0');
        $('#total-booking-qty').text('-');
        $('#reserve-list').hide();
        $('#reserve-empty').hide();
        $('#reserve-loading').hide();
        $('#keluar-alert').hide();
        $('#badge-reserve-count').hide();
        $('#check-all-reserves').prop('checked', false).prop('indeterminate', false);
        $('#btn-submit-keluar').prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Keluar');

        // Jika qty_available = 0 tapi ada reserved → paksa mode reserve, disable tombol langsung
        // Kecuali bahan unlimited → tetap bisa langsung
        if (qtyAvail <= 0 && qtyReserved > 0 && !isUnlimited) {
            $('#btn-modal-direct').prop('disabled', true).addClass('disabled');
            setModalMode('reserve');
        } else {
            $('#btn-modal-direct').prop('disabled', false).removeClass('disabled');
            setModalMode('direct');
        }

        // Load reserves background
        $('#reserve-loading').show();
        $.getJSON('{{ route("warehouse.gudang-bb.api.reserves-by-stock") }}', { stock_id: stockId }, function(data) {
            $('#reserve-loading').hide();
            if (data.length > 0) {
                $('#badge-reserve-count').text(data.length).show();
                var totalBookingQty = 0;
                var tbody = $('#reserve-tbody').empty();
                $.each(data, function(i, r) {
                    totalBookingQty += r.qty;
                    tbody.append(
                        '<tr data-reserve-id="' + r.id + '">' +
                        '<td><input type="checkbox" class="check-reserve" value="' + r.id + '"></td>' +
                        '<td>' + r.product_name + '<br><small class="text-muted">' + r.created_at + '</small></td>' +
                        '<td>' + r.requester + '</td>' +
                        '<td class="text-right">' + r.qty + '</td>' +
                        '<td><input type="number" class="form-control input-sm qty-reserve-row" ' +
                            'data-reserve-id="' + r.id + '" data-booking-qty="' + r.qty + '" ' +
                            'step="0.001" min="0.001" ' +
                            'value="' + r.qty + '" disabled style="width:110px;"></td>' +
                        '</tr>'
                    );
                });
                $('#total-booking-qty').text(totalBookingQty.toFixed(3).replace(/\.?0+$/, ''));
                updateTotalKeluar();
                $('#reserve-list').show();
                $('#reserve-empty').hide();
            } else {
                $('#reserve-empty').show();
                $('#reserve-list').hide();
            }
        }).fail(function() {
            $('#reserve-loading').hide();
        });
    });

    // Check-all
    $(document).on('change', '#check-all-reserves', function() {
        var checked = $(this).is(':checked');
        $('.check-reserve').prop('checked', checked);
        $('.qty-reserve-row').prop('disabled', !checked);
        updateTotalKeluar();
    });

    // Per-row checkbox
    $(document).on('change', '.check-reserve', function() {
        var $row = $(this).closest('tr');
        $row.find('.qty-reserve-row').prop('disabled', !$(this).is(':checked'));
        var total   = $('.check-reserve').length;
        var checked = $('.check-reserve:checked').length;
        $('#check-all-reserves').prop('indeterminate', checked > 0 && checked < total);
        $('#check-all-reserves').prop('checked', checked === total);
        updateTotalKeluar();
    });

    // Qty input per row
    $(document).on('input', '.qty-reserve-row', function() {
        updateTotalKeluar();
    });

    function updateTotalKeluar() {
        var total = 0;
        $('.check-reserve:checked').each(function() {
            total += parseFloat($(this).closest('tr').find('.qty-reserve-row').val()) || 0;
        });
        $('#total-keluar-qty').text(parseFloat(total.toFixed(3)).toString());
    }

    // Toggle mode
    window.setModalMode = function(mode) {
        $('#modal_mode').val(mode);
        if (mode === 'direct') {
            $('#section-modal-direct').show();
            $('#section-modal-reserve').hide();
            $('#btn-modal-direct').addClass('btn-primary').removeClass('btn-default');
            $('#btn-modal-reserve').removeClass('btn-primary').addClass('btn-default');
        } else {
            $('#section-modal-direct').hide();
            $('#section-modal-reserve').show();
            $('#btn-modal-direct').removeClass('btn-primary').addClass('btn-default');
            $('#btn-modal-reserve').addClass('btn-primary').removeClass('btn-default');
        }
        $('#keluar-alert').hide();
    };

    // Submit via AJAX
    $('#btn-submit-keluar').on('click', function() {
        var mode    = $('#modal_mode').val();
        var stockId = $('#modal_stock_id').val();
        var payload = { _token: '{{ csrf_token() }}', mode: mode, notes: $('#modal_notes').val(), transaction_date: $('#modal_transaction_date').val() };

        if (mode === 'direct') {
            var qty = parseFloat($('#modal_qty_direct').val()) || 0;
            var ref = $('#modal_ref_direct').val().trim();
            if (qty <= 0) { showModalAlert('danger', 'Qty harus lebih dari 0.'); return; }
            if (!ref) ref = 'LANGSUNG/' + stockId + '/' + Date.now();
            payload.stock_id     = stockId;
            payload.qty          = qty;
            payload.reference_no = ref;
        } else {
            var selected = [];
            $('.check-reserve:checked').each(function() {
                var $row = $(this).closest('tr');
                var qty  = parseFloat($row.find('.qty-reserve-row').val()) || 0;
                if (qty > 0) selected.push({ reserve_id: $(this).val(), qty: qty });
            });
            if (selected.length === 0) { showModalAlert('danger', 'Pilih minimal 1 booking.'); return; }

            payload.reference_no = '';
            $.each(selected, function(i, item) {
                payload['reserves[' + i + '][reserve_id]'] = item.reserve_id;
                payload['reserves[' + i + '][qty]']        = item.qty;
            });
        }

        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        $.ajax({
            url: '{{ route("warehouse.gudang-bb.keluar") }}',
            type: 'POST',
            data: payload,
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(res) {
                if (res.success) {
                    $('#modalKeluar').modal('hide');
                    // Tampilkan alert sukses di halaman dan reload tabel
                    $('.panel-body .alert-success').remove();
                    var alertHtml = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>' + res.message + '</div>';
                    $('.panel-body').prepend(alertHtml);
                    table.ajax.reload(null, false);
                } else {
                    $btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Keluar');
                    showModalAlert('danger', res.message || 'Terjadi kesalahan.');
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Keluar');
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    else if (xhr.responseJSON.errors) {
                        msg = $.map(xhr.responseJSON.errors, function(v) { return v[0]; }).join('<br>');
                    }
                }
                showModalAlert('danger', msg);
            }
        });
    });

    function showModalAlert(type, msg) {
        $('#keluar-alert').removeClass('alert-success alert-danger alert-warning')
            .addClass('alert alert-' + type).html(msg).show();
    }

    // Reset modal saat ditutup
    $('#modalKeluar').on('hidden.bs.modal', function() {
        $('#modal_qty_direct, #modal_ref_direct, #modal_notes').val('');
        $('#modal_transaction_date').val('{{ date('Y-m-d') }}');
        $('#reserve-tbody').empty();
        $('#badge-reserve-count').hide();
        $('#check-all-reserves').prop('checked', false).prop('indeterminate', false);
        $('#keluar-alert').hide();
        $('#btn-submit-keluar').prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Keluar');
    });

    // Fetch count of "Belum" bookings
    $.get('{{ route("warehouse.gudang-bb.booking-releases.count-pending") }}', function(res) {
        if (res.count > 0) {
            $('#pending-booking-count').text(res.count).show();
        } else {
            $('#pending-booking-count').hide();
        }
    });
});
</script>
@endpush
