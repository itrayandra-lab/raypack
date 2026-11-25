@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $items = $coa->items->keyBy(fn ($item) => $item->section . '|' . $item->parameter);
    $physicoChemical = ['Appearance', 'Color', 'Odor', 'Ph', 'Viscosity'];
    $microbiology = ['As', 'Cd', 'Pb', 'Alt', 'Kapang Khamir', 'Staphylococcus aureus', 'Psedomonas aeruginosa', 'Candida albicans'];
    $quantity = $coa->batch_quantity !== null
        ? number_format((float) $coa->batch_quantity, (float) $coa->batch_quantity == (int) $coa->batch_quantity ? 0 : 3, ',', '.') . ' ' . ($coa->uom ?? '')
        : '-';
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $page }} - {{ $coa->batch_number }}</h3></div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
                @endif
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered" style="width:100%;">
                            <tr><th style="width:150px;">Merk</th><td>{{ $coa->brand_name ?? '-' }}</td></tr>
                            <tr><th>Name of Product</th><td>{{ $coa->product_name }}</td></tr>
                            <tr><th>Batch Number</th><td><strong>{{ $coa->batch_number }}</strong></td></tr>
                            <tr><th>Lot Number</th><td>{{ $coa->lot_number ?: '-' }}</td></tr>
                            <tr><th>Batch Quantity</th><td>{{ $quantity }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered" style="width:100%;">
                            <tr><th style="width:150px;">Manufacturing Date</th><td>{{ $coa->manufacturing_date?->format('d/m/Y') ?? '-' }}</td></tr>
                            <tr><th>Exp Date</th><td>{{ $coa->exp_date?->format('F Y') ?? '-' }}</td></tr>
                            <tr><th>Filling Date</th><td>{{ $coa->filling_date?->format('d/m/Y') ?? '-' }}</td></tr>
                            <tr><th>Dibuat</th><td>{{ $coa->created_at?->format('d/m/Y H:i') ?? '-' }}</td></tr>
                            <tr><th>Diperbarui</th><td>{{ $coa->updated_at?->format('d/m/Y H:i') ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-flask"></i> Bulk Physico-Chemical</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped">
                            <thead><tr><th style="width:30px;">No</th><th>Parameters Checking</th><th>Specification</th><th>Results</th><th>Remarks</th></tr></thead>
                            <tbody>
                                @foreach($physicoChemical as $i => $parameter)
                                @php $item = $items->get('physico_chemical|' . $parameter); @endphp
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ $parameter }}</td>
                                    <td>{{ \App\Support\QcUnit::display($parameter, $item->specification ?? null) ?: '-' }}</td>
                                    <td><strong>{{ \App\Support\QcUnit::display($parameter, $item->result ?? null) ?: '-' }}</strong></td>
                                    <td>
                                        @if(($item->remarks ?? '') === 'passed') <span class="label label-success">Passed</span>
                                        @elseif(($item->remarks ?? '') === 'failed') <span class="label label-danger">Failed</span>
                                        @else {{ $item->remarks ?? '-' }} @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel panel-default">
                    <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-bug"></i> Microbiology Test</h4></div>
                    <div class="panel-body">
                        <table class="table table-bordered table-striped">
                            <thead><tr><th style="width:30px;">No</th><th>Parameters</th><th>Results</th><th>Remarks</th></tr></thead>
                            <tbody>
                                @foreach($microbiology as $i => $parameter)
                                @php $item = $items->get('microbiology|' . $parameter); @endphp
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ $parameter }}</td>
                                    <td><strong>{{ $item->result ?: '-' }}</strong></td>
                                    <td>{{ $item->remarks ?: '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <a href="{{ route('qc.coa-finished-goods.index') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                <a href="{{ route('qc.coa-finished-goods.print', $coa) }}" target="_blank" class="btn btn-default"><i class="fa fa-print"></i> Cetak COA</a>
                @can('coa.produkjadi.process')
                <a href="{{ route('qc.coa-finished-goods.edit', $coa) }}" class="btn btn-primary"><i class="fa fa-edit"></i> Edit</a>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
