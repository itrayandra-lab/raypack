@extends('layouts.admin.app')

@section('title', 'Detail Permintaan Harga')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Permintaan Harga {{ $priceRequest->request_no }}</h3>
            </div>
            <div class="panel-body">
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <p style="margin:0;"><strong>Customer:</strong> {{ $priceRequest->customer?->nama_customer ?? '-' }}</p>

                    <div class="hpp-actions">
                        <a class="btn btn-default" href="{{ route('costing.price-requests.index') }}"><i class="fa fa-arrow-left"></i> Kembali</a>
                    </div>
                </div>

                <div class="row" style="margin-bottom:15px;">
                    <div class="col-sm-6">
                        <p style="margin-bottom:4px;"><strong>No Request:</strong> {{ $priceRequest->request_no }}</p>
                        <p style="margin-bottom:4px;"><strong>No Penawaran Harga:</strong>
                            @if ($priceRequest->quotation)
                                <a href="{{ route('costing.quotations.show', $priceRequest->quotation_id) }}">{{ $priceRequest->quotation->quotation_no }}</a>
                            @else
                                -
                            @endif
                        </p>
                    </div>
                    <div class="col-sm-6">
                        @can('view all column price requests')
                            <p style="margin-bottom:4px;"><strong>Diajukan Oleh:</strong> {{ $priceRequest->requester?->name ?? '-' }}</p>
                            <p style="margin-bottom:4px;"><strong>Tanggal:</strong> {{ $priceRequest->created_at?->format('d/m/Y H:i') ?? '-' }}</p>
                        @endcan
                    </div>
                </div>

                <table class="table table-bordered" style="margin-bottom:0; table-layout:fixed; width:100%;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:50px;">No</th>
                            <th style="width:35%;">No Formulasi</th>
                            <th>Deskripsi Brief</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($priceRequest->items as $index => $item)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $item->formula ? $item->formula->formula_no : '-' }}</td>
                                <td style="white-space:pre-line;">{{ $item->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">Belum ada item.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
