@extends('layouts.admin.app')
@section('title', 'Edit ' . $page . ': ' . $materialdetail->code)
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="{{ asset('dist/plugins/bootstrap-datepicker/css/bootstrap-datepicker.min.css') }}" rel="stylesheet">
    <style>
        .form-group {
            margin-bottom: 15px;
        }
        .select2-container {
            width: 100% !important;
        }
        .form-group label.required:after {
            content: " *";
            color: red;
        }
        .btn-loading::after {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 2px solid #fff;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }
        #submitBtn {
            display: none;
        }
    </style>
@endpush
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit {{ $page }}: {{ $materialdetail->code }}</h3>
            </div>
            <div class="panel-body">
                <form id="materialDetailForm" action="{{ route('materialdetail.update', $materialdetail->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="code" class="required">Kode</label>
                                <input type="text" id="code" name="code" class="form-control" value="{{ old('code', $materialdetail->code) }}" placeholder="Masukkan Kode" required>
                            </div>
                            <div class="form-group">
                                <label for="supplier_id" class="required">Pemasok</label>
                                <select id="supplier_id" name="supplier_id" class="form-control select2-ajax" required>
                                    @if($materialdetail->supplier)
                                        <option value="{{ $materialdetail->supplier_id }}" selected>{{ $materialdetail->supplier->name }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="type" class="required">Tipe</label>
                                <select id="type" name="type" class="form-control" required>
                                    <option value="1" {{ old('type', $materialdetail->type) == '1' ? 'selected' : '' }}>Detail Material</option>
                                    <option value="2" {{ old('type', $materialdetail->type) == '2' ? 'selected' : '' }}>Antara</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="raw_material_id" class="required">Nama Bahan Baku</label>
                                <select id="raw_material_id" name="raw_material_id" class="form-control select2-ajax" required>
                                    @if($materialdetail->rawMaterial)
                                        <option value="{{ $materialdetail->raw_material_id }}" selected>{{ $materialdetail->rawMaterial->name }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="function_materials_id" class="required">Fungsi Bahan Baku</label>
                                <select id="function_materials_id" name="function_materials_id" class="form-control select2-ajax" required>
                                    @if($materialdetail->functionMaterial)
                                        <option value="{{ $materialdetail->function_materials_id }}" selected>{{ $materialdetail->functionMaterial->name }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="dosage_form" class="required">Bentuk Sediaan</label>
                                <select id="dosage_form" name="dosage_form" class="form-control" required>
                                    <option value="Cair" {{ old('dosage_form', $materialdetail->dosage_form) == 'Cair' ? 'selected' : '' }}>Cair</option>
                                    <option value="Padat" {{ old('dosage_form', $materialdetail->dosage_form) == 'Padat' ? 'selected' : '' }}>Padat</option>
                                    <option value="Setengah Padat" {{ old('dosage_form', $materialdetail->dosage_form) == 'Setengah Padat' ? 'selected' : '' }}>Setengah Padat</option>
                                    <option value="Serbuk" {{ old('dosage_form', $materialdetail->dosage_form) == 'Serbuk' ? 'selected' : '' }}>Serbuk</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="required">Status Halal</label>
                                <div class="col-sm-12" style="padding: 0;">
                                    <div class="radio">
                                        <input type="radio" name="is_halal" id="is_halal_yes" value="1" {{ old('is_halal', $materialdetail->is_halal) == '1' ? 'checked' : '' }} required>
                                        <label for="is_halal_yes">Halal</label>
                                    </div>
                                    <div class="radio">
                                        <input type="radio" name="is_halal" id="is_halal_no" value="0" {{ old('is_halal', $materialdetail->is_halal) == '0' ? 'checked' : '' }}>
                                        <label for="is_halal_no">Tidak Halal</label>
                                    </div>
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
                                <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" value="{{ old('stock_quantity', $materialdetail->stock_quantity) }}" placeholder="Masukkan Jumlah Stok">
                            </div>
                            <div class="form-group">
                                <label for="manufacturer">Produsen</label>
                                <input type="text" id="manufacturer" name="manufacturer" class="form-control" value="{{ old('manufacturer', $materialdetail->manufacturer) }}" placeholder="Masukkan Nama Produsen">
                            </div>
                            <div class="form-group">
                                <label for="manufacturer_country">Negara Produsen</label>
                                <select id="manufacturer_country" name="manufacturer_country" class="form-control select2-country">
                                    @if($materialdetail->manufacturer_country)
                                        <option value="{{ $materialdetail->manufacturer_country }}" selected>{{ $materialdetail->manufacturer_country }}</option>
                                    @endif
                                </select>
                                <input type="hidden" id="manufacturer_country_hidden" value="{{ old('manufacturer_country', $materialdetail->manufacturer_country) }}">
                            </div>
                            <div class="form-group">
                                <label for="halal_certified_by">Lembaga Sertifikasi Halal</label>
                                <input type="text" id="halal_certified_by" name="halal_certified_by" class="form-control" value="{{ old('halal_certified_by', $materialdetail->halal_certified_by) }}" placeholder="Masukkan Nama Lembaga">
                            </div>
                            <div class="form-group">
                                <label for="halal_certificate_number">No. Sertifikat Halal</label>
                                <input type="text" id="halal_certificate_number" name="halal_certificate_number" class="form-control" value="{{ old('halal_certificate_number', $materialdetail->halal_certificate_number) }}" placeholder="Masukkan Nomor Sertifikat">
                            </div>
                            <div class="form-group">
                                <label for="halal_certificate_expiry">Tgl. Kedaluwarsa Sertifikat</label>
                                <input type="text" id="halal_certificate_expiry" name="halal_certificate_expiry" class="form-control datepicker" value="{{ old('halal_certificate_expiry', $materialdetail->halal_certificate_expiry ? $materialdetail->halal_certificate_expiry->format('Y-m-d') : '') }}" placeholder="Pilih Tanggal Kedaluwarsa" readonly>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h4>Unggah File (Kosongkan jika tidak ingin mengubah)</h4>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="file_msds">File MSDS</label>
                                <input type="file" id="file_msds" name="file_msds" class="form-control">
                                @if($materialdetail->files->where('type', 'MSDS')->count())
                                    <small class="text-info">File saat ini: <a href="{{ asset('storage/' . $materialdetail->files->where('type', 'MSDS')->first()->file_path) }}" target="_blank">Lihat File</a></small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="file_halal">File Sertifikat Halal</label>
                                <input type="file" id="file_halal" name="file_halal" class="form-control">
                                @if($materialdetail->files->where('type', 'Sertifikat Halal')->count())
                                    <small class="text-info">File saat ini: <a href="{{ asset('storage/' . $materialdetail->files->where('type', 'Sertifikat Halal')->first()->file_path) }}" target="_blank">Lihat File</a></small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>File Lainnya</label>
                                <div id="other-files-container">
                                    <div class="input-group mb-2 file-input-group">
                                        <input type="file" name="other_files[]" class="form-control">
                                        <span class="input-group-btn">
                                            <button class="btn btn-success add-file-btn" type="button"><i class="fa fa-plus"></i></button>
                                        </span>
                                    </div>
                                </div>
                                @if($materialdetail->files->where('type', 'Lainnya')->count() > 0)
                                    <p class="mt-2 mb-0"><strong>File Lainnya yang Sudah Ada:</strong></p>
                                    <ul class="list-unstyled">
                                        @foreach($materialdetail->files->where('type', 'Lainnya') as $file)
                                            <li>
                                                <a href="{{ asset('storage/' . $file->file_path) }}" target="_blank">{{ $file->name }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-success" id="saveBtn">Simpan Perubahan</button>
                    <button type="button" class="btn btn-success btn-loading" id="submitBtn" disabled>Menyimpan...</button>
                    <a href="{{ route('materialdetail.index') }}" class="btn btn-default">Batal</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="{{ asset('dist/plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js') }}"></script>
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

    $('#manufacturer_country').select2({
        placeholder: "Cari Negara Produsen...",
        allowClear: true,
        ajax: {
            url: 'https://api.worldbank.org/v2/country?format=json&per_page=1000',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {};
            },
            processResults: function (data) {
                if (!data || data.length < 2) {
                    return { results: [] };
                }
                const searchTerm = $('.select2-search__field').val().toLowerCase();
                const countryList = data[1];
                const results = countryList
                    .filter(country => country.name.toLowerCase().includes(searchTerm))
                    .map(country => ({
                        id: country.name,
                        text: country.name
                    }))
                    .sort((a, b) => a.text.localeCompare(b.text));
                
                const currentVal = $('#manufacturer_country_hidden').val();
                if (currentVal && !results.some(r => r.id === currentVal) && !searchTerm) {
                    results.unshift({ id: currentVal, text: currentVal });
                }

                return { results: results.slice(0, 20) };
            },
            cache: true
        },
        minimumInputLength: 0
    });

    const initialCountryValue = $('#manufacturer_country_hidden').val();
    if (initialCountryValue) {
        if(!$('#manufacturer_country').find("option[value='" + initialCountryValue + "']").length) {
            $('#manufacturer_country').append(new Option(initialCountryValue, initialCountryValue, true, true)).trigger('change');
        }
    }

    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true,
        orientation: "bottom auto"
    });

    $('#other-files-container').on('click', '.add-file-btn', function() {
        const newFileInputGroup = `
            <div class="input-group mb-2 file-input-group">
                <input type="file" name="other_files[]" class="form-control">
                <span class="input-group-btn">
                    <button class="btn btn-danger remove-file-btn" type="button"><i class="fa fa-minus"></i></button>
                </span>
            </div>
        `;
        $(this).removeClass('btn-success add-file-btn').addClass('btn-danger remove-file-btn').html('<i class="fa fa-minus"></i>');
        $('#other-files-container').append(newFileInputGroup);
    });

    $('#other-files-container').on('click', '.remove-file-btn', function() {
        $(this).closest('.file-input-group').remove();
        if ($('#other-files-container').children('.file-input-group').length === 0) {
            const initialFileInput = `
                <div class="input-group mb-2 file-input-group">
                    <input type="file" name="other_files[]" class="form-control">
                    <span class="input-group-btn">
                        <button class="btn btn-success add-file-btn" type="button"><i class="fa fa-plus"></i></button>
                    </span>
                </div>
            `;
            $('#other-files-container').append(initialFileInput);
        }
    });

    // Form Submission with SweetAlert2
    $('#saveBtn').on('click', function() {
        const $saveBtn = $(this);
        const $submitBtn = $('#submitBtn');
        $saveBtn.hide();
        $submitBtn.show();

        let formData = new FormData($('#materialDetailForm')[0]);

        $.ajax({
            url: $('#materialDetailForm').attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $submitBtn.hide();
                $saveBtn.show();
                Swal.fire({
                    icon: 'success',
                    title: 'Sukses',
                    text: response.message || 'Detail Bahan Baku berhasil diperbarui.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = '{{ route('materialdetail.index') }}';
                });
            },
            error: function(xhr) {
                $submitBtn.hide();
                $saveBtn.show();
                let errors = xhr.responseJSON.errors || {};
                let errorMessage = '';
                $.each(errors, function(key, value) {
                    errorMessage += `${value[0]}\n`;
                });
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: errorMessage || xhr.responseJSON.message || 'Gagal memperbarui data.',
                    confirmButtonText: 'OK'
                });
            }
        });
    });
});
</script>
@endpush