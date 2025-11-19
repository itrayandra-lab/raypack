@extends('layouts.admin.app')
@section('title', 'Edit ' . $page . ': ' . $materialdetail->code)
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="{{ asset('dist/plugins/bootstrap-datepicker/css/bootstrap-datepicker.min.css') }}" rel="stylesheet">
   <style>
        .form-group { margin-bottom: 15px; }
        .select2-container { width: 100% !important; }
        .btn-loading::after { content: ""; position: absolute; width: 16px; height: 16px; top: 50%; left: 50%; transform: translate(-50%, -50%); border: 2px solid #fff; border-top-color: transparent; border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: translate(-50%, -50%) rotate(0deg); } 100% { transform: translate(-50%, -50%) rotate(360deg); } }
        #submitBtn { display: none; }
        #other-files-container { display: flex; flex-wrap: wrap; gap: 10px; }
        .file-input-group { display: flex; align-items: center; gap: 5px; flex: 0 0 calc(33.333% - 10px); min-width: 250px; }
        .file-input-group input[type="file"] { flex: 1; }
        .file-input-group .btn { padding: 6px 12px; white-space: nowrap; }
        @media (max-width: 768px) { .file-input-group { flex: 0 0 calc(50% - 10px); } }
        @media (max-width: 576px) { .file-input-group { flex: 0 0 100%; } }
    </style>
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Tambah {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    <form id="materialDetailForm" action="{{ route('materialdetail.update', $materialdetail->id) }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <h4 class="text-primary">
                            <i class="fa fa-exclamation-circle"></i> Informasi Wajib
                        </h4>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="code" class="required">Kode <span class="text-danger">*</span></label>
                                    <input type="text" id="code" name="code" class="form-control text-uppercase"
                                        value="{{ old('code', $materialdetail->code) }}" placeholder="Masukkan Kode" required>
                                </div>

                                <div class="form-group">
                                    <label for="supplier_id" class="required">Supplier</label>
                                    <select id="supplier_id" name="supplier_id" class="form-control select2-ajax" required>
                                        @if($materialdetail->supplier)
                                            <option value="{{ $materialdetail->supplier_id }}" selected>{{ $materialdetail->supplier->prefix . ' ' . $materialdetail->supplier->name }}</option>
                                        @endif
                                    </select>
                                </div>

                                <div class="form-group" style="display: none;">
                                    <label for="type" class="required">Tipe <span class="text-danger">*</span></label>
                                    <select id="type" name="type" class="form-control" required>
                                        <option value="1" {{ old('type', $materialdetail->type) == '1' ? 'selected' : '' }}>Detail Material</option>
                                    <option value="2" {{ old('type', $materialdetail->type) == '2' ? 'selected' : '' }}>Antara</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="raw_material_id" class="required">Nama Bahan Baku <span
                                            class="text-danger">*</span></label>
                                    <select id="raw_material_id" name="raw_material_id" class="form-control select2-ajax"
                                        required>
                                        @if($materialdetail->rawMaterial)
                                            <option value="{{ $materialdetail->raw_material_id }}" selected>{{ $materialdetail->rawMaterial->name }}</option>
                                        @endif
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="function_materials_id" class="required">Fungsi Bahan Baku <span
                                            class="text-danger">*</span></label>
                                    <select id="function_materials_id" name="function_materials_id"
                                        class="form-control select2-ajax" required>
                                        @if($materialdetail->functionMaterial)
                                            <option value="{{ $materialdetail->function_materials_id }}" selected>{{ $materialdetail->functionMaterial->name }}</option>
                                        @endif
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="dosage_form" class="required">Bentuk Sediaan <span
                                            class="text-danger">*</span></label>
                                    <select id="dosage_form" name="dosage_form" class="form-control select2" required>
                                        <option value="">- pilih sediaan -</option>
                                        @foreach (form_types() as $item)
                                            <option value="{{ $item }}" {{ $materialdetail->dosage_form == $item  ? 'selected' : '' }}>{{ $item }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="required">Status Halal <span class="text-danger">*</span></label>
                                    <div class="mt-2">
                                        <div class="radio">
                                            <input type="radio" name="is_halal" id="is_halal_yes" value="1" {{ old('is_halal', $materialdetail->is_halal) == '1' ? 'checked' : '' }} required>
                                            <label for="is_halal_yes">Halal</label>
                                        </div>
                                        <div class="radio">
                                            <input type="radio" name="is_halal" id="is_halal_no" value="0" {{ old('is_halal', $materialdetail->is_halal) == '0' ? 'checked' : '' }}>
                                            <label for="is_halal_no">Belum</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h4 class="text-muted">
                            <i class="fa fa-info-circle"></i> Informasi Tambahan (Opsional)
                        </h4>
                        <div class="row">
                            <div class="col-md-4">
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
                                    <input type="number" id="stock_quantity" name="stock_quantity" class="form-control"
                                        value="{{ old('stock_quantity', $materialdetail->stock_quantity) }}" placeholder="Masukkan Jumlah Stok">
                                </div>

                                <div class="form-group">
                                    <label for="manufacturer">Produsen</label>
                                    <input type="text" id="manufacturer" name="manufacturer" class="form-control"
                                        value="{{ old('manufacturer', $materialdetail->manufacturer) }}" placeholder="Masukkan Nama Produsen">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="manufacturer_country">Negara Produsen</label>
                                    <select id="manufacturer_country" name="manufacturer_country"
                                        class="form-control select2-country">
                                        @if($materialdetail->manufacturer_country)
                                            <option value="{{ $materialdetail->manufacturer_country }}" selected>{{ $materialdetail->manufacturer_country }}</option>
                                        @endif
                                    </select>
                                    <input type="hidden" id="manufacturer_country_hidden" value="{{ old('manufacturer_country', $materialdetail->manufacturer_country) }}">
                                </div>

                                <div class="form-group">
                                    <label for="halal_certified_by">Lembaga Sertifikasi Halal</label>
                                    <input type="text" id="halal_certified_by" name="halal_certified_by"
                                        class="form-control" value="{{ old('halal_certified_by', $materialdetail->halal_certified_by) }}"
                                        placeholder="Masukkan Nama Lembaga">
                                </div>

                                <div class="form-group">
                                    <label for="halal_certificate_number">No. Sertifikat Halal</label>
                                    <input type="text" id="halal_certificate_number" name="halal_certificate_number"
                                        class="form-control" value="{{ old('halal_certificate_number', $materialdetail->halal_certificate_number) }}"
                                        placeholder="Masukkan Nomor Sertifikat">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="halal_certificate_expiry">Tgl. Kedaluwarsa Sertifikat</label>
                                    <input type="text" id="halal_certificate_expiry" name="halal_certificate_expiry"
                                        class="form-control datepicker" value="{{ old('halal_certificate_expiry', $materialdetail->halal_certificate_expiry ? $materialdetail->halal_certificate_expiry->format('Y-m-d') : '') }}"
                                        placeholder="Pilih Tanggal" readonly>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h4>
                            <i class="fa fa-paperclip"></i> Unggah File
                        </h4>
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
                                    <label for="file_spesifikasi">File Spesifikasi</label>
                                    <input type="file" id="file_spesifikasi" name="file_spesifikasi"
                                        class="form-control">
                                    @if($materialdetail->files->where('type', 'Spesifikasi')->count())
                                        <small class="text-info">File saat ini: <a href="{{ asset('storage/' . $materialdetail->files->where('type', 'Spesifikasi')->first()->file_path) }}" target="_blank">Lihat File</a></small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>File Lainnya</label>
                                    <div id="other-files-container">
                                        <div class="file-input-group">
                                            <input type="file" name="other_files[]" class="form-control">
                                            <button class="btn btn-success add-file-btn" type="button">
                                                <i class="fa fa-plus"></i>
                                            </button>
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

                        <div class="mt-4 text-right">
                            <a href="{{ route('materialdetail.index') }}" class="btn btn-default">
                                <i class="fa fa-times"></i> Batal
                            </a>
                            <button type="button" class="btn btn-success" id="saveBtn">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                            <button type="button" class="btn btn-success btn-loading" id="submitBtn" disabled>
                                <i class="fa fa-spinner fa-spin"></i> Menyimpan...
                            </button>
                        </div>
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
    $('.select2').select2();

    function initSelect2(selector, url, placeholder) {
        $(selector).select2({
            placeholder: placeholder,
            allowClear: true,
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { term: params.term || '', page: params.page || 1 };
                },
                processResults: function(data) {
                    return { results: data.results || [], pagination: { more: false } };
                },
                cache: true
            }
        });
    }

    initSelect2('#supplier_id', '{{ route('materialdetail.search.suppliers') }}', 'Cari Supplier...');
    initSelect2('#raw_material_id', '{{ route('materialdetail.search.raw_materials') }}', 'Cari Bahan Baku...');
    initSelect2('#function_materials_id', '{{ route('materialdetail.search.function_materials') }}', 'Cari Fungsi Bahan Baku...');

    $('#raw_material_id').on('select2:select', function(e) {
        var data = e.params.data;

        $.ajax({
            url: '{{ route('materialdetail.get_raw_material_details') }}',
            type: 'GET',
            data: { id: data.id },
            success: function(response) {
                if (response.dosage_form) {
                    let $opt = $('#dosage_form option[value="' + response.dosage_form + '"]');
                    if ($opt.length) {
                        $('#dosage_form').val(response.dosage_form).trigger('change');
                    } else {
                        $('#dosage_form').append(new Option(response.dosage_form, response.dosage_form, true, true)).trigger('change');
                    }
                }

                if (response.function_material) {
                    let id = response.function_material.id;
                    let text = response.function_material.text;
                    let $funcOpt = $('#function_materials_id option[value="' + id + '"]');
                    if ($funcOpt.length) {
                        $('#function_materials_id').val(id).trigger('change');
                    } else {
                        $('#function_materials_id').append(new Option(text, id, true, true)).trigger('change');
                    }
                }
            }
        });
    });

    $('#raw_material_id').on('select2:clear', function() {
        $('#dosage_form').val('').trigger('change');
        $('#function_materials_id').val(null).trigger('change');
    });

    $('#manufacturer_country').select2({
        placeholder: "Cari Negara Produsen...",
        allowClear: true,
        ajax: {
            url: 'https://api.worldbank.org/v2/country?format=json&per_page=1000',
            dataType: 'json',
            delay: 250,
            processResults: function(data) {
                if (!data || data.length < 2) return { results: [] };
                const searchTerm = ($('.select2-search__field').val() || '').toLowerCase();
                const results = data[1]
                    .filter(c => c.name.toLowerCase().includes(searchTerm))
                    .map(c => ({ id: c.name, text: c.name }))
                    .sort((a, b) => a.text.localeCompare(b.text))
                    .slice(0, 20);

                const currentVal = $('#manufacturer_country_hidden').val();
                if (currentVal && !results.some(r => r.id === currentVal) && !searchTerm) {
                    results.unshift({ id: currentVal, text: currentVal });
                }
                return { results };
            },
            cache: true
        },
        minimumInputLength: 0
    });

    const initialCountry = $('#manufacturer_country_hidden').val();
    if (initialCountry && !$('#manufacturer_country').find("option[value='" + initialCountry + "']").length) {
        $('#manufacturer_country').append(new Option(initialCountry, initialCountry, true, true)).trigger('change');
    }

    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true,
        orientation: "bottom auto"
    });

    $('#other-files-container').on('click', '.add-file-btn', function() {
        $(this).removeClass('btn-success add-file-btn').addClass('btn-danger remove-file-btn').html('<i class="fa fa-minus"></i>');
        $('#other-files-container').append(`
            <div class="input-group mb-2 file-input-group">
                <input type="file" name="other_files[]" class="form-control">
                <span class="input-group-btn">
                    <button class="btn btn-danger remove-file-btn" type="button"><i class="fa fa-minus"></i></button>
                </span>
            </div>
        `);
    });

    $('#other-files-container').on('click', '.remove-file-btn', function() {
        $(this).closest('.file-input-group').remove();
        if ($('#other-files-container .file-input-group').length === 0) {
            $('#other-files-container').append(`
                <div class="input-group mb-2 file-input-group">
                    <input type="file" name="other_files[]" class="form-control">
                    <span class="input-group-btn">
                        <button class="btn btn-success add-file-btn" type="button"><i class="fa fa-plus"></i></button>
                    </span>
                </div>
            `);
        }
    });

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
                let errors = xhr.responseJSON?.errors || {};
                let msg = '';
                $.each(errors, function(k, v) { msg += v[0] + '\n'; });
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: msg || xhr.responseJSON?.message || 'Gagal memperbarui data.',
                    confirmButtonText: 'OK'
                });
            }
        });
    });
});
</script>
@endpush