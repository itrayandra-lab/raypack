@extends('layouts.admin.app')
@section('title', $page)

@include('pages.admin.ppic.material_check.partials._styles')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="row">
            <div class="col-md-6">
                {{-- Card Filter --}}
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title" style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;" onclick="$(this).closest('.panel-heading').next().slideToggle(200);$(this).find('.toggle-icon').toggleClass('fa-minus fa-plus');">
                            <span><i class="fa fa-filter"></i> Filter Pencarian</span>
                            <i class="fa fa-minus toggle-icon" style="font-size:14px;"></i>
                        </h3>
                    </div>
                    <div class="panel-body" id="filter-panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tanggal Dari</label>
                                    <input type="date" id="filter-date-from" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tanggal Sampai</label>
                                    <input type="date" id="filter-date-to" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nomor PO</label>
                                    <input type="text" id="filter-po-number" class="form-control" placeholder="Nomor PO">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nama Produk</label>
                                    <input type="text" id="filter-product-name" class="form-control" placeholder="Nama Produk">
                                </div>
                            </div>
                        </div>
                        <div>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-sm">
                                <i class="fa fa-search"></i> Cari
                            </button>
                            <button type="button" id="btn-reset" class="btn btn-default btn-sm">
                                <i class="fa fa-times"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                {{-- Card Cari Pemakaian Bahan --}}
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title" style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;" onclick="$(this).closest('.panel-heading').next().slideToggle(200);$(this).find('.toggle-icon').toggleClass('fa-minus fa-plus');">
                            <span><i class="fa fa-search"></i> Cari Pemakaian Bahan Baku</span>
                            <i class="fa fa-minus toggle-icon" style="font-size:14px;"></i>
                        </h3>
                    </div>
                    <div class="panel-body" id="ingredient-panel-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Bahan Baku</label>
                                    <select id="filter-ingredient" class="form-control" style="width:100%;">
                                        <option value="">-- Pilih Bahan --</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status Booking</label>
                                    <select id="filter-booking-status" class="form-control">
                                        <option value="">Semua</option>
                                        <option value="booked">Sudah Dibooking</option>
                                        <option value="unbooked">Belum Dibooking</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Dari</label>
                                    <input type="date" id="filter-date-from-ingr" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Sampai</label>
                                    <input type="date" id="filter-date-to-ingr" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div>
                            <button type="button" id="btn-search-ingredient" class="btn btn-primary btn-sm">
                                <i class="fa fa-search"></i> Cari
                            </button>
                            <button type="button" id="btn-reset-ingredient" class="btn btn-default btn-sm">
                                <i class="fa fa-times"></i> Reset
                            </button>
                            <span id="search-info" class="text-muted" style="margin-left:8px;font-size:12px;"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card Riwayat Cek --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                {{-- Status Summary Bar --}}
                <div class="status-filter-container" style="margin-bottom:16px;">
                    <div class="status-nav-wrapper">
                        <ul class="status-nav">
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                    <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Semua</span>
                                        <span class="status-count" id="count-all">0</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="hanya_cek">
                                    <span class="status-icon bg-secondary"><i class="fa fa-file-o"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Hanya Cek</span>
                                        <span class="status-count" id="count-hanya_cek">0</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="ada_booking">
                                    <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Booking Aktif</span>
                                        <span class="status-count" id="count-ada_booking">0</span>
                                    </div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="selesai">
                                    <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                    <div class="status-info">
                                        <span class="status-label">Selesai</span>
                                        <span class="status-count" id="count-selesai">0</span>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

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

                <div class="table-responsive">
                            <table id="history-table" class="table table-bordered table-striped table-hover" style="width:100%">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;">#</th>
                                        <th>Tanggal Cek</th>
                                        <th>PO / Produk</th>
                                        <th>Qty Produksi</th>
                                        <th>Status Bahan</th>
                                        <th>Progress Booking</th>
                                        <th>Status</th>
                                        <th>Revisi</th>
                                        <th style="width: 140px;">Aksi</th>
                                    </tr>
                                </thead>
                            </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Booking Warning (shared: edit & delete) --}}
<div class="modal fade" id="modal-booking-warning" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-exclamation-triangle text-warning"></i> <span id="modal-warning-title">Tidak Dapat Mengedit</span></h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fa fa-info-circle"></i>
                    Sesi pengecekan ini sudah memiliki <strong id="modal-warning-count">0</strong> bahan baku yang sudah dibooking.
                </div>
                <p id="modal-warning-text">Untuk dapat mengedit sesi ini, Anda perlu membatalkan booking terlebih dahulu melalui halaman detail.</p>
                <p class="text-muted" style="font-size:13px;">
                    <i class="fa fa-arrow-right"></i> Buka halaman detail, kemudian klik tombol <strong>Cancel Booking</strong> pada masing-masing bahan baku yang sudah dibooking.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                <a href="#" id="btn-modal-go-detail" class="btn btn-primary">
                    <i class="fa fa-eye"></i> Lihat Detail
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Modal Confirm Delete --}}
<div class="modal fade" id="modal-confirm-delete" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-trash text-danger"></i> Konfirmasi Hapus</h4>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus sesi pengecekan ini?</p>
                <p class="text-muted">Data yang dihapus tidak dapat dikembalikan.</p>
                <div id="delete-error" class="alert alert-danger" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-confirm-delete">
                    <i class="fa fa-trash"></i> Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<form id="form-delete" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>

{{-- Modal Cari Pemakaian Bahan --}}
<div class="modal fade" id="modal-cari-bahan" tabindex="-1" role="dialog" style="z-index:9999;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-search"></i> Hasil Pencarian Pemakaian Bahan Baku</h4>
            </div>
            <div class="modal-body">
                <div class="table-responsive" style="max-height:400px;overflow-y:auto;">
                    <table id="table-cari-bahan" class="table table-bordered table-striped table-hover" style="width:100%;font-size:12px;">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>PO / Produk</th>
                                <th>Bahan</th>
                                <th>Qty</th>
                                <th>Batch</th>
                                <th>Status Booking</th>
                                <th>Dibooking Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="table-cari-bahan-body">
                            <tr><td colspan="8" class="text-muted text-center">Pilih bahan baku dan klik Cari</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    let filterDateFrom = '';
    let filterDateTo = '';
    let filterPoNumber = '';
    let filterProductName = '';
    let filterStatus = 'all';

    // Baca URL parameter
    function getUrlParam(name) {
        var url = new URL(window.location.href);
        return url.searchParams.get(name) || '';
    }

    var urlPoItemId = getUrlParam('po_item_id');
    var urlStatus = getUrlParam('status_filter');
    if (urlPoItemId) {
        $('#filter-po-number').val(urlPoItemId);
        filterPoNumber = urlPoItemId;
    }
    if (urlStatus) {
        filterStatus = urlStatus;
        $('.status-filter').removeClass('active');
        $('.status-filter[data-status="' + urlStatus + '"]').addClass('active');
    }

    function updateStatusCounts() {
        $.ajax({
            url: '{{ route("ppic.material-check.history-status-counts") }}',
            data: {
                date_from: filterDateFrom,
                date_to: filterDateTo,
                po_number: filterPoNumber,
                product_name: filterProductName
            },
            success: function(res) {
                $('#count-all').text(res.total);
                $('#count-hanya_cek').text(res.hanya_cek);
                $('#count-ada_booking').text(res.ada_booking);
                $('#count-selesai').text(res.selesai);
            }
        });
    }

    $('.status-filter').on('click', function() {
        var status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        filterStatus = status;
        table.ajax.reload();
    });

    const table = $('#history-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.material-check.history') }}",
            data: function (d) {
                d.date_from = filterDateFrom;
                d.date_to = filterDateTo;
                d.po_number = filterPoNumber;
                d.product_name = filterProductName;
                d.status_filter = filterStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'created_info', name: 'created_at' },
            { data: 'po_produk', name: 'purchaseOrder.po_number' },
            { data: 'qty_produksi', orderable: false, searchable: false, render: function(data) { return data; } },
            { data: 'status_summary', orderable: false, searchable: false },
            { data: 'progress_booking', orderable: false, searchable: false },
            { data: 'status_pengecekan', orderable: false, searchable: false },
            { data: 'revision_info', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']],
        createdRow: function(row, data, index) {
            if (data.status_pengecekan && data.status_pengecekan.indexOf('Booking Aktif') > -1) {
                $(row).addClass('warning');
            }
        },
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada riwayat sesi cek",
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

    // Load counts on page load
    updateStatusCounts();

    $('#btn-filter').on('click', function () {
        filterDateFrom = $('#filter-date-from').val();
        filterDateTo = $('#filter-date-to').val();
        filterPoNumber = $('#filter-po-number').val();
        filterProductName = $('#filter-product-name').val();
        table.ajax.reload();
        updateStatusCounts();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        $('#filter-po-number').val('');
        $('#filter-product-name').val('');
        filterDateFrom = '';
        filterDateTo = '';
        filterPoNumber = '';
        filterProductName = '';
        filterStatus = 'all';
        $('.status-filter').removeClass('active');
        $('.status-filter[data-status="all"]').addClass('active');
        table.ajax.reload();
        updateStatusCounts();
    });

    // Edit button
    $(document).on('click', '.btn-edit-check', function () {
        var checkId = $(this).data('check-id');
        var editUrl = $(this).data('edit-url');
        var hasBooking = $(this).data('has-booking');
        var bookingCount = $(this).data('booking-count');

        if (hasBooking == 1) {
            $('#modal-warning-title').text('Tidak Dapat Mengedit');
            $('#modal-warning-text').text('Untuk dapat mengedit sesi ini, Anda perlu membatalkan booking terlebih dahulu melalui halaman detail.');
            $('#modal-warning-count').text(bookingCount);
            $('#btn-modal-go-detail').attr('href', '{{ route("ppic.material-check.show", ["check" => "__ID__"]) }}'.replace('__ID__', checkId));
            $('#modal-booking-warning').modal('show');
        } else {
            window.location.href = editUrl;
        }
    });

    // Delete button
    var deleteCheckId = null;
    var deleteUrl = null;

    $(document).on('click', '.btn-delete-check', function () {
        var checkId = $(this).data('check-id');
        var delUrl = $(this).data('delete-url');
        var hasBooking = $(this).data('has-booking');
        var bookingCount = $(this).data('booking-count');

        if (hasBooking == 1) {
            $('#modal-warning-title').text('Tidak Dapat Menghapus');
            $('#modal-warning-text').text('Untuk dapat menghapus sesi ini, Anda perlu membatalkan booking terlebih dahulu melalui halaman detail.');
            $('#modal-warning-count').text(bookingCount);
            $('#btn-modal-go-detail').attr('href', '{{ route("ppic.material-check.show", ["check" => "__ID__"]) }}'.replace('__ID__', checkId));
            $('#modal-booking-warning').modal('show');
        } else {
            deleteCheckId = checkId;
            deleteUrl = delUrl;
            $('#delete-error').hide();
            $('#modal-confirm-delete').modal('show');
        }
    });

    $('#btn-confirm-delete').on('click', function () {
        if (!deleteUrl) return;

        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menghapus...');

        $('#form-delete').attr('action', deleteUrl);
        $.ajax({
            url: deleteUrl,
            type: 'POST',
            data: $('#form-delete').serialize(),
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                if (res.success) {
                    $('#modal-confirm-delete').modal('hide');
                    $('#modal-booking-warning').modal('hide');
                    $('.panel-body .alert-success').remove();
                    var alertHtml = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>' + res.message + '</div>';
                    $('.panel-body').prepend(alertHtml);
                    table.ajax.reload(null, false);
                } else {
                    $btn.prop('disabled', false).html('<i class="fa fa-trash"></i> Ya, Hapus');
                    $('#delete-error').text(res.message).show();
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-trash"></i> Ya, Hapus');
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                $('#delete-error').text(msg).show();
            }
        });
    });

    $('#modal-confirm-delete').on('hidden.bs.modal', function () {
        deleteCheckId = null;
        deleteUrl = null;
        $('#delete-error').hide();
        $('#btn-confirm-delete').prop('disabled', false).html('<i class="fa fa-trash"></i> Ya, Hapus');
    });
    // ── Cari Pemakaian Bahan ──
    $('#filter-ingredient').select2({
        ajax: {
            url: '{{ route("ppic.material-check.get-ingredient-masters") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    search: params.term,
                    page: params.page || 1
                };
            },
            processResults: function(data, params) {
                params.page = params.page || 1;
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more }
                };
            },
            cache: true
        },
        minimumInputLength: 1,
        placeholder: '-- Pilih Bahan --',
        allowClear: true,
        width: '100%'
    });

    function loadIngredientUsage() {
        var ingredientId = $('#filter-ingredient').val();
        var statusBooking = $('#filter-booking-status').val();
        var dateFrom = $('#filter-date-from-ingr').val();
        var dateTo = $('#filter-date-to-ingr').val();

        if (!ingredientId) {
            $('#table-cari-bahan-body').html('<tr><td colspan="8" class="text-muted text-center">Pilih bahan baku terlebih dahulu</td></tr>');
            $('#search-info').text('');
            return;
        }

        $('#search-info').text('Mencari...');
        $.ajax({
            url: '{{ route("ppic.material-check.search-ingredient-usage") }}',
            data: {
                ingredient_id: ingredientId,
                status_booking: statusBooking,
                date_from: dateFrom,
                date_to: dateTo
            },
            success: function(res) {
                if (res.success && res.data.length > 0) {
                    var html = '';
                    $.each(res.data, function(i, d) {
                        var statusBadge = '';
                        if (d.status_booking === 'Sudah Dibooking') {
                            statusBadge = '<span class="badge badge-warning">Sudah Dibooking</span>';
                        } else if (d.status_booking === 'Sudah Dialokasikan') {
                            statusBadge = '<span class="badge badge-success">Sudah Dialokasikan</span>';
                        } else if (d.status_booking === 'Dibatalkan') {
                            statusBadge = '<span class="badge badge-secondary" style="background:#6c757d;color:#fff;">Dibatalkan</span>';
                        } else {
                            statusBadge = '<span class="badge badge-secondary" style="background:#6c757d;color:#fff;">Belum Dibooking</span>';
                        }
                        html += '<tr>'
                            + '<td>' + d.tanggal + '</td>'
                            + '<td>' + d.po_produk + '</td>'
                            + '<td><strong>' + d.ingredient + '</strong></td>'
                            + '<td>' + d.qty_kebutuhan.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 3}) + '</td>'
                            + '<td>' + (d.batch_numbers || '-') + '</td>'
                            + '<td>' + statusBadge + '</td>'
                            + '<td>' + d.dibooking_oleh + '</td>'
                            + '<td><a href="' + d.check_url + '" class="btn btn-info btn-xs" target="_blank"><i class="fa fa-eye"></i></a></td>'
                            + '</tr>';
                    });
                    $('#table-cari-bahan-body').html(html);
                    $('#search-info').text(res.total + ' data ditemukan');
                    $('#modal-cari-bahan').modal('show');
                } else {
                    $('#table-cari-bahan-body').html('<tr><td colspan="8" class="text-muted text-center">Tidak ada data</td></tr>');
                    $('#search-info').text('0 data ditemukan');
                    $('#modal-cari-bahan').modal('show');
                }
            },
            error: function() {
                $('#table-cari-bahan-body').html('<tr><td colspan="8" class="text-danger text-center">Terjadi kesalahan</td></tr>');
                $('#search-info').text('Error');
            }
        });
    }

    $('#btn-search-ingredient').on('click', loadIngredientUsage);

    $('#btn-reset-ingredient').on('click', function() {
        $('#filter-ingredient').val(null).trigger('change');
        $('#filter-booking-status').val('');
        $('#filter-date-from-ingr').val('');
        $('#filter-date-to-ingr').val('');
        $('#table-cari-bahan-body').html('<tr><td colspan="8" class="text-muted text-center">Pilih bahan baku dan klik Cari</td></tr>');
        $('#search-info').text('');
    });

    $('#filter-ingredient, #filter-booking-status, #filter-date-from-ingr, #filter-date-to-ingr').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadIngredientUsage();
        }
    });
});
</script>
@endpush
