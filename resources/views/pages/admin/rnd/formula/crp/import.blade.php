@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <p class="text-muted">Import membuat formulasi LCA baru dan tidak mengubah formulasi CRP sumber.</p>
                <div class="table-responsive">
                    <table id="crp-import-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Formulasi CRP</th>
                                <th>No. Request</th>
                                <th>Produk &amp; Customer</th>
                                <th>Trial</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#crp-import-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: @json(route('formulas-crp.import-data')),
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'formula_no', name: 'formula_no' },
            { data: 'request_no', orderable: false, searchable: false },
            { data: 'product_info', name: 'product_name' },
            { data: 'trial_no', name: 'trial_no' },
            { data: 'status', name: 'status' },
            { data: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'asc']]
    });

    $(document).on('click', '.btn-import-crp', function () {
        var btn = this;
        var originalHtml = btn.innerHTML;

        Swal.fire({
            title: 'Import formulasi CRP?',
            text: 'Formulasi LCA baru akan dibuat. Data formulasi CRP tetap tersimpan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Import ke R&D',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

            fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) throw new Error(data.message || 'Import formulasi gagal.');
                    return data;
                });
            })
            .then(function (data) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, timer: 1300, showConfirmButton: false })
                    .then(function () { window.location.href = data.redirect_url; });
            })
            .catch(function (error) {
                Swal.fire('Gagal!', error.message || 'Terjadi kesalahan saat mengimpor formulasi.', 'error');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });
    });
});
</script>
@endpush
