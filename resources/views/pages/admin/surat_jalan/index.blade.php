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
                <div class="status-nav-wrapper">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Semua</span>
                                    <span class="status-count" data-count="all">{{ $statusCounts['all'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="draft">
                                <span class="status-icon bg-secondary"><i class="fa fa-file-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Draft</span>
                                    <span class="status-count" data-count="draft">{{ $statusCounts['draft'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="warehouse">
                                <span class="status-icon bg-info"><i class="fa fa-cubes"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Disiapkan Gudang</span>
                                    <span class="status-count" data-count="warehouse">{{ $statusCounts['warehouse'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="qc">
                                <span class="status-icon bg-primary"><i class="fa fa-check"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Siap Dikirim</span>
                                    <span class="status-count" data-count="qc">{{ $statusCounts['qc'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="driver">
                                <span class="status-icon bg-warning"><i class="fa fa-truck"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Dalam Pengiriman</span>
                                    <span class="status-count" data-count="driver">{{ $statusCounts['driver'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="received">
                                <span class="status-icon bg-success"><i class="fa fa-check-circle"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Diterima</span>
                                    <span class="status-count" data-count="received">{{ $statusCounts['received'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                <span class="status-icon bg-gray"><i class="fa fa-pause"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Ditunda</span>
                                    <span class="status-count" data-count="pending">{{ $statusCounts['pending'] }}</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="cancelled">
                                <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Dibatalkan</span>
                                    <span class="status-count" data-count="cancelled">{{ $statusCounts['cancelled'] }}</span>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="panel-action" style="margin-bottom:15px;">
                    @can('create surat jalan')
                    <a href="{{ route('surat-jalan.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Surat Jalan Baru
                    </a>
                    @endcan
                </div>

                <form id="sj-filter-form">
                    <div class="form-group">
                        <select id="filter-company" class="form-control">
                            <option value="">-- Semua Company --</option>
                            @foreach($companies as $company)
                            <option value="{{ $company->id }}"{{ request('company_id') == $company->id ? ' selected' : '' }}>{{ $company->nama }}{{ $company->code ? ' (' . $company->code . ')' : '' }}</option>
                            @endforeach
                        </select>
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

                <table id="sj-table" class="table table-striped table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th style="width:3%;">No</th>
                            <th>Informasi Surat Jalan</th>
                            <th>Informasi PO</th>
                            <th>Informasi Pengiriman</th>
                            <th class="text-center" style="width:10%;">Status</th>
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

@push('styles')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 10px;
}
.status-nav-wrapper::-webkit-scrollbar {
    display: none;
}
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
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
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s ease-in-out;
}
.status-link:hover {
    background: #fcfcfc;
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
    margin-right: 12px;
    color: #fff;
    font-size: 14px;
}
.bg-gray { background-color: #808b96; }
.bg-secondary { background-color: #6c757d; }
.bg-info { background-color: #3498db; }
.bg-primary { background-color: #337ab7; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
    white-space: nowrap;
}
.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.status-link.active .status-label {
    color: #337ab7;
}
#sj-table td { vertical-align: top; }
.dataTables_filter input { width: 300px; }

/* Form filter: satu baris, tinggi dan lebar seragam */
#sj-filter-form { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 15px; }
#sj-filter-form .form-group { margin: 0; }
#sj-filter-form .form-control,
#sj-filter-form .btn { height: 34px; }
#filter-category { width: 200px; }
#filter-date-from, #filter-date-to { width: 160px; }
#sj-filter-form .select2-container { width: 240px !important; }
#sj-filter-form .select2-container--default .select2-selection--single { height: 34px; border-radius: 4px; border-color: #ccc; }
#sj-filter-form .select2-container--default .select2-selection__rendered { line-height: 32px; }
#sj-filter-form .select2-container--default .select2-selection__arrow { height: 32px; }
@media (max-width: 768px) {
    #sj-filter-form .form-group, #sj-filter-form .select2-container, #sj-filter-form .btn,
    #filter-search, #filter-category, #filter-date-from, #filter-date-to { width: 100% !important; }
}
</style>
@endpush

@push('scripts')
<script>
$(function () {
    $(document).on('click', '.sj-addr-toggle', function () {
        var $text = $(this).siblings('.sj-addr-text');
        var $container = $text.closest('.sj-addr');
        if ($text.attr('data-expanded') === '1') {
            $text.css({'display': '-webkit-box', '-webkit-line-clamp': '2', '-webkit-box-orient': 'vertical', 'overflow': 'hidden'});
            $container.css('max-width', '280px');
            $text.attr('data-expanded', '0');
            $(this).text('Baca selengkapnya');
        } else {
            var fullAddress = $text.attr('data-full-address');
            if (fullAddress) {
                $text.text(fullAddress);
            }
            $text.css({'display': 'block', '-webkit-line-clamp': 'unset', 'overflow': 'visible', 'white-space': 'normal', 'word-break': 'break-word'});
            $container.css('max-width', 'none');
            $text.attr('data-expanded', '1');
            $(this).text('Lebih sedikit');
        }
    });

    var currentStatusFilter = 'all';

    var table = $('#sj-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('surat-jalan.index') }}",
            data: function (d) {
                d.status = currentStatusFilter;
                d.category_code = $('#filter-category').val();
                d.company_id = $('#filter-company').val();
                d.date_from = $('#filter-date-from').val();
                d.date_to = $('#filter-date-to').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'sj_info', name: 'sj_info', orderable: false },
            { data: 'po_info', name: 'po_info', orderable: false },
            { data: 'shipping_info', name: 'shipping_info', orderable: false },
            { data: 'status_info', name: 'status_info', orderable: false, searchable: false, className: 'text-center' },
            { data: 'items_count', name: 'items_count', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
        ],
        order: [],
        pageLength: 25,
        language: {
            processing: '<i class="fa fa-spinner fa-spin fa-2x fa-fw"></i>',
            search: 'Cari:',
            searchPlaceholder: 'Cari No. SJ / Customer / Penerima',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    });

    // Filter Company (searchable)
    if ($.fn.select2) {
        $('#filter-company').select2({
            placeholder: '-- Semua Company --',
            allowClear: true,
            width: 'resolve'
        });
    }

    $('#sj-filter-form').on('submit', function (e) {
        e.preventDefault();
    });

    $('#filter-category, #filter-company, #filter-date-from, #filter-date-to').on('change', function () {
        table.ajax.reload();
    });

    $('#filter-reset').on('click', function () {
        $('#filter-category').val('');
        $('#filter-company').val('').trigger('change.select2');
        $('#filter-date-from').val('');
        $('#filter-date-to').val('');
        table.search('');
        table.ajax.reload();
    });

    $('.status-filter').on('click', function () {
        var status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        table.ajax.reload();
    });

    function refreshStatusCounts() {
        $.get("{{ route('surat-jalan.index') }}", { get_counts: 1 })
            .done(function (res) {
                if (!res.statusCounts) return;
                $.each(res.statusCounts, function (key, val) {
                    $('.status-count[data-count="' + key + '"]').text(val);
                });
            });
    }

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
                    refreshStatusCounts();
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
