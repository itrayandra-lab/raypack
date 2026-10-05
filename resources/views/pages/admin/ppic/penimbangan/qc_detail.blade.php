@extends('layouts.admin.app')
@section('title', $page)
@section('content')
 @php
    $prod = $item->production;
    $check = $prod?->check ?? $prod?->poItems->first()?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? 'gr';

    $job = $item->penimbangan;
    $currentStatus = $job?->status_qc;
    if ($currentStatus === 'release') {
        $statusFormValue = 'approved';
    } elseif ($currentStatus === 'reject') {
        $statusFormValue = 'rejected';
    } elseif ($currentStatus === 'karantina') {
        $statusFormValue = 'karantina';
    } elseif ($currentStatus === 'revisi') {
        $statusFormValue = 'revisi';
    } else {
        $statusFormValue = '';
    }
    $currentNotes = $job?->items->firstWhere(fn($it) => !empty($it->qc_notes))?->qc_notes ?? '';
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produksi &amp; Produk</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no }}</strong></td></tr>
                                    <tr><th>Produk</th><td>
                                        @php
                                            $productName = null;
                                            if ($poItem && $poItem->product) {
                                                $productName = ($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name;
                                            } elseif ($prod && $prod->product) {
                                                $productName = ($prod->product->brand->brand_name ?? '') . ' ' . $prod->product->name;
                                            }
                                        @endphp
                                        {{ $productName ?? '-' }}
                                    </td></tr>
                                    <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? $prod?->formula?->formula_no ?? '-' }}</td></tr>
                                    <tr><th>Netto</th><td>{{ $fmt($prod?->netto ?? 0) }} {{ $uom }}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th style="width:160px;">Total Produksi</th><td>{{ $fmt($prod?->total_production ?? 0) }} {{ $uom }}</td></tr>
                                    <tr><th>Qty Produksi</th><td>{{ $fmt($prod?->qty_production ?? 0) }} pcs</td></tr>
                                    <tr><th>Tanggal Produksi</th><td>{{ $item->production_date ? date('d/m/Y', strtotime($item->production_date)) : '-' }}</td></tr>
                                    <tr><th>Mesin</th><td>{{ $item->machine?->machine_name ?? $prod?->machine?->machine_name ?? '-' }}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Nama Bahan</th>
                                <th>No. Batch BB</th>
                                <th>Qty Dibutuhkan</th>
                                <th>Qty Ditimbang</th>
                                <th>Selisih</th>
                                <th>Operator</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no = 0; @endphp
                            @forelse($daftarTimbang as $i => $group)
                                @php $batchCount = count($group->batches); @endphp
                                @foreach($group->batches as $bi => $batch)
                                @php $no++; @endphp
                                <tr>
                                    @if($bi === 0)
                                    <td class="text-center" rowspan="{{ $batchCount }}">{{ $i + 1 }}</td>
                                    <td rowspan="{{ $batchCount }}">
                                        <strong>{{ $group->nama_bahan }}</strong><br>
                                        <small class="text-muted"><i class="fa fa-building"></i> {{ $group->supplier_display }}</small>
                                    </td>
                                    @endif
                                    <td>{{ $batch->batch_no === '-' ? '-' : $batch->batch_no }}</td>
                                    <td class="text-right">{{ $fmt($batch->qty_required) }} {{ $uom }}</td>
                                    <td class="text-right">{{ $fmt($batch->qty_actual) }} {{ $uom }}</td>
                                    <td class="text-right">{{ $fmt(\App\Helpers\QuantityFormatter::roundToTwoDecimals($batch->qty_actual) - \App\Helpers\QuantityFormatter::roundToTwoDecimals($batch->qty_required)) }} {{ $uom }}</td>
                                    <td>{{ $batch->operator_name ?? '-' }}</td>
                                    <td>
                                        @if($batch->status === 'SudahDitimbang')
                                            <span class="label label-success">Sudah Ditimbang</span>
                                        @else
                                            <span class="label label-default">Belum Ditimbang</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data penimbangan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <hr>

                <form method="POST" action="{{ route('ppic.penimbangan.qc.update', $item->id) }}">
                    @csrf
                    <div class="panel panel-default" style="margin-bottom:0;">
                        <div class="panel-heading">
                            <h4 class="panel-title"><i class="fa fa-check-circle"></i> Keputusan QC</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label>Status QC</label>
                                        <select name="status" class="form-control" required>
                                            <option value="">-- Pilih Status --</option>
                                            <option value="pending" {{ $statusFormValue === 'pending' ? 'selected' : '' }}>Ditunda</option>
                                            <option value="approved" {{ $statusFormValue === 'approved' ? 'selected' : '' }}>Release</option>
                                            <option value="karantina" {{ $statusFormValue === 'karantina' ? 'selected' : '' }}>Karantina</option>
                                            <option value="revisi" {{ $statusFormValue === 'revisi' ? 'selected' : '' }}>Revisi</option>
                                            <option value="rejected" {{ $statusFormValue === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="form-group">
                                        <label>Catatan QC</label>
                                        <textarea name="qc_notes" class="form-control" rows="4" placeholder="Tambahkan catatan (opsional)">{{ $currentNotes }}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Simpan</button>
                                    <a href="{{ route('ppic.penimbangan.qc.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection
