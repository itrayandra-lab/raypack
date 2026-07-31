@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $canEdit = auth()->user()->can('ppic.produksi.update');
    $existingSampleCount = $filling->samples ? $filling->samples->count() : 0;
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $page }}</h3></div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
                @endif

                {{-- Info Produksi --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered" style="width:100%;">
                                    <tr><th style="width:140px;">No Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                                    <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                                    <tr><th>Netto Label</th><td>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</td></tr>
                                    <tr><th>Operator</th><td>{{ $filling->operators_text ?? '-' }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:140px;">Status Filling</th>
                                        <td>
                                    @php
                                        $sl = [
                                            'proses' => ['label' => 'Diproses', 'class' => 'label-warning'],
                                            'pending' => ['label' => 'Ditunda', 'class' => 'label-info'],
                                            'selesai' => ['label' => 'Selesai', 'class' => 'label-success'],
                                            'revisi' => ['label' => 'Revisi', 'class' => 'label-warning'],
                                        ][$filling->status] ?? ['label' => strtoupper($filling->status), 'class' => 'label-default'];
                                            @endphp
                                            <span class="label {{ $sl['class'] }}">{{ $sl['label'] }}</span>
                                        </td>
                                    </tr>
                                    <tr><th>Riwayat QC</th><td>{{ $qcHistory->count() > 0 ? $qcHistory->count() . 'x pengecekan' : 'Belum ada' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Riwayat QC Sebelumnya --}}
                @if($qcHistory->count() > 0 && !$isCheckMode)
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Pengecekan QC</h4></div>
                    <div class="panel-body">
                        @foreach($qcHistory as $qc)
                        @php
                            $rec = $filling->qcRecords->firstWhere('qc_round', $qc->qc_round);
                        @endphp
                        <div class="panel panel-{{ $qc->status === 'diterima' ? 'success' : ($qc->status === 'ditolak' ? 'danger' : 'warning') }}" style="margin-bottom:10px;">
                            <div class="panel-heading">
                                <strong>QC #{{ $qc->qc_round }}</strong>
                                <span class="pull-right">
                                    {{ $qc->checker?->name ?? '-' }} | {{ $qc->checked_at ? date('d/m/Y H:i', strtotime($qc->checked_at)) : '-' }}
                                    <span class="label {{ $qc->status === 'diterima' ? 'label-success' : ($qc->status === 'ditolak' ? 'label-danger' : 'label-warning') }}" style="margin-left:10px;">
                                        {{ strtoupper($qc->status) }}
                                    </span>
                                </span>
                            </div>
                            <div class="panel-body">
                                @if($rec && $rec->sampling_data)
                                <div style="margin-bottom:10px;">
                                    <strong>Sampling Netto Aktual:</strong>
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;width:auto;">
                                        <thead><tr><th>Sample</th><th>Netto Aktual</th><th>Keterangan</th></tr></thead>
                                        <tbody>
                                            @foreach($rec->sampling_data as $sd)
                                            <tr><td class="text-center">{{ $sd['sample_no'] }}</td><td class="text-center">{{ $fmt($sd['netto_aktual']) }} {{ $uomSymbol }}</td><td>{{ $sd['keterangan'] ?? '-' }}</td></tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @endif
                                <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">No</th>
                                            <th>Pengecekan</th>
                                            <th style="width:130px;">Pengecekan QC</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $allCols = array_merge(array_keys($checklistItems), ['sampling_netto_aktual']); @endphp
                                        @foreach($allCols as $i => $colKey)
                                        @php $qcVal = $qc->{'cl_' . $colKey} ?? ''; @endphp
                                        <tr>
                                            <td class="text-center">{{ $i + 1 }}</td>
                                            <td>{{ $checklistItems[$colKey] ?? 'Sampling Netto Aktual' }}</td>
                                            <td>
                                                @if($qcVal === 'sesuai')
                                                <span class="label label-success">Sesuai</span>
                                                @elseif($qcVal === 'tidak_sesuai')
                                                <span class="label label-danger">Tidak Sesuai</span>
                                                @else
                                                <span class="label label-default">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @if($qc->catatan)
                                <div style="margin-top:10px;">
                                    <strong>Catatan:</strong> {{ $qc->catatan }}
                                </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Sampling + QC Form --}}
                @if($isCheckMode)
                <form method="POST" action="{{ route('ppic.filling.qc-check.store', $item->id) }}" id="qc-full-form">
                    @csrf
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-flask"></i> Sampling Netto Aktual</h4></div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered table-striped" id="sampling-table">
                                    <thead><tr><th style="width:60px;">Sample</th><th>Netto Aktual ({{ $filling->metode_ukur ?? 'ml' }})</th><th style="width:160px;">Keterangan</th></tr></thead>
                                    <tbody id="sampling-body">
                                        <tr class="new-sample-row">
                                            <td class="text-center" id="sample-no-display">1</td>
                                            <td>
                                                <div class="input-group">
                                                    <input type="text" name="samples[0][netto_aktual]" class="form-control input-sm input-id" placeholder="Nilai netto">
                                                    <span class="input-group-addon">{{ $filling->metode_ukur ?? 'ml' }}</span>
                                                </div>
                                                <input type="hidden" name="samples[0][sample_no]" value="1">
                                            </td>
                                            <td>
                                                <select name="samples[0][keterangan]" class="form-control input-sm"><option value="">-- Pilih --</option><option value="Awal">Awal</option><option value="Tengah">Tengah</option><option value="Akhir">Akhir</option></select>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <button type="button" class="btn btn-xs btn-default" id="btn-add-sample"><i class="fa fa-plus"></i> Tambah Sample</button>
                                <input type="hidden" id="sample-count" value="0">
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Jumlah Sampel</th><td id="sample-count-display">0</td></tr>
                                    <tr><th>Rata-rata Filling</th><td><strong id="avg-fill-display">-</strong></td></tr>
                                    @if($filling->netto_target && $filling->toleransi)
                                    @php
                                        $toleransiLower = (float)$filling->netto_target - (float)$filling->toleransi;
                                        $toleransiUpper = (float)$filling->netto_target + (float)$filling->toleransi;
                                    @endphp
                                    <tr>
                                        <th>Target Filling</th>
                                        <td>{{ $fmt($filling->netto_target) }} {{ $filling->metode_ukur ?? 'ml' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Toleransi</th>
                                        <td>{{ $fmt($toleransiLower) }} - {{ $fmt($toleransiUpper) }} {{ $filling->metode_ukur ?? 'ml' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td id="status-display"><span class="label label-default">-</span></td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top:15px;">
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="catatan" class="form-control" rows="3">{{ old('catatan') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label>Keputusan QC</label>
                        <div class="row">
                            <div class="col-md-4">
                                <select name="status" class="form-control" required>
                                    <option value="">-- Pilih Keputusan --</option>
                                    <option value="diterima" {{ old('status') === 'diterima' ? 'selected' : '' }}>Diterima</option>
                                    <option value="revisi" {{ old('status') === 'revisi' ? 'selected' : '' }}>Revisi</option>
                                    <option value="ditolak" {{ old('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Hasil QC</button>
                    <a href="{{ route('ppic.filling.qc-check.show', $item->id) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
                </form>
                @else
                {{-- Read-only: Sampling Netto Aktual --}}
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-flask"></i> Sampling Netto Aktual</h4></div>
                    <div class="panel-body">
                        @if($existingSampleCount > 0)
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered table-striped">
                                    <thead><tr><th>Sample</th><th>Netto Aktual ({{ $filling->metode_ukur ?? 'ml' }})</th><th>Keterangan</th></tr></thead>
                                    <tbody>
                                        @foreach($filling->samples as $sample)
                                        <tr><td class="text-center">{{ $sample->sample_no }}</td><td class="text-center">{{ $fmt($sample->netto_aktual) }}</td><td class="text-center">{{ $sample->keterangan ?? '-' }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Jumlah Sampel</th><td>{{ $existingSampleCount }}</td></tr>
                                    <tr><th>Rata-rata Filling</th><td><strong>{{ $avgFill ? $fmt($avgFill) . ' ' . ($filling->metode_ukur ?? 'ml') : '-' }}</strong></td></tr>
                                    @if($filling->netto_target && $filling->toleransi)
                                    @php
                                        $toleransiLower = (float)$filling->netto_target - (float)$filling->toleransi;
                                        $toleransiUpper = (float)$filling->netto_target + (float)$filling->toleransi;
                                        $avgPass = $avgFill && $avgFill >= $toleransiLower && $avgFill <= $toleransiUpper;
                                    @endphp
                                    <tr><th>Target Filling</th><td>{{ $fmt($filling->netto_target) }} {{ $filling->metode_ukur ?? 'ml' }}</td></tr>
                                    <tr><th>Toleransi</th><td>{{ $fmt($toleransiLower) }} - {{ $fmt($toleransiUpper) }} {{ $filling->metode_ukur ?? 'ml' }}</td></tr>
                                    <tr><th>Status</th><td>@if($avgPass) <span class="label label-success">OK</span> @elseif($existingSampleCount > 0) <span class="label label-danger">NG</span> @else <span class="label label-default">-</span> @endif</td></tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                        @else
                        <p class="text-muted"><em>Belum ada data sampling netto.</em></p>
                        @endif
                    </div>
                </div>
                @if($canEdit && !$isCheckMode)
                <div style="margin-top:10px;">
                    <a href="{{ route('ppic.filling.qc-check.qc-check', $item->id) }}" class="btn btn-success"><i class="fa fa-check"></i> Verifikasi QC</a>
                </div>
                @endif
                @endif

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var sampleIdx = 1;

    $('#btn-add-sample').on('click', function() {
        var newNo = sampleIdx + 1;
        var row = '<tr class="new-sample-row">' +
            '<td class="text-center">' + newNo + '</td>' +
            '<td>' +
            '<div class="input-group">' +
            '<input type="text" name="samples[' + sampleIdx + '][netto_aktual]" class="form-control input-sm input-id" placeholder="Nilai netto">' +
            '<span class="input-group-addon">{{ $filling->metode_ukur ?? 'ml' }}</span>' +
            '</div>' +
            '<input type="hidden" name="samples[' + sampleIdx + '][sample_no]" value="' + newNo + '">' +
            '</td>' +
            '<td><select name="samples[' + sampleIdx + '][keterangan]" class="form-control input-sm"><option value="">-- Pilih --</option><option value="Awal">Awal</option><option value="Tengah">Tengah</option><option value="Akhir">Akhir</option></select></td>' +
            '</tr>';
        $('#sampling-body').append(row);
        sampleIdx++;
        updateStats();
    });

    $(document).on('input', 'input[name^="samples"]', function() {
        updateStats();
    });

    function updateStats() {
        var values = [];
        $('input[name^="samples"][name*="netto_aktual"]').each(function() {
            var v = $(this).val();
            if (v && v.trim() !== '') {
                var num = parseFloat(v.replace(/\./g, '').replace(',', '.'));
                if (!isNaN(num)) values.push(num);
            }
        });

        $('#sample-count-display').text(values.length);

        if (values.length > 0) {
            var sum = values.reduce(function(a, b) { return a + b; }, 0);
            var avg = sum / values.length;
            var min = Math.min.apply(null, values);
            var max = Math.max.apply(null, values);
            var fmt = function(v) {
                var s = v.toFixed(3).replace('.', ',');
                var parts = s.split(',');
                parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                s = parts.join(',');
                if (s.endsWith(',000')) s = s.slice(0, -4);
                return s;
            };
            $('#avg-fill-display').text(fmt(avg) + ' {{ $filling->metode_ukur ?? 'ml' }}');
        } else {
            $('#avg-fill-display').text('-');
        }
    }
});
</script>
@endpush
