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
                                    <option value="baru_dicek">Baru Dicek</option>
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
@endsection

@push('scripts')
<script>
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

$(document).ready(function () {
    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.material-check.index') }}",
            data: function(d) {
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

    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });

    $('#reset-filter').on('click', function() {
        $('#filter-form')[0].reset();
        table.ajax.reload();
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
});
</script>
@endpush
