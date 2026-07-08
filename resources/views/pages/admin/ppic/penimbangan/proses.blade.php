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

                <form method="POST" action="{{ route('ppic.produksi.penimbangan.store', $item->id) }}">
                    @csrf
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
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($daftarTimbang as $i => $row)
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ $row->nama_bahan }}</td>
                                    <td>{{ $row->supplier_name }}</td>
                                    <td>{{ $row->batch_no }}</td>
                                    <td>{{ $fmt($row->qty_required) }} {{ $row->uom }}</td>
                                    <td>
                                        <input type="hidden" name="check_detail_id[]" value="{{ $row->check_detail_id }}">
                                        @php
                                            $qtyVal = $row->existing_id ? rtrim(rtrim(number_format($row->qty_actual, 3, '.', ''), '0'), '.') : '';
                                        @endphp
                                        <input type="number" name="qty_actual[]" value="{{ $qtyVal }}" step="0.001" min="0" class="form-control input-sm" style="width:150px;" lang="en" placeholder="0" required>
                                    </td>
                                    <td>
                                        @if($row->existing_id)
                                            @if($row->status === 'approved')
                                                <span class="label label-success">Release</span>
                                            @elseif($row->status === 'rejected')
                                                <span class="label label-danger">Ditolak</span>
                                            @else
                                                <span class="label label-warning">Pending</span>
                                            @endif
                                        @else
                                            <span class="label label-default">Baru</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Tidak ada data bahan baku untuk batch ini.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($daftarTimbang->isNotEmpty())
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Penimbangan</button>
                        <a href="{{ route('ppic.produksi.penimbangan') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                    </div>
                    @endif
                </form>

            </div>
        </div>
    </div>
</div>
@endsection
