@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')

@cannot('view hki')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-danger">
            <strong>Akses Ditolak!</strong> Anda tidak memiliki izin untuk melihat halaman ini.
        </div>
    </div>
</div>
@else

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-certificate"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create hki')
                    <a href="{{ route('registration.hki.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Pengajuan HKI</span>
                    </a>
                    @endcan
                </div>

                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Pastikan Brand sudah dibuat terlebih dahulu sebelum melakukan pengajuan HKI.
                </div>

                <table id="hki-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="4%">No</th>
                            <th width="12%">Tanggal</th>
                            <th width="22%">Brand & Customer</th>
                            <th width="18%">Kontak</th>
                            <th width="24%">Kelas HKI</th>
                            <th width="20%">Aksi</th>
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
    @can('view hki')
    const table = $('#hki-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('registration.hki.index') }}",
            type: 'GET',
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data'
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'created_at_info', name: 'created_at_info', orderable: false, searchable: false },
            { data: 'brand_info', name: 'brand_info', orderable: false, searchable: false },
            { data: 'contact_info', name: 'contact_info', orderable: false, searchable: false },
            { data: 'class_info', name: 'class_info', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: []
    });

    $(document).on('click', '.delete-hki', function(e) {
        e.preventDefault();
        const hkiId = $(this).data('id');

        Swal.fire({
            title: 'Hapus Pengajuan HKI?',
            text: 'Data pengajuan beserta kelas dan dokumennya akan dihapus permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/registration/hki') }}/" + hkiId,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            table.ajax.reload();
                            Swal.fire('Terhapus!', response.message, 'success');
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus data', 'error');
                    }
                });
            }
        });
    });
    @endcan
});
</script>
@endpush
