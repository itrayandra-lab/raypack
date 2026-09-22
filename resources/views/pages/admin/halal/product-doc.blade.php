@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-leaf"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless">
                            <tr><td width="35%"><strong>Produk</strong></td><td>: {{ $product->name ?? '-' }}</td></tr>
                            <tr><td><strong>Brand</strong></td><td>: {{ $product->brand->brand_name ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                <hr>

                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-edit"></i> Input Data Halal</h3>
                    </div>
                    <div class="panel-body">
                        @can('update halal produk')
                        <form id="halal-doc-form" method="POST" enctype="multipart/form-data">
                            @csrf

                            <div class="form-group">
                                <label>No. Halal</label>
                                <input type="text" name="no_halal" id="no_halal" class="form-control"
                                       value="{{ $product->no_halal }}"
                                       placeholder="Contoh: 00150123456789">
                                <small class="text-muted"><i class="fa fa-info-circle"></i> Nomor Sertifikat Halal</small>
                            </div>

                            <div class="panel panel-info">
                                <div class="panel-heading" style="padding:6px 10px;">
                                    <strong><i class="fa fa-calendar"></i> Masa Berlaku No. Halal</strong>
                                </div>
                                <div class="panel-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Start Date (dd/mm/yyyy)</label>
                                                <input type="date" name="no_halal_start_date" id="no_halal_start_date" class="form-control" value="{{ $product->halal_start_date ? $product->halal_start_date->format('Y-m-d') : '' }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>End Date (dd/mm/yyyy)</label>
                                                <input type="date" name="no_halal_end_date" id="no_halal_end_date" class="form-control" value="{{ $product->halal_end_date ? $product->halal_end_date->format('Y-m-d') : '' }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label>Attachment/Bukti File</label>
                                        <input type="file" name="no_halal_attachment" id="no_halal_attachment" class="form-control">
                                        @if($product->halal_attachment)
                                            <small class="text-muted"><i class="fa fa-paperclip"></i> File terakhir: <a href="{{ asset('storage/' . $product->halal_attachment) }}" target="_blank">Lihat file</a></small>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="notes" id="notes" class="form-control" rows="2"
                                          placeholder="Catatan atau keterangan tambahan..."></textarea>
                            </div>

                            <div class="form-group" style="margin-top: 10px;">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa fa-save"></i> Simpan Update
                                </button>
                            </div>
                        </form>
                        @else
                        <div class="alert alert-warning" style="margin-bottom:0;">
                            <i class="fa fa-lock"></i> Anda memiliki akses lihat, namun tidak memiliki izin untuk mengupdate data halal produk.
                        </div>
                        @endcan
                    </div>
                </div>

                @include('pages.admin.master_data.products.partials.monitoring-legal-current', ['product' => $product, 'type' => 'halal'])

                <h4 style="font-size:14px;font-weight:700;margin:20px 0 10px;"><i class="fa fa-history"></i> History No. Halal</h4>
                <div id="monitoring-halal-history">
                    <div class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat history...</div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ph-table {
    min-width: 1000px;
}
.ph-table th,
.ph-table td {
    vertical-align: middle;
}
.ph-nowrap {
    white-space: nowrap;
}
.ph-wrap {
    white-space: normal;
    word-break: break-word;
    min-width: 220px;
}
.ph-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}
.ph-page-info {
    font-size: 12px;
    color: #6c757d;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    function loadProductHistory(type, page) {
        const $box = $('#monitoring-' + type + '-history');
        if (!$box.length) return;

        $box.html('<div class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat history...</div>');

        $.get('{{ route("products.monitoring-product-history", [$product->id, ":type"]) }}'.replace(':type', type), { page: page || 1 })
            .done(function(html) {
                $box.html(html);
            })
            .fail(function() {
                $box.html('<div class="text-muted text-center">Gagal memuat history.</div>');
            });
    }

    $(document).on('click', '.ph-pagination a[data-page]', function(e) {
        e.preventDefault();
        const $li = $(this).closest('li');
        if ($li.hasClass('disabled') || $li.hasClass('active')) return;
        const type = $(this).closest('.ph-pagination').data('type');
        loadProductHistory(type, $(this).data('page'));
    });

    loadProductHistory('halal');

    $('#halal-doc-form').on('submit', function(e) {
        e.preventDefault();

        Swal.fire({
            title: 'Konfirmasi',
            text: 'Apakah Anda yakin ingin menyimpan update halal ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            Swal.fire({
                title: 'Menyimpan...',
                text: 'Mohon tunggu',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '{{ route("halal.update-product-doc", $product->id) }}',
                method: 'POST',
                data: new FormData($('#halal-doc-form')[0]),
                processData: false,
                contentType: false,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            html: response.message,
                            timer: 3000,
                            showConfirmButton: true
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Terjadi kesalahan'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Terjadi kesalahan saat menyimpan data';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMessage
                    });
                }
            });
        });
    });
});
</script>
@endpush