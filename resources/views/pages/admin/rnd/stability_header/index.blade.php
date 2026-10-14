@extends('layouts.admin.app')
@section('title', $page)
@section('content')

    @cannot('view stability headers')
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

                        <div class="panel-action mb-3">
                            @can('create stability headers')
                                <a href="{{ route('stability-headers.create') }}" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Buat Stability Test Baru
                                </a>
                            @endcan
                        </div>

                        <table id="stability-headers-table" class="table table-striped table-bordered dt-responsive nowrap"
                            style="width:100%">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="18%">Formulasi</th>
                                    <th width="15%">Request / Data No</th>
                                    <th width="10%">Tanggal Develop</th>
                                    <th width="10%">Minggu Terakhir</th>
                                    <th width="14%">Jadwal Selanjutnya</th>
                                    <th width="13%">Overall Status</th>
                                    @if (auth()->user()->can('edit stability headers') || auth()->user()->can('delete stability headers'))
                                        <th width="12%">Action</th>
                                    @endif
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
        $(document).ready(function() {
            @if (auth()->user()->can('view stability headers'))
                const table = $('#stability-headers-table').DataTable({
                    processing: true,
                    serverSide: true,
                    searchDelay: 400,
                    ajax: {
                        url: "{{ route('stability-headers.index') }}",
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
                        @if (auth()->user()->can('edit stability headers') || auth()->user()->can('delete stability headers'))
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

                @if (auth()->user()->can('delete stability headers'))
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
        });
    </script>
@endpush
