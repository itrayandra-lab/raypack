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
                                <th>Cek Bahan</th>
                                <th style="width: 130px;">Aksi</th>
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

$(document).ready(function () {
    const table = $('#po-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.material-check.index') }}",
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'po_number_display', name: 'po_number', searchable: false },
            { data: 'po_date_display', name: 'po_date', searchable: false },
            { data: 'customer_name', name: 'customer.nama_customer', searchable: false },
            { data: 'items_info', orderable: false, searchable: false },
            { data: 'verification_status', orderable: false, searchable: false },
            { data: 'status', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [[2, 'desc']], // Order by po_date descending
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data PO Finish Good status Proses",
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
});
</script>
@endpush
