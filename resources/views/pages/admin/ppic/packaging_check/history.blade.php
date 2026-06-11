@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Pencarian</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal Dari</label>
                            <input type="date" id="filter-date-from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal Sampai</label>
                            <input type="date" id="filter-date-to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Nomor PO</label>
                            <input type="text" id="filter-po-number" class="form-control" placeholder="Nomor PO">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Nama Produk</label>
                            <input type="text" id="filter-product-name" class="form-control" placeholder="Nama Produk">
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
                <div class="table-responsive">
                    <table id="check-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Tanggal Cek</th>
                                <th>Nomor PO</th>
                                <th>Produk</th>
                                <th>Qty Produksi</th>
                                <th>Overhead</th>
                                <th>Status Bahan</th>
                                <th>Booking</th>
                                <th>Revisi</th>
                                <th style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Booking Warning --}}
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
                    Sesi pengecekan ini sudah memiliki <strong id="modal-warning-count">0</strong> kemasan yang sudah dibooking.
                </div>
                <p id="modal-warning-text">Untuk dapat mengedit sesi ini, Anda perlu membatalkan booking terlebih dahulu melalui halaman detail.</p>
                <p class="text-muted" style="font-size:13px;">
                    <i class="fa fa-arrow-right"></i> Buka halaman detail, kemudian klik tombol <strong>Cancel Booking</strong> pada masing-masing kemasan yang sudah dibooking.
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var table = $('#check-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.packaging-check.history') }}",
            type: 'GET',
            data: function(d) {
                d.date_from = $('#filter-date-from').val();
                d.date_to = $('#filter-date-to').val();
                d.po_number = $('#filter-po-number').val();
                d.product_name = $('#filter-product-name').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'created_info', name: 'created_at' },
            { data: 'po_number', name: 'purchaseOrder.po_number', orderable: false },
            { data: 'product_name', name: 'poItem.product.name', orderable: false },
            { data: 'qty_produksi', orderable: false, searchable: false },
            { data: 'overhead_display', orderable: false, searchable: false },
            { data: 'status_summary', orderable: false, searchable: false },
            { data: 'booking_status', orderable: false, searchable: false },
            { data: 'revision_info', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada riwayat sesi cek",
            info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Awal",
                previous: "&laquo;",
                next: "&raquo;",
                last: "Akhir"
            },
        },
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
    });

    $('#btn-filter').on('click', function() { table.draw(); });
    $('#btn-reset').on('click', function() {
        $('#filter-date-from, #filter-date-to, #filter-po-number, #filter-product-name').val('');
        table.draw();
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
            $('#btn-modal-go-detail').attr('href', '{{ route("ppic.packaging-check.show", ["check" => "__ID__"]) }}'.replace('__ID__', checkId));
            $('#modal-booking-warning').modal('show');
        } else {
            window.location.href = editUrl;
        }
    });

    // Delete button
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
            $('#btn-modal-go-detail').attr('href', '{{ route("ppic.packaging-check.show", ["check" => "__ID__"]) }}'.replace('__ID__', checkId));
            $('#modal-booking-warning').modal('show');
        } else {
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
                    $('.panel-body .alert-success').remove();
                    var alertHtml = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>' + res.message + '</div>';
                    $('.panel-body').prepend(alertHtml);
                    table.draw();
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
        deleteUrl = null;
        $('#delete-error').hide();
        $('#btn-confirm-delete').prop('disabled', false).html('<i class="fa fa-trash"></i> Ya, Hapus');
    });
});
</script>
@endpush