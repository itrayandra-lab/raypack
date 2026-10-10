@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
<style>
.row-finish td {
    background-color: #e8f5e9 !important;
}

.supplier-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 10px;
}

.supplier-nav-wrapper::-webkit-scrollbar {
    display: none;
}

.supplier-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
    min-width: max-content;
}

.supplier-item {
    flex: 1;
}

.supplier-link {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s ease-in-out;
}

.supplier-link:hover {
    background: #fcfcfc;
    border-color: #ccc;
}

.supplier-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}

.supplier-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: #fff;
    font-size: 14px;
}

.bg-gray { background-color: #808b96; }
.bg-lca { background-color: #27ae60; }
.bg-dia { background-color: #3498db; }
.bg-lainnya { background-color: #f39c12; }

.supplier-info {
    display: flex;
    flex-direction: column;
}

.supplier-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}

.supplier-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}

.supplier-link.active .supplier-label {
    color: #337ab7;
}
</style>
@endpush
@section('content')
<div class="row">
    <div class="col-md-12">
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
                        @if(session('remind_po_id'))
                            <hr style="margin:8px 0">
                            <form id="form-remind-rnd" style="display:inline-block; margin-right:4px;">
                                @csrf
                                <input type="hidden" name="po_id" value="{{ session('remind_po_id') }}">
                                <button type="button" class="btn btn-warning btn-sm" onclick="remindRnd(this)">
                                    <i class="fa fa-bell"></i> Ingatkan RND
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                <div class="row" style="margin-bottom:16px;">
                    <div class="col-md-12">
                        <div class="supplier-filter-container">
                            <div class="supplier-nav-wrapper">
                                <ul class="supplier-nav">
                                    <li class="supplier-item">
                                        <a href="javascript:void(0)" class="supplier-link supplier-filter" data-supplier="all">
                                            <span class="supplier-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="supplier-info">
                                                <span class="supplier-label">Semua Supplier</span>
                                                <span class="supplier-count">{{ $countAll }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="supplier-item">
                                        <a href="javascript:void(0)" class="supplier-link supplier-filter active" data-supplier="lca">
                                            <span class="supplier-icon bg-lca"><i class="fa fa-building-o"></i></span>
                                            <div class="supplier-info">
                                                <span class="supplier-label">LCA</span>
                                                <span class="supplier-count">{{ $countLca }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="supplier-item">
                                        <a href="javascript:void(0)" class="supplier-link supplier-filter" data-supplier="dia">
                                            <span class="supplier-icon bg-dia"><i class="fa fa-building-o"></i></span>
                                            <div class="supplier-info">
                                                <span class="supplier-label">DIA</span>
                                                <span class="supplier-count">{{ $countDia }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="supplier-item">
                                        <a href="javascript:void(0)" class="supplier-link supplier-filter" data-supplier="lainnya">
                                            <span class="supplier-icon bg-lainnya"><i class="fa fa-building-o"></i></span>
                                            <div class="supplier-info">
                                                <span class="supplier-label">Lainnya</span>
                                                <span class="supplier-count">{{ $countLainnya }}</span>
                                            </div>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel panel-default" style="margin-bottom:16px;">
                    <div class="panel-body" style="padding:10px 15px;">
                        <form id="filter-form" class="form-inline" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                            <div class="form-group" style="margin-bottom:0;">
                                <select name="sort_order" class="form-control input-sm">
                                    <option value="terbaru">Terbaru</option>
                                    <option value="terlama">Terlama</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <select name="status_filter" class="form-control input-sm">
                                    <option value="all">Semua Status</option>
                                    <option value="belum_selesai">Belum Selesai</option>
                                    <option value="baru_dicek">Belum Booking</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <select name="progress_filter" class="form-control input-sm">
                                    <option value="all">Semua Progress</option>
                                    <option value="sisa">Sisa</option>
                                    <option value="pas">Pas</option>
                                    <option value="lebih">Lebih</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <input type="date" name="date_from" class="form-control input-sm" placeholder="Dari Tgl">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <input type="date" name="date_to" class="form-control input-sm" placeholder="Sampai Tgl">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filter</button>
                            <button type="button" class="btn btn-default btn-sm" id="reset-filter"><i class="fa fa-refresh"></i> Reset</button>
                        </form>
                    </div>
                </div>

                <div class="alert alert-info" style="margin-bottom: 16px;">
                    <i class="fa fa-info-circle"></i> Menampilkan item produk PO <strong>Finish Good</strong> dengan status <strong>Proses</strong>
                </div>

                <div class="table-responsive">
                    <table id="po-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>PO / Produk</th>
                                <th>Status Formulasi</th>
                                <th style="width:90px;">Progress</th>
                                <th>Progress Pengecekan</th>
                                <th style="width: 160px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-ubah-status" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-flag"></i> Ubah Status PO</h4>
            </div>
            <form id="form-ubah-status">
                @csrf
                <input type="hidden" name="po_item_id" id="status-po-item-id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Status Ingredient</label>
                        <select name="status_po_ingredient" id="status-po-ingredient" class="form-control">
                            <option value="pending">Pending</option>
                            <option value="process">Proses</option>
                            <option value="finish">Selesai</option>
                            <option value="cancel">Batal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" id="status-po-notes" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-repeat-history" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document" style="width:96%;max-width:1500px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-history" style="color:#8bc34a;"></i> Riwayat Repeat Order</h4>
            </div>
            <div class="modal-body">
                <div id="repeat-history-info" style="margin-bottom:8px;font-size:12px;color:#555;"></div>
                <div id="repeat-history-scroll" style="max-height:65vh;overflow:auto;">
                    <table class="table table-condensed table-striped" style="font-size:12px;margin-bottom:0;">
                        <thead>
                            <tr>
                                <th>No PO</th>
                                <th>Kat.</th>
                                <th>Tanggal</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Netto</th>
                                <th>Produk</th>
                                <th>Formulasi</th>
                                <th>Verif</th>
                                <th>Notif</th>
                            </tr>
                        </thead>
                        <tbody id="repeat-history-body"></tbody>
                    </table>
                </div>
                <div id="repeat-history-pager"></div>
            </div>
        </div>
    </div>
</div>
@endsection


@push('scripts')
<script>
function openStatusModal(poItemId, statusIngredient, notes) {
    $('#status-po-item-id').val(poItemId);
    $('#status-po-ingredient').val(statusIngredient);
    $('#status-po-notes').val(notes);
    $('#modal-ubah-status').modal('show');
}

function remindRnd(btn) {
    var form = $(btn).closest('form');
    $.ajax({
        url: '{{ route("ppic.material-check.remind-rnd") }}',
        type: 'POST',
        data: form.serialize(),
        success: function(res) {
            Swal.fire('Berhasil', res.message, 'success');
            $(btn).prop('disabled', true).text('Sudah Diingatkan');
        },
        error: function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengirim notifikasi', 'error');
        }
    });
}

function ingatkanRnd(poItemId) {
    Swal.fire({
        title: 'Ingatkan RND?',
        text: 'Notifikasi akan dikirim ke divisi RND untuk segera menyelesaikan verifikasi formulasi.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Ingatkan',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("ppic.material-check.remind-rnd") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    po_item_id: poItemId
                },
                success: function(res) {
                    Swal.fire('Berhasil', res.message, 'success');
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengirim notifikasi', 'error');
                }
            });
        }
    });
}

function reloadTable() {
    var data = {};
    $('#filter-form').serializeArray().forEach(function(f) {
        if (f.value) data[f.name] = f.value;
    });
    table.ajax.url("{{ route('ppic.material-check.index') }}?" + $.param(data)).load();
}

let currentSupplierFilter = 'lca';

$(document).ready(function () {
    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.material-check.index') }}",
            data: function(d) {
                d.supplier_filter = currentSupplierFilter;
                $('#filter-form').serializeArray().forEach(function(f) {
                    if (f.value) d[f.name] = f.value;
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'informasi_po', name: 'informasi_po', orderable: false, searchable: false },
            { data: 'status_formulasi', orderable: false, searchable: false },
            { data: 'progress', orderable: false, searchable: false },
            { data: 'cek_bahan', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[0, 'asc']],
        pageLength: 20,
        lengthMenu: [[10, 20, 25, 50, 100, -1], [10, 20, 25, 50, 100, "Semua"]],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data item produk PO Finish Good status Proses",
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

    $('.supplier-filter').on('click', function() {
        const supplier = $(this).data('supplier');
        $('.supplier-filter').removeClass('active');
        $(this).addClass('active');
        currentSupplierFilter = supplier;
        table.ajax.reload();
    });

    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });

    $('#reset-filter').on('click', function() {
        $('#filter-form')[0].reset();
        table.ajax.reload();
    });

    $('#form-ubah-status').on('submit', function(e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: '{{ route("ppic.material-check.update-status-po") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#modal-ubah-status').modal('hide');
                Swal.fire('Berhasil', res.message, 'success');
                table.ajax.reload();
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memperbarui status', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            }
        });
    });

    $(document).on('click', '.notes-toggle', function(e) {
        e.stopPropagation();
        var $span = $(this).closest('.notes-inline');
        var full = $span.data('fullnotes');
        if ($(this).text() === 'lagi') {
            $span.text(full).append(' <span class="notes-toggle" style="color:#337ab7;cursor:pointer;text-decoration:none;">tutup</span>');
        } else {
            var words = full.split(/\s+/);
            var short = words.slice(0, 3).join(' ') + '…';
            $span.text(short).append(' <span class="notes-toggle" style="color:#337ab7;cursor:pointer;text-decoration:none;">lagi</span>');
        }
    });

    // Toggle PIN for material check
    $(document).on('click', '.btn-toggle-pin', function(e) {
        e.stopPropagation();
        var $btn = $(this);
        var poItemId = $btn.data('po-item');
        var isPinned = $btn.hasClass('btn-warning');

        $btn.prop('disabled', true);
        var originalHtml = $btn.html();

        $.ajax({
            url: '{{ route("ppic.material-check.toggle-pin", "__ID__") }}'.replace('__ID__', poItemId),
            method: 'POST',
            data: { _token: '{{ csrf_token() }}', pinned: !isPinned },
            success: function(res) {
                if (res.success) {
                    $btn.toggleClass('btn-warning btn-default');
                    $btn.find('i').css('color', !isPinned ? '#f39c12' : '#8bc34a');
                    $btn.attr('title', !isPinned ? 'Pinned (klik untuk unpin)' : 'Klik untuk PIN');
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal toggle PIN', 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Terjadi kesalahan server', 'error');
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    function escRepeat(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    var repeatData = [];
    var repeatPage = 1;
    var repeatTotalPages = 1;
    var REPEAT_PAGE_SIZE = 10;

    function renderRepeatRows() {
        repeatTotalPages = Math.max(1, Math.ceil(repeatData.length / REPEAT_PAGE_SIZE));
        if (repeatPage > repeatTotalPages) repeatPage = repeatTotalPages;
        var start = (repeatPage - 1) * REPEAT_PAGE_SIZE;
        var slice = repeatData.slice(start, start + REPEAT_PAGE_SIZE);
        var rows = '';
        $.each(slice, function (i, p) {
            var s = (p.status || '').toLowerCase();
            var stColor = s.indexOf('selesai') === 0 ? '#5cb85c' : (s.indexOf('proses') === 0 ? '#f0ad4e' : '#337ab7');
            var verifBadge = p.status_verif === 'VERIFIED_FORM'
                ? '<span class="label label-success" style="font-size:10px;">Terverifikasi</span>'
                : (p.status_verif
                    ? '<span class="label label-warning" style="font-size:10px;">Verifikasi RND</span>'
                    : '<span class="text-muted">-</span>');
            if (p.verif_note) {
                verifBadge += '<div style="margin-top:4px;font-size:10px;font-style:italic;color:#3c763d;background:#f0f9ec;border-left:3px solid #5cb85c;padding:3px 8px;border-radius:0 3px 3px 0;white-space:normal;text-align:left;"><i class="fa fa-quote-left" style="margin-right:4px;opacity:.6;"></i>' + escRepeat(p.verif_note) + '</div>';
            }
            var nettoVal = parseFloat(p.netto) || 0;
            var nettoFmt = nettoVal % 1 === 0 ? Number(nettoVal).toLocaleString('id-ID') : ('' + nettoVal).replace('.', ',');
            var qtyVal = parseFloat(p.qty) || 0;
            var notifHtml = '<span class="text-muted">-</span>';
            if (p.notif_status) {
                var ns = p.notif_status.toLowerCase();
                var nColor = ns.indexOf('selesai') === 0 ? '#5cb85c' : (ns.indexOf('proses') === 0 ? '#f0ad4e' : '#999');
                notifHtml = '<span class="label label-default" style="font-size:10px;background:' + nColor + ';color:#fff;">' + escRepeat(p.notif_status) + '</span>';
                var sub = [];
                if (p.notif_no) sub.push(escRepeat(p.notif_no));
                if (p.notif_date) sub.push(escRepeat(p.notif_date));
                if (sub.length) notifHtml += '<div style="font-size:10px;color:#888;">' + sub.join(' · ') + '</div>';
            }
            rows += '<tr' + (p.is_current ? ' style="background-color:#fcf8e3;"' : '') + '>';
            rows += '<td style="white-space:nowrap;"><a href="' + p.url + '" target="_blank"><i class="fa fa-file-text-o"></i> ' + escRepeat(p.po_number) + '</a>' +
                (p.is_current
                    ? ' <span class="label label-success" style="font-size:10px;"><i class="fa fa-hand-o-left"></i> PO ini</span>'
                    : ' <span class="label label-default" style="font-size:10px;background:' + stColor + ';color:#fff;">' + escRepeat(p.status) + '</span>') + '</td>';
            rows += '<td style="text-align:center;white-space:nowrap;"><span class="label label-default" style="font-size:10px;">' + escRepeat(p.kategori || '-') + '</span></td>';
            rows += '<td style="white-space:nowrap;">' + escRepeat(p.po_date) + '</td>';
            rows += '<td style="text-align:right;white-space:nowrap;"><strong>' + qtyVal.toLocaleString('id-ID') + '</strong> pcs</td>';
            rows += '<td style="text-align:right;white-space:nowrap;">' + nettoFmt + ' ' + escRepeat(p.uom || '') + '</td>';
            rows += '<td>' + escRepeat(p.produk) + '</td>';
            rows += '<td style="white-space:nowrap;">' + (p.formula_no ? '<strong>' + escRepeat(p.formula_no) + '</strong>' : '<span class="text-muted">-</span>') + '</td>';
            rows += '<td>' + verifBadge + '</td>';
            rows += '<td>' + notifHtml + '</td>';
            rows += '</tr>';
        });
        $('#repeat-history-body').html(rows);

        var $pager = $('#repeat-history-pager');
        if (repeatTotalPages <= 1) {
            $pager.empty();
        } else {
            var from = start + 1;
            var to = Math.min(start + REPEAT_PAGE_SIZE, repeatData.length);
            var html = '<div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;font-size:12px;">';
            html += '<div class="text-muted">Menampilkan ' + from.toLocaleString('id-ID') + '&ndash;' + to.toLocaleString('id-ID') + ' dari <strong>' + repeatData.length.toLocaleString('id-ID') + '</strong> PO · Halaman <strong>' + repeatPage + '</strong> / ' + repeatTotalPages + '</div>';
            html += '<div>';
            html += '<button type="button" class="btn btn-default btn-xs rp-prev"' + (repeatPage <= 1 ? ' disabled' : '') + '><i class="fa fa-angle-left"></i> Sebelumnya</button> ';
            html += '<button type="button" class="btn btn-default btn-xs rp-next"' + (repeatPage >= repeatTotalPages ? ' disabled' : '') + '>Berikutnya <i class="fa fa-angle-right"></i></button>';
            html += '</div></div>';
            $pager.html(html);
        }
    }

    $(document).on('click', '#repeat-history-pager .rp-prev', function () {
        if (repeatPage > 1) { repeatPage--; renderRepeatRows(); $('#repeat-history-scroll').scrollTop(0); }
    });
    $(document).on('click', '#repeat-history-pager .rp-next', function () {
        if (repeatPage < repeatTotalPages) { repeatPage++; renderRepeatRows(); $('#repeat-history-scroll').scrollTop(0); }
    });

    $(document).on('click', '.btn-repeat-history', function () {
        var poItemId = $(this).data('po-item');
        var $icon = $(this).find('i.fa-history');
        $icon.addClass('fa-spin');
        $('#repeat-history-body').html('<tr><td colspan="9" class="text-center"><i class="fa fa-spinner fa-spin"></i> Memuat...</td></tr>');
        $('#repeat-history-info').text('');
        $('#repeat-history-pager').empty();
        $.getJSON('{{ route('ppic.material-check.repeat-orders') }}', { po_item_id: poItemId }, function (res) {
            repeatData = res.pos || [];
            repeatPage = 1;
            $('#repeat-history-info').html(repeatData.length && res.match_label
                ? '<i class="fa fa-info-circle"></i> Kecocokan: <strong>' + escRepeat(res.match_label) + '</strong> · Total <strong>' + repeatData.length.toLocaleString('id-ID') + '</strong> PO'
                : '');
            if (!repeatData.length) {
                $('#repeat-history-body').html('<tr><td colspan="9" class="text-muted text-center">Belum ada riwayat repeat order</td></tr>');
                $('#repeat-history-pager').empty();
            } else {
                renderRepeatRows();
            }
            $('#modal-repeat-history').modal('show');
        }).fail(function () {
            $('#repeat-history-body').html('<tr><td colspan="9" class="text-danger text-center">Gagal memuat riwayat repeat order.</td></tr>');
            $('#modal-repeat-history').modal('show');
        }).always(function () {
            $icon.removeClass('fa-spin');
        });
    });
});
</script>
@endpush
