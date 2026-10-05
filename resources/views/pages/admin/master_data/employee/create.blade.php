@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-plus"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="employeeForm" action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row">
                    <div class="col-md-6">

                    {{-- Data Pekerjaan --}}
                    <div class="panel panel-default" style="border-top: 4px solid #337ab7;">
                        <div class="panel-heading" style="background: #337ab7; color: #fff;">
                            <h4 class="panel-title"><i class="fa fa-briefcase"></i> Data Pekerjaan</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="salutation">Sapaan</label>
                                        <select name="salutation" id="salutation" class="form-control">
                                            <option value="">Pilih Sapaan</option>
                                            <option value="Bpk.">Bpk.</option>
                                            <option value="Ibu">Ibu</option>
                                            <option value="Kak">Kak</option>
                                            <option value="Mas">Mas</option>
                                            <option value="Mbak">Mbak</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="employee_id">NIK <span class="text-danger">*</span></label>
                                        <input type="text" name="employee_id" id="employee_id" class="form-control" placeholder="Masukkan NIK" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="name">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama lengkap" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="division_id">Divisi <span class="text-danger">*</span></label>
                                        <select name="division_id" id="division_id" class="form-control" required>
                                            <option value="">Pilih Divisi</option>
                                            @foreach($divisions as $division)
                                                <option value="{{ $division->id }}">{{ $division->division_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="company_id">Perusahaan <span class="text-danger">*</span></label>
                                        <select name="company_id" id="company_id" class="form-control" required>
                                            <option value="">Pilih Perusahaan</option>
                                            @foreach($companies as $company)
                                                <option value="{{ $company->id }}">{{ $company->nama }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">Email</label>
                                        <input type="email" name="email" id="email" class="form-control" placeholder="Masukkan email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="phone">Telepon</label>
                                        <input type="text" name="phone" id="phone" class="form-control" placeholder="Masukkan nomor telepon">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="join_date">Tanggal Bergabung</label>
                                        <input type="date" name="join_date" id="join_date" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="end_date">Tanggal Selesai Kontrak</label>
                                        <input type="date" name="end_date" id="end_date" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select name="status" id="status" class="form-control" required>
                                            <option value="Active">Active</option>
                                            <option value="Resigned">Resigned</option>
                                            <option value="Terminated">Terminated</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="signature">Tanda Tangan</label>
                                        <input type="file" name="signature" id="signature" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG. Maksimal 10MB</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    </div>
                    <div class="col-md-6">

                    {{-- Data Pribadi --}}
                    <div class="panel panel-default" style="border-top: 4px solid #5cb85c;">
                        <div class="panel-heading" style="background: #5cb85c; color: #fff;">
                            <h4 class="panel-title"><i class="fa fa-user"></i> Data Pribadi</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="gender">Jenis Kelamin</label>
                                        <select name="gender" id="gender" class="form-control">
                                            <option value="">Pilih Jenis Kelamin</option>
                                            <option value="L">Laki-laki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="religion">Agama</label>
                                        <select name="religion" id="religion" class="form-control">
                                            <option value="">Pilih Agama</option>
                                            <option value="Islam">Islam</option>
                                            <option value="Kristen">Kristen</option>
                                            <option value="Katolik">Katolik</option>
                                            <option value="Hindu">Hindu</option>
                                            <option value="Buddha">Buddha</option>
                                            <option value="Konghucu">Konghucu</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="birth_place">Tempat Lahir</label>
                                        <input type="text" name="birth_place" id="birth_place" class="form-control" placeholder="Masukkan tempat lahir">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="birth_date">Tanggal Lahir</label>
                                        <input type="date" name="birth_date" id="birth_date" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">Alamat</label>
                                <textarea name="address" id="address" class="form-control" rows="3" placeholder="Masukkan alamat lengkap"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="education">Pendidikan Terakhir</label>
                                <select name="education" id="education" class="form-control">
                                    <option value="">Pilih Pendidikan</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="SMA/SMK">SMA/SMK</option>
                                    <option value="D1">D1</option>
                                    <option value="D2">D2</option>
                                    <option value="D3">D3</option>
                                    <option value="D4">D4</option>
                                    <option value="S1">S1</option>
                                    <option value="S2">S2</option>
                                    <option value="S3">S3</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Nomor Identitas --}}
                    <div class="panel panel-default" style="border-top: 4px solid #f0ad4e;">
                        <div class="panel-heading" style="background: #f0ad4e; color: #fff;">
                            <h4 class="panel-title"><i class="fa fa-credit-card"></i> Nomor Identitas</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="no_ktp">NIK KTP</label>
                                        <input type="text" name="no_ktp" id="no_ktp" class="form-control" placeholder="Masukkan NIK KTP">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="npwp">NPWP</label>
                                        <input type="text" name="npwp" id="npwp" class="form-control" placeholder="Masukkan nomor NPWP">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bpjs_tk">BPJS Ketenagakerjaan</label>
                                        <input type="text" name="bpjs_tk" id="bpjs_tk" class="form-control" placeholder="Masukkan nomor BPJS Ketenagakerjaan">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bpjs_kes">BPJS Kesehatan</label>
                                        <input type="text" name="bpjs_kes" id="bpjs_kes" class="form-control" placeholder="Masukkan nomor BPJS Kesehatan">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Rekening Bank --}}
                    <div class="panel panel-default" style="border-top: 4px solid #6f42c1;">
                        <div class="panel-heading" style="background: #6f42c1; color: #fff;">
                            <h4 class="panel-title"><i class="fa fa-bank"></i> Rekening Bank</h4>
                        </div>
                        <div class="panel-body">
                            <div id="bank-rows-container">
                                <div class="bank-row">
                                    <div class="bank-row-heading" style="background: #f5f5f5; padding: 6px 10px; margin-bottom: 10px; border-left: 4px solid #6f42c1;">
                                        <strong>Rekening ke-1</strong>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank <span class="text-danger">*</span></label>
                                                <select name="banks[0][bank_id]" class="form-control select2-bank">
                                                    <option value="">-- Pilih Bank --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. Rekening <span class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][account_number]" class="form-control" placeholder="Nomor rekening">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nama Pemilik <span class="text-danger">*</span></label>
                                                <input type="text" name="banks[0][account_name]" class="form-control" placeholder="Nama sesuai rekening">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Cabang</label>
                                                <input type="text" name="banks[0][branch]" class="form-control" placeholder="Cabang bank">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Catatan</label>
                                                <input type="text" name="banks[0][notes]" class="form-control" placeholder="Catatan (opsional)">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group" style="margin-top: 25px;">
                                                <label>
                                                    <input type="checkbox" name="banks[0][is_primary]" value="1"> Rekening Utama
                                                </label>
                                                <button type="button" class="btn btn-danger btn-xs pull-right remove-bank-row">
                                                    <i class="fa fa-trash"></i> Hapus
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <hr style="border-style: dashed; margin: 10px 0;">
                                </div>
                            </div>
                            <small class="text-muted"><i class="fa fa-info-circle"></i> Rekening bank bersifat opsional. Klik &quot;Tambah Rekening&quot; untuk menambah lebih dari satu.</small>
                            <div style="margin-top: 10px;">
                                <button type="button" class="btn btn-success btn-sm" id="btn-add-bank-row">
                                    <i class="fa fa-plus"></i> Tambah Rekening ke-2
                                </button>
                            </div>
                        </div>
                    </div>

                    </div>
                    </div>

                    {{-- Submit Buttons --}}
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Simpan Karyawan
                        </button>
                        <a href="{{ route('employees.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#signature').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const existing = $('#create_signature_preview');
                if (existing.length) {
                    existing.attr('src', e.target.result);
                } else {
                    $('#signature').closest('.form-group').prepend(
                        '<img id="create_signature_preview" src="' + e.target.result + '" alt="Preview" style="max-height: 60px; margin-bottom: 8px;">'
                    );
                }
            }
            reader.readAsDataURL(file);
        }
    });

    let bankRowIndex = 1;
    let bankOptionList = null;

    function updateBankAddButton() {
        const count = $('#bank-rows-container .bank-row').length;
        $('#btn-add-bank-row').html('<i class="fa fa-plus"></i> Tambah Rekening ke-' + (count + 1));
    }

    function renumberBankRows() {
        $('#bank-rows-container .bank-row').each(function(i) {
            $(this).find('.bank-row-heading strong').text('Rekening ke-' + (i + 1));
        });
        updateBankAddButton();
    }

    function ensureBankOptions(callback) {
        if (bankOptionList) {
            callback(bankOptionList);
            return;
        }
        $.get("{{ route('banks.list') }}", function(res) {
            if (res.success) bankOptionList = res.data;
            callback(bankOptionList || []);
        });
    }

    function initBankSelect($el) {
        ensureBankOptions(function(list) {
            if (list.length && !$el.find('option[value!=""]').length) {
                const opts = list.map(b => '<option value="' + b.id + '">' + (b.bank_code ? b.bank_code + ' - ' : '') + b.bank_name + '</option>').join('');
                $el.append(opts);
            }
            $el.select2({ placeholder: '-- Pilih Bank --', allowClear: true, width: '100%' });
        });
    }

    initBankSelect($('.select2-bank'));

    $('#btn-add-bank-row').on('click', function() {
        const idx = bankRowIndex++;
        const row = '<div class="bank-row">'
            + '<div class="bank-row-heading" style="background: #f5f5f5; padding: 6px 10px; margin-bottom: 10px; border-left: 4px solid #6f42c1;">'
            + '<strong>Rekening ke-' + (idx + 1) + '</strong>'
            + '</div>'
            + '<div class="row">'
            + '<div class="col-md-6"><div class="form-group"><label>Bank <span class="text-danger">*</span></label>'
            + '<select name="banks[' + idx + '][bank_id]" class="form-control select2-bank"><option value="">-- Pilih Bank --</option></select></div></div>'
            + '<div class="col-md-6"><div class="form-group"><label>No. Rekening <span class="text-danger">*</span></label>'
            + '<input type="text" name="banks[' + idx + '][account_number]" class="form-control" placeholder="Nomor rekening"></div></div>'
            + '</div>'
            + '<div class="row">'
            + '<div class="col-md-6"><div class="form-group"><label>Nama Pemilik <span class="text-danger">*</span></label>'
            + '<input type="text" name="banks[' + idx + '][account_name]" class="form-control" placeholder="Nama sesuai rekening"></div></div>'
            + '<div class="col-md-6"><div class="form-group"><label>Cabang</label>'
            + '<input type="text" name="banks[' + idx + '][branch]" class="form-control" placeholder="Cabang bank"></div></div>'
            + '</div>'
            + '<div class="row">'
            + '<div class="col-md-6"><div class="form-group"><label>Catatan</label>'
            + '<input type="text" name="banks[' + idx + '][notes]" class="form-control" placeholder="Catatan (opsional)"></div></div>'
            + '<div class="col-md-6"><div class="form-group" style="margin-top: 25px;">'
            + '<label><input type="checkbox" name="banks[' + idx + '][is_primary]" value="1"> Rekening Utama</label>'
            + '<button type="button" class="btn btn-danger btn-xs pull-right remove-bank-row"><i class="fa fa-trash"></i> Hapus</button>'
            + '</div></div>'
            + '</div>'
            + '<hr style="border-style: dashed; margin: 10px 0;">'
            + '</div>';
        $('#bank-rows-container').append(row);
        initBankSelect($('#bank-rows-container .bank-row:last .select2-bank'));
        renumberBankRows();
    });

    $(document).on('click', '.remove-bank-row', function() {
        $(this).closest('.bank-row').remove();
        renumberBankRows();
    });

    $('#employeeForm').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var originalHtml = $btn.html();

        $form.find('.alert-danger').remove();
        $form.find('.has-error').removeClass('has-error');
        $form.find('.help-block.text-danger').remove();

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.redirect) {
                    window.location.href = res.redirect;
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html(originalHtml);

                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    var list = '<ul class="mb-0">';
                    $.each(errors, function(field, msgs) {
                        list += '<li>' + msgs[0] + '</li>';
                        var $input = $form.find('[name="' + field + '"]');
                        if ($input.length) {
                            $input.closest('.form-group').addClass('has-error');
                            $input.after('<span class="help-block text-danger">' + msgs[0] + '</span>');
                        }
                    });
                    list += '</ul>';
                    $form.prepend('<div class="alert alert-danger">' + list + '</div>');
                    $('html, body').animate({ scrollTop: 0 }, 300);
                } else {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan server.';
                    $form.prepend('<div class="alert alert-danger">' + msg + '</div>');
                }
            }
        });
    });
});
</script>
@endpush