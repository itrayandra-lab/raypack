@extends('layouts.admin.app')

@section('title', 'Perhitungan HPP')

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Perhitungan HPP</h3>
            </div>
            <div class="panel-body">
                @can('create hpp calculations')
                    <div style="margin-bottom:12px;">
                        <a class="btn btn-success" href="{{ route('costing.hpp-calculations.create') }}"><i class="fa fa-calculator"></i> Hitung HPP</a>
                    </div>
                @endcan
                <table id="hpp-table" class="table table-bordered table-striped" style="width:100%;">
                    <thead><tr><th>No</th><th>No HPP</th><th>Formulasi</th><th>Produk</th><th>HPP/gram</th><th>Status HPP</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#hpp-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('costing.hpp-calculations.index') }}',
            order: [],
            pageLength: 25,
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'hpp_no_display', name: 'hpp_no' },
                { data: 'formula_number', name: 'formula_number' },
                { data: 'product_name', orderable: false },
                { data: 'price_display', name: 'final_price_per_gram', searchable: false },
                { data: 'status_label', name: 'status', searchable: false },
                { data: 'tanggal', name: 'created_at', searchable: false },
                { data: 'action', orderable: false, searchable: false, className: 'text-nowrap' }
            ]
        });

        $(document).on('submit', '.hpp-delete-form', function (e) {
            e.preventDefault();

            const form = this;

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Data yang dihapus tidak dapat dikembalikan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
