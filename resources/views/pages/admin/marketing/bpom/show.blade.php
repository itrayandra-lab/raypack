@extends('layouts.admin.app')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title" style="display: inline-block;">{{ $page }}</h4>
                <span class="label label-primary pull-right" style="font-size: 14px; padding: 8px 12px; margin-top: 2px;">{{ $bpom->code }}</span>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Customer</label>
                            <p class="form-control-static">{{ $bpom->brand->customer->nama_customer }}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Brand</label>
                            <p class="form-control-static">{{ $bpom->brand->brand_name }}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Tanggal Pengajuan</label>
                            <p class="form-control-static">{{ $bpom->request_date->format('d/m/Y') }}</p>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <h4>Produk</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="25%">Penamaan Dalam Notifikasi</th>
                                        <th width="15%">Netto</th>
                                        <th width="15%">Kemasan Primer</th>
                                        <th width="15%">Kemasan Sekunder</th>
                                        <th width="10%">Bentuk</th>
                                        <th width="10%">Warna</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bpom->products as $index => $product)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <strong>{{ $bpom->brand->brand_name }} {{ $product->product_name }}</strong><br>
                                            <small class="text-muted">{{ $product->formula->formula_no }}</small>
                                        </td>
                                        <td>
                                            @foreach($product->nettos as $netto)
                                                {{ rtrim(rtrim(number_format($netto->netto_value, 2, '.', ''), '0'), '.') }} {{ $netto->uom->symbol }}{{ !$loop->last ? ', ' : '' }}
                                            @endforeach
                                        </td>
                                        <td>
                                            @php
                                                $primerPackagings = $product->packagingTypes->whereIn('type', ['Packaging Primer', 'Primary Master']);
                                            @endphp
                                            {{ $primerPackagings->pluck('package_name')->join(', ') ?: '-' }}
                                        </td>
                                        <td>
                                            @php
                                                $sekunderPackagings = $product->packagingTypes->whereIn('type', ['Packaging Sekunder', 'Packaging Features']);
                                            @endphp
                                            {{ $sekunderPackagings->pluck('package_name')->join(', ') ?: '-' }}
                                        </td>
                                        <td>{{ $product->product_form ?: '-' }}</td>
                                        <td>{{ $product->product_color ?: '-' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3">
                    @can('edit bpom')
                    <a href="{{ route('marketing.bpom.edit', $bpom->id) }}" class="btn btn-warning">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                    @endcan
                    <a href="{{ route('marketing.bpom.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
