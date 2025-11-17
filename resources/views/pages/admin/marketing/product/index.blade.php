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
                <div class="panel-action">
                    @can('create product')
                        <a href="{{ route('product.create') }}" class="btn btn-success btn-sm" id="add-data">
                            <i class="fa fa-plus"></i> <span>Tambah Data</span>
                        </a>
                    @endcan
                </div>

                <table id="table-list" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Produk</th>
                            <th>Merek</th>
                            <th>Formulasi</th>
                            <th>Berat Bersih</th>
                            <th>No. Notifikasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        const table = $('#table-list').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('product.index') }}',
            columns: [
                {
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    width: '5%'
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'brand',
                    name: 'brand.name'
                },
                {
                    data: 'formulation',
                    name: 'formulation.code'
                },
                {
                    data: 'net_weights',
                    name: 'net_weights',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'notification_number',
                    name: 'notification_number'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    width: '10%'
                }
            ],
            order: [[1, 'asc']],
            pageLength: 25,
            responsive: true,
            language: {
                processing: "Memuat data...",
                emptyTable: "Tidak ada data produk",
                zeroRecords: "Tidak ditemukan data yang cocok"
            }
        });

        $('body').on('submit', '.delete-form', function (e) {
            e.preventDefault();
            const form = $(this);
            const url = form.attr('action');

            Swal.fire({
                title: 'Yakin ingin menghapus?',
                text: "Data akan dihapus permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: form.serialize(),
                        success: function(response) {
                            Swal.fire(
                                'Dihapus!',
                                response.message || 'Data berhasil dihapus.',
                                'success'
                            );
                            table.ajax.reload();
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Gagal!',
                                'Terjadi kesalahan saat menghapus data.',
                                'error'
                            );
                        }
                    });
                }
            });
        });
    });
</script>
@endpush