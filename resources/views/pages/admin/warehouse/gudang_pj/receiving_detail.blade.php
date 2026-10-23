@extends('layouts.admin.app')
@section('title', 'Detail Penerimaan - ' . $item->batch_no)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Penerimaan: <strong>{{ $item->batch_no }}</strong></h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                @php
                    $produkLabel = optional(optional(optional($item->production)->product)->brand)->brand_name
                        . ' ' . optional(optional($item->production)->product)->name
                        . (optional($item->production)->netto ? ' ' . (floatval($item->production->netto) == intval($item->production->netto) ? number_format(floatval($item->production->netto), 0, ',', '.') : rtrim(rtrim(number_format(floatval($item->production->netto), 3, ',', '.'), '0'), ',')) . optional(optional($item->production)->uom)->symbol : '');
                @endphp
                <p><strong>Produk:</strong> {{ $produkLabel }}</p>

                <form id="form-terima-batch" action="{{ route('warehouse.gudang-pj.receiving.terima-batch') }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped">
                            <thead>
                                <tr>
                                    <th class="check-cell">
                                        <label class="pj-check" title="Pilih semua">
                                            <input type="checkbox" id="check-all">
                                            <span></span>
                                        </label>
                                    </th>
                                    <th>No. Dus</th>
                                    <th>ID Dus</th>
                                    <th>Qty (pcs)</th>
                                    <th>Packaging</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($boxes as $box)
                                <tr>
                                    <td class="check-cell">
                                        <label class="pj-check">
                                            <input type="checkbox" name="box_ids[]" value="{{ $box->id }}" class="box-check">
                                            <span></span>
                                        </label>
                                    </td>
                                    <td>{{ $box->box_number ?? '-' }}</td>
                                    <td>{{ $box->box_code ?? '-' }}</td>
                                    <td>{{ number_format((float) $box->total_units, 0, ',', '.') }}</td>
                                    <td>
                                        @if($box->packaging_type === 'inner_box')
                                        <span class="label label-info">Inner Box</span>
                                        <div class="text-muted" style="font-size:11px;">{{ $box->packaging_summary }}</div>
                                        @else
                                        <span class="label label-default">Direct</span>
                                        @endif
                                    </td>
                                    <td>{{ $box->remarks ?? '-' }}</td>
                                    <td>
                                        @can('gudang-pj.receiving.receive')
                                        <button type="button" class="btn btn-xs btn-success btn-terima-box" data-form="form-terima-box-{{ $box->id }}" data-dus="{{ $box->box_number }}">
                                            <i class="fa fa-check"></i> Terima
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Tidak ada dus yang menunggu penerimaan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($boxes->isNotEmpty())
                    @can('gudang-pj.receiving.receive')
                    <div class="row" style="margin-top:15px;">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-success" id="btn-terima-selected" disabled>
                                <i class="fa fa-check"></i> Terima Dus Terpilih
                            </button>
                        </div>
                    </div>
                    @endcan
                    @endif
                </form>

                @foreach($boxes as $box)
                <form id="form-terima-box-{{ $box->id }}" action="{{ route('warehouse.gudang-pj.receiving.terima-box', $box) }}" method="POST" style="display:none;">
                    @csrf
                </form>
                @endforeach

                <div style="margin-top:15px;">
                    <a href="{{ route('warehouse.gudang-pj.receiving') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .check-cell { width: 52px; padding: 4px !important; text-align: center; vertical-align: middle !important; cursor: pointer; }
    .pj-check { display: block; position: relative; width: 100%; min-height: 30px; margin: 0; cursor: pointer; }
    .pj-check input[type="checkbox"] { position: absolute; left: 0; top: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; z-index: 2; }
    .pj-check span { position: absolute; left: 50%; top: 50%; width: 22px; height: 22px; transform: translate(-50%, -50%); background: #fff; border: 2px solid #cbd2d9; border-radius: 5px; transition: all .15s ease; }
    .pj-check span::after { content: ''; position: absolute; display: none; left: 6px; top: 2px; width: 6px; height: 11px; border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg); }
    .pj-check:hover span { border-color: #03a9f4; }
    .pj-check input:checked + span { background: #03a9f4; border-color: #03a9f4; }
    .pj-check input:checked + span::after { display: block; }
    .pj-check input:indeterminate + span { background: #03a9f4; border-color: #03a9f4; }
    .pj-check input:indeterminate + span::after { display: block; width: 10px; height: 0; left: 4px; top: 8px; border-width: 0 0 2px 0; transform: none; }
    tr.row-checked > td { background-color: #eef7fe !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    $('#check-all').on('change', function () {
        $('.box-check').prop('checked', $(this).is(':checked'));
        refreshChecked();
    });

    $(document).on('change', '.box-check', function () {
        refreshChecked();
    });

    function refreshChecked() {
        var total = $('.box-check').length;
        var checked = $('.box-check:checked').length;

        $('#btn-terima-selected').prop('disabled', checked === 0);

        var $all = $('#check-all');
        $all.prop('checked', checked > 0 && checked === total);
        $all.prop('indeterminate', checked > 0 && checked < total);

        $('.box-check').each(function () {
            $(this).closest('tr').toggleClass('row-checked', $(this).is(':checked'));
        });
    }

    refreshChecked();

    $('#form-terima-batch').on('submit', function (e) {
        e.preventDefault();

        var checked = $('.box-check:checked').length;
        if (checked === 0) {
            Swal.fire({ icon: 'warning', title: 'Belum Ada Dus Dipilih', text: 'Pilih minimal satu dus terlebih dahulu.' });
            return false;
        }

        Swal.fire({
            icon: 'question',
            title: 'Terima Dus Terpilih?',
            html: '<strong>' + checked + '</strong> dus akan diterima dan masuk ke stok Gudang Jadi.',
            showCancelButton: true,
            confirmButtonText: '<i class="fa fa-check"></i> Ya, Terima',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#01ba9a',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (result) {
            if (result.isConfirmed) {
                submitTerima($('#form-terima-batch'));
            }
        });
    });

    $(document).on('click', '.btn-terima-box', function () {
        var $btn = $(this);
        var dus = $btn.data('dus');

        Swal.fire({
            icon: 'question',
            title: 'Terima Dus ' + dus + '?',
            html: 'Dus <strong>' + dus + '</strong> akan diterima dan masuk ke stok Gudang Jadi.',
            showCancelButton: true,
            confirmButtonText: '<i class="fa fa-check"></i> Ya, Terima',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#01ba9a',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (result) {
            if (result.isConfirmed) {
                submitTerima($('#' + $btn.data('form')));
            }
        });
    });

    function submitTerima($form) {
        Swal.fire({
            title: 'Memproses...',
            html: 'Dus sedang diterima, mohon tunggu.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: function () { Swal.showLoading(); }
        });

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: res.message || 'Dus berhasil diterima.',
                    showConfirmButton: false,
                    timer: 1500
                }).then(function () {
                    window.location.reload();
                });
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan server.';
                Swal.fire({ icon: 'error', title: 'Gagal!', text: msg });
            }
        });
    }
});
</script>
@endpush