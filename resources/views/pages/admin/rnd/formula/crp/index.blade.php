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
                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:15px;">
                    @can('create customer request price formulas')
                    <a href="{{ route('formulas-crp.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Formulasi CRP
                    </a>
                    @endcan
                    @can('view review customer request price formulas')
                    <a href="{{ route('formulas-crp.reviews.index', ['from' => 'crp']) }}" class="btn btn-info btn-sm" title="Formulasi yang diajukan review oleh tim HPP">
                        <i class="fa fa-check-square-o"></i> Review Formulasi CRP
                        <span class="badge" id="crp-review-badge">{{ $pendingReviewCount }}</span>
                    </a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table id="crp-formulas-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Formulasi / Request</th>
                                <th>Produk &amp; Customer</th>
                                <th>Review RnD</th>
                                <th>Status</th>
                                <th>Tanggal</th>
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
    var table = $('#crp-formulas-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: @json(route('formulas-crp.index')),
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'formula_no_link', name: 'formula_no' },
            { data: 'product_info', name: 'product_name' },
            { data: 'review', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status' },
            { data: 'created_date', name: 'created_at' },
            { data: 'action', orderable: false, searchable: false }
        ],
        order: [[5, 'desc']]
    });

    @can('view review customer request price formulas')
    // Realtime: saat ada review baru/diproses, badge dan daftar ikut ter-update.
    if (window.Echo) {
        Echo.private('crp-reviews').listen('.crp-review.updated', function (e) {
            $('#crp-review-badge').text(e.pending_count);
            table.ajax.reload(null, false);
        });
    }
    @endcan

    function postCrpAction(btn, url, body, successCallback) {
        var originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (! response.ok) throw new Error(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'HTTP ' + response.status));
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
            btn.innerHTML = originalHtml;
        });
    }

    $(document).on('click', '.btn-request-review', function () {
        var btn = this;
        postCrpAction(btn, btn.dataset.url, null);
    });

    $(document).on('click', '.btn-delete-crp', function () {
        var btn = this;
        var originalHtml = btn.innerHTML;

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

            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

            fetch(btn.dataset.url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (! response.ok) throw new Error(data.message || 'HTTP ' + response.status);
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
                btn.innerHTML = originalHtml;
            });
        });
    });
});
</script>
@include('pages.admin.rnd.formula.partials.trial-action-script')
@endpush
