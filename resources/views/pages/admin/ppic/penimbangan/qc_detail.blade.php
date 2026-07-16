@extends('layouts.admin.app')
@section('title', $page)
@section('content')
 @php
    $prod = $item->production;
    $check = $prod?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? 'gr';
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
                                        @if($poItem && $poItem->product)
                                            {{ $poItem->product->brand->brand_name ?? '' }} {{ $poItem->product->name }}
                                        @else
                                            -
                                        @endif
                                    </td></tr>
                                    <tr><th>No. Formula</th><td>{{ $check?->formula?->formula_no ?? '-' }}</td></tr>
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
                                <th>Supplier</th>
                                <th>No. Batch BB</th>
                                <th>Qty Dibutuhkan</th>
                                <th>Qty Ditimbang</th>
                                <th>Selisih</th>
                                <th>Operator</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daftarTimbang as $i => $p)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $p->nama_bahan }}</td>
                                <td>{{ $p->supplier_name }}</td>
                                <td>{{ $p->batch_no }}</td>
                                <td>{{ $fmt($p->qty_required) }}</td>
                                <td>{{ $fmt($p->qty_actual) }}</td>
                                <td>{{ $fmt($p->qty_actual - $p->qty_required) }}</td>
                                <td>{{ $p->operator?->name ?? '-' }}</td>
                                <td>
                                    @if($p->status === 'approved')
                                        <span class="label label-success">Release</span>
                                    @elseif($p->status === 'rejected')
                                        <span class="label label-danger">Ditolak</span>
                                    @else
                                        <span class="label label-warning">Ditunda</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Tidak ada data penimbangan.</td>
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
                                            <option value="pending">Ditunda</option>
                                            <option value="approved">Release</option>
                                            <option value="karantina">Karantina</option>
                                            <option value="revisi">Revisi</option>
                                            <option value="rejected">Ditolak</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="form-group">
                                        <label>Catatan QC</label>
                                        <textarea name="qc_notes" class="form-control" rows="4" placeholder="Tambahkan catatan (opsional)"></textarea>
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
