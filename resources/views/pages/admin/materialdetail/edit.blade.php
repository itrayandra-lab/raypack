@extends('layouts.admin.app')
@section('title', 'Edit ' . $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit {{ $page }}: {{ $materialdetail->code }}</h3>
            </div>
            <div class="panel-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form action="{{ route('materialdetail.update', $materialdetail->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="code">Kode</label>
                                <input type="text" id="code" name="code" class="form-control" value="{{ old('code', $materialdetail->code) }}" required>
                            </div>
                            <div class="form-group">
                                <label for="supplier_id">Pemasok</label>
                                <select id="supplier_id" name="supplier_id" class="form-control select2-ajax" required>
                                    @if($materialdetail->supplier)
                                    <option value="{{ $materialdetail->supplier_id }}" selected>{{ $materialdetail->supplier->name }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="type">Tipe</label>
                                <select id="type" name="type" class="form-control" required>
                                    <option value="1" {{ old('type', $materialdetail->type) == '1' ? 'selected' : '' }}>Detail Material</option>
                                    <option value="2" {{ old('type', $materialdetail->type) == '2' ? 'selected' : '' }}>Antara</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="raw_material_id">Nama Bahan Baku</label>
                                <select id="raw_material_id" name="raw_material_id" class="form-control select2-ajax" required>
                                    @if($materialdetail->rawMaterial)
                                    <option value="{{ $materialdetail->raw_material_id }}" selected>{{ $materialdetail->rawMaterial->name }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="function_materials_id">Fungsi Bahan Baku</label>
                                <select id="function_materials_id" name="function_materials_id" class="form-control select2-ajax" required>
                                    @if($materialdetail->functionMaterial)
                                    <option value="{{ $materialdetail->function_materials_id }}" selected>{{ $materialdetail->functionMaterial->name }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="dosage_form">Bentuk Sediaan</label>
                                <select id="dosage_form" name="dosage_form" class="form-control" required>
                                    <option value="Cair" {{ old('dosage_form', $materialdetail->dosage_form) == 'Cair' ? 'selected' : '' }}>Cair</option>
                                    <option value="Padat" {{ old('dosage_form', $materialdetail->dosage_form) == 'Padat' ? 'selected' : '' }}>Padat</option>
                                    <option value="Setengah Padat" {{ old('dosage_form', $materialdetail->dosage_form) == 'Setengah Padat' ? 'selected' : '' }}>Setengah Padat</option>
                                    <option value="Serbuk" {{ old('dosage_form', $materialdetail->dosage_form) == 'Serbuk' ? 'selected' : '' }}>Serbuk</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Status Halal</label>
                                <div class="radio">
                                    <label><input type="radio" name="is_halal" value="1" {{ old('is_halal', $materialdetail->is_halal) == '1' ? 'checked' : '' }}> Halal</label>
                                </div>
                                <div class="radio">
                                    <label><input type="radio" name="is_halal" value="0" {{ old('is_halal', $materialdetail->is_halal) == '0' ? 'checked' : '' }}> Tidak Halal</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="stock_type">Tipe Stok</label>
                                <select id="stock_type" name="stock_type" class="form-control">
                                    <option value="">Pilih Tipe</option>
                                    <option value="Gudang" {{ old('stock_type', $materialdetail->stock_type) == 'Gudang' ? 'selected' : '' }}>Gudang</option>
                                    <option value="Sample" {{ old('stock_type', $materialdetail->stock_type) == 'Sample' ? 'selected' : '' }}>Sample</option>
                                </select>
                            </div>
                             <div class="form-group">
                                <label for="stock_quantity">Jumlah Stok</label>
                                <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" value="{{ old('stock_quantity', $materialdetail->stock_quantity) }}">
                            </div>
                            <div class="form-group">
                                <label for="manufacturer">Produsen</label>
                                <input type="text" id="manufacturer" name="manufacturer" class="form-control" value="{{ old('manufacturer', $materialdetail->manufacturer) }}">
                            </div>
                            <div class="form-group">
                                <label for="manufacturer_country">Negara Produsen</label>
                                <input type="text" id="manufacturer_country" name="manufacturer_country" class="form-control" value="{{ old('manufacturer_country', $materialdetail->manufacturer_country) }}">
                            </div>
                            <div class="form-group">
                                <label for="halal_certified_by">Lembaga Sertifikasi Halal</label>
                                <input type="text" id="halal_certified_by" name="halal_certified_by" class="form-control" value="{{ old('halal_certified_by', $materialdetail->halal_certified_by) }}">
                            </div>
                            <div class="form-group">
                                <label for="halal_certificate_number">No. Sertifikat Halal</label>
                                <input type="text" id="halal_certificate_number" name="halal_certificate_number" class="form-control" value="{{ old('halal_certificate_number', $materialdetail->halal_certificate_number) }}">
                            </div>
                            <div class="form-group">
                                <label for="halal_certificate_expiry">Tgl. Kedaluwarsa Sertifikat</label>
                                <input type="date" id="halal_certificate_expiry" name="halal_certificate_expiry" class="form-control" value="{{ old('halal_certificate_expiry', $materialdetail->halal_certificate_expiry) }}">
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h4>Unggah File (Kosongkan jika tidak ingin mengubah)</h4>
                     <div class="row">
                        <div class="col-md-4"><div class="form-group"><label for="file_msds">File MSDS</label><input type="file" id="file_msds" name="file_msds" class="form-control"></div></div>
                        <div class="col-md-4"><div class="form-group"><label for="file_halal">File Sertifikat Halal</label><input type="file" id="file_halal" name="file_halal" class="form-control"></div></div>
                        <div class="col-md-4"><div class="form-group"><label for="other_files">Tambah File Lainnya</label><input type="file" id="other_files" name="other_files[]" class="form-control" multiple></div></div>
                    </div>
                    @if($materialdetail->files->count() > 0)
                    <h5>File yang Sudah Ada</h5>
                    <ul>
                        @foreach($materialdetail->files as $file)
                        <li><a href="{{ asset('storage/' . $file->file_path) }}" target="_blank">{{ $file->name }} ({{ $file->type }})</a></li>
                        @endforeach
                    </ul>
                    @endif

                    <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                    <a href="{{ route('materialdetail.index') }}" class="btn btn-default">Batal</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function initSelect2(selector, url, placeholder) {
        $(selector).select2({
            placeholder: placeholder,
            allowClear: true,
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { term: params.term || '', page: params.page || 1 };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return { results: data.results, pagination: { more: (params.page * 20) < data.total_count } };
                },
                cache: true
            }
        });
    }

    initSelect2('#supplier_id', '{{ route('materialdetail.search.suppliers') }}', 'Cari Pemasok...');
    initSelect2('#raw_material_id', '{{ route('materialdetail.search.raw_materials') }}', 'Cari Bahan Baku...');
    initSelect2('#function_materials_id', '{{ route('materialdetail.search.function_materials') }}', 'Cari Fungsi Bahan Baku...');
});
</script>
@endpush
