@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <form id="hkiForm" action="{{ route('registration.hki.update', $hki->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali data berikut:</strong>
                <ul style="margin-bottom: 0;">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="panel panel-inverse">
                <div class="panel-heading">
                    <h4 class="panel-title"><i class="fa fa-edit"></i> {{ $page }}</h4>
                </div>
                <div class="panel-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        Ubah data pengajuan HKI di bawah ini. Biarkan kolom file kosong jika tidak ingin mengganti dokumen yang sudah ada.
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" id="customer_id" class="form-control" required>
                                    <option value="">Pilih Customer</option>
                                    @if($selectedCustomer)
                                    <option value="{{ $selectedCustomer->id }}" selected>
                                        {{ $selectedCustomer->nama_customer }}
                                    </option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Merek / Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" id="brand_id" class="form-control" required>
                                    <option value="">Pilih Customer terlebih dahulu</option>
                                </select>
                                <small id="brandInfo" class="text-warning" style="display: none;">
                                    <i class="fa fa-exclamation-triangle"></i> Customer ini belum memiliki brand.
                                    @can('create brands')
                                    <a href="{{ route('brands.create') }}" target="_blank">Buat Brand</a> terlebih dahulu.
                                    @else
                                    Silakan buat Brand terlebih dahulu.
                                    @endcan
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel panel-inverse">
                <div class="panel-heading">
                    <h4 class="panel-title"><i class="fa fa-user"></i> Data Pemohon</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $hki->email) }}" placeholder="nama@email.com" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. HP <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $hki->phone) }}" placeholder="Contoh: 081234567890" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat Surat Menyurat <span class="text-danger">*</span></label>
                        <textarea name="mailing_address" class="form-control" rows="3" placeholder="Alamat lengkap untuk surat menyurat" required>{{ old('mailing_address', $hki->mailing_address) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="panel panel-inverse">
                <div class="panel-heading">
                    <h4 class="panel-title"><i class="fa fa-paperclip"></i> Dokumen Pendukung</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>KTP (PDF/Gambar/DOCX)</label>
                                <input type="file" name="ktp_file" id="ktp_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.docx,application/pdf,image/jpeg,image/png,image/webp,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                <small class="text-muted">Format PDF, gambar (JPG/JPEG/PNG/WEBP), atau DOCX, maksimal 10 MB. Kosongkan jika tidak ingin mengubah.</small>
                                <div style="margin-top: 10px;">
                                    @php($ktpExtension = strtolower(pathinfo($hki->ktp_file, PATHINFO_EXTENSION)))
                                    @if($ktpExtension === 'pdf')
                                    <a href="{{ asset('storage/' . $hki->ktp_file) }}" target="_blank" class="btn btn-default btn-xs">
                                        <i class="fa fa-file-pdf-o text-danger"></i> Lihat KTP saat ini
                                    </a>
                                    @elseif(in_array($ktpExtension, ['doc', 'docx']))
                                    <a href="{{ asset('storage/' . $hki->ktp_file) }}" target="_blank" class="btn btn-default btn-xs">
                                        <i class="fa fa-file-word-o text-primary"></i> Lihat KTP saat ini ({{ strtoupper($ktpExtension) }})
                                    </a>
                                    @else
                                    <a href="{{ asset('storage/' . $hki->ktp_file) }}" target="_blank">
                                        <img src="{{ asset('storage/' . $hki->ktp_file) }}" alt="KTP saat ini" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Logo (JPG/JPEG)</label>
                                <input type="file" name="logo_file" id="logo_file" class="form-control" accept=".jpg,.jpeg,image/jpeg">
                                <small class="text-muted">Maksimal 5 MB, dimensi maksimal 1024 x 1024 pixel. Kosongkan jika tidak ingin mengubah.</small>
                                <div id="logoError" class="text-danger" style="display: none; margin-top: 5px;"></div>
                                <div style="margin-top: 10px;">
                                    <img src="{{ asset('storage/' . $hki->logo_file) }}" alt="Logo saat ini" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </div>
                                <div id="logoPreview" style="display: none; margin-top: 10px;">
                                    <img src="" alt="Preview Logo Baru" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>TTD Elektronik Pemilik Merek (JPG/JPEG)</label>
                                <input type="file" name="signature_file" id="signature_file" class="form-control" accept=".jpg,.jpeg,image/jpeg">
                                <small class="text-muted">Format JPG/JPEG, maksimal 10 MB. Kosongkan jika tidak ingin mengubah.</small>
                                <div id="signatureError" class="text-danger" style="display: none; margin-top: 5px;"></div>
                                <div style="margin-top: 10px;">
                                    <img src="{{ asset('storage/' . $hki->signature_file) }}" alt="TTD saat ini" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </div>
                                <div id="signaturePreview" style="display: none; margin-top: 10px;">
                                    <img src="" alt="Preview TTD Baru" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel panel-inverse">
                <div class="panel-heading">
                    <h4 class="panel-title"><i class="fa fa-list-ol"></i> Kelas HKI <span class="text-danger">*</span></h4>
                </div>
                <div class="panel-body">
                    <p class="text-muted">Pilih kelas HKI (1 - 45). Klik <strong>Tambah Kelas</strong> jika ingin mengajukan lebih dari satu kelas.</p>
                    <div id="classContainer"></div>
                    <button type="button" id="addClass" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Tambah Kelas
                    </button>
                </div>
            </div>

            <div class="form-group">
                <a href="{{ route('registration.hki.index') }}" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Perbarui Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#customer_id').select2({
        placeholder: 'Pilih Customer',
        allowClear: true,
        width: '100%',
        ajax: {
            url: "{{ route('registration.hki.search-customers') }}",
            dataType: 'json',
            delay: 300,
            data: params => ({ q: params.term || '', page: params.page || 1 }),
            processResults: data => data,
            cache: true
        }
    });

    $('#brand_id').select2({
        placeholder: 'Pilih Brand',
        allowClear: true
    });

    function loadBrands(customerId, selectedBrandId) {
        $('#brand_id').html('<option value="">Memuat brand...</option>');
        $('#brandInfo').hide();

        if (!customerId) {
            $('#brand_id').html('<option value="">Pilih Customer terlebih dahulu</option>');
            return;
        }

        $.get("{{ route('registration.hki.brands-by-customer') }}", { customer_id: customerId })
            .done(function(response) {
                const brands = response.brands || [];
                let options = '<option value="">Pilih Brand</option>';

                brands.forEach(function(brand) {
                    options += `<option value="${brand.id}">${brand.brand_name}</option>`;
                });

                $('#brand_id').html(options);

                if (brands.length === 0) {
                    $('#brandInfo').show();
                } else if (selectedBrandId) {
                    $('#brand_id').val(String(selectedBrandId)).trigger('change.select2');
                }
            })
            .fail(function() {
                $('#brand_id').html('<option value="">Gagal memuat brand</option>');
            });
    }

    $('#customer_id').on('change', function() {
        loadBrands($(this).val(), null);
    });

    if ($('#customer_id').val()) {
        loadBrands($('#customer_id').val(), @json(old('brand_id', $hki->brand_id)));
    }

    let classIndex = 0;

    function buildClassOptions(selected) {
        let options = '<option value="">Pilih Kelas</option>';

        for (let i = 1; i <= 45; i++) {
            const isSelected = String(selected) === String(i) ? ' selected' : '';
            options += `<option value="${i}"${isSelected}>Kelas ${i}</option>`;
        }

        return options;
    }

    function initClassSelects() {
        $('.class-select').each(function() {
            const $select = $(this);

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            $select.select2({
                placeholder: 'Pilih Kelas',
                allowClear: true,
                width: '100%'
            });
        });
    }

    function refreshClassOptions() {
        const selectedValues = $('.class-select').map(function() {
            return $(this).val();
        }).get().filter(Boolean);

        $('.class-select').each(function() {
            const currentValue = $(this).val();

            $(this).find('option').each(function() {
                const optionValue = $(this).val();
                if (!optionValue) {
                    return;
                }

                $(this).prop('disabled', selectedValues.includes(optionValue) && optionValue !== currentValue);
            });
        });

        initClassSelects();
    }

    function toggleRemoveButtons() {
        $('.remove-class').prop('disabled', $('.class-row').length <= 1);
    }

    function addClassRow(selected) {
        const index = classIndex++;

        const row = `
            <div class="row class-row" style="margin-bottom: 10px;">
                <div class="col-md-5 col-sm-8">
                    <select name="classes[${index}][class_number]" class="form-control class-select" required>
                        ${buildClassOptions(selected)}
                    </select>
                </div>
                <div class="col-md-3 col-sm-4">
                    <button type="button" class="btn btn-danger remove-class" title="Hapus kelas">
                        <i class="fa fa-trash"></i> Hapus
                    </button>
                </div>
            </div>
        `;

        $('#classContainer').append(row);
        refreshClassOptions();
        toggleRemoveButtons();
    }

    $(document).on('change', '.class-select', function() {
        const selectedValue = $(this).val();

        if (selectedValue) {
            const duplicateCount = $('.class-select').filter(function() {
                return $(this).val() === selectedValue;
            }).length;

            if (duplicateCount > 1) {
                $(this).val('').trigger('change.select2');
                Swal.fire({
                    icon: 'warning',
                    title: 'Kelas sudah dipilih',
                    text: 'Kelas ' + selectedValue + ' sudah dipilih pada baris lain. Silakan pilih kelas yang berbeda.'
                });
            }
        }

        refreshClassOptions();
    });

    $(document).on('click', '.remove-class', function() {
        $(this).closest('.class-row').remove();
        refreshClassOptions();
        toggleRemoveButtons();
    });

    $('#addClass').on('click', function() {
        addClassRow('');
    });

    const oldClasses = @json(old('classes', $hki->classes->map(fn ($class) => ['class_number' => $class->class_number])->values()));
    if (oldClasses.length > 0) {
        oldClasses.forEach(function(item) {
            addClassRow(item.class_number || '');
        });
    } else {
        addClassRow('');
    }

    $('#logo_file').on('change', function() {
        const input = this;
        const file = input.files[0];
        const errorBox = $('#logoError');
        const preview = $('#logoPreview');

        errorBox.hide().text('');
        preview.hide();

        if (!file) {
            return;
        }

        if (!['image/jpeg'].includes(file.type)) {
            errorBox.text('Logo harus berupa gambar JPG/JPEG.').show();
            input.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            errorBox.text('Ukuran logo maksimal 5 MB.').show();
            input.value = '';
            return;
        }

        const image = new Image();
        image.onload = function() {
            if (image.width > 1024 || image.height > 1024) {
                errorBox.text(`Dimensi logo ${image.width} x ${image.height} pixel melebihi batas 1024 x 1024 pixel.`).show();
                input.value = '';
                return;
            }

            preview.find('img').attr('src', image.src);
            preview.show();
        };
        image.src = URL.createObjectURL(file);
    });

    $('#signature_file').on('change', function() {
        const input = this;
        const file = input.files[0];
        const errorBox = $('#signatureError');
        const preview = $('#signaturePreview');

        errorBox.hide().text('');
        preview.hide();

        if (!file) {
            return;
        }

        if (!['image/jpeg'].includes(file.type)) {
            errorBox.text('TTD elektronik harus berupa gambar JPG/JPEG.').show();
            input.value = '';
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            errorBox.text('Ukuran TTD elektronik maksimal 10 MB.').show();
            input.value = '';
            return;
        }

        const image = new Image();
        image.onload = function() {
            preview.find('img').attr('src', image.src);
            preview.show();
        };
        image.src = URL.createObjectURL(file);
    });

    $('#hkiForm').on('submit', function(e) {
        e.preventDefault();

        const form = this;
        const submitBtn = $(form).find('button[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(form).attr('action'),
            method: 'POST',
            data: new FormData(form),
            processData: false,
            contentType: false,
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    confirmButtonText: 'OK'
                }).then(function() {
                    window.location.href = response.redirect;
                });
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false).html(originalHtml);

                const response = xhr.responseJSON || {};
                let message = response.message || 'Terjadi kesalahan saat menyimpan pengajuan HKI.';

                if (response.errors) {
                    message = Object.values(response.errors).flat().join('<br>');
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    html: message
                });
            }
        });
    });
});
</script>
@endpush
