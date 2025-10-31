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
                    @can('create request sample')
                        <a href="{{ route('request-samples.create') }}" class="btn btn-success btn-sm" id="add-data">
                            <i class="fa fa-plus"></i> <span>Tambah Data</span>
                        </a>
                    @endcan
                </div>

                <table id="table-list" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Code</th>
                            <th>Customer</th>
                            <th>Brand</th>
                            <th>Product Name</th>
                            <th>Tanggal Dibuat</th>
                            <th>Status</th>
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
        const table = $('#table-list').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('request-samples.listRnd') }}',
            columns: [
                {
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    width: '5%'
                },
                {
                    data: 'code',
                    name: 'code',
                    render: function (data, type, row) {
                        return '<a href="' + row.show_url + '" class="text-primary font-weight-bold">' + data + '</a>';
                    }
                },
                {
                    data: 'customer_id',
                    name: 'customer.name'
                },
                {
                    data: 'brand_id',
                    name: 'brand.name'
                },
                {
                    data: 'product_name',
                    name: 'product_name'
                },
                {
                    data: 'created_at_text',
                    name: 'created_at_text'
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: true,
                    searchable: true
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    width: '10%'
                }
            ],
            order: [[5, 'desc']],
            pageLength: 25,
            responsive: true,
            language: {
                processing: "Memuat data...",
                emptyTable: "Tidak ada data request sample",
                zeroRecords: "Tidak ditemukan data yang cocok"
            }
        });

        $('body').on('click', '.delete-form button', function (e) {
            e.preventDefault();
            const form = $(this).closest('form');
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
                    form.submit();
                }
            });
        });
    });
</script>
@endpush