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
                <div style="margin-bottom:15px;">
                    <a href="{{ $backUrl }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>

                <div class="status-nav-wrapper">
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link review-status-filter" data-status="all">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Semua</span>
                                    <span class="status-count" data-count="all">0</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link review-status-filter" data-status="pending">
                                <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Menunggu RnD</span>
                                    <span class="status-count" data-count="pending">0</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link review-status-filter" data-status="accepted">
                                <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Diterima</span>
                                    <span class="status-count" data-count="accepted">0</span>
                                </div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link review-status-filter" data-status="revision">
                                <span class="status-icon bg-secondary"><i class="fa fa-undo"></i></span>
                                <div class="status-info">
                                    <span class="status-label">Revisi</span>
                                    <span class="status-count" data-count="revision">0</span>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="table-responsive">
                    <table id="crp-reviews-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Formulasi CRP</th>
                                <th>Produk &amp; Customer</th>
                                <th>Diajukan Oleh</th>
                                <th>Tanggal Diajukan</th>
                                <th>Status</th>
                                <th>Catatan Revisi</th>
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

@php
    // Disiapkan di sini: argumen @json yang bersarang bikin parser Blade salah membaca kurung.
    $reviewBaseUrl = route('formulas-crp.reviews.index', array_filter(['from' => request('from')]));
    $initialStatus = in_array(request('status'), ['pending', 'accepted', 'revision'], true) ? request('status') : 'all';
@endphp

@push('scripts')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 10px;
}
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
    min-width: max-content;
}
.status-item {
    flex: 1;
}
.status-link {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.2s ease-in-out;
}
.status-link:hover {
    background: #fcfcfc;
    border-color: #ccc;
}
.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}
.status-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: #fff;
    font-size: 14px;
}
.bg-gray { background-color: #808b96; }
.bg-secondary { background-color: #95a5a6; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}
.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.status-link.active .status-label {
    color: #337ab7;
}
</style>
<script>
$(function () {
    var baseUrl = @json($reviewBaseUrl);
    var initialStatus = @json($initialStatus);

    function reviewUrl(status) {
        if (status === 'all') return baseUrl;
        return baseUrl + (baseUrl.indexOf('?') > -1 ? '&' : '?') + 'status=' + status;
    }

    function markActive(status) {
        $('.review-status-filter').removeClass('active').filter('[data-status="' + status + '"]').addClass('active');
    }

    var table = $('#crp-reviews-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: reviewUrl(initialStatus),
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'formula_no_link', name: 'formula_id', orderable: false },
            { data: 'product_info', name: 'formula_id', orderable: false },
            { data: 'requester', orderable: false },
            { data: 'requested_date', name: 'created_at' },
            { data: 'status_badge', name: 'decision' },
            { data: 'note_text', orderable: false },
            { data: 'action', orderable: false, searchable: false }
        ],
        order: [[4, 'desc']]
    });

    markActive(initialStatus);

    // Setiap respons tabel membawa jumlah per status; angka card ikut diperbarui.
    table.on('xhr', function (e, settings, json) {
        if (! json || ! json.counts) return;
        Object.keys(json.counts).forEach(function (key) {
            $('[data-count="' + key + '"]').text(json.counts[key]);
        });
    });

    $('.review-status-filter').on('click', function () {
        var status = this.dataset.status;
        markActive(status);
        table.ajax.url(reviewUrl(status)).load();
    });

    @can('view review customer request price formulas')
    // Realtime: review baru atau yang baru diproses langsung muncul tanpa refresh.
    if (window.Echo) {
        Echo.private('crp-reviews').listen('.crp-review.updated', function () {
            table.ajax.reload(null, false);
        });
    }
    @endcan

    function postReviewAction(btn, url, body) {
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

    $(document).on('click', '.btn-review-crp', function () {
        var btn = this;
        var url = btn.dataset.url;

        if (btn.dataset.decision === 'accepted') {
            Swal.fire({
                title: 'Terima formulasi CRP ini?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, terima',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                var body = new FormData();
                body.append('decision', 'accepted');
                postReviewAction(btn, url, body);
            });
            return;
        }

        Swal.fire({
            title: 'Catatan revisi',
            input: 'textarea',
            inputPlaceholder: 'Tulis revisi yang diminta',
            showCancelButton: true,
            confirmButtonText: 'Kirim revisi',
            cancelButtonText: 'Batal',
            inputValidator: function (value) {
                if (!value || !value.trim()) return 'Catatan revisi wajib diisi.';
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;
            var body = new FormData();
            body.append('decision', 'revision');
            body.append('note', result.value);
            postReviewAction(btn, url, body);
        });
    });
});
</script>
@endpush
