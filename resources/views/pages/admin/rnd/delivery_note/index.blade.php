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
                    @can('create delivery-note-rnd')
                        <a href="{{ route('rnd-delivery-note.create') }}" class="btn btn-success btn-sm" id="add-data">
                            <i class="fa fa-plus"></i> <span>Tambah Data</span>
                        </a>
                    @endcan
                </div>

                <table id="table-list" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Delivery Number</th>
                            <th>Customer</th>
                            <th>Tanggal</th>
                            <th>Feedback</th>
                            <th>Notifikasi</th>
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
            ajax: '{{ route('rnd-delivery-note.index') }}',
            columns: [
                {
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    width: '5%'
                },
                {
                    data: 'delivery_number',
                    name: 'delivery_number'
                },
                {
                    data: 'customer_name',
                    name: 'customer.name'
                },
                {
                    data: 'date',
                    name: 'date'
                },
                {
                    data: 'feedback',
                    name: 'feedback'
                },
                {
                    data: 'notif_system',
                    name: 'notif_system',
                    orderable: false,
                    searchable: true
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    width: '15%' 
                }
            ],
            order: [[3, 'desc']], 
            pageLength: 25,
            responsive: true,
            language: {
                processing: "Memuat data...",
                emptyTable: "Tidak ada data delivery note",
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