@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $pi = $box->productionItem;
    $prod = $pi?->production;
    $sekunder = $box->sekunderJob;
    $uomSymbol = $prod?->uom?->symbol ?? 'gr';

    $statusQcMap = [
        'check_qc' => ['label' => 'Check QC', 'class' => 'label-warning'],
        'qc_pass'  => ['label' => 'QC Release',  'class' => 'label-success'],
        'qc_fail'  => ['label' => 'Ditolak',  'class' => 'label-danger'],
        'karantina'  => ['label' => 'Karantina',  'class' => 'label-info'],
    ];
    $statusGudangMap = [
        'draft'   => ['label' => 'Draft',   'class' => 'label-default'],
        'dikirim' => ['label' => 'Dikirim', 'class' => 'label-primary'],
    ];
    $sql = $statusQcMap[$box->qc_status] ?? ['label' => '-', 'class' => 'label-default'];
    $sgl = $statusGudangMap[$box->warehouse_status] ?? ['label' => '-', 'class' => 'label-default'];
    $canUpdate = auth()->user()->can('ppic.produksi.update');
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $pageTitle }}</h3>
                <div style="float:right;margin-top:-22px;">
                    <a href="{{ route('ppic.sekunder.packing-result') }}" class="btn btn-default btn-xs"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr><th style="width:180px;">ID Dus</th><td>{{ $box->box_code }}</td></tr>
                            <tr><th>No Dus</th><td>{{ $box->box_number }}</td></tr>
                            <tr><th>Produk</th><td>{{ $box->product_name }}</td></tr>
                            <tr><th>No Batch</th><td>{{ $box->batch_number }}</td></tr>
                            <tr><th>Qty</th><td>{{ number_format((float)$box->total_units, 0, ',', '.') }} pcs</td></tr>
                            <tr>
                                <th>Packaging</th>
                                <td>
                                    @if($box->packaging_type === 'inner_box')
                                    <span class="label label-info">Inner Box</span>
                                    @else
                                    <span class="label label-default">Direct</span>
                                    @endif
                                    <div class="text-muted" style="font-size:11px;">{{ $box->packaging_summary }}</div>
                                </td>
                            </tr>
                            <tr><th>Keterangan</th><td>{{ $box->remarks ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr>
                                <th style="width:180px;">Status QC</th>
                                <td>
                                    <span class="label {{ $sql['class'] }}" id="current-qc-status">{{ $sql['label'] }}</span>
                                    @if($canUpdate)
                                    <div style="margin-top:6px;">
                                        <button type="button" class="btn btn-success btn-xs btn-qc" data-status="qc_pass" data-url="{{ route('ppic.sekunder.packing-result.qc-update', $box->id) }}"><i class="fa fa-check"></i> QC Release</button>
                                        <button type="button" class="btn btn-info btn-xs btn-qc" data-status="karantina" data-url="{{ route('ppic.sekunder.packing-result.qc-update', $box->id) }}"><i class="fa fa-exclamation-triangle"></i> Dikarantina</button>
                                        <button type="button" class="btn btn-danger btn-xs btn-qc" data-status="qc_fail" data-url="{{ route('ppic.sekunder.packing-result.qc-update', $box->id) }}"><i class="fa fa-times"></i> Ditolak</button>
                                    </div>
                                    @endif
                                </td>
                            </tr>
                            <tr><th>Status Gudang</th><td><span class="label {{ $sgl['class'] }}">{{ $sgl['label'] }}</span></td></tr>
                            @if($prod)
                            <tr><th>Netto</th><td>{{ number_format((float)$prod->netto, 0, ',', '.') }} {{ $uomSymbol }}</td></tr>
                            @endif
                            @if($sekunder)
                            <tr><th>Jenis Dus</th><td>{{ $sekunder->jenis_dus ?? '-' }}</td></tr>
                            <tr><th>Qty per Dus</th><td>{{ $sekunder->qty_per_dus ?? '-' }} pcs</td></tr>
                            @endif
                            <tr><th>Dibuat Oleh</th><td>{{ $box->creator?->name ?? '-' }}</td></tr>
                            <tr><th>Tgl. Buat</th><td>{{ $box->created_at ? $box->created_at->format('d/m/Y H:i') : '-' }}</td></tr>
                            @if($box->updated_at && $box->updated_at != $box->created_at)
                            <tr><th>Terakhir Update</th><td>{{ $box->updated_at->format('d/m/Y H:i') }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('.btn-qc').on('click', function () {
        var btn = $(this);
        var status = btn.data('status');
        var url = btn.data('url');

        Swal.fire({
            title: 'Ubah Status QC?',
            text: 'Yakin ingin mengubah status QC menjadi ' + btn.text().trim() + '?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Ubah',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        qc_status: status
                    },
                    dataType: 'json',
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Status QC berhasil diperbarui.', showConfirmButton: false, timer: 1500 });
                        setTimeout(function () { location.reload(); }, 1500);
                    },
                    error: function (xhr) {
                        var msg = 'Gagal memperbarui status QC';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonText: 'OK' });
                    }
                });
            }
        });
    });
});
</script>
@endpush