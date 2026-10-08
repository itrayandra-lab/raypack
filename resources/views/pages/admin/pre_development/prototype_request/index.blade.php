@extends('layouts.admin.app')
@section('title', $page)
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

                {{-- Status Filter Cards --}}
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-nav-wrapper">
                            <ul class="status-nav">
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                        <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Semua</span>
                                            <span class="status-count" id="count-all">{{ $totalCount }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="new">
                                        <span class="status-icon bg-primary"><i class="fa fa-file-o"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Baru</span>
                                            <span class="status-count" id="count-new">{{ $statusCounts['new'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="process">
                                        <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Proses</span>
                                            <span class="status-count" id="count-process">{{ $statusCounts['process'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="approved">
                                        <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Disetujui</span>
                                            <span class="status-count" id="count-approved">{{ $statusCounts['approved'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="rejected">
                                        <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Ditolak</span>
                                            <span class="status-count" id="count-rejected">{{ $statusCounts['rejected'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="done">
                                        <span class="status-icon bg-info"><i class="fa fa-check-circle"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Selesai</span>
                                            <span class="status-count" id="count-done">{{ $statusCounts['done'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="sent">
                                        <span class="status-icon bg-teal"><i class="fa fa-send"></i></span>
                                        <div class="status-info">
                                            <span class="status-label">Terkirim</span>
                                            <span class="status-count" id="count-sent">{{ $statusCounts['sent'] ?? 0 }}</span>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="panel-action" style="margin-bottom:16px;">
                    @can('create prototype requests')
                    <a href="{{ route('prototype-requests.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Permintaan Prototype
                    </a>
                    @endcan
                </div>

                <table id="table-prototype" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Info Prototype</th>
                            <th>Netto</th>
                            <th>Quantity</th>
                            <th>Kemasan</th>
                            <th>Keterangan</th>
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

{{-- Modal Konfirmasi RND --}}
<div class="modal fade" id="modal-konfirmasi-rnd" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments text-primary"></i> Konfirmasi RND</h4>
            </div>
            <form id="form-konfirmasi-rnd" method="POST">
                @csrf
                <input type="hidden" name="prototype_id" id="rnd-prototype-id">
                <div class="modal-body">
                    <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                        <tr><th style="width:30%;">No Request</th><td id="rnd-no-request"></td></tr>
                        <tr><th>No Formulasi</th><td id="rnd-no-formulasi"></td></tr>
                        <tr><th>Produk</th><td id="rnd-produk"></td></tr>
                    </table>
                    <div class="form-group">
                        <label>Kirim ke <span class="text-danger">*</span></label>
                        <select name="receiver_id" id="rnd-receiver" class="form-control" required>
                            <option value="">-- Pilih Penerima (RND) --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Keterangan / Pesan <span class="text-danger">*</span></label>
                        <textarea name="notes" id="rnd-notes" class="form-control" rows="6" required
                            placeholder="Tulis keterangan untuk tim RND..."></textarea>
                    </div>

                    <div class="rnd-history-wrapper">
                        <label><i class="fa fa-history text-primary"></i> Riwayat Pengajuan & Jawaban Penerima</label>
                        <div id="rnd-history" class="rnd-history-list">
                            <div class="text-muted text-center" style="padding:10px;">Memuat riwayat...</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Kirim</button>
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
    padding-bottom: 8px;
    margin-bottom: 8px;
}
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 10px;
    min-width: max-content;
}
.status-item { flex: 1; }
.status-link {
    display: flex;
    align-items: center;
    padding: 10px 14px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s;
    min-width: 110px;
}
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon {
    width: 32px; height: 32px;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    margin-right: 10px;
    color: #fff; font-size: 14px; flex-shrink: 0;
}
.bg-gray    { background-color: #808b96; }
.bg-primary { background-color: #337ab7; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger  { background-color: #e74c3c; }
.rnd-history-wrapper { margin-top: 12px; }
.rnd-history-list {
    max-height: 260px;
    overflow-y: auto;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 8px;
    background: #fafafa;
}
.rnd-history-item {
    border-left: 3px solid #ccc;
    background: #fff;
    border-radius: 4px;
    padding: 8px 10px;
    margin-bottom: 8px;
    font-size: 12px;
}
.rnd-history-item:last-child { margin-bottom: 0; }
.rnd-history-item .h-row { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 4px; }
.rnd-history-item .h-notes { color: #444; white-space: pre-wrap; word-break: break-word; }
.rnd-history-item .h-answer {
    margin-top: 6px; padding: 5px 8px; border-radius: 3px; background: #f1f1f1;
}
.bg-info    { background-color: #3498db; }
.bg-teal    { background-color: #1abc9c; }
.status-info { display: flex; flex-direction: column; }
.status-label {
    font-size: 10px; color: #888;
    font-weight: 600; text-transform: uppercase;
    line-height: 1; margin-bottom: 4px;
}
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = 'all';

    const table = $('#table-prototype').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('prototype-requests.index') }}',
            data: function (d) { d.status_filter = currentStatus; }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'info_prototype' },
            { data: 'netto_satuan' },
            { data: 'quantity_fmt' },
            { data: 'kemasan', defaultContent: '-' },
            { data: 'keterangan', defaultContent: '-' },
            { data: 'status_badge', orderable: false, searchable: false },
            { data: 'created_date' },
            { data: 'action', orderable: false, searchable: false },
        ]
    });

    // Klik filter status
    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    // Update count setelah reload
    function updateCounts() {
        $.get('{{ route('prototype-requests.status-counts') }}', function (res) {
            $('#count-all').text(res.total);
            $('#count-new').text(res.counts.new || 0);
            $('#count-process').text(res.counts.process || 0);
            $('#count-approved').text(res.counts.approved || 0);
            $('#count-rejected').text(res.counts.rejected || 0);
            $('#count-done').text(res.counts.done || 0);
            $('#count-sent').text(res.counts.sent || 0);
        });
    }

    table.on('draw', function () { updateCounts(); });

    // Read more / read less toggle untuk keterangan
    $(document).on('click', '.ket-toggle', function () {
        var $wrap = $(this).closest('.ket-wrap');
        var $short = $wrap.find('.ket-short');
        var $full = $wrap.find('.ket-full');
        if ($full.is(':visible')) {
            $full.hide();
            $short.show();
            $(this).text('read more');
        } else {
            $short.hide();
            $full.show();
            $(this).text('read less');
        }
    });

    // ── Konfirmasi RND ──────────────────────────────────────────────
    function loadRndHistory(prototypeId) {
        var $box = $('#rnd-history');
        $box.html('<div class="text-muted text-center" style="padding:10px;">Memuat riwayat...</div>');
        $.get('{{ route('prototype-requests.rnd-history') }}', { prototype_id: prototypeId }, function (res) {
            var items = (res && res.data) || [];
            if (!items.length) {
                $box.html('<div class="text-muted text-center" style="padding:10px;">Belum ada pengajuan.</div>');
                return;
            }
            var html = '';
            $.each(items, function (i, it) {
                var statusBadge = '';
                if (it.status === 'pending') {
                    statusBadge = '<span class="badge badge-warning">Menunggu</span>';
                } else if (it.status === 'approved') {
                    statusBadge = '<span class="badge badge-success">Dijawab</span>';
                } else if (it.status === 'rejected') {
                    statusBadge = '<span class="badge badge-danger">Dijawab</span>';
                } else {
                    statusBadge = '<span class="badge badge-default">Dibatalkan</span>';
                }
                var answerHtml = '';
                if (it.response_label) {
                    answerHtml = '<div class="h-answer"><b>Jawaban ' + $('<span>').text(it.resolver_name || '-').html() + ':</b> ' +
                        '<span class="label label-' + it.response_color + '">' + it.response_label + '</span>' +
                        (it.keterangan ? '<div style="margin-top:4px;white-space:pre-wrap;word-break:break-word;">' + $('<span>').text(it.keterangan).html() + '</div>' : '') +
                        (it.resolved_at ? '<div class="text-muted" style="font-size:11px;margin-top:2px;">' + it.resolved_at + '</div>' : '') +
                        '</div>';
                }
                var notesPreview = $('<span>').text(it.notes || '').html();
                html += '<div class="rnd-history-item">' +
                    '<div class="h-row">' +
                    '<span><b>' + $('<span>').text(it.requester_name).html() + '</b> &rarr; RND</span>' +
                    '<span>' + statusBadge + ' <span class="text-muted">' + it.created_at + '</span></span>' +
                    '</div>' +
                    '<div class="h-notes">' + notesPreview + '</div>' +
                    answerHtml +
                    '</div>';
            });
            $box.html(html);
        }).fail(function () {
            $box.html('<div class="text-danger text-center" style="padding:10px;">Gagal memuat riwayat.</div>');
        });
    }

    $(document).on('click', '.btn-konfirmasi-rnd', function () {
        var $btn = $(this);

        $('#rnd-prototype-id').val($btn.data('id'));
        $('#rnd-no-request').text($btn.data('no-request'));
        $('#rnd-no-formulasi').text($btn.data('no-formulasi'));
        $('#rnd-produk').text($btn.data('produk'));
        loadRndHistory($btn.data('id'));

        var notes = 'Konfirmasi Permintaan Prototype : \n'
            + '- No Formulasi : ' + $btn.data('no-formulasi') + '\n'
            + '- Produk       : ' + $btn.data('produk') + '\n'
            + 'apakah sudah dicek atau belum ya? \n'
            + 'Progressnya sudah samppai mana ?';
        $('#rnd-notes').val(notes);

        var $sel = $('#rnd-receiver');
        $sel.empty().append('<option value="">-- Pilih Penerima (RND) --</option>');
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.select2('destroy');
        }
        $sel.select2({
            width: '100%',
            dropdownParent: $('#modal-konfirmasi-rnd'),
            placeholder: '-- Pilih Penerima (RND) --',
            minimumInputLength: 0,
            ajax: {
                url: '{{ route('discussion.users-by-division') }}',
                dataType: 'json',
                delay: 300,
                data: function (params) {
                    return { division_code: 'RND', search: params.term, page: params.page || 1 };
                },
                processResults: function (res) {
                    return { results: res.results, pagination: res.pagination };
                },
                cache: true,
            },
        });

        $('#modal-konfirmasi-rnd').modal('show');
    });

    $('#form-konfirmasi-rnd').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');

        var receiverId = $('#rnd-receiver').val();
        if (!receiverId) {
            Swal.fire('Peringatan', 'Pilih penerima terlebih dahulu', 'warning');
            return;
        }

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

        $.ajax({
            url: '{{ route('prototype-requests.send-rnd-confirmation') }}',
            method: 'POST',
            data: form.serialize(),
            success: function (res) {
                if (res.success) {
                    $('#modal-konfirmasi-rnd').modal('hide');
                    table.ajax.reload();
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message || 'Konfirmasi berhasil dikirim ke RND',
                        showCancelButton: true,
                        confirmButtonText: 'Lihat Chat',
                        cancelButtonText: 'Tutup'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            window.location.href = '{{ route('discussion.index') }}?conv=' + res.conversation_id;
                        }
                    });
                }
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire('Error', msg, 'error');
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim');
            },
        });
    });
});
</script>
@endpush
