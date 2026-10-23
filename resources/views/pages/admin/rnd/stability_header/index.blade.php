@extends('layouts.admin.app')
@section('title', $page)
@section('content')

    @cannot('view stability')
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-warning">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
                    </div>
                    <div class="panel-body">
                        <div class="alert alert-warning">
                            <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                            <p>Silakan hubungi administrator untuk mendapatkan akses ke modul
                                <strong>{{ $page }}</strong>.
                            </p>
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
                            <i class="fa fa-thermometer-half"></i> {{ $page }}
                        </h3>
                    </div>
                    <div class="panel-body">
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i>
                            <strong>Informasi:</strong> Halaman ini menampilkan semua stability test yang telah dibuat,
                            dikelompokkan berdasarkan nomor formulasi. Anda dapat menambah stability test baru, melihat detail,
                            atau mengedit data yang sudah ada.
                        </div>

                        <div class="panel-action mb-3" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start;">
                            <div style="display:flex;flex-direction:column;gap:8px;min-width:210px;">
                                @can('create stability')
                                    <a href="{{ route('stability-headers.create') }}" class="btn btn-success">
                                        <i class="fa fa-plus"></i> Buat Stability Test Baru
                                    </a>
                                @endcan

                                <div>
                                    <label for="filterImportStatus" style="font-size:12px; margin-bottom:4px; font-weight:600;">
                                        Sumber Data
                                    </label>
                                    <select id="filterImportStatus" class="form-control input-sm">
                                        <option value="">Semua Data</option>
                                        <option value="1">Data Import</option>
                                        <option value="0">Data Non-Import</option>
                                    </select>
                                </div>
                            </div>
                            @can('export stability')
                                <a href="{{ route('stability-headers.export') }}" class="btn btn-primary">
                                    <i class="fa fa-download"></i> Export Excel
                                </a>
                            @endcan
                            @can('import stability')
                                <div class="btn-group">
                                    <button type="button" class="btn btn-warning dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fa fa-upload"></i> Import <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a href="{{ route('stability-headers.template') }}">
                                                <i class="fa fa-file-excel-o"></i> Download Template
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);" data-toggle="modal" data-target="#modalImportStabtest">
                                                <i class="fa fa-upload"></i> Import Excel
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            @endcan
                        </div>

                        <div class="table-responsive">
                            <table id="stability-headers-table" class="table table-striped table-bordered"
                                style="width:100%; table-layout:fixed;">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="20%">Formulasi</th>
                                        <th width="15%">Request / Data No</th>
                                        <th width="10%">Tanggal Develop</th>
                                        <th width="10%">Minggu Terakhir</th>
                                        <th width="15%">Jadwal Selanjutnya</th>
                                        <th width="13%">Overall Status</th>
                                        @if (auth()->user()->can('edit stability') || auth()->user()->can('delete stability'))
                                            <th width="12%">Action</th>
                                        @endif
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endcannot

    @can('import stability')
        <div class="modal fade" id="modalImportStabtest" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <form id="formImportStabtest" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><i class="fa fa-upload"></i> Import Data Stabtest via Excel</h4>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label>File Excel <span style="color:red;">*</span></label>
                                <input type="file" name="file" id="importStabtestFile" class="form-control" accept=".xlsx,.xls" required>
                                <p class="help-block">
                                    Gunakan file dari <strong>Download Template / Export Excel</strong>.<br>
                                    Sheet: <strong>t_stability_headers</strong>, <strong>t_stability_details</strong>, <strong>t_stability_signoffs</strong>, <strong>t_stability_detail_files</strong>.<br>
                                    Relasi antar sheet memakai <strong>No Stabtest</strong> (bukan id).
                                    <strong>Formula No</strong> harus sudah ada di master formula.
                                    Sheet files hanya metadata; file fisik dicopy manual ke <strong>storage/app/public/</strong> dengan path yang sama.
                                </p>
                            </div>
                            <div id="importStabtestResult" style="display:none; margin-top:10px;"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                            <button type="submit" id="btnImportStabtestSubmit" class="btn btn-warning"><i class="fa fa-upload"></i> Upload & Import</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.dropdown-menu a[data-target="#modalImportStabtest"]').on('click', function() {
                $(this).closest('.dropdown').removeClass('open');
            });

            @if (auth()->user()->can('view stability'))
                const table = $('#stability-headers-table').DataTable({
                    processing: true,
                    serverSide: true,
                    autoWidth: false,
                    searchDelay: 400,
                    ajax: {
                        url: "{{ route('stability-headers.index') }}",
                        data: function(d) {
                            d.is_import = $('#filterImportStatus').val();
                        },
                        error: function(xhr, error, code) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Terjadi kesalahan saat memuat data: ' + xhr.status +
                                    ' ' + xhr.statusText
                            });
                        }
                    },
                    columns: [{
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'formula_info',
                            name: 'formula_info',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'request_info',
                            name: 'request_info',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'dev_date_display',
                            name: 'dev_date',
                            orderable: true,
                            searchable: false
                        },
                        {
                            data: 'current_week_display',
                            name: 'current_week_display',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'next_schedule_display',
                            name: 'next_schedule_display',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'overall_status_display',
                            name: 'overall_status',
                            orderable: true,
                            searchable: false
                        }
                        @if (auth()->user()->can('edit stability') || auth()->user()->can('delete stability'))
                            , {
                                data: 'action',
                                name: 'action',
                                orderable: false,
                                searchable: false
                            }
                        @endif
                    ],
                    order: [],
                    pageLength: 25
                });

                $('#filterImportStatus').on('change', function() {
                    table.ajax.reload();
                });

                @if (auth()->user()->can('delete stability'))
                    // Delete stability test
                    $(document).on('click', '.delete-stability-header', function() {
                        const id = $(this).data('id');

                        Swal.fire({
                            title: 'Hapus Stability Test?',
                            text: 'Stability test ini akan dihapus dan tidak dapat dikembalikan!',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: 'Ya, Hapus!',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    url: "{{ route('stability-headers.destroy', ':id') }}"
                                        .replace(':id', id),
                                    method: 'DELETE',
                                    data: {
                                        _token: '{{ csrf_token() }}'
                                    },
                                    success: function(response) {
                                        table.ajax.reload();
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Terhapus!',
                                            text: response.message,
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                    },
                                    error: function(xhr) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: xhr.responseJSON?.message ||
                                                'Gagal menghapus stability test'
                                        });
                                    }
                                });
                            }
                        });
                    });
                @endif
            @endif

            // Import Excel via AJAX
            $('#formImportStabtest').on('submit', function(e) {
                e.preventDefault();
                var $btn = $('#btnImportStabtestSubmit');
                var $result = $('#importStabtestResult');
                var file = $('#importStabtestFile')[0].files[0];

                if (!file) {
                    $result.removeClass().addClass('alert alert-warning').html('<i class="fa fa-exclamation-circle"></i> Pilih file Excel terlebih dahulu.').show();
                    return;
                }

                var formData = new FormData(this);
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
                $result.hide().removeClass();

                $.ajax({
                    url: "{{ route('stability-headers.import') }}",
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Upload & Import');
                        var cls = res.success ? 'alert alert-success' : 'alert alert-danger';
                        var html = '<i class="fa fa-' + (res.success ? 'check' : 'times') + '-circle"></i> ' + (res.message || 'Import selesai');
                        if (res.errors && res.errors.length) {
                            html += '<br><ul style="margin:5px 0 0 18px;text-align:left;">' +
                                res.errors.slice(0, 10).map(function(err) {
                                    return '<li>' + $('<div>').text(err).html() + '</li>';
                                }).join('') + '</ul>';
                        }
                        $result.removeClass().addClass(cls).html(html).show();
                        if (typeof table !== 'undefined' && res.success) {
                            table.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).html('<i class="fa fa-upload"></i> Upload & Import');
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        else if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        $result.removeClass().addClass('alert alert-danger').html('<i class="fa fa-times-circle"></i> ' + msg).show();
                    }
                });
            });

            $('#modalImportStabtest').on('hidden.bs.modal', function() {
                $('#formImportStabtest')[0].reset();
                $('#importStabtestResult').hide().removeClass();
            });
        });
    </script>
@endpush
