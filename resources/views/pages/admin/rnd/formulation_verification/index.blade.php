@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-bell"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Halaman ini menampilkan Purchase Order kategori Finish Good yang sedang dalam proses. Klik tombol Detail untuk melihat dan mengubah status verifikasi.
                </div>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-nav-wrapper">
                            <ul class="status-nav">
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                        <span class="status-icon bg-gray">
                                            <i class="fa fa-list"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Semua</span>
                                            <span class="status-count">{{ $totalCount }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                        <span class="status-icon bg-warning">
                                            <i class="fa fa-clock-o"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Tertunda</span>
                                            <span class="status-count">{{ $statusCounts['pending'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="VERIFIED_FORM">
                                        <span class="status-icon bg-success">
                                            <i class="fa fa-check-circle"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Terverifikasi</span>
                                            <span class="status-count">{{ $statusCounts['verified'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="CANCELED_FORM">
                                        <span class="status-icon bg-danger">
                                            <i class="fa fa-times-circle"></i>
                                        </span>
                                        <div class="status-info">
                                            <span class="status-label">Dibatalkan</span>
                                            <span class="status-count">{{ $statusCounts['canceled'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="panel panel-default" style="padding:15px; background:#f9f9f9; border:1px solid #ddd;">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>No Formulasi</label>
                                        <input type="text" id="filter-formula-no" class="form-control" placeholder="No. Formulasi">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Nama Produk</label>
                                        <input type="text" id="filter-product-name" class="form-control" placeholder="Nama Produk">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Customer</label>
                                        <select id="filter-customer" class="form-control select2">
                                            <option value="">-- Semua Customer --</option>
                                            @foreach($customers as $c)
                                                <option value="{{ $c->id }}">{{ $c->nama_customer }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Brand</label>
                                        <select id="filter-brand" class="form-control select2">
                                            <option value="">-- Semua Brand --</option>
                                            @foreach($brands as $b)
                                                <option value="{{ $b->id }}">{{ $b->brand_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 100px;">
                    <table id="tracking-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th width="3%">No</th>
                                <th width="14%">No PO</th>
                                <th width="28%">Formula & Produk</th>
                                <th width="12%">Status</th>
                                <th width="23%">Keterangan</th>
                                <th width="20%">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Kirim Pesan --}}
<div class="modal fade" id="modal-kirim-pesan" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments text-info"></i> Kirim Pesan</h4>
            </div>
            <form id="form-kirim-pesan" method="POST">
                @csrf
                <input type="hidden" name="item_id" id="kp-item-id">
                <input type="hidden" name="prod_display" id="kp-prod">
                <input type="hidden" name="po_number" id="kp-po">
                <div class="modal-body">
                    <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                        <tr><th style="width:30%;">Produk</th><td id="kp-produk"></td></tr>
                        <tr><th>Brand</th><td id="kp-brand"></td></tr>
                        <tr><th>No. PO</th><td id="kp-po-td"></td></tr>
                        <tr><th>No. Formula</th><td id="kp-formula"></td></tr>
                        <tr><th>Qty / Netto</th><td id="kp-qty"></td></tr>
                        <tr><th>Status</th><td id="kp-status"></td></tr>
                    </table>
                    <div id="kp-history" style="max-height:180px;overflow-y:auto;border:1px solid #e0e0e0;border-radius:4px;padding:8px;margin-bottom:12px;background:#fafafa;">
                        <div style="font-weight:700;font-size:12px;margin-bottom:6px;"><i class="fa fa-history"></i> Status Konfirmasi Pesan</div>
                        <div id="kp-history-list"><div class="text-muted" style="font-size:12px;">Memuat...</div></div>
                    </div>
                    <div class="form-group">
                        <label>Kirim ke <span class="text-danger">*</span></label>
                        <select name="receiver_id" id="kp-receiver" class="form-control" required>
                            <option value="">-- Pilih Penerima --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pesan</label>
                        <textarea name="notes" id="kp-notes" class="form-control" rows="8" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info"><i class="fa fa-paper-plane"></i> Kirim</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 15px;
}
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 10px;
    min-width: max-content;
}
.status-item {
    flex: 1;
}
.status-link {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    text-decoration: none !important;
    transition: all 0.2s;
}
.status-link:hover {
    background: #f9f9f9;
    border-color: #ccc;
}
.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}
.status-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 10px;
    color: #fff;
}
.bg-gray { background-color: #808b96; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-info { background-color: #3498db; }
.bg-danger { background-color: #e74c3c; }
.bg-primary { background-color: #337ab7; }
.bg-default { background-color: #95a5a6; }
.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 10px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}
.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.panel-body {
    padding-bottom: 120px !important;
}
.dataTables_wrapper {
    padding-bottom: 80px;
}
.notes-container {
    max-width: 250px;
    word-wrap: break-word;
    word-break: break-word;
    white-space: normal !important;
}
.notes-short, .notes-full {
    display: inline-block;
    width: 100%;
    white-space: normal !important;
    word-wrap: break-word;
    word-break: break-word;
}
.read-more-link {
    cursor: pointer;
    font-weight: 600;
    display: inline-block;
    margin-top: 3px;
}
.read-more-link:hover {
    text-decoration: underline;
}
/* Force table cells to wrap text */
#tracking-table td {
    white-space: normal !important;
    word-wrap: break-word;
    word-break: break-word;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let currentStatus = 'all';
    let currentFormulaNo = '';
    let currentProductName = '';
    let currentCustomerId = '';
    let currentBrandId = '';

    $('#filter-customer, #filter-brand').select2({
        width: '100%',
        placeholder: '-- Pilih --',
        allowClear: true
    });

    const table = $('#tracking-table').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: "{{ route('formulation-verification.index') }}",
            data: function(d) {
                d.status = currentStatus;
                d.formula_no = currentFormulaNo;
                d.product_name = currentProductName;
                d.customer_id = currentCustomerId;
                d.brand_id = currentBrandId;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number',   name: 'purchaseOrder.po_number', searchable: true },
            { data: 'item_info',   name: 'item_info', searchable: true },
            { data: 'status_info', name: 'status_verif', searchable: false },
            { data: 'notes_info',  name: 'notes', searchable: true },
            { data: 'action',      name: 'action', orderable: false, searchable: false }
        ],
        columnDefs: [
            { targets: [2, 4], className: 'text-wrap' }
        ],
        order: [[1, 'desc']],
        pageLength: 5,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
    });

    $('.status-filter').on('click', function(e) {
        e.preventDefault();
        currentStatus = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        table.ajax.reload();
    });

    $('#filter-formula-no, #filter-product-name').on('keyup', function() {
        currentFormulaNo = $('#filter-formula-no').val();
        currentProductName = $('#filter-product-name').val();
        table.ajax.reload();
    });

    $('#filter-customer, #filter-brand').on('change', function() {
        currentCustomerId = $('#filter-customer').val();
        currentBrandId = $('#filter-brand').val();
        table.ajax.reload();
    });

    function updateStatusCounts() {
        $.get("{{ route('formulation-verification.index') }}", { get_counts: true })
            .done(function(data) {
                $('.status-filter[data-status="pending"]').find('.status-count').text(data.pending || 0);
                $('.status-filter[data-status="VERIFIED_FORM"]').find('.status-count').text(data.verified || 0);
                $('.status-filter[data-status="CANCELED_FORM"]').find('.status-count').text(data.canceled || 0);
                const total = (data.pending || 0) + (data.verified || 0) + (data.canceled || 0);
                $('.status-filter[data-status="all"]').find('.status-count').text(total);
            });
    }
    
    // Handle read more/less for notes
    $(document).on('click', '.read-more-link', function(e) {
        e.preventDefault();
        var container = $(this).closest('.notes-container');
        var shortText = container.find('.notes-short');
        var fullText = container.find('.notes-full');
        var link = $(this);
        
        if (fullText.is(':visible')) {
            fullText.hide();
            shortText.show();
            link.html('<i class="fa fa-angle-down"></i> Selengkapnya');
        } else {
            shortText.hide();
            fullText.show();
            link.html('<i class="fa fa-angle-up"></i> Sembunyikan');
        }
    });
});
</script>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    function kpFmt(n) {
        if (n === null || n === '' || isNaN(n)) return '';
        return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 3 });
    }

    function composeDraft() {
        var p = {
            produk: $('#kp-produk').text(),
            brand: $('#kp-brand').text(),
            po: $('#kp-po-td').text(),
            formula: $('#kp-formula').text(),
            qty: $('#kp-qty').text(),
            status: $('#kp-status').text(),
            notes: $('#kp-notes').data('raw-notes') || '-'
        };
        var text = '📋 *Konfirmasi Verifikasi Formulasi*\n\n'
            + '*Produk*       : ' + (p.produk || '-') + '\n'
            + (p.brand ? '*Brand*        : ' + p.brand + '\n' : '')
            + '*No. PO*       : ' + (p.po || '-') + '\n'
            + '*No. Formula*  : ' + (p.formula || '-') + '\n'
            + '*Qty / Netto*  : ' + (p.qty || '-') + '\n'
            + '*Status*       : ' + (p.status || 'Tertunda') + '\n'
            + '*Keterangan*   : ' + (p.notes || '-');
        $('#kp-notes').val(text);
    }

    $(document).on('click', '.btn-kirim-pesan', function() {
        var $btn = $(this);
        $('#kp-item-id').val($btn.data('item-id'));
        $('#kp-prod').val($btn.data('produk'));
        $('#kp-po').val($btn.data('po'));
        $('#kp-produk').text($btn.data('produk'));
        $('#kp-brand').text($btn.data('brand') || '-');
        $('#kp-po-td').text($btn.data('po'));
        $('#kp-formula').text($btn.data('formula') || '-');
        $('#kp-qty').text((kpFmt($btn.data('qty')) ? kpFmt($btn.data('qty')) + ' pcs' : '') + (($btn.data('netto')) ? ' / ' + $btn.data('netto') + ' ' + ($btn.data('uom') || '') : ''));
        $('#kp-status').text($btn.data('status') || 'Tertunda');
        $('#kp-notes').data('raw-notes', $btn.data('notes'));

        var $sel = $('#kp-receiver');
        $sel.empty().append('<option value="">-- Pilih Penerima --</option>');
        if ($sel.hasClass('select2-hidden-accessible')) { $sel.select2('destroy'); }
        $sel.select2({
            width: '100%',
            dropdownParent: $('#modal-kirim-pesan'),
            placeholder: '-- Pilih Penerima --',
            minimumInputLength: 0,
            ajax: {
                url: '{{ route("discussion.contacts") }}',
                dataType: 'json',
                delay: 300,
                data: function(params) { return { search: params.term, page: params.page || 1 }; },
                processResults: function(res) {
                    var data = (res && res.data) ? res.data : (res && res.results ? res.results : []);
                    var more = res && (res.has_more_pages !== undefined ? res.has_more_pages
                        : (res.current_page < res.last_page));
                    var results = data.map(function(u) {
                        return {
                            id: u.id,
                            text: u.name + (u.division && u.division !== '-' ? ' (' + u.division + ')' : '')
                        };
                    });
                    return { results: results, pagination: { more: !!more } };
                },
                cache: true
            },
            templateResult: function(r) { return r.text; },
            templateSelection: function(r) { return r.text; }
        });

        composeDraft();

        loadKonfirmasiHistory($btn.data('item-id'));

        $('#modal-kirim-pesan').modal('show');
    });

    function escHtmlH(str) { return $('<span>').text(str || '').html(); }
    function stripMd(s) { return (s || '').replace(/\*/g, '').trim(); }
    function formatNotes(notes) {
        if (!notes) return '';
        var lines = String(notes).split(/\r?\n/).map(function(l) { return l.trim(); }).filter(function(l) { return l; });
        if (!lines.length) return '';
        var plain = lines.map(function(l) { return stripMd(l); }).join('\n');
        return '<pre style="background:#f5f5f5;border:1px solid #e8e8e8;border-radius:4px;padding:8px;margin:6px 0 0;font-family:inherit;font-size:11px;line-height:1.6;color:#444;white-space:pre-wrap;">' + escHtmlH(plain) + '</pre>';
    }

    function statusBadge(s, a) {
        if (s === 'pending') {
            return '<span class="label label-warning" style="font-size:11px;">⏳ Menunggu Konfirmasi</span>';
        } else if (s === 'approved') {
            return '<span class="label label-success" style="font-size:11px;">✅ Sudah Dikonfirmasi</span>';
        } else if (s === 'rejected') {
            return '<span class="label label-danger" style="font-size:11px;">❌ Tidak Dikonfirmasi</span>';
        } else if (s === 'cancelled') {
            return '<span class="label label-default" style="font-size:11px;">🚫 Dibatalkan</span>';
        }
        return '<span class="label label-default" style="font-size:11px;">' + (s || '-') + '</span>';
    }

    function loadKonfirmasiHistory(itemId) {
        var $list = $('#kp-history-list');
        $list.html('<div class="text-muted" style="font-size:12px;">Memuat...</div>');
        $.get('{{ route("discussion.action-request.status") }}', {
            context_type: 'App\\Models\\PurchaseOrderItem',
            context_id: itemId
        }).done(function(res) {
            var actions = (res && res.actions) ? res.actions : [];
            if (!actions.length) {
                $list.html('<div class="text-muted" style="font-size:12px;">Belum ada pesan konfirmasi.</div>');
                return;
            }
            var html = '';
            actions.forEach(function(a) {
                var from = a.requester_name || '-';
                var at = a.created_at || '';
                var resolved = '';
                if (a.resolved_by_name) {
                    resolved = '<div style="font-size:11px;color:#555;">Direspon oleh ' + a.resolved_by_name + (a.resolved_at ? ' • ' + a.resolved_at : '') + '</div>';
                }
                var note = a.notes ? formatNotes(a.notes) : '';
                var ket = (a.status === 'rejected' && a.keterangan) ? '<div style="font-size:11px;color:#c0392b;"><b>Keterangan:</b> ' + $('<span>').text(a.keterangan).html() + '</div>' : '';
                html += '<div style="border:1px solid #eee;border-left:3px solid #bbb;background:#fff;border-radius:3px;padding:6px 8px;margin-bottom:6px;">'
                    + '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">'
                    + '<div style="font-size:11px;color:#444;">' + statusBadge(a.status) + ' <span style="color:#999;">·</span> ' + from + ' · ' + at + '</div>'
                    + '</div>' + resolved + ket + note + '</div>';
            });
            $list.html(html);
        }).fail(function() {
            $list.html('<span class="text-danger" style="font-size:12px;">Gagal memuat status konfirmasi.</span>');
        });
    }

    $('#form-kirim-pesan').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        var receiverId = $('#kp-receiver').val();
        if (!receiverId) {
            Swal.fire('Peringatan', 'Pilih penerima terlebih dahulu', 'warning');
            return;
        }
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

        $.ajax({
            url: '{{ route("discussion.action-request.send") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                receiver_id: receiverId,
                context_type: 'App\\Models\\PurchaseOrderItem',
                context_id: $('#kp-item-id').val(),
                action_type: 'formulation_verification_message',
                notes: $('#kp-notes').val(),
                prod_display: $('#kp-prod').val(),
                po_number: $('#kp-po').val()
            },
            success: function(res) {
                if (res.success) {
                    $('#modal-kirim-pesan').modal('hide');
                    Swal.fire('Berhasil', 'Pesan berhasil dikirim dan tersimpan di diskusi item', 'success')
                        .then(function() { $('#tracking-table').DataTable().ajax.reload(); });
                }
            },
            error: function(xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim');
            }
        });
    });
});
</script>
@endpush
