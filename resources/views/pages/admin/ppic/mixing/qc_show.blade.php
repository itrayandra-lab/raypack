@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $uomSymbol = $check?->uom?->symbol ?? 'gr';
    $canEdit = auth()->user()->can('ppic.produksi.update');
    $spec = $check?->formula?->specification;
    $hasDraft = $activeQc && in_array($activeQc->status, ['draft', 'pending']);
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
                        <table class="table table-bordered" style="width:auto;">
                            <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                            <tr><th>Produk</th><td>@if($poItem && $poItem->product){{ $poItem->product->brand->brand_name ?? '' }} {{ $poItem->product->name }}@else-@endif</td></tr>
                            <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? '-' }}</td></tr>
                            <tr><th>Operator Mixing</th><td>{{ $mixing->operator?->name ?? '-' }}</td></tr>
                            <tr><th>Tgl Selesai</th><td>{{ $mixing->completed_at ? date('d/m/Y H:i', strtotime($mixing->completed_at)) : '-' }}</td></tr>
                            <tr><th>Riwayat QC</th><td>{{ $qcHistory->count() > 0 ? $qcHistory->count() . 'x pengecekan' : 'Belum ada' }}</td></tr>
                        </table>
                    </div>
                </div>

                @php
                    $hasFinalizedQc = $mixing->qc && !in_array($mixing->qc->status, ['draft', 'pending']);
                    $showForm = $activeQc || (!$mixing->qc && $canEdit) || ($canEdit && $mixing->status === 'check_qc');
                @endphp

                {{-- QC Form --}}
                @if($showForm)
                    <div class="panel panel-info">
                        <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-edit"></i> Form QC Hasil Mixing</h4></div>
                        <div class="panel-body">
                            <form method="POST" action="{{ route('ppic.mixing.qc-store', $item->id) }}" id="qc-form">
                                @csrf
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group"><label>No. QC (Otomatis)</label><input type="text" class="form-control" value="{{ $qcNo }}" disabled></div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group"><label>Quantity Sampel</label><input type="number" step="0.001" name="quantity_sample" class="form-control" value="{{ $activeQc->quantity_sample ?? '' }}"></div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group"><label>Satuan</label>
                                            <select name="uom" class="form-control">
                                                <option value="gr" {{ ($activeQc->uom ?? '') === 'gr' ? 'selected' : '' }}>gr</option>
                                                <option value="ml" {{ ($activeQc->uom ?? '') === 'ml' ? 'selected' : '' }}>ml</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group"><label>Kondisi</label><input type="text" name="kondisi" class="form-control" placeholder="25°C" value="{{ $activeQc->kondisi ?? '' }}"></div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group"><label>Aging</label><input type="text" name="aging" class="form-control" placeholder="24 jam" value="{{ $activeQc->aging ?? '' }}"></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group"><label>Treatment</label><input type="text" name="treatment" class="form-control" value="{{ $activeQc->treatment ?? '' }}"></div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Note</label>
                                            <textarea name="note" class="form-control" rows="1">{{ $activeQc->note ?? '' }}</textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="status" class="form-control" required>
                                                <option value="draft" {{ $activeQc && $activeQc->status === 'draft' ? 'selected' : '' }}>Draft (Simpan Sementara)</option>
                                                <option value="pending" {{ $activeQc && $activeQc->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="diterima" {{ $activeQc && $activeQc->status === 'diterima' ? 'selected' : '' }}>Diterima</option>
                                                <option value="revisi" {{ $activeQc && $activeQc->status === 'revisi' ? 'selected' : '' }}>Revisi</option>
                                                <option value="ditolak" {{ $activeQc && $activeQc->status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <h5>Point Pengecekan</h5>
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
                                        @php
                                            $points = [
                                                ['name' => 'Bentuk', 'standar' => $spec->form_types ?? ''],
                                                ['name' => 'Warna', 'standar' => $spec->color ?? ''],
                                                ['name' => 'Homogenitas', 'standar' => $spec->homogeneity ?? ''],
                                                ['name' => 'Viscositas', 'standar' => $spec->viscosity_standard_rotor ?? ($spec->revs_standard ?? '')],
                                                ['name' => 'pH', 'standar' => $spec->ph_standard ?? ''],
                                                ['name' => 'Berat Jenis', 'standar' => $spec->density_standard ?? ''],
                                                ['name' => 'Rotor visco/rpm', 'standar' => $spec->revs_standard ?? ''],
                                                ['name' => 'Torq/Angle', 'standar' => $spec->angle_standard ?? ''],
                                                ['name' => 'Bau', 'standar' => $spec->odor ?? ''],
                                            ];
                                            $qcItems = $activeQc?->items ?? collect();
                                        @endphp
                                        @foreach($points as $i => $p)
                                        @php
                                            $existing = $qcItems->firstWhere('point_pengecekan', $p['name']);
                                        @endphp
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $p['name'] }}<input type="hidden" name="items[{{ $i }}][point_pengecekan]" value="{{ $p['name'] }}"></td>
                                            <td>{{ $p['standar'] ?: '-' }}<input type="hidden" name="items[{{ $i }}][standar]" value="{{ $p['standar'] }}"></td>
                                            <td>
                                                @if($p['name'] === 'Viscositas')
                                                    <div style="display:flex;align-items:center;gap:6px;">
                                                        <input type="text" name="items[{{ $i }}][hasil]" class="form-control visco-hasil-display" placeholder="Rata-rata Visko" style="width:150px;" value="{{ $existing->hasil ?? '' }}" readonly>
                                                        <button type="button" class="btn btn-primary btn-sm" onclick="openViscoModal({{ $i }})">
                                                            <i class="fa fa-flask"></i> Masukan Hasil
                                                        </button>
                                                    </div>
                                                    <div id="visco-summary-{{ $i }}" style="margin-top:4px;font-size:11px;color:#666;">
                                                        @if($existing && $existing->viscoSamples->isNotEmpty())
                                                            {{ $existing->viscoSamples->count() }} sampel
                                                        @else
                                                            Belum ada data visco
                                                        @endif
                                                    </div>
                                                    <div id="visco-container-{{ $i }}"></div>
                                                @else
                                                    <input type="text" name="items[{{ $i }}][hasil]" class="form-control" placeholder="Hasil" value="{{ $existing->hasil ?? '' }}">
                                                @endif
                                            </td>
                                            <td>
                                                <select name="items[{{ $i }}][status]" class="form-control">
                                                    <option value="">--</option>
                                                    <option value="sesuai" {{ ($existing->status ?? '') === 'sesuai' ? 'selected' : '' }}>Sesuai</option>
                                                    <option value="tidak_sesuai" {{ ($existing->status ?? '') === 'tidak_sesuai' ? 'selected' : '' }}>Tidak Sesuai</option>
                                                </select>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                <div style="display:flex;gap:12px;">
                                    <button type="submit" class="btn btn-info" name="save_type" value="draft"><i class="fa fa-save"></i> Simpan Draft</button>
                                    <button type="submit" class="btn btn-primary" name="save_type" value="final"><i class="fa fa-check-circle"></i> Simpan & Finalisasi</button>
                                </div>
                                <small class="text-muted" style="display:block;margin-top:4px;">Pilih "Simpan Draft" untuk menyimpan sementara, atau "Simpan & Finalisasi" jika semua data sudah lengkap.</small>
                            </form>
                        </div>
                    </div>
                @elseif(!$hasFinalizedQc)
                    <p class="text-muted">Tidak ada hasil QC.</p>
                @endif

                <a href="{{ route('ppic.mixing-qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>

                {{-- Riwayat QC Sebelumnya --}}
                @if($qcHistory->isNotEmpty())
                <hr>
                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Pengecekan QC</h4></div>
                    <div class="panel-body">
                        @foreach($qcHistory as $round)
                        <div class="panel panel-{{ $round->status === 'diterima' ? 'success' : ($round->status === 'revisi' ? 'warning' : 'danger') }}" style="margin-bottom:12px;">
                            <div class="panel-heading">
                                <strong>Round #{{ $round->qc_round }}</strong> &mdash;
                                No. QC: {{ $round->qc_no }} &mdash;
                                Status: <span class="label label-{{ $round->status === 'diterima' ? 'success' : ($round->status === 'revisi' ? 'warning' : 'danger') }}">{{ strtoupper($round->status) }}</span>
                                &mdash; {{ $round->checked_at ? date('d/m/Y H:i', strtotime($round->checked_at)) : '-' }}
                            </div>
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
                                                <button type="button" class="btn btn-xs btn-default" onclick='alert(<?php echo json_encode($qi->viscoSamples->map(function($vs) { $f = function($v) { $v = (float)$v; if ($v == (int)$v) return number_format($v, 0, ",", "."); return rtrim(rtrim(number_format($v, 3, ",", "."), "0"), ","); }; return "Rotor: " . $f($vs->rotor) . ", Revs: " . $f($vs->revs) . ", Angle: " . $f($vs->angle) . "%, Visko: " . $f($vs->visko) . " mPa.s"; })->implode("\n")); ?>)'>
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
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Hasil QC Mixing Terakhir --}}
                @if($hasFinalizedQc)
                    @php $qcDisplay = $mixing->qc; @endphp
                    <div class="panel panel-success">
                        <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-check-circle"></i> Hasil QC Mixing Terakhir</h4></div>
                        <div class="panel-body">
                            <table class="table table-bordered" style="width:auto;">
                                <tr><th style="width:160px;">No. QC</th><td>{{ $qcDisplay->qc_no }}</td></tr>
                                <tr><th>Quantity Sampel</th><td>{{ $fmt($qcDisplay->quantity_sample ?? 0) }} {{ $qcDisplay->uom ?? '-' }}</td></tr>
                                <tr><th>Kondisi</th><td>{{ $qcDisplay->kondisi ?? '-' }}</td></tr>
                                <tr><th>Aging</th><td>{{ $qcDisplay->aging ?? '-' }}</td></tr>
                                <tr><th>Treatment</th><td>{{ $qcDisplay->treatment ?? '-' }}</td></tr>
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
                                            <button type="button" class="btn btn-xs btn-default" onclick='alert(<?php echo json_encode($qi->viscoSamples->map(function($vs) { $f = function($v) { $v = (float)$v; if ($v == (int)$v) return number_format($v, 0, ",", "."); return rtrim(rtrim(number_format($v, 3, ",", "."), "0"), ","); }; return "Rotor: " . $f($vs->rotor) . ", Revs: " . $f($vs->revs) . ", Angle: " . $f($vs->angle) . "%, Visko: " . $f($vs->visko) . " mPa.s"; })->implode("\n")); ?>)'>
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
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Modal Visco --}}
<div class="modal fade" id="viscoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Input Data Viscositas</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted">Masukkan data pengukuran visco untuk setiap sampel. Nilai rata-rata Visko akan otomatis dihitung.</p>
                <div class="table-responsive">
                    <table class="table table-bordered" id="visco-table">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Rotor</th>
                                <th>Revs</th>
                                <th>Angle (%)</th>
                                <th>Visko (mPa.s)</th>
                                <th style="width:40px;"><button type="button" class="btn btn-success btn-xs" onclick="addViscoRow()"><i class="fa fa-plus"></i></button></th>
                            </tr>
                        </thead>
                        <tbody id="visco-table-body">
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:12px;font-size:16px;font-weight:bold;">
                    Rata-rata Visko: <span id="visco-avg-display">0</span> mPa.s
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="saveViscoData()"><i class="fa fa-check"></i> Simpan Data Visco</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
var currentViscoIdx = -1;
var viscoRowCount = 0;
var viscoData = {}; // {idx: [{rotor, revs, angle, visko}, ...]}

function openViscoModal(idx) {
    currentViscoIdx = idx;
    $('#visco-table-body').empty();
    viscoRowCount = 0;

    // Load existing data
    var existing = viscoData[idx] || [];
    if (existing.length === 0) {
        // Try from existing hidden inputs on page
        var container = $('#visco-container-' + idx);
        if (container.data('samples')) {
            existing = container.data('samples');
        }
    }

    if (existing.length === 0) {
        addViscoRow(); // Default 1 row
    } else {
        $.each(existing, function(i, s) {
            // Convert raw number to display format if needed
            var rowData = {
                rotor: s.rotor,
                revs: s.revs,
                angle: s.angle,
                visko: s.visko
            };
            addViscoRow(rowData);
        });
    }

    updateViscoAvg();
    $('#viscoModal').modal('show');
}

function addViscoRow(data) {
    data = data || {};
    var no = viscoRowCount + 1;
    var row = '<tr>' +
        '<td>' + no + '</td>' +
        '<td><input type="text" class="form-control visco-rotor" value="' + (data.rotor || '') + '" placeholder="Rotor"></td>' +
        '<td><input type="text" class="form-control visco-revs" value="' + (data.revs || '') + '" placeholder="Revs"></td>' +
        '<td><input type="text" class="form-control visco-angle" value="' + (data.angle || '') + '" placeholder="Angle (%)"></td>' +
        '<td><input type="text" class="form-control visco-value" value="' + (data.visko || '') + '" placeholder="cth: 12.042,5" oninput="updateViscoAvg()"></td>' +
        '<td><button type="button" class="btn btn-danger btn-xs" onclick="removeViscoRow(this)"><i class="fa fa-times"></i></button></td>' +
        '</tr>';
    $('#visco-table-body').append(row);
    viscoRowCount++;
}

function removeViscoRow(btn) {
    if ($('#visco-table-body tr').length <= 1) {
        return;
    }
    $(btn).closest('tr').remove();
    // Renumber
    $('#visco-table-body tr').each(function(i) {
        $(this).find('td:first').text(i + 1);
    });
    updateViscoAvg();
}

function formatNumber(num) {
    var parts = num.toFixed(2).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    if (parts[1] === '00') {
        return parts[0];
    }
    return parts[0] + ',' + parts[1];
}

function updateViscoAvg() {
    var total = 0;
    var count = 0;
    $('.visco-value').each(function() {
        var val = parseFloat($(this).val().replace(/\./g, '').replace(',', '.'));
        if (!isNaN(val) && val > 0) {
            total += val;
            count++;
        }
    });
    var avg = count > 0 ? (total / count) : 0;
    $('#visco-avg-display').text(formatNumber(avg));
}

function parseIdr(v) {
    if (!v) return '';
    return v.replace(/\./g, '').replace(',', '.');
}

function saveViscoData() {
    var samples = [];
    $('#visco-table-body tr').each(function() {
        var rotor = parseIdr($(this).find('.visco-rotor').val());
        var revs = parseIdr($(this).find('.visco-revs').val());
        var angle = parseIdr($(this).find('.visco-angle').val());
        var visko = parseIdr($(this).find('.visco-value').val());
        if (visko || rotor || revs || angle) {
            samples.push({
                rotor: rotor,
                revs: revs,
                angle: angle,
                visko: visko
            });
        }
    });

    if (samples.length === 0) {
        alert('Masukkan minimal 1 sampel visco.');
        return;
    }

    viscoData[currentViscoIdx] = samples;

    // Update display
    var total = 0, count = 0;
    $.each(samples, function(i, s) {
        var v = parseFloat(s.visko);
        if (!isNaN(v) && v > 0) { total += v; count++; }
    });
    var avg = count > 0 ? (total / count) : 0;
    var avgFormatted = formatNumber(avg);
    $('.visco-hasil-display').each(function() {
        var name = $(this).attr('name');
        if (name.indexOf('items[' + currentViscoIdx + ']') !== -1) {
            $(this).val(avgFormatted + ' mPa.s');
        }
    });
    $('#visco-summary-' + currentViscoIdx).text(samples.length + ' sampel visco');

    // Store in hidden container for form submission (raw values)
    var container = $('#visco-container-' + currentViscoIdx);
    container.empty();
    $.each(samples, function(i, s) {
        container.append('<input type="hidden" name="visco_samples[' + currentViscoIdx + '][' + i + '][rotor]" value="' + s.rotor + '">');
        container.append('<input type="hidden" name="visco_samples[' + currentViscoIdx + '][' + i + '][revs]" value="' + s.revs + '">');
        container.append('<input type="hidden" name="visco_samples[' + currentViscoIdx + '][' + i + '][angle]" value="' + s.angle + '">');
        container.append('<input type="hidden" name="visco_samples[' + currentViscoIdx + '][' + i + '][visko]" value="' + s.visko + '">');
    });

    $('#viscoModal').modal('hide');
}

$(document).ready(function() {
    $('[name="save_type"]').on('click', function(e) {
        var val = $(this).val();
        if (val === 'draft') {
            $('[name="status"]').val('draft');
        }
    });
});
</script>
@endpush