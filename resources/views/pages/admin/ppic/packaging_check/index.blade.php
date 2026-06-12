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
                            <button type="button" class="btn btn-default btn-sm" onclick="cekBbAI({{ session('remind_po_id') }})">
                                <i class="fa fa-magic"></i> Cek BB (AI)
                            </button>
                        @endif
                    </div>
                @endif

                <div class="alert alert-info" style="margin-bottom: 16px;">
                    <i class="fa fa-info-circle"></i> Menampilkan PO <strong>Finish Good</strong> dengan status <strong>Proses</strong>
                </div>

                <div class="table-responsive">
                    <table id="po-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Nomor PO</th>
                                <th>Tanggal PO</th>
                                <th>Nama Customer</th>
                                <th>Produk & Detail</th>
                                <th>Verifikasi Formulasi</th>
                                <th>Cek Kemasan</th>
                                <th style="width: 130px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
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

function cekBbAI(poId) {
    if (typeof window.openAiSidebar === 'function') {
        window.openAiSidebar();
        setTimeout(function () {
            window.sendAiMessage('Cek kebutuhan bahan baku untuk PO #' + poId + ' yang masih menunggu verifikasi formulasi. Produk apa saja yang dibutuhkan?');
        }, 300);
    } else {
        Swal.fire('Info', 'AI Assistant tidak tersedia.', 'info');
    }
}

function ingatkanRnd(poId) {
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
                    po_id: poId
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

$(document).ready(function() {
    $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.packaging-check.index') }}",
            type: 'GET'
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'po_number_display', name: 'po_number' },
            { data: 'po_date_display', name: 'po_date' },
            { data: 'customer_name', name: 'customer_name', orderable: false },
            { data: 'items_info', name: 'items_info', orderable: false },
            { data: 'verification_status', orderable: false, searchable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'
        },
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
    });
});
</script>
@endpush
