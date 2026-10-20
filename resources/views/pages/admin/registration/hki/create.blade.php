@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <form id="hkiForm" action="{{ route('registration.hki.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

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
                    <h4 class="panel-title"><i class="fa fa-certificate"></i> {{ $page }}</h4>
                </div>
                <div class="panel-body">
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
                                    <a href="javascript:void(0)" id="btnCreateBrand">Buat Brand</a> sekarang.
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
                                <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. HP <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="Contoh: 081234567890" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat Surat Menyurat <span class="text-danger">*</span></label>
                        <textarea name="mailing_address" class="form-control" rows="3" placeholder="Alamat lengkap untuk surat menyurat" required>{{ old('mailing_address') }}</textarea>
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
                                <label>KTP (PDF/Gambar/DOCX) <span class="text-danger">*</span></label>
                                <input type="file" name="ktp_file" id="ktp_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.docx,application/pdf,image/jpeg,image/png,image/webp,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                                <small class="text-muted">Format PDF, gambar (JPG/JPEG/PNG/WEBP), atau DOCX, maksimal 10 MB.</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Logo (JPG/JPEG) <span class="text-danger">*</span></label>
                                <input type="file" name="logo_file" id="logo_file" class="form-control" accept=".jpg,.jpeg,image/jpeg" required>
                                <small class="text-muted">Maksimal 5 MB, dimensi maksimal 1024 x 1024 pixel.</small>
                                <div id="logoError" class="text-danger" style="display: none; margin-top: 5px;"></div>
                                <div id="logoPreview" style="display: none; margin-top: 10px;">
                                    <img src="" alt="Preview Logo" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>TTD Elektronik Pemilik Merek (JPG/JPEG) <span class="text-danger">*</span></label>
                                <input type="file" name="signature_file" id="signature_file" class="form-control" accept=".jpg,.jpeg,image/jpeg" required>
                                <small class="text-muted">Format JPG/JPEG, maksimal 10 MB.</small>
                                <div id="signatureError" class="text-danger" style="display: none; margin-top: 5px;"></div>
                                <div id="signaturePreview" style="display: none; margin-top: 10px;">
                                    <img src="" alt="Preview TTD" style="max-width: 160px; max-height: 160px; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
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
                    <i class="fa fa-save"></i> Simpan Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="hkiBrandModal" tabindex="-1" role="dialog" aria-labelledby="hkiBrandModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="hki-brand-form" action="{{ route('registration.hki.brands.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="hkiBrandModalLabel">Tambah Brand</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Customer</label>
                        <input type="text" id="hki_brand_customer_name" class="form-control" readonly>
                        <input type="hidden" name="customer_id" id="hki_brand_customer_id">
                    </div>
                    <div class="form-group">
                        <label>Nama Brand <span class="text-danger">*</span></label>
                        <input type="text" name="brand_name" id="hki_brand_name" class="form-control" maxlength="255" required>
                    </div>
                    <div class="form-group">
                        <label>Kode Brand <span class="text-danger">*</span></label>
                        <input type="text" name="brand_code" id="hki_brand_code" class="form-control" maxlength="255" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="hki-brand-submit">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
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

        $.get("{{ route('registration.hki.brands-by-customer') }}", { customer_id: customerId, _: Date.now() })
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
        loadBrands($('#customer_id').val(), @json(old('brand_id')));
    }

    $('#btnCreateBrand').on('click', function() {
        const customerId = $('#customer_id').val();

        if (!customerId) {
            Swal.fire({
                icon: 'warning',
                title: 'Customer belum dipilih',
                text: 'Pilih customer terlebih dahulu.'
            });
            return;
        }

        const customerName = $('#customer_id option:selected').text();
        $('#hki-brand-form')[0].reset();
        $('#hki_brand_customer_id').val(customerId);
        $('#hki_brand_customer_name').val(customerName);
        $('#hkiBrandModal').modal('show');
    });

    $('#hkiBrandModal').on('shown.bs.modal', function() {
        $('#hki_brand_name').focus();
    });

    $('#hki-brand-form').on('submit', function(e) {
        e.preventDefault();

        const form = this;
        const submitBtn = $('#hki-brand-submit');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(form).attr('action'),
            method: 'POST',
            data: $(form).serialize(),
            success: function(response) {
                submitBtn.prop('disabled', false).html(originalHtml);

                const customerId = $('#hki_brand_customer_id').val();
                const newBrand = response.brand || null;

                $('#hkiBrandModal').modal('hide');
                loadBrands(customerId, newBrand ? newBrand.id : null);

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false).html(originalHtml);

                const response = xhr.responseJSON || {};
                let message = response.message || 'Terjadi kesalahan saat menyimpan brand.';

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

    const oldClasses = @json(old('classes', []));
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
