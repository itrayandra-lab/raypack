@extends('layouts.admin.app')

@section('title', 'Quotation')

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Quotation</h3>
            </div>
            <div class="panel-body">
                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
                    @can('create quotations')
                        <a class="btn btn-success" href="{{ route('costing.quotations.create') }}"><i class="fa fa-plus"></i> Buat Quotation</a>
                    @endcan
                    @can('view price requests')
                        <a class="btn btn-default" href="{{ route('costing.price-requests.index') }}" title="Permintaan harga yang belum punya penawaran harga">
                            <i class="fa fa-list"></i> Permintaan Harga
                            <span class="badge">{{ $pendingPriceRequestCount }}</span>
                        </a>
                    @endcan
                </div>
                <table id="quotations-table" class="table table-bordered table-striped" style="width:100%;">
                    <thead><tr><th>No</th><th>No Quotation</th><th>Customer</th><th>Jumlah Produk</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        const table = $('#quotations-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('costing.quotations.index') }}',
            order: [],
            pageLength: 25,
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'label', name: 'quotation_no' },
                { data: 'customer_name', orderable: false },
                { data: 'items_count', searchable: false },
                { data: 'status_label', name: 'status' },
                { data: 'tanggal', name: 'created_at', searchable: false },
                { data: 'action', orderable: false, searchable: false, className: 'text-nowrap' }
            ]
        });

        // Hapus quotation via AJAX (alert hapus seragam sesuai Aturan 1)
        $('#quotations-table').on('click', '.btn-delete-quotation', function () {
            const btn = this;
            const url = btn.dataset.url;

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
                if (!result.isConfirmed) return;

                const original = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

                fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(function (response) {
                    return response.json().catch(function () { return {}; }).then(function (data) {
                        if (!response.ok) throw new Error(data.message || 'HTTP ' + response.status);
                        return data;
                    });
                })
                .then(function (data) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
                    table.ajax.reload(null, false);
                })
                .catch(function (error) {
                    Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.innerHTML = original;
                });
            });
        });
    });
</script>
@endpush
