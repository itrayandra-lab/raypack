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

{{-- Modal Biaya Internal --}}
<div class="modal fade" id="modalBiayaInternal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-calculator text-info"></i> Biaya Internal — <span id="bi_po_number" style="color:#1a73e8"></span></h4>
            </div>
            <div class="modal-body">
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-8">
                        <button type="button" class="btn btn-success btn-sm" onclick="openFormBiayaInternal()">
                            <i class="fa fa-plus"></i> Tambah Biaya
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered" id="tbl-biaya-internal">
                        <thead>
                            <tr class="bg-info text-white">
                                <th width="60%">Keterangan</th>
                                <th width="30%">Total</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="biaya-internal-list">
                            <!-- Akan diisi via JavaScript -->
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

{{-- Modal Form Biaya Internal --}}
<div class="modal fade" id="modalFormBiayaInternal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formBiayaInternal">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-plus text-success"></i> Tambah Biaya Internal</h4>
                </div>
                <div class="modal-body">
                    <div id="biaya-entries">
                        <div class="biaya-entry" style="margin-bottom: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                            <div class="form-group">
                                <label>Keterangan <span class="text-danger">*</span></label>
                                <input type="text" name="items[0][description]" class="form-control" placeholder="Contoh: Biaya Administrasi" required>
                            </div>
                            <div class="form-group">
                                <label>Total <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-addon">Rp</span>
                                    <input type="number" step="0.01" name="items[0][amount]" class="form-control" placeholder="0" required min="0.01">
                                </div>
                            </div>
                            <div class="text-right">
                                <button type="button" class="btn btn-danger btn-sm remove-entry" onclick="removeBiayaEntry(this)" style="display: none;">
                                    <i class="fa fa-trash"></i> Hapus Entry
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center" style="margin-top: 15px;">
                        <button type="button" class="btn btn-info btn-sm" onclick="addBiayaEntry()">
                            <i class="fa fa-plus"></i> Tambah Entry Lain
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnSaveBiayaInternal">
                        <i class="fa fa-save"></i> Simpan Semua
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
                    <div class="col-md-3">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Supplier</label>
                        <select id="filter-supplier" class="form-control select2-supplier">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">No. PO</label>
                        <input type="text" id="filter-po-number" class="form-control" placeholder="Cari No PO...">
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Dari Tanggal</label>
                        <input type="date" id="filter-date-from" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">Sampai Tanggal</label>
                        <input type="date" id="filter-date-to" class="form-control">
                    </div>
                    <div class="col-md-1">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">&nbsp;</label>
                        <button type="button" id="btn-filter" class="btn btn-primary btn-block" style="padding:6px 4px">
                            <i class="fa fa-search"></i>
                        </button>
                    </div>
                    <div class="col-md-2">
                        <label class="control-label" style="font-size:11px;color:#888;margin-bottom:4px">&nbsp;</label>
                        <button type="button" id="btn-export-excel" class="btn btn-success btn-block" disabled>
                            <i class="fa fa-file-excel-o"></i> Export Excel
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
    let currentPoNumber = '';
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
                d.po_number = currentPoNumber;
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
        currentPoNumber = $('#filter-po-number').val();
        currentDateFrom = $('#filter-date-from').val();
        currentDateTo = $('#filter-date-to').val();
        table.ajax.reload();
        $('#btn-export-excel').prop('disabled', false);
    });

    $('#btn-export-excel').on('click', function () {
        const params = new URLSearchParams();
        if (currentStatus !== 'all') params.set('status_filter', currentStatus);
        if (currentSupplier) params.set('supplier_id', currentSupplier);
        if (currentPoNumber) params.set('po_number', currentPoNumber);
        if (currentDateFrom) params.set('date_from', currentDateFrom);
        if (currentDateTo) params.set('date_to', currentDateTo);
        window.open("{{ route('procurement-orders.export-excel') }}?" + params.toString(), '_blank');
    });

    window.deletePO = function (id) {
        Swal.fire({ title: 'Hapus Pesanan Pembelian?', text: 'Data tidak dapat dikembalikan.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal' })
        .then(r => {
            if (r.isConfirmed) {
                $.ajax({ url: "{{ url('portal/procurement-orders') }}/" + id, type: 'DELETE', data: { _token: "{{ csrf_token() }}" } })
                    .done(res => { table.ajax.reload(); Swal.fire('Dihapus', res.message, 'success'); })
                    .fail(xhr => {
                        const res = xhr.responseJSON;
                        if (res?.blockers?.length) {
                            showBlockerAlert(id, res);
                        } else {
                            Swal.fire('Error', res?.message || 'Terjadi kesalahan', 'error');
                        }
                    });
            }
        });
    };

    function showBlockerAlert(id, res) {
        const canForce = res.can_force_delete === true;
        const c = res.force_delete_scope?.counts || {};

        let html = '<div style="text-align:left;max-height:55vh;overflow-y:auto;">';
        html += '<div class="alert alert-warning" style="margin-bottom:12px;padding:9px 12px;font-size:13px;">';
        html += '<i class="fa fa-exclamation-triangle"></i> ';
        html += 'Stok dari PO ini <b>sudah masuk ke gudang</b>, jadi datanya tidak bisa langsung dihapus.';
        html += canForce
            ? ' Stok tidak dipakai untuk produksi/manufacture, jadi bisa dihapus paksa berikut.'
            : ' Hapus dulu data penerimaan di bawah ini.';
        html += '</div>';

        res.blockers.forEach(b => {
            html += '<div style="border-left:3px solid #d9534f;padding:0 0 0 10px;margin-bottom:14px;">';
            html += '<div style="font-weight:600;font-size:13px;color:#a94442;">';
            html += (b.count > 1 ? '(' + b.count + ') ' : '') + escapeHtml(b.label);
            html += '</div>';

            if (b.rows?.length) {
                html += '<table style="width:100%;font-size:12px;border-collapse:collapse;margin-top:5px;">';
                html += '<thead><tr style="background:#f5f5f5;color:#555;">';
                html += '<th style="text-align:left;padding:3px 5px;">Batch</th>';
                html += '<th style="text-align:left;padding:3px 5px;">Status</th>';
                html += '<th style="text-align:right;padding:3px 5px;">Total</th>';
                html += '<th style="text-align:right;padding:3px 5px;">Tersedia</th>';
                html += '<th style="text-align:right;padding:3px 5px;">Booking</th>';
                html += '<th style="text-align:left;padding:3px 5px;">Keterangan</th>';
                html += '</tr></thead><tbody>';
                b.rows.forEach(r => {
                    html += '<tr style="border-top:1px solid #eee;">';
                    html += '<td style="padding:3px 5px;">' + escapeHtml(r.batch) + '</td>';
                    html += '<td style="padding:3px 5px;">' + stockBadge(r) + '</td>';
                    html += '<td style="padding:3px 5px;text-align:right;">' + escapeHtml(r.total) + '</td>';
                    html += '<td style="padding:3px 5px;text-align:right;">' + escapeHtml(r.available) + '</td>';
                    html += '<td style="padding:3px 5px;text-align:right;">' + escapeHtml(r.reserved) + '</td>';
                    html += '<td style="padding:3px 5px;">' + escapeHtml(r.flags.length ? r.flags.join(' + ') : (r.trashed ? 'Sudah dihapus dari gudang' : 'Aman dikembalikan')) + '</td>';
                    html += '</tr>';
                });
                html += '</tbody></table>';
            } else {
                html += '<ul style="margin:4px 0 0;padding-left:18px;font-size:12.5px;color:#555;">';
                (b.lines || []).forEach(l => { html += '<li>' + escapeHtml(l) + '</li>'; });
                html += '</ul>';
            }

            if (b.total) {
                html += '<div style="font-size:12.5px;color:#555;margin-top:3px;"><b>' + escapeHtml(b.total) + '</b></div>';
            }
            html += '</div>';
        });

        html += '</div>';

        if (canForce) {
            html += '<div class="alert alert-danger" style="margin:0 0 4px;padding:9px 12px;font-size:12.5px;text-align:left;">';
            html += '<b>Hapus Saja</b> akan menghapus permanen:';
            html += '<ul style="margin:4px 0 0;padding-left:18px;">';
            html += '<li>' + (c.penerimaan || 0) + ' data Penerimaan Barang (GRN) + file COA</li>';
            html += '<li>' + (c.stok || 0) + ' batch stok (beserta riwayat movement &amp; COA)</li>';
            html += '<li>' + (c.item_po || 0) + ' item PO dan biaya internalnya</li>';
            html += '</ul></div>';
        }

        Swal.fire({
            title: 'PO Tidak Dapat Dihapus',
            html: html,
            icon: 'warning',
            showConfirmButton: canForce,
            showCancelButton: canForce,
            showCloseButton: !canForce,
            confirmButtonText: '<i class="fa fa-trash"></i> Hapus Saja',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal',
            width: 720,
            customClass: { htmlContainer: 'text-left' }
        }).then(r => {
            if (r.isConfirmed) {
                forceDeletePO(id);
            }
        });
    }

    function forceDeletePO(id) {
        Swal.fire({
            title: 'Yakin Hapus Paksa?',
            html: 'PO, penerimaan, dan stok terkait akan <b>dihapus permanen</b> dan tidak dapat dikembalikan.<br><br>Lanjutkan?',
            icon: 'error',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus Paksa',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (!r.isConfirmed) return;

            Swal.fire({ title: 'Menghapus...', allowOutsideClick: false, didOpen: () => Swal.showLoading(), showConfirmButton: false });

            $.ajax({
                url: "{{ url('portal/procurement-orders') }}/" + id + "/force-destroy",
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" }
            })
            .done(res => {
                table.ajax.reload();
                Swal.fire('Dihapus', res.message, 'success');
            })
            .fail(xhr => {
                const res = xhr.responseJSON;
                if (res?.blockers?.length) {
                    showBlockerAlert(id, { ...res, can_force_delete: false });
                } else {
                    Swal.fire('Error', res?.message || 'Gagal menghapus paksa', 'error');
                }
            });
        });
    }

    function stockBadge(r) {
        const base = 'display:inline-block;border-radius:3px;padding:1px 5px;font-size:10px;font-weight:bold;margin-right:3px;';
        let s = '';
        if (r.trashed) {
            s += '<span style="' + base + 'background:#eee;color:#777;border:1px solid #ccc;">DIHAPUS</span>';
        }
        s += r.qc === 'Release'
            ? '<span style="' + base + 'background:#dff0d8;color:#3c763d;border:1px solid #d6e9c6;">RELEASE</span>'
            : '<span style="' + base + 'background:#fcf8e3;color:#8a6d3b;border:1px solid #faebcc;">CHECK QC</span>';
        return s;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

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

    // Global variables untuk Biaya Internal
    let currentPoId = null;
    let biayaInternalCounter = 0;

    // Function untuk membuka modal Biaya Internal
    window.openBiayaInternalModal = function(poId, poNumber) {
        currentPoId = poId;
        $('#bi_po_number').text(poNumber);
        $('#biaya-internal-list').empty();
        biayaInternalCounter = 0;
        
        // Load existing biaya internal
        loadBiayaInternal(poId);
        
        $('#modalBiayaInternal').modal('show');
    };

    // Function untuk load data biaya internal
    function loadBiayaInternal(poId) {
        $.ajax({
            url: "{{ url('portal/procurement-orders') }}/" + poId + "/charge-in",
            type: 'GET',
            success: function(response) {
                if (response.data && response.data.length > 0) {
                    response.data.forEach(function(item) {
                        addBiayaInternalRow(item);
                    });
                } else {
                    // Jika belum ada data, tambahkan 1 row kosong
                    addBiayaInternalRow();
                }
            },
            error: function() {
                // Jika error, tambahkan 1 row kosong
                addBiayaInternalRow();
            }
        });
    }

    // Function untuk menambah entry biaya internal
    window.addBiayaInternalEntry = function() {
        addBiayaInternalRow();
    };

    // Function untuk membuka form biaya internal
    window.openFormBiayaInternal = function() {
        $('#formBiayaInternal')[0].reset();
        // Reset form ke 1 entry
        $('#biaya-entries').html(`
            <div class="biaya-entry" style="margin-bottom: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                <div class="form-group">
                    <label>Keterangan <span class="text-danger">*</span></label>
                    <input type="text" name="items[0][description]" class="form-control" placeholder="Contoh: Biaya Administrasi" required>
                </div>
                <div class="form-group">
                    <label>Total <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-addon">Rp</span>
                        <input type="number" step="0.01" name="items[0][amount]" class="form-control" placeholder="0" required min="0.01">
                    </div>
                </div>
                <div class="text-right">
                    <button type="button" class="btn btn-danger btn-sm remove-entry" onclick="removeBiayaEntry(this)" style="display: none;">
                        <i class="fa fa-trash"></i> Hapus Entry
                    </button>
                </div>
            </div>
        `);
        biayaEntryCounter = 1;
        updateRemoveButtons();
        $('#modalFormBiayaInternal').modal('show');
    };

    // Counter for biaya entries
    let biayaEntryCounter = 1;

    // Function untuk menambah entry baru dalam form
    window.addBiayaEntry = function() {
        const entryHtml = `
            <div class="biaya-entry" style="margin-bottom: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                <div class="form-group">
                    <label>Keterangan <span class="text-danger">*</span></label>
                    <input type="text" name="items[${biayaEntryCounter}][description]" class="form-control" placeholder="Contoh: Biaya Administrasi" required>
                </div>
                <div class="form-group">
                    <label>Total <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-addon">Rp</span>
                        <input type="number" step="0.01" name="items[${biayaEntryCounter}][amount]" class="form-control" placeholder="0" required min="0.01">
                    </div>
                </div>
                <div class="text-right">
                    <button type="button" class="btn btn-danger btn-sm remove-entry" onclick="removeBiayaEntry(this)">
                        <i class="fa fa-trash"></i> Hapus Entry
                    </button>
                </div>
            </div>
        `;
        $('#biaya-entries').append(entryHtml);
        biayaEntryCounter++;
        updateRemoveButtons();
    };

    // Function untuk remove entry
    window.removeBiayaEntry = function(button) {
        $(button).closest('.biaya-entry').remove();
        updateRemoveButtons();
    };

    // Function untuk update visibility tombol remove
    function updateRemoveButtons() {
        const entries = $('.biaya-entry');
        entries.find('.remove-entry').toggle(entries.length > 1);
    }

    // Handle form submit biaya internal
    $('#formBiayaInternal').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const $btn = $('#btnSaveBiayaInternal');
        
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "{{ url('portal/procurement-orders') }}/" + currentPoId + "/charge-in",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modalFormBiayaInternal').modal('hide');
                
                // Reload data biaya internal
                $('#biaya-internal-list').empty();
                biayaInternalCounter = 0;
                loadBiayaInternal(currentPoId);
                
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message || 'Biaya internal berhasil disimpan',
                    timer: 1500,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan biaya internal', 'error');
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Semua');
            }
        });
    });

    // Function untuk menambah row biaya internal
    function addBiayaInternalRow(data = null) {
        biayaInternalCounter++;
        const rowId = 'bi-row-' + biayaInternalCounter;
        const isExisting = data && data.id;
        
        let html = '<tr id="' + rowId + '">';
        html += '<td>' + (data?.description || '') + '</td>';
        html += '<td class="text-right">Rp ' + formatRupiah(data?.amount || 0) + '</td>';
        html += '<td>';
        if (isExisting) {
            html += '<button type="button" class="btn btn-danger btn-xs" onclick="deleteBiayaInternal(' + data.id + ', \'' + rowId + '\')">';
            html += '<i class="fa fa-trash"></i>';
            html += '</button>';
        } else {
            html += '-';
        }
        html += '</td>';
        html += '</tr>';

        $('#biaya-internal-list').append(html);
    }


    // Function untuk delete biaya internal yang sudah tersimpan
    window.deleteBiayaInternal = function(costId, rowId) {
        Swal.fire({
            title: 'Hapus Biaya Internal?',
            text: 'Data tidak dapat dikembalikan',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/procurement-orders') }}/" + currentPoId + "/charge-in/" + costId,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        $('#' + rowId).remove();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Biaya internal berhasil dihapus',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus biaya internal', 'error');
                    }
                });
            }
        });
    };

    // Function untuk format rupiah
    function formatRupiah(amount) {
        return new Intl.NumberFormat('id-ID').format(amount);
    }
});
</script>
@endpush
