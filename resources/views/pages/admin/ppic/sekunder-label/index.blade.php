@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h4 class="panel-title" style="margin:0;"><i class="fa fa-tags"></i> Sekunder Label — Label per Batch Produk</h4>
                <a href="{{ route('ppic.sekunder-label.create') }}" class="btn btn-sm btn-white"><i class="fa fa-plus"></i> Buat Label</a>
            </div>
            <div class="panel-body">
                <form method="GET" action="{{ route('ppic.sekunder-label.index') }}" class="form-inline" style="margin-bottom:12px;display:flex;gap:8px;">
                    <input type="text" name="search" class="form-control" style="flex:1;" placeholder="Cari batch / produk / brand..." value="{{ $search }}">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Cari</button>
                    @if($search !== '')
                    <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-default"><i class="fa fa-times"></i> Reset</a>
                    @endif
                </form>

                @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Batch</th>
                                <th>Produk</th>
                                <th>Qty Dikerjakan</th>
                                <th>Label Dus</th>
                                <th>Draft / Dikirim</th>
                                <th style="width:110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                            @php
                                $agg = $boxAgg->get($row->id);
                                $dus = $agg?->dus ?? 0;
                                $qty = (float) ($agg?->qty ?? 0);
                                $draftDus = $agg?->draft_dus ?? 0;
                                $dikirimDus = $agg?->dikirim_dus ?? 0;
                                $prod = $row->production;
                                $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                                $nettoVal = $prod?->netto;
                                $nettoFmt = ($nettoVal === null || $nettoVal === '') ? '' : (((float) $nettoVal == (int) (float) $nettoVal) ? number_format((float) $nettoVal, 0, ',', '.') : rtrim(rtrim(number_format((float) $nettoVal, 3, ',', '.'), '0'), ','));
                            @endphp
                            <tr>
                                <td><strong>{{ $row->batch_no }}</strong></td>
                                <td>{{ $namaProduk }} {{ $nettoFmt }}{{ $prod?->uom?->symbol ?? '' }}</td>
                                <td>{{ number_format($row->sekunderJob?->qty_dikerjakan ?? 0, 0, ',', '.') }} pcs</td>
                                <td><strong>{{ $dus }}</strong> dus / {{ number_format($qty, 0, ',', '.') }} pcs</td>
                                <td><span class="label label-default">{{ $draftDus }} draft</span> <span class="label label-primary">{{ $dikirimDus }} dikirim</span></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fa fa-gear"></i> Aksi <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right">
                                            <li><a href="{{ route('ppic.sekunder-label.show', $row->id) }}"><i class="fa fa-eye"></i> Detail</a></li>
                                            <li><a href="{{ route('ppic.sekunder-label.print-label', $row->id) }}" target="_blank"><i class="fa fa-print"></i> Print Label</a></li>
                                            @can('ppic.produksi.update')
                                            <li><a href="{{ route('ppic.sekunder-label.edit', $row->id) }}"><i class="fa fa-edit"></i> Edit</a></li>
                                            <li class="divider"></li>
                                            <li>
                                                <a href="#" onclick="event.preventDefault(); if(confirm('Yakin hapus seluruh label batch {{ $row->batch_no }} ({{ $dus }} dus)? Hanya bisa jika semua dus masih Draft.')){ document.getElementById('delete-label-{{ $row->id }}').submit(); }">
                                                    <i class="fa fa-trash text-danger"></i> <span class="text-danger">Hapus</span>
                                                </a>
                                                <form id="delete-label-{{ $row->id }}" action="{{ route('ppic.sekunder-label.destroy', $row->id) }}" method="POST" style="display:none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            </li>
                                            @endcan
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted">Belum ada label. Klik <strong>Buat Label</strong> untuk membuat label baru per batch.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $rows->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
