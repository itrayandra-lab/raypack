@extends('layouts.admin.app')
@section('title', $pageTitle)
@section('content')
<style>
    .btn-hasil .btn { opacity: .35; border-width: 1px; transition: opacity .15s ease; }
    .btn-hasil .btn.active { opacity: 1; border-width: 2px; }
</style>
@php
    $prod = $item->production;
    $product = $prod?->product;
    $fmt = function ($v) {
        $v = (float) $v;
        if ($v == (int) $v) return number_format($v, 0, ',', '.');
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    };
    $savedItems = $qcFinishGoods?->items ?? collect();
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

                {{-- Info Batch --}}
                <div class="panel panel-info">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Batch</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered">
                            <tr>
                                <th style="width:140px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td>
                                <th style="width:140px;">Produk</th><td>{{ $product ? trim(($product->brand?->brand_name ?? '') . ' ' . ($product->name ?? '')) : '-' }} {{ $prod?->netto ? $fmt($prod->netto) . ($prod?->uom?->symbol ?? ' gr') : '' }}</td>
                            </tr>
                            <tr>
                                <th>No. Produksi</th><td>{{ $prod?->production_no ?? '-' }}</td>
                                <th>Jenis Dus</th><td>{{ $sekunder->jenis_dus ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Qty/Dus</th><td>{{ $sekunder->qty_per_dus ? $fmt($sekunder->qty_per_dus) : '-' }}</td>
                                <th>Qty Dikerjakan</th><td>{{ $sekunder->qty_dikerjakan ? $fmt($sekunder->qty_dikerjakan) . ' pcs' : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Jumlah Dus</th><td>{{ $sekunder->boxes->count() }} dus</td>
                                <th>Status Sekunder</th>
                                <td>
                                    @php
                                        $labels = [
                                            'draft'   => ['label' => 'Draft',   'class' => 'label-default'],
                                            'pending' => ['label' => 'Ditunda', 'class' => 'label-info'],
                                            'proses'  => ['label' => 'Diproses','class' => 'label-warning'],
                                            'selesai' => ['label' => 'Selesai', 'class' => 'label-success'],
                                        ];
                                        $s = $labels[$sekunder->status] ?? ['label' => $sekunder->status, 'class' => 'label-default'];
                                    @endphp
                                    <span class="label {{ $s['class'] }}">{{ $s['label'] }}</span>
                                </td>
                            </tr>
                            @if($qcFinishGoods)
                            <tr>
                                <th>Status QC</th>
                                <td>
                                    @if($qcFinishGoods->conclusion === 'diluluskan')
                                        <span class="label label-success">Diluluskan</span>
                                    @elseif($qcFinishGoods->conclusion === 'dikarantina')
                                        <span class="label label-warning">Dikarantina</span>
                                    @else
                                        <span class="label label-danger">Ditolak</span>
                                    @endif
                                    @if($qcFinishGoods->checkedBy)
                                        <small class="text-muted">oleh {{ $qcFinishGoods->checkedBy->name }} pada {{ $qcFinishGoods->checked_at ? $qcFinishGoods->checked_at->format('d/m/Y H:i') : '-' }}</small>
                                    @endif
                                </td>
                                <th></th><td></td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                @if($isCheckMode)
                    <form method="POST" action="{{ route('ppic.sekunder-qc.store', $item->id) }}" id="qc-form">
                        @csrf
                        <div class="panel panel-info">
                            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-edit"></i> {{ $qcFinishGoods ? 'Ubah Hasil QC' : 'Form QC Produk Jadi (Sekunder)' }}</h4></div>
                            <div class="panel-body">
                                <h5>Point Pengecekan</h5>
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">No</th>
                                            <th>Point Pengecekan</th>
                                            <th>Standar</th>
                                            <th>Hasil</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($qcChecklist as $i => $p)
                                        @php
                                            $existing = $savedItems->firstWhere('point_pengecekan', $p['point_pengecekan']);
                                        @endphp
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $p['point_pengecekan'] }}<input type="hidden" name="checklist[{{ $i }}][point_pengecekan]" value="{{ $p['point_pengecekan'] }}"></td>
                                            <td>{{ $p['standar'] ?: '-' }}<input type="hidden" name="checklist[{{ $i }}][standar]" value="{{ $p['standar'] }}"></td>
                                            <td>
                                                <input type="hidden" name="checklist[{{ $i }}][hasil]" class="hasil-input" value="{{ $existing->hasil ?? '' }}">
                                                <div class="btn-group btn-group-xs btn-hasil" style="white-space:nowrap;">
                                                    <button type="button" class="btn btn-success {{ ($existing->hasil ?? '') === 'Sesuai' ? 'active' : '' }}" data-hasil="Sesuai"><i class="fa fa-check"></i> Sesuai</button>
                                                    <button type="button" class="btn btn-danger {{ ($existing->hasil ?? '') === 'Tidak Sesuai' ? 'active' : '' }}" data-hasil="Tidak Sesuai"><i class="fa fa-times"></i> Tidak Sesuai</button>
                                                </div>
                                            </td>
                                            <td><input type="text" name="checklist[{{ $i }}][ket]" class="form-control" placeholder="Keterangan" value="{{ $existing->ket ?? '' }}"></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Kesimpulan QC <span class="text-danger">*</span></label>
                                            <select name="conclusion" class="form-control" required>
                                                <option value="">-- Pilih --</option>
                                                <option value="diluluskan" {{ ($qcFinishGoods->conclusion ?? '') === 'diluluskan' ? 'selected' : '' }}>Diluluskan</option>
                                                <option value="dikarantina" {{ ($qcFinishGoods->conclusion ?? '') === 'dikarantina' ? 'selected' : '' }}>Dikarantina</option>
                                                <option value="ditolak" {{ ($qcFinishGoods->conclusion ?? '') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Catatan</label>
                                            <textarea name="deviation_note" class="form-control" rows="2" placeholder="Catatan">{{ $qcFinishGoods->deviation_note ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-check-circle"></i> Simpan Hasil QC</button>
                                </div>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="alert alert-warning">
                        <i class="fa fa-lock"></i> Anda tidak memiliki akses untuk input/edit hasil QC.
                        <a href="{{ route('ppic.sekunder-qc.index') }}" class="alert-link">Kembali ke antrian QC</a>.
                    </div>
                @endif

                @if($qcFinishGoods)
                {{-- Hasil Tersimpan --}}
                <div class="panel panel-success">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-file-text-o"></i> Hasil QC Tersimpan</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width:30px;">No</th>
                                    <th>Point Pengecekan</th>
                                    <th>Standar</th>
                                    <th>Hasil</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($qcFinishGoods->items as $idx => $itemRow)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $itemRow->point_pengecekan }}</td>
                                    <td>{{ $itemRow->standar ?: '-' }}</td>
                                    <td>{{ $itemRow->hasil ?: '-' }}</td>
                                    <td>{{ $itemRow->ket ?: '-' }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center">Tidak ada item checklist tersimpan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        @if($qcFinishGoods->deviation_note)
                            <p><strong>Catatan:</strong> {{ $qcFinishGoods->deviation_note }}</p>
                        @endif
                    </div>
                </div>
                @endif

                <a href="{{ route('ppic.sekunder-qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $(document).on('click', '.btn-hasil button', function () {
        var $btn = $(this);
        var $group = $btn.closest('.btn-hasil');
        var value = $btn.data('hasil');
        $group.find('button').removeClass('active');
        $btn.addClass('active');
        $group.closest('td').find('.hasil-input').val(value);
    });
});
</script>
@endpush
