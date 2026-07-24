@extends('layouts.admin.app')
@section('title', 'Tambah Stok Ruahan Manual')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Tambah Stok Ruahan Manual</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <ul style="margin-bottom:0;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.gudang-ruahan.store') }}" method="POST" class="form-horizontal">
                    @csrf

                    <div class="form-group">
                        <label class="col-md-3 control-label">Batch Number <span class="text-danger">*</span></label>
                        <div class="col-md-6">
                            <input type="text" name="batch_number" class="form-control" value="{{ old('batch_number') }}" placeholder="BATCH-001" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Nama Produk <span class="text-danger">*</span></label>
                        <div class="col-md-6">
                            <input type="text" name="nama_produk" class="form-control" value="{{ old('nama_produk') }}" placeholder="Nama produk / ruahan" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Quantity <span class="text-danger">*</span></label>
                        <div class="col-md-4">
                            <input type="number" name="qty" class="form-control" step="0.001" min="0.001" value="{{ old('qty') }}" required>
                        </div>
                        <div class="col-md-2">
                            <select name="uom_id" class="form-control" required>
                                <option value="">Pilih Satuan</option>
                                @foreach($uomList as $uom)
                                    <option value="{{ $uom->id }}" {{ old('uom_id') == $uom->id ? 'selected' : '' }}>{{ $uom->symbol ?? $uom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Expired Date</label>
                        <div class="col-md-4">
                            <input type="date" name="expired_date" class="form-control" value="{{ old('expired_date') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="col-md-offset-3 col-md-9">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                            <a href="{{ route('warehouse.gudang-ruahan.index') }}" class="btn btn-default">
                                <i class="fa fa-times"></i> Batal
                            </a>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>
@endsection
