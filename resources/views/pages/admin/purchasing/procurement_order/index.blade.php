@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.bg-gray { background-color: #808b96; }
.bg-gray-dark { background-color: #aaa; }
.bg-info { background-color: #3498db; }
.bg-primary { background-color: #337ab7; }
.bg-success { background-color: #27ae60; }
.bg-warning { background-color: #f39c12; }
.bg-danger { background-color: #e74c3c; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
.select2-container { width: 100% !important; }
</style>
@endpush

@section('content')

{{-- Modal Quick Update Pengiriman --}}
<div class="modal fade" id="modalDeliveryQuick" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formDeliveryQuick" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="po_id" id="dq_po_id">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-truck text-warning"></i> Update Pengiriman — <span id="dq_po_number" style="color:#1a73e8"></span></h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tanggal Kirim <span class="text-danger">*</span></label>
                        <input type="date" name="sent_date" id="dq_sent_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Estimasi Sampai</label>
                        <input type="date" name="received_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>No. Surat Jalan</label>
                        <input type="text" name="delivery_note" class="form-control" placeholder="SJ/001/2026">
                    </div>
                    <div class="form-group">
                        <label>Nama Pengirim</label>
                        <input type="text" name="sender_name" class="form-control" placeholder="Nama kurir/pengirim">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning" id="btnDeliveryQuickSubmit">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="row">
    <div class="col-md-12">
        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-body" style="padding:12px 15px">
                <div class="row">
                    <div class="col-md-4">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Supplier</label>
                        <select id="filter-supplier" class="form-control select2-supplier">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Dari Tanggal</label>
                        <input type="date" id="filter-date-from" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Sampai Tanggal</label>
                        <input type="date" id="filter-date-to" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">&nbsp;</label>
                        <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                            <i class="fa fa-search"></i> Cari
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Panel --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                {{-- Tombol Buat PO --}}
                @can('create procurement orders')
                <div style="margin-bottom: 15px;">
                    <a href="{{ route('procurement-orders.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Pesanan Pembelian
                    </a>
                </div>
                @endcan

                {{-- Status Filter --}}
                <div class="status-nav-wrapper" style="margin-bottom:16px">
                    <ul class="status-nav">
                        @php
                            $navItems = [
                                ['status' => 'all',       'label' => 'Semua',              'icon' => 'fa-list',         'bg' => 'bg-gray'],
                                ['status' => 'Draft',     'label' => 'Draft',              'icon' => 'fa-file-o',       'bg' => 'bg-gray-dark'],
                                ['status' => 'Sent',      'label' => 'Dikirim ke Supplier', 'icon' => 'fa-paper-plane',  'bg' => 'bg-info'],
                                ['status' => 'InDelivery','label' => 'Sedang Dikirim',      'icon' => 'fa-truck',        'bg' => 'bg-warning'],
                                ['status' => 'Partial',   'label' => 'Diterima Sebagian',  'icon' => 'fa-hourglass-half','bg' => 'bg-primary'],
                                ['status' => 'Received',  'label' => 'Diterima',           'icon' => 'fa-check-circle', 'bg' => 'bg-success'],
                                ['status' => 'Return',    'label' => 'Retur',              'icon' => 'fa-undo',         'bg' => 'bg-warning'],
                                ['status' => 'Cancelled', 'label' => 'Dibatalkan',         'icon' => 'fa-ban',          'bg' => 'bg-danger'],
                            ];
                        @endphp
                        @foreach($navItems as $nav)
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter {{ $nav['status'] === 'all' ? 'active' : '' }}" data-status="{{ $nav['status'] }}">
                                <span class="status-icon {{ $nav['bg'] }}"><i class="fa {{ $nav['icon'] }}"></i></span>
                                <div class="status-info">
                                    <span class="status-label">{{ $nav['label'] }}</span>
                                    <span class="status-count" id="count-{{ $nav['status'] }}">{{ $counts[$nav['status']] ?? 0 }}</span>
                                </div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <table id="po-table" class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No PO</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Grand Total</th>
                            <th>Status</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    let currentStatus = 'all';
    let currentSupplier = '';
    let currentDateFrom = '';
    let currentDateTo = '';

    $('.select2-supplier').select2({
        placeholder: 'Semua Supplier',
        allowClear: true
    });

    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('procurement-orders.index') }}",
            data: function (d) {
                d.status_filter = currentStatus;
                d.supplier_id = currentSupplier;
                d.date_from = currentDateFrom;
                d.date_to = currentDateTo;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number_link', name: 'po_number' },
            { data: 'po_date_fmt', name: 'po_date' },
            { data: 'supplier_name', name: 'supplier.supplier_name' },
            { data: 'grand_total_fmt', orderable: false, searchable: false, className: 'text-right' },
            { data: 'status_badge', orderable: false, searchable: false },
            { data: 'created_by_name', name: 'createdBy.name' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    $('#btn-filter').on('click', function () {
        currentSupplier = $('#filter-supplier').val();
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        table.ajax.reload();
    });

    window.deletePO = function (id) {
        Swal.fire({ title: 'Hapus Pesanan Pembelian?', text: 'Data tidak dapat dikembalikan.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal' })
        .then(r => {
            if (r.isConfirmed) {
                $.ajax({ url: "{{ url('portal/procurement-orders') }}/" + id, type: 'DELETE', data: { _token: "{{ csrf_token() }}" } })
                    .done(res => { table.ajax.reload(); Swal.fire('Dihapus', res.message, 'success'); })
                    .fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'));
            }
        });
    };

    // Handle tombol "Sedang di Antar" — buka modal quick delivery
    $(document).on('click', '.btn-delivery-quick', function() {
        const id = $(this).data('id');
        const po = $(this).data('po');
        $('#dq_po_id').val(id);
        $('#dq_po_number').text(po);
        $('#dq_sent_date').val(new Date().toISOString().split('T')[0]);
        $('#modalDeliveryQuick').modal('show');
    });

    // Submit quick delivery form — update status ke InDelivery + simpan info pengiriman
    $('#formDeliveryQuick').on('submit', function(e) {
        e.preventDefault();
        const id = $('#dq_po_id').val();
        const formData = new FormData(this);
        const $btn = $('#btnDeliveryQuickSubmit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        // Step 1: update status ke InDelivery
        $.ajax({
            url: "{{ url('portal/procurement-orders') }}/" + id + "/status",
            type: 'PATCH',
            data: { _token: "{{ csrf_token() }}", status: 'InDelivery' }
        })
        .done(function() {
            // Step 2: simpan info pengiriman
            $.ajax({
                url: "{{ url('portal/procurement-orders') }}/" + id + "/delivery",
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    $('#modalDeliveryQuick').modal('hide');
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Status: Sedang Dikirim', timer: 1500, showConfirmButton: false });
                    table.ajax.reload();
                },
                error: function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal simpan info pengiriman', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                }
            });
        })
        .fail(function(xhr) {
            Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal ubah status', 'error');
            $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
        });
    });

    // Handle tombol "Kirim ke Supplier"
    $(document).on('click', '.btn-send-po', function() {
        const id = $(this).data('id');
        const poNumber = $(this).data('po');
        
        Swal.fire({
            title: 'Kirim PO ke Supplier?',
            html: '<strong>' + poNumber + '</strong><br><small class="text-muted">Status akan berubah menjadi "Dikirim ke Supplier"</small>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#27ae60',
            confirmButtonText: '<i class="fa fa-paper-plane"></i> Ya, Kirim',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/procurement-orders') }}/" + id + "/status",
                    type: 'PATCH',
                    data: { 
                        _token: "{{ csrf_token() }}",
                        status: 'Sent'
                    }
                })
                .done(res => {
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Dikirim',
                        text: 'PO telah dikirim ke supplier',
                        timer: 2000,
                        showConfirmButton: false
                    });
                })
                .fail(xhr => {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
                });
            }
        });
    });
});
</script>
@endpush
