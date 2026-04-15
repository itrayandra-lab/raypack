@extends('layouts.admin.app')
@section('title', 'Tambah Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Penerimaan Produk Jadi</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('warning_duplicate'))
                    <div class="alert alert-warning">
                        <strong>Peringatan Duplikasi:</strong> {{ session('warning_duplicate') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('warehouse.gudang-pj.store') }}" method="POST">
                    @csrf

                    {{-- Konfirmasi duplikasi (hidden, diaktifkan via JS jika ada warning) --}}
                    @if(session('warning_duplicate'))
                    <div class="alert alert-warning">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="confirm_duplicate" value="1" required>
                                <strong>Saya konfirmasi ingin menyimpan meskipun nomor batch sudah ada.</strong>
                            </label>
                        </div>
                    </div>
                    @endif

                    <div class="form-group {{ $errors->has('batch_number') ? 'has-error' : '' }}">
                        <label>Nomor Batch Produksi <span class="text-danger">*</span></label>
                        <input type="text" name="batch_number" class="form-control"
                               value="{{ old('batch_number') }}" placeholder="Contoh: PROD-2024-001" required>
                        <span class="help-block">Nomor batch dari proses produksi. Harus unik di Gudang Produk Jadi.</span>
                        @error('batch_number')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group {{ $errors->has('item_id') ? 'has-error' : '' }}">
                        <label>Nama Produk <span class="text-danger">*</span></label>
                        <select name="item_id" class="form-control select2" required>
                            <option value="">-- Pilih Produk --</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                    {{ $item->ingredient_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('item_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('warehouse_id') ? 'has-error' : '' }}">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('uom_id') ? 'has-error' : '' }}">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="uom_id" class="form-control select2" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" {{ old('uom_id') == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('uom_id')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('qty_total') ? 'has-error' : '' }}">
                                <label>Jumlah <span class="text-danger">*</span></label>
                                <input type="number" name="qty_total" class="form-control"
                                       value="{{ old('qty_total') }}" step="0.001" min="0.001" required>
                                @error('qty_total')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('date_in') ? 'has-error' : '' }}">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ old('date_in', date('Y-m-d')) }}" required>
                                @error('date_in')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group {{ $errors->has('expiry_date') ? 'has-error' : '' }}">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ old('expiry_date') }}">
                                @error('expiry_date')<span class="help-block text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label>Kategori Gudang</label>
                        <input type="text" class="form-control" value="Gudang Produk Jadi" disabled>
                        <span class="help-block">Ditetapkan otomatis oleh sistem.</span>
                    </div>

                    <div class="form-group">
                        <label>Status QC Awal</label>
                        <input type="text" class="form-control" value="Check QC" disabled>
                        <span class="help-block">Status awal selalu Check QC hingga diproses oleh tim QC.</span>
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-default mr-2">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection
