@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view guidance')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading"><h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3></div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file-text-o"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @can('create guidance')
                <div style="margin-bottom:15px;">
                    <div class="btn-group">
                        <button type="button" class="btn btn-success dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-plus"></i> Buat Guidance <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('marketing.guidance.create') }}"><i class="fa fa-file-text-o"></i> Buat dari Template</a></li>
                            <li><a href="{{ route('marketing.guidance.create.upload') }}"><i class="fa fa-upload"></i> Upload File Langsung</a></li>
                        </ul>
                    </div>
                </div>
                @endcan
                <table id="guidance-table" class="table table-striped table-bordered" style="width:100%;">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tipe</th>
                            <th>Doc Number</th>
                            <th>Brand</th>
                            <th>Customer</th>
                            <th>Produk</th>
                            <th>Tanggal Berlaku</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

<form id="delete-form" method="POST" style="display:none;">
    @csrf @method('DELETE')
</form>

<!-- Share Modal -->
<div class="modal fade" id="share-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="shareModalLabel">Kirim Guidance</h4>
            </div>
            <div class="modal-body">
                <input type="text" id="share-search-input" class="form-control" placeholder="Cari user..." style="margin-bottom:10px;">
                <ul id="share-user-list" class="list-group" style="max-height:300px;overflow-y:auto;margin-bottom:0;"></ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" id="share-submit" class="btn btn-primary" disabled><i class="fa fa-send"></i> Kirim</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
#btn-export-excel.disabled { opacity:0.5; cursor:not-allowed !important; }
</style>
@endpush

@push('scripts')
<script>
let selectedGuidanceId = null;
let selectedGuidanceDoc = null;

$(document).ready(function() {
    @can('view guidance')
    const table = $('#guidance-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('marketing.guidance.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'type_badge', name: 'type_badge', orderable: false, searchable: false },
            { data: 'doc_number', name: 'doc_number' },
            { data: 'brand_name', name: 'brand_name', orderable: false },
            { data: 'customer_name', name: 'customer_name', orderable: false },
            { data: 'product_name', name: 'product_name', orderable: false },
            { data: 'effective_date', name: 'effective_date' },
            { data: 'created_by_name', name: 'created_by_name', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [[2, 'desc']],
        pageLength: 10,
    });

    $(document).on('click', '.btn-delete', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Guidance?',
            text: 'Data yang dihapus tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                const form = $('#delete-form');
                form.attr('action', "{{ route('marketing.guidance.destroy', ':id') }}".replace(':id', id));
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            table.ajax.reload();
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Gagal menghapus data.', 'error');
                    }
                });
            }
        });
    });

    $(document).on('click', '.btn-copy-link', function(e) {
        e.preventDefault();
        const link = $(this).data('link');
        navigator.clipboard.writeText(link).then(() => {
            Swal.fire('Tersalin', 'Link berhasil disalin ke clipboard.', 'success');
        });
    });

    $(document).on('click', '.btn-share-to', function(e) {
        e.preventDefault();
        selectedGuidanceId = $(this).data('id');
        selectedGuidanceDoc = $(this).data('doc');
        $('#shareModalLabel').text('Kirim Guidance: ' + selectedGuidanceDoc);
        $('#share-user-list').empty();
        $('#share-search-input').val('');
        $('#share-submit').prop('disabled', true);
        $('#share-modal').modal('show');
        loadUsers('');
    });
    @endcan
});

function loadUsers(query, append) {
    const $list = $('#share-user-list');
    const page = append ? (parseInt($list.data('page') || 1) + 1) : 1;

    if (!append) {
        $list.html('<li class="list-group-item text-center"><i class="fa fa-spinner fa-spin"></i> Memuat...</li>');
        $list.data('page', 1);
        $list.data('has_more', true);
    }

    $.get('{{ route("users.search") }}', { q: query, page: page }, function(res) {
        if (!append) $list.empty();
        $list.data('page', page);
        $list.data('has_more', res.has_more);

        if (res.users.length === 0) {
            if (!append) $list.html('<li class="list-group-item text-muted text-center">Tidak ada user ditemukan</li>');
            return;
        }

        res.users.forEach(function(u) {
            const cid = 'su-' + u.id;
            const item = `<li class="list-group-item share-user-item" data-id="${u.id}" style="padding:6px 12px;">
                <div class="checkbox checkbox-success" style="margin:0;">
                    <input id="${cid}" type="checkbox" class="share-user-checkbox" value="${u.id}">
                    <label for="${cid}" style="font-weight:bold;">${u.name}</label>
                </div>
            </li>`;
            $list.append(item);
        });
    });
}

$(document).on('click', '.share-user-item', function(e) {
    if ($(e.target).is('input,label')) return;
    const $cb = $(this).find('.share-user-checkbox');
    $cb.prop('checked', !$cb.is(':checked'));
    updateShareBtn();
});

$(document).on('click', '.share-user-item label', function(e) {
    e.stopPropagation();
});

$(document).on('change', '.share-user-checkbox', function() {
    updateShareBtn();
});

function updateShareBtn() {
    const anyChecked = $('.share-user-checkbox:checked').length > 0;
    $('#share-submit').prop('disabled', !anyChecked);
}

let shareSearchTimer = null;
$(document).on('input', '#share-search-input', function() {
    clearTimeout(shareSearchTimer);
    const q = $(this).val();
    shareSearchTimer = setTimeout(function() { loadUsers(q, false); }, 300);
});

$(document).on('click', '#share-submit', function() {
    const userIds = [];
    $('.share-user-checkbox:checked').each(function() { userIds.push($(this).val()); });

    if (userIds.length === 0) {
        Swal.fire('Pilih User', 'Pilih minimal 1 user.', 'warning');
        return;
    }

    const $btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengirim...');

    $.ajax({
        url: '{{ route("marketing.guidance.share", ":id") }}'.replace(':id', selectedGuidanceId),
        type: 'POST',
        data: { user_ids: userIds, _token: '{{ csrf_token() }}' },
        success: function(res) {
            $('#share-modal').modal('hide');
            Swal.fire('Berhasil', res.message, 'success');
        },
        error: function(xhr) {
            const msg = xhr.responseJSON?.message || 'Gagal mengirim.';
            Swal.fire('Error', msg, 'error');
        },
        complete: function() {
            $('#share-submit').prop('disabled', false).html('<i class="fa fa-send"></i> Kirim');
        }
    });
});

// Infinite scroll on user list
$('#share-modal').on('shown.bs.modal', function() {
    $('#share-user-list').on('scroll', function() {
        const $list = $(this);
        if ($list.data('has_more') === false) return;
        if ($list.scrollTop() + $list.innerHeight() >= $list[0].scrollHeight - 50) {
            const query = $('#share-search-input').val();
            loadUsers(query, true);
        }
    });
});
</script>
@endpush
