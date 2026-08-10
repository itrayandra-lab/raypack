@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $uomSymbol = $prod?->uom?->symbol ?? $check?->uom?->symbol ?? 'gr';
    $prodUom = in_array($uomSymbol, ['kg', 'L']) ? $uomSymbol : 'gr';
    $produkName = ($product ? ($product->brand->brand_name ?? '') . ' ' . $product->name . ' ' . $fmt($prod?->netto ?? 0) . ' ' . $uomSymbol : '-');
    $fmtVisco = function ($vs) use ($fmt) {
        return [
            'rotor' => $vs->rotor !== null && $vs->rotor !== '' ? $fmt($vs->rotor) : '',
            'revs' => $vs->revs !== null && $vs->revs !== '' ? $fmt($vs->revs) : '',
            'angle' => $vs->angle !== null && $vs->angle !== '' ? $fmt($vs->angle) : '',
            'visko' => $vs->visko !== null && $vs->visko !== '' ? $fmt($vs->visko) : '',
        ];
    };
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $page }}</h3></div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
                @endif

                {{-- Info Produksi --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <tr><th style="width:160px;">No Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                    <tr><th>Produk</th><td><strong>{{ $produkName }}</strong></td></tr>
                                    <tr><th>No Formula</th><td>{{ $formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $prodUom }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <tr><th style="width:160px;">Operator Mixing</th><td>{{ $mixing->operator?->name ?? '-' }}</td></tr>
                                    <tr><th>Selesai Mixing</th><td>{{ $mixing->completed_at ? date('d/m/Y', strtotime($mixing->completed_at)) : '-' }}</td></tr>
                                    <tr><th>Riwayat QC</th><td>{{ $qcHistory->count() > 0 ? $qcHistory->count() . 'x pengecekan' : 'Belum ada' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $hasFinalizedQc = $mixing->qc && !in_array($mixing->qc->status, ['draft', 'pending']);
                @endphp

                {{-- Hasil QC Mixing Terakhir --}}
                @if($hasFinalizedQc)
                    @php $qcDisplay = $mixing->qc; @endphp
                    <div class="panel panel-success">
                        <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-check-circle"></i> Hasil QC Mixing Terakhir</h4></div>
                        <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <tr><th style="width:160px;">No. QC</th><td>{{ $qcDisplay->qc_no }}</td></tr>
                                    <tr><th>Quantity Sampel</th><td>{{ $fmt($qcDisplay->quantity_sample ?? 0) }} {{ $qcDisplay->uom ?? '-' }}</td></tr>
                                    <tr><th>Kondisi</th><td>{{ $qcDisplay->kondisi ?? '-' }}</td></tr>
                                    <tr><th>Aging</th><td>{{ $qcDisplay->aging ?? '-' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <tr><th style="width:160px;">Treatment</th><td>{{ $qcDisplay->treatment ?? '-' }}</td></tr>
                                    <tr><th>Note</th><td>{{ $qcDisplay->note ?? '-' }}</td></tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            @php
                                                $qcStatusLabels = ['pending' => 'label-warning', 'diterima' => 'label-success', 'ditolak' => 'label-danger', 'revisi' => 'label-warning'];
                                                $qsl = $qcStatusLabels[$qcDisplay->status] ?? 'label-default';
                                            @endphp
                                            <span class="label {{ $qsl }}">{{ strtoupper($qcDisplay->status) }}</span>
                                        </td>
                                    </tr>
                                    <tr><th>Diperiksa Oleh</th><td>{{ $qcDisplay->checker?->name ?? '-' }} {{ $qcDisplay->checked_at ? '(' . $qcDisplay->checked_at->format('d/m/Y H:i') . ')' : '' }}</td></tr>
                                </table>
                            </div>
                        </div>

                            @if($qcDisplay->items->isNotEmpty())
                            <h5>Detail Pengecekan</h5>
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th style="width:30px;">No</th>
                                        <th>Point Pengecekan</th>
                                        <th>Standar</th>
                                        <th>Hasil</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($qcDisplay->items as $i => $qi)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $qi->point_pengecekan }}</td>
                                        <td>{{ $qi->standar ?? '-' }}</td>
                                        <td>
                                            {{ $qi->hasil ?? '-' }}
                                            @if($qi->viscoSamples->isNotEmpty())
                                            <button type="button" class="btn btn-xs btn-default visco-detail-btn" data-samples='{{ json_encode($qi->viscoSamples->map($fmtVisco)->values()->all(), JSON_HEX_APOS | JSON_HEX_QUOT) }}'>
                                                <i class="fa fa-eye"></i> Detail Visco
                                            </button>
                                            @endif
                                        </td>
                                        <td>
                                            @if($qi->status === 'sesuai')
                                                <span class="label label-success">Sesuai</span>
                                            @elseif($qi->status === 'tidak_sesuai')
                                                <span class="label label-danger">Tidak Sesuai</span>
                                            @else
                                                <span class="label label-default">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                        </div>
                    </div>
                @else
                    @if($activeQc)
                        {{-- Hasil Pengecekan QC (Draft/Pending) --}}
                        <div class="panel panel-warning">
                            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-pencil-square-o"></i> Hasil Pengecekan QC ({{ $activeQc->status === 'draft' ? 'Draft' : 'Ditunda' }})</h4></div>
                            <div class="panel-body">
                                <table class="table table-bordered" style="width:auto;">
                                    <tr><th style="width:160px;">No. QC</th><td>{{ $activeQc->qc_no ?? '-' }}</td></tr>
                                    <tr><th>Quantity Sampel</th><td>{{ $fmt($activeQc->quantity_sample ?? 0) }} {{ $activeQc->uom ?? '-' }}</td></tr>
                                    <tr><th>Kondisi</th><td>{{ $activeQc->kondisi ?? '-' }}</td></tr>
                                    <tr><th>Aging</th><td>{{ $activeQc->aging ?? '-' }}</td></tr>
                                    <tr><th>Treatment</th><td>{{ $activeQc->treatment ?? '-' }}</td></tr>
                                    <tr><th>Note</th><td>{{ $activeQc->note ?? '-' }}</td></tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            <span class="label {{ $activeQc->status === 'draft' ? 'label-default' : 'label-warning' }}">{{ strtoupper($activeQc->status) }}</span>
                                        </td>
                                    </tr>
                                </table>

                                @if($activeQc->items->isNotEmpty())
                                <h5>Detail Pengecekan</h5>
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">No</th>
                                            <th>Point Pengecekan</th>
                                            <th>Standar</th>
                                            <th>Hasil</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($activeQc->items as $i => $qi)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $qi->point_pengecekan }}</td>
                                            <td>{{ $qi->standar ?? '-' }}</td>
                                            <td>
                                                {{ $qi->hasil ?? '-' }}
                                                @if($qi->viscoSamples->isNotEmpty())
                                                <button type="button" class="btn btn-xs btn-default visco-detail-btn" data-samples='{{ json_encode($qi->viscoSamples->map($fmtVisco)->values()->all(), JSON_HEX_APOS | JSON_HEX_QUOT) }}'>
                                                    <i class="fa fa-eye"></i> Detail Visco
                                                </button>
                                                @endif
                                            </td>
                                            <td>
                                                @if($qi->status === 'sesuai')
                                                    <span class="label label-success">Sesuai</span>
                                                @elseif($qi->status === 'tidak_sesuai')
                                                    <span class="label label-danger">Tidak Sesuai</span>
                                                @else
                                                    <span class="label label-default">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> Belum ada hasil QC untuk batch <strong>{{ $item->batch_no }}</strong>.
                            @if(auth()->user()->can('ppic.produksi.update'))
                                <a href="{{ route('ppic.mixing-qc.check', $item->id) }}" class="alert-link">Mulai cek QC</a>.
                            @endif
                        </div>
                    @endif
                @endif

                <a href="{{ route('ppic.mixing-qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                @if(auth()->user()->can('ppic.produksi.update') && in_array($mixing->status, ['check_qc', 'revisi', 'pending', 'diterima', 'ditolak']))
                    @if($hasFinalizedQc)
                        <a href="{{ route('ppic.mixing-qc.check', $item->id) }}" class="btn btn-primary"><i class="fa fa-wrench"></i> Edit Hasil QC</a>
                    @else
                        <a href="{{ route('ppic.mixing-qc.check', $item->id) }}" class="btn btn-primary"><i class="fa fa-edit"></i> Cek QC</a>
                    @endif
                @endif

                {{-- Riwayat QC Sebelumnya --}}
                @if($qcHistory->isNotEmpty())
                <hr>
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Pengecekan QC</h4></div>
                    <div class="panel-body">
                        <div class="panel-group" id="qc-history-accordion" role="tablist" aria-multiselectable="true">
                        @foreach($qcHistory as $round)
                        <div class="panel panel-{{ $round->status === 'diterima' ? 'success' : ($round->status === 'revisi' ? 'warning' : 'danger') }}">
                            <div class="panel-heading" role="tab" style="cursor:pointer;border-radius:0;" data-toggle="collapse" data-parent="#qc-history-accordion" data-target="#qc-round-{{ $round->qc_round }}" aria-expanded="false">
                                <h4 class="panel-title">
                                    <i class="fa fa-chevron-circle-down"></i>
                                    <strong>Round #{{ $round->qc_round }}</strong> &mdash;
                                    No. QC: {{ $round->qc_no }} &mdash;
                                    Status: <span class="label label-{{ $round->status === 'diterima' ? 'success' : ($round->status === 'revisi' ? 'warning' : 'danger') }}">{{ strtoupper($round->status) }}</span>
                                    &mdash; {{ $round->checked_at ? date('d/m/Y H:i', strtotime($round->checked_at)) : '-' }}
                                </h4>
                            </div>
                            <div id="qc-round-{{ $round->qc_round }}" class="panel-collapse collapse" role="tabpanel">
                                <div class="panel-body">
                                    @if($round->catatan)
                                    <p><strong>Catatan QC:</strong> {{ $round->catatan }}</p>
                                    @endif
                                    @if($round->items->isNotEmpty())
                                    <table class="table table-bordered table-striped" style="margin-bottom:0;">
                                        <thead>
                                            <tr>
                                                <th style="width:30px;">No</th>
                                                <th>Point Pengecekan</th>
                                                <th>Standar</th>
                                                <th>Hasil</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($round->items as $ri => $qi)
                                            <tr>
                                                <td>{{ $ri + 1 }}</td>
                                                <td>{{ $qi->point_pengecekan }}</td>
                                                <td>{{ $qi->standar ?? '-' }}</td>
                                                <td>
                                                    {{ $qi->hasil ?? '-' }}
                                                    @if(method_exists($qi, 'viscoSamples') && $qi->viscoSamples->isNotEmpty())
                                                    <button type="button" class="btn btn-xs btn-default visco-detail-btn" data-samples='{{ json_encode($qi->viscoSamples->map($fmtVisco)->values()->all(), JSON_HEX_APOS | JSON_HEX_QUOT) }}'>
                                                        <i class="fa fa-eye"></i> Detail Visco
                                                    </button>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($qi->status === 'sesuai')
                                                        <span class="label label-success">Sesuai</span>
                                                    @elseif($qi->status === 'tidak_sesuai')
                                                        <span class="label label-danger">Tidak Sesuai</span>
                                                    @else
                                                        <span class="label label-default">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
{{-- Modal Detail Visco --}}
<div class="modal fade" id="viscoDetailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-flask"></i> Detail Data Viscositas</h4>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Rotor</th>
                                <th>Revs</th>
                                <th>Angle (%)</th>
                                <th>Visko (mPa.s)</th>
                            </tr>
                        </thead>
                        <tbody id="visco-detail-body"></tbody>
                    </table>
                </div>
                <div style="margin-top:12px;font-size:16px;font-weight:bold;">
                    Rata-rata Visko: <span id="visco-detail-avg">-</span> mPa.s
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function formatViscoNumber(num) {
    var s = num.toFixed(3).replace(/0+$/, '');
    if (s.charAt(s.length - 1) === '.') {
        s = s.slice(0, -1);
    }
    var parts = s.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.length > 1 ? parts[0] + ',' + parts[1] : parts[0];
}

function showViscoDetail(samples) {
    var $body = $('#visco-detail-body');
    $body.empty();
    var total = 0, count = 0;
    if (samples && samples.length) {
        $.each(samples, function(i, s) {
            var v = parseFloat(String(s.visko || '').replace(/\./g, '').replace(',', '.'));
            if (!isNaN(v) && v > 0) {
                total += v;
                count++;
            }
            $body.append('<tr>' +
                '<td>' + (i + 1) + '</td>' +
                '<td>' + (s.rotor || '-') + '</td>' +
                '<td>' + (s.revs || '-') + '</td>' +
                '<td>' + (s.angle || '-') + '</td>' +
                '<td>' + (s.visko || '-') + '</td>' +
            '</tr>');
        });
    }
    $('#visco-detail-avg').text(count > 0 ? formatViscoNumber(total / count) : '-');
    $('#viscoDetailModal').modal('show');
}

$(document).ready(function() {
    $(document).on('click', '.visco-detail-btn', function() {
        showViscoDetail($(this).data('samples') || []);
    });
});
</script>
@endpush
