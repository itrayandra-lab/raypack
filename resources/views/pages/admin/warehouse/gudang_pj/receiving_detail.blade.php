@extends('layouts.admin.app')
@section('title', 'Detail Penerimaan - ' . $item->batch_no)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Penerimaan: <strong>{{ $item->batch_no }}</strong></h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-pj.receiving') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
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
                                    <th width="40">
                                        <input type="checkbox" id="check-all">
                                    </th>
                                    <th>No. Dus</th>
                                    <th>ID Dus</th>
                                    <th>Qty (pcs)</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($boxes as $box)
                                <tr>
                                    <td>
                                        <input type="checkbox" name="box_ids[]" value="{{ $box->id }}" class="box-check">
                                    </td>
                                    <td>{{ $box->no_dus ?? '-' }}</td>
                                    <td>{{ $box->id_dus ?? '-' }}</td>
                                    <td>{{ number_format((float) $box->qty_dus, 0, ',', '.') }}</td>
                                    <td>{{ $box->keterangan ?? '-' }}</td>
                                    <td>
                                        <button type="submit" form="form-terima-box-{{ $box->id }}" class="btn btn-xs btn-success" onclick="return confirm('Terima dus {{ $box->no_dus }}?')">
                                            <i class="fa fa-check"></i> Terima
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada dus yang menunggu penerimaan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($boxes->isNotEmpty())
                    <div class="row" style="margin-top:15px;">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-success" id="btn-terima-selected" disabled>
                                <i class="fa fa-check"></i> Terima Dus Terpilih
                            </button>
                        </div>
                    </div>
                    @endif
                </form>

                @foreach($boxes as $box)
                <form id="form-terima-box-{{ $box->id }}" action="{{ route('warehouse.gudang-pj.receiving.terima-box', $box) }}" method="POST" style="display:none;">
                    @csrf
                </form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('#check-all').on('change', function () {
        $('.box-check').prop('checked', $(this).is(':checked'));
        toggleTerimaButton();
    });

    $(document).on('change', '.box-check', function () {
        toggleTerimaButton();
    });

    function toggleTerimaButton() {
        var checked = $('.box-check:checked').length > 0;
        $('#btn-terima-selected').prop('disabled', !checked);
    }

    $('#form-terima-batch').on('submit', function (e) {
        var checked = $('.box-check:checked').length;
        if (checked === 0) {
            alert('Pilih minimal satu dus.');
            e.preventDefault();
            return false;
        }
        return confirm('Terima ' + checked + ' dus yang dipilih?');
    });
});
</script>
@endpush