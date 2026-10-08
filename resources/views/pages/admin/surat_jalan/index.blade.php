@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view surat jalan')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-truck"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action" style="margin-bottom:15px;">
                    @can('create surat jalan')
                    <a href="{{ route('surat-jalan.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Surat Jalan Baru
                    </a>
                    @endcan
                </div>

                <form id="sj-filter-form" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group">
                        <input type="text" id="filter-search" class="form-control" placeholder="Cari No. SJ / Customer / Penerima...">
                    </div>
                    <div class="form-group">
                        <select id="filter-category" class="form-control">
                            <option value="">-- Semua Kategori --</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }} ({{ $cat->value }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="date" id="filter-date-from" class="form-control">
                    </div>
                    <div class="form-group">
                        <input type="date" id="filter-date-to" class="form-control">
                    </div>
                    <button type="button" id="filter-reset" class="btn btn-default">Reset</button>
                </form>

                <table id="sj-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th style="width:3%;">No</th>
                            <th>Informasi Surat Jalan</th>
                            <th>Informasi PO</th>
                            <th>Informasi Pengiriman</th>
                            <th class="text-center" style="width:5%;">Item</th>
                            <th style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('scripts')
<script>
$(function () {
    $(document).on('click', '.sj-addr-toggle', function () {
        var $text = $(this).siblings('.sj-addr-text');
        var clamped = $text.css('-webkit-line-clamp') !== 'none' && $text.css('-webkit-line-clamp') !== '';
        if ($text.attr('data-expanded') === '1') {
            $text.css({'display': '-webkit-box', '-webkit-line-clamp': '2', '-webkit-box-orient': 'vertical', 'overflow': 'hidden'});
            $text.attr('data-expanded', '0');
            $(this).text('Baca selengkapnya');
        } else {
            $text.css({'display': 'block', '-webkit-line-clamp': 'unset', 'overflow': 'visible'});
            $text.attr('data-expanded', '1');
            $(this).text('Lebih sedikit');
        }
    });

    var table = $('#sj-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('surat-jalan.index') }}",
            data: function (d) {
                d.category_code = $('#filter-category').val();
                d.date_from = $('#filter-date-from').val();
                d.date_to = $('#filter-date-to').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'sj_info', name: 'sj_info', orderable: false },
            { data: 'po_info', name: 'po_info', orderable: false },
            { data: 'shipping_info', name: 'shipping_info', orderable: false },
            { data: 'items_count', name: 'items_count', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
        ],
        order: [],
        pageLength: 25,
        language: {
            processing: '<i class="fa fa-spinner fa-spin fa-2x fa-fw"></i>',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    });

    $('#sj-filter-form').on('submit', function (e) {
        e.preventDefault();
    });

    var searchTimer = null;
    $('#filter-search').on('input', function () {
        var value = $(this).val();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            table.search(value).draw();
        }, 400);
    });

    $('#filter-category, #filter-date-from, #filter-date-to').on('change', function () {
        table.ajax.reload();
    });

    $('#filter-reset').on('click', function () {
        $('#filter-search').val('');
        $('#filter-category').val('');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        table.search('');
        table.ajax.reload();
    });

    $(document).on('click', '.delete-sj', function (e) {
        e.preventDefault();
        var id = $(this).data('id');

        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Surat jalan yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: "{{ url('/portal/delivery-note') }}/" + id,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function (response) {
                    table.ajax.reload(null, false);
                    Swal.fire(
                        response.success ? 'Terhapus!' : 'Gagal!',
                        response.message || (response.success ? 'Data berhasil dihapus.' : 'Terjadi kesalahan.'),
                        response.success ? 'success' : 'error'
                    );
                },
                error: function (xhr) {
                    Swal.fire('Error!', (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan.', 'error');
                }
            });
        });
    });
});
</script>
@endpush
