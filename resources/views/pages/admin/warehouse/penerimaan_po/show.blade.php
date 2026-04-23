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

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Header Info --}}
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless">
                            <tr>
                                <td width="35%" style="padding-left:0"><strong>No. Penerimaan</strong></td>
                                <td style="font-size:16px; font-weight:600">{{ $penerimaanPo->receipt_number }}</td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>No. PO</strong></td>
                                <td>
                                    <a href="{{ route('procurement-orders.show', $penerimaanPo->procurement_order_id) }}" style="font-weight:600">
                                        {{ $penerimaanPo->procurementOrder?->po_number ?? '-' }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>Supplier</strong></td>
                                <td>{{ $penerimaanPo->supplier?->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>Tanggal Terima</strong></td>
                                <td>{{ $penerimaanPo->received_date->format('d/m/Y') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless">
                            <tr>
                                <td width="35%"><strong>Status</strong></td>
                                <td>
                                    @if($penerimaanPo->status === 'confirmed')
                                        <span class="badge badge-success" style="font-size:13px; padding:6px 12px">✓ Dikonfirmasi</span>
                                    @else
                                        <span class="badge badge-warning" style="font-size:13px; padding:6px 12px">Draft</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat Oleh</strong></td>
                                <td>{{ $penerimaanPo->creator?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>No. Surat Jalan</strong></td>
                                <td>{{ $penerimaanPo->delivery_note ?? '-' }}</td>
                            </tr>
                            @if($penerimaanPo->notes)
                            <tr>
                                <td><strong>Catatan</strong></td>
                                <td>{{ $penerimaanPo->notes }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <hr style="margin:20px 0">
                <h4 style="margin-bottom:12px">Item yang Diterima</h4>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="50%">Nama Barang</th>
                                <th width="20%" class="text-center">Qty Diterima</th>
                                <th width="25%">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($penerimaanPo->items as $i => $item)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td><strong>{{ $item->description }}</strong></td>
                                <td class="text-center" style="font-size:15px; font-weight:600">
                                    {{ rtrim(rtrim(number_format($item->qty, 3), '0'), '.') }}
                                    <small class="text-muted">{{ $item->unit?->symbol ?? '-' }}</small>
                                </td>
                                <td>{{ $item->notes ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:16px">
                    <a href="{{ route('warehouse.penerimaan-po.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    @if($penerimaanPo->status === 'draft')
                        <a href="{{ route('warehouse.penerimaan-po.edit', $penerimaanPo->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                        <form action="{{ route('warehouse.penerimaan-po.confirm', $penerimaanPo->id) }}"
                              method="POST" style="display:inline"
                              onsubmit="return confirm('Konfirmasi penerimaan ini? Status PO akan diperbarui.')">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-check"></i> Konfirmasi Penerimaan
                            </button>
                        </form>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td { border: none !important; padding: 6px 8px; }
.bg-light { background-color: #f5f5f5; }
.table > thead > tr > th { font-size: 12px; font-weight: 600; }
.table > tbody > tr > td { vertical-align: middle; }
</style>
@endpush
