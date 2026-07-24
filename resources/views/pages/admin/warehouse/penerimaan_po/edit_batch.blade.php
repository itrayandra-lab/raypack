@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="alert alert-info" style="margin-bottom:16px">
                    <strong>No. Penerimaan:</strong> {{ $penerimaanPo->receipt_number }} &nbsp;|&nbsp;
                    <strong>PO:</strong> {{ $penerimaanPo->procurementOrder?->po_number ?? '-' }} &nbsp;|&nbsp;
                    <strong>Supplier:</strong> {{ $penerimaanPo->supplier?->full_name ?? '-' }}
                </div>

                <form action="{{ route('warehouse.penerimaan-po.update-batch', $penerimaanPo->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="bg-primary" style="background-color:#337ab7; color:#fff;">
                                <tr>
                                    <th width="5%" class="text-center">#</th>
                                    <th width="20%">Nama Barang</th>
                                    <th width="15%">Batch Number</th>
                                    <th width="12%" class="text-center">Qty <small>({{ $penerimaanPo->items->first()?->unit?->symbol ?? '' }})</small></th>
                                    <th width="13%" class="text-center">Expired Date</th>
                                    <th width="10%" class="text-center">Status QC</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($penerimaanPo->items as $i => $item)
                                    @forelse($item->stocks as $j => $stock)
                                    <tr>
                                        @if($j === 0)
                                        <td rowspan="{{ $item->stocks->count() }}" class="text-center" style="vertical-align:middle">{{ $i + 1 }}</td>
                                        <td rowspan="{{ $item->stocks->count() }}" style="vertical-align:middle">
                                            <strong>{{ $item->description }}</strong>
                                            @if($item->procurementOrderItem)
                                                @php
                                                    $typeMap = ['INGREDIENT'=>['Bahan Baku','primary'],'PACKAGING'=>['Kemasan','info'],'OTHER'=>['Lainnya','default']];
                                                    $t = $typeMap[$item->procurementOrderItem->item_type] ?? ['?','default'];
                                                @endphp
                                                <br><span class="label label-{{ $t[1] }}" style="font-size:9px">{{ $t[0] }}</span>
                                            @endif
                                        </td>
                                        @endif
                                        <td>
                                            <input type="hidden" name="batches[{{ $stock->id }}][stock_id]" value="{{ $stock->id }}">
                                            <input type="text" name="batches[{{ $stock->id }}][batch_number]"
                                                class="form-control input-sm"
                                                value="{{ old("batches.{$stock->id}.batch_number", $stock->batch_number) }}"
                                                required style="font-family:monospace;font-weight:bold">
                                        </td>
                                        <td>
                                            <input type="number" name="batches[{{ $stock->id }}][original_qty]"
                                                class="form-control input-sm text-right"
                                                value="{{ old("batches.{$stock->id}.original_qty", rtrim(rtrim(number_format($stock->original_qty, 3, '.', ''), '0'), '.')) }}"
                                                min="0.001" step="0.001" required style="font-weight:bold">
                                        </td>
                                        <td>
                                            <input type="date" name="batches[{{ $stock->id }}][expiry_date]"
                                                class="form-control input-sm"
                                                value="{{ old("batches.{$stock->id}.expiry_date", $stock->expiry_date ? $stock->expiry_date->format('Y-m-d') : '') }}">
                                        </td>
                                        <td class="text-center">
                                            @if($stock->status_qc === 'Release')
                                                <span class="badge badge-success">Release</span>
                                            @elseif($stock->status_qc === 'Tolak')
                                                <span class="badge badge-danger">Tolak</span>
                                            @elseif($stock->status_qc === 'Check QC')
                                                <span class="badge badge-warning">Check QC</span>
                                            @else
                                                <span class="badge badge-default">{{ $stock->status_qc }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>
                                            <strong>{{ $item->description }}</strong>
                                        </td>
                                        <td colspan="4" class="text-muted text-center">Tidak ada data batch</td>
                                    </tr>
                                    @endforelse
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada item</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top:16px">
                        <a href="{{ route('warehouse.penerimaan-po.show', $penerimaanPo->id) }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Perubahan Batch
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.bg-light { background-color: #f5f5f5; }
.table > thead > tr > th { font-size: 12px; font-weight: 600; }
.table > tbody > tr > td { vertical-align: middle; }
</style>
@endpush