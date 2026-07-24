@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $jenisDusOptions = ['Master Dus Besar', 'Master Dus Kecil'];
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-edit"></i> Edit Data Sekunder</h4></div>
            <div class="panel-body">
                <div style="font-size:15px;font-weight:600;color:#333;margin-bottom:4px;">
                    {{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }} {{ $fmt($nettoLabel) }}{{ $uomSymbol }}
                </div>
                <div style="font-size:13px;color:#555;margin-bottom:15px;">
                    <strong>{{ $item->batch_no ?? '-' }}</strong>
                </div>

                <form method="POST" action="{{ route('ppic.sekunder.update', $item->id) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Jenis Dus</label>
                                <select name="jenis_dus" class="form-control">
                                    <option value="">- Pilih -</option>
                                    @foreach($jenisDusOptions as $opt)
                                    <option value="{{ $opt }}" {{ $sekunder->jenis_dus === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty/Dus</label>
                                <input type="number" name="qty_per_dus" class="form-control" value="{{ $sekunder->qty_per_dus }}" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Operator</label>
                                <input type="text" name="operator" class="form-control" value="{{ $sekunder->operator }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Dikerjakan (pcs)</label>
                                <input type="number" name="qty_dikerjakan" class="form-control" value="{{ $sekunder->qty_dikerjakan }}" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Produk Packing (Dus)</label>
                                <input type="text" name="qty_produk_packing" class="form-control" value="{{ $sekunder->qty_produk_packing }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Sample PerTinggal</label>
                                <input type="text" name="sample_pertinggal" class="form-control" value="{{ $sekunder->sample_pertinggal }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="2">{{ $sekunder->keterangan }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                            <a href="{{ route('ppic.sekunder.show', $item->id) }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
