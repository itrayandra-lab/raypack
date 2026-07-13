@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $prod = $item->production;
    $uomSymbol = $prod?->uom?->symbol ?? 'gr';
    $canEdit = auth()->user()->can('ppic.produksi.update');
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $pageTitle }}</h3>
            </div>
            <div class="panel-body">

                <a href="{{ route('ppic.filling.index') }}" class="btn btn-default" style="margin-bottom:15px;">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('info') }}
                    </div>
                @endif

                {{-- Info Produksi --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">No. Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                                    <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                                    <tr><th>No. Formula</th><td>{{ $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Netto Label</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Operator</th><td>{{ $filling->operators_text ?? '-' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Report Hasil Filling --}}
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title">Report Hasil Filling</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-4">
                                <h5>Output</h5>
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Target</th><td>{{ $filling->qty_target ?? 0 }} pcs</td></tr>
                                    <tr><th>Hasil Filling</th><td>{{ $filling->filling_output_qty ?? 0 }} pcs</td></tr>
                                    <tr><th>Reject</th><td>{{ $filling->rejects->sum('qty') }} pcs</td></tr>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <h5>Ruahan</h5>
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Ruahan Masuk</th><td>{{ $fmt($filling->berat_ruahan ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    @php
                                        $qcHandoverSum = $filling->handovers->sum('qty');
                                        $qcRuahanDigunakan = ($filling->netto_target ?? 0) * $qcHandoverSum;
                                        $qcTotalLosses = max(0, ($filling->berat_ruahan ?? 0) - $qcRuahanDigunakan - ($filling->sisa_ruahan ?? 0) - ($filling->reject_ruahan ?? 0));
                                    @endphp
                                    <tr><th>Ruahan Digunakan</th><td>{{ $fmt($qcRuahanDigunakan) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Sisa Ruahan</th><td>{{ $fmt($filling->sisa_ruahan ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Reject Ruahan</th><td>{{ $fmt($filling->reject_ruahan ?? 0) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Total Losses</th><td>{{ $fmt($qcTotalLosses) }} {{ $uomSymbol }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <h5>Kemasan</h5>
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Kemasan Masuk</th><td>{{ $filling->kemasan_masuk ?? 0 }} pcs</td></tr>
                                    <tr><th>Kemasan Terpakai</th><td>{{ ($filling->kemasan_masuk ?? 0) - ($filling->sisa_kemasan ?? 0) }} pcs</td></tr>
                                    <tr><th>Sisa Kemasan</th><td>{{ $filling->sisa_kemasan ?? 0 }} pcs</td></tr>
                                </table>
                            </div>
                        </div>

                        {{-- Sampling Netto Aktual --}}
                        @if($filling->samples && $filling->samples->count())
                        <h5 style="margin-top:15px;">Sampling Netto Aktual</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered table-striped">
                                    <thead><tr><th>Sample</th><th>Netto Aktual ({{ $filling->metode_ukur ?? 'ml' }})</th></tr></thead>
                                    <tbody>
                                        @foreach($filling->samples as $sample)
                                        <tr><td class="text-center">{{ $sample->sample_no }}</td><td class="text-center">{{ $fmt($sample->netto_aktual) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Netto Label</th><td>{{ $fmt($filling->netto_label ?? 0) }} {{ $filling->metode_ukur ?? 'ml' }}</td></tr>
                                    <tr><th>Target Filling</th><td><strong>{{ $fmt($filling->netto_target ?? 0) }} {{ $filling->metode_ukur ?? 'ml' }}</strong></td></tr>
                                    <tr><th>Toleransi</th><td>&plusmn; {{ $fmt($filling->toleransi ?? 0) }} {{ $filling->metode_ukur ?? 'ml' }}</td></tr>
                                    <tr><th>Average Fill</th><td><strong>{{ $avgFill ? $fmt($avgFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</strong></td></tr>
                                    <tr><th>Min</th><td>{{ $minFill ? $fmt($minFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</td></tr>
                                    <tr><th>Max</th><td>{{ $maxFill ? $fmt($maxFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</td></tr>
                                    @if($filling->netto_target && $filling->toleransi)
                                    @php
                                        $toleransiLower = (float)$filling->netto_target - (float)$filling->toleransi;
                                        $toleransiUpper = (float)$filling->netto_target + (float)$filling->toleransi;
                                        $avgPass = $avgFill && $avgFill >= $toleransiLower && $avgFill <= $toleransiUpper;
                                    @endphp
                                    <tr class="{{ $avgPass ? 'success' : 'danger' }}">
                                        <th>Status</th>
                                        <td>
                                            @if($avgPass)
                                            <span class="label label-success">OK</span> (Masuk toleransi)
                                            @else
                                            <span class="label label-danger">NG</span> (Luar toleransi)
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                        @endif

                        @if($filling->catatan)
                        <div class="well well-sm" style="margin-top:10px;"><strong>Catatan:</strong> {{ $filling->catatan }}</div>
                        @endif
                    </div>
                </div>

                {{-- Form QC --}}
                <div class="panel panel-success">
                    <div class="panel-heading"><h4 class="panel-title">Verifikasi QC Filling</h4></div>
                    <div class="panel-body">
                        <p>Periksa hasil report filling di atas. Apakah data sudah sesuai dengan kondisi real?</p>

                        @if($filling->qc)
                        <div class="alert alert-info">
                            <strong>QC sebelumnya:</strong> {{ strtoupper(str_replace('_', ' ', $filling->qc->status)) }}
                            @if($filling->qc->catatan) <br><em>{{ $filling->qc->catatan }}</em> @endif
                            <br><small>oleh {{ $filling->qc->checker?->name ?? '-' }} pada {{ $filling->qc->checked_at ? date('d/m/Y H:i', strtotime($filling->qc->checked_at)) : '-' }}</small>
                        </div>
                        @endif

                        @if($canEdit)
                        <form method="POST" action="{{ route('ppic.filling.qc-store', $item->id) }}">
                            @csrf
                            <div class="form-group">
                                <label>Status Verifikasi</label>
                                <div class="radio">
                                    <label><input type="radio" name="status" value="sesuai" required> <span class="label label-success">Sesuai</span> — Data sudah sesuai, lanjutkan ke divisi sekunder.</label>
                                </div>
                                <div class="radio">
                                    <label><input type="radio" name="status" value="tidak_sesuai" required> <span class="label label-danger">Tidak Sesuai</span> — Data perlu diperbaiki (revisi).</label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="catatan" class="form-control" rows="3" placeholder="Catatan untuk verifikasi...">{{ old('catatan') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Submit Verifikasi</button>
                        </form>
                        @else
                        <div class="alert alert-warning">Anda tidak memiliki izin untuk melakukan verifikasi QC.</div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
