@extends('layouts.admin.app')

@section('title', 'Quotation')

@section('content')
@php
    $isApproved = $quotation->isApproved();
    $fmt = fn ($v) => number_format((float) $v, 0, ',', '.');
    $fmtNetto = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
@endphp
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

        <div class="panel panel-primary">
            <div class="panel-heading clearfix">
                <h3 class="panel-title pull-left">Quotation {{ $quotation->label() }}
                    <span class="label {{ $isApproved ? 'label-success' : 'label-warning' }}">{{ $isApproved ? 'Disetujui' : 'Draft' }}</span>
                </h3>
                <div class="pull-right">
                    <a class="btn btn-default btn-sm" href="{{ route('costing.quotations.index') }}">Kembali</a>
                    <a class="btn btn-danger btn-sm" href="{{ route('costing.quotations.pdf', $quotation) }}" target="_blank" rel="noopener"><i class="fa fa-file-pdf-o"></i> Preview PDF</a>
                    @can('edit quotations')
                    <form method="POST" action="{{ route('costing.quotations.share', $quotation) }}" style="display:inline">
                        @csrf
                        <button class="btn btn-info btn-sm"><i class="fa fa-link"></i> Bagikan Link</button>
                    </form>
                    @if(! $isApproved)
                        <a class="btn btn-warning btn-sm" href="{{ route('costing.quotations.edit', $quotation) }}"><i class="fa fa-edit"></i> Edit</a>
                    @endif
                    @endcan
                    @can('approve quotations')
                        @if(! $isApproved)
                            <form method="POST" action="{{ route('costing.quotations.approve', $quotation) }}" style="display:inline" onsubmit="return confirm('Setujui quotation ini? HPP di dalamnya akan terkunci.')">
                                @csrf
                                <button class="btn btn-success btn-sm"><i class="fa fa-check"></i> ACC</button>
                            </form>
                        @endif
                    @endcan
                    @can('create quotations')
                        @if($isApproved)
                            <form method="POST" action="{{ route('costing.quotations.revise', $quotation) }}" style="display:inline" onsubmit="return confirm('Buat revisi quotation? HPP akan disalin dan bisa diedit.')">
                                @csrf
                                <button class="btn btn-warning btn-sm"><i class="fa fa-refresh"></i> Buat Revisi</button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>
            <div class="panel-body">
                <p><strong>Customer:</strong> {{ $quotation->customer?->full_name ?? '-' }} &nbsp;&nbsp; <strong>Perusahaan:</strong> {{ $quotation->company?->nama ?? '-' }}</p>
                @if(session('share_url'))
                    <div class="alert alert-success"><strong>Link persetujuan customer:</strong><br><input type="text" class="form-control" value="{{ session('share_url') }}" readonly onclick="this.select()"><small class="text-muted">Bagikan link ini ke customer. Tidak perlu login.</small></div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered" style="font-size:13px;">
                        <thead>
                            <tr>
                                <th style="width:45px">No</th>
                                <th>Nama Item</th>
                                <th style="width:90px">MoQ (Pcs)</th>
                                <th style="width:90px">Netto (g/ml)</th>
                                <th style="width:150px">Penawaran Harga/Pcs</th>
                                <th>Ket</th>
                            </tr>
                        </thead>
                        @forelse($quotation->items as $item)
                            @php
                                $rows = $item->hpp?->quotationRows ?? collect();
                                $span = max($rows->count(), 1);
                            @endphp
                            <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    @if($loop->first)
                                        <td class="text-center" rowspan="{{ $span }}">{{ $loop->parent->iteration }}</td>
                                        <td rowspan="{{ $span }}">
                                            <strong>{{ $item->hpp?->formula?->product_name ?? '-' }}</strong><br>
                                            <small class="text-muted">{{ $item->hpp?->hpp_no ?? '-' }} · {{ $item->hpp?->formula_number ?? '-' }}</small>
                                            <br><span class="label {{ $item->status === 'disetujui' ? 'label-success' : ($item->status === 'revisi' ? 'label-danger' : 'label-warning') }}">{{ $item->statusLabel() }}</span>
                                            @if($item->status === 'revisi' && $item->feedback_note)<br><small class="text-danger">Revisi: {{ $item->feedback_note }}</small>@endif
                                            @if($item->feedback_name)<br><small class="text-muted">Oleh {{ $item->feedback_name }} · {{ $item->feedback_at?->format('d/m/Y H:i') }}</small>@endif
                                        </td>
                                    @endif
                                    <td class="text-right">{{ $fmt($row->moq) }}</td>
                                    <td class="text-right">{{ $fmtNetto($row->netto_ml) }}</td>
                                    <td class="text-right"><strong>{{ $fmt($row->offer_price) }}</strong></td>
                                    <td>{{ $row->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>
                                        <strong>{{ $item->hpp?->formula?->product_name ?? '-' }}</strong><br>
                                        <small class="text-muted">{{ $item->hpp?->hpp_no ?? '-' }}</small>
                                    </td>
                                    <td colspan="4" class="text-center text-muted">HPP ini belum punya baris harga per MOQ.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        @empty
                            <tbody>
                                <tr><td colspan="6" class="text-center text-muted">Belum ada produk di quotation ini.</td></tr>
                            </tbody>
                        @endforelse
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
