@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
@endpush
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="employeeForm" action="{{ route('employees.update', $employee->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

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
                                            @foreach(['Bpk.', 'Ibu', 'Kak', 'Mas', 'Mbak'] as $s)
                                                <option value="{{ $s }}" {{ $employee->salutation == $s ? 'selected' : '' }}>{{ $s }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="employee_id">NIK <span class="text-danger">*</span></label>
                                        <input type="text" name="employee_id" id="employee_id" class="form-control" value="{{ $employee->employee_id }}" placeholder="Masukkan NIK" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="name">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ $employee->name }}" placeholder="Masukkan nama lengkap" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="division_id">Divisi <span class="text-danger">*</span></label>
                                        <select name="division_id" id="division_id" class="form-control" required>
                                            <option value="">Pilih Divisi</option>
                                            @foreach($divisions as $division)
                                                <option value="{{ $division->id }}" {{ $employee->division_id == $division->id ? 'selected' : '' }}>{{ $division->division_name }}</option>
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
                                                <option value="{{ $company->id }}" {{ $employee->company_id == $company->id ? 'selected' : '' }}>{{ $company->nama }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">Email</label>
                                        <input type="email" name="email" id="email" class="form-control" value="{{ $employee->email }}" placeholder="Masukkan email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="phone">Telepon</label>
                                        <input type="text" name="phone" id="phone" class="form-control" value="{{ $employee->phone }}" placeholder="Masukkan nomor telepon">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="join_date">Tanggal Bergabung</label>
                                        <input type="date" name="join_date" id="join_date" class="form-control" value="{{ $employee->join_date ? $employee->join_date->format('Y-m-d') : '' }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="end_date">Tanggal Selesai Kontrak</label>
                                        <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $employee->end_date ? $employee->end_date->format('Y-m-d') : '' }}">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select name="status" id="status" class="form-control" required>
                                            <option value="Active" {{ $employee->status == 'Active' ? 'selected' : '' }}>Active</option>
                                            <option value="Resigned" {{ $employee->status == 'Resigned' ? 'selected' : '' }}>Resigned</option>
                                            <option value="Terminated" {{ $employee->status == 'Terminated' ? 'selected' : '' }}>Terminated</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="signature">Tanda Tangan</label>
                                        <div id="edit_signature_preview" style="margin-bottom: 10px;">
                                            @if($employee->signature)
                                                <img src="{{ getFile($employee->signature) }}" alt="Tanda Tangan" style="max-height: 60px; margin-bottom: 5px;"><br>
                                                <small class="text-muted"><i class="fa fa-check"></i> Tanda tangan sudah ada</small>
                                            @else
                                                <small class="text-muted"><i class="fa fa-info-circle"></i> Belum ada tanda tangan</small>
                                            @endif
                                        </div>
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
                                            <option value="L" {{ $employee->gender == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                            <option value="P" {{ $employee->gender == 'P' ? 'selected' : '' }}>Perempuan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="religion">Agama</label>
                                        <select name="religion" id="religion" class="form-control">
                                            <option value="">Pilih Agama</option>
                                            @foreach(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $r)
                                                <option value="{{ $r }}" {{ $employee->religion == $r ? 'selected' : '' }}>{{ $r }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="birth_place">Tempat Lahir</label>
                                        <input type="text" name="birth_place" id="birth_place" class="form-control" value="{{ $employee->birth_place }}" placeholder="Masukkan tempat lahir">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="birth_date">Tanggal Lahir</label>
                                        <input type="date" name="birth_date" id="birth_date" class="form-control" value="{{ $employee->birth_date ? $employee->birth_date->format('Y-m-d') : '' }}">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">Alamat</label>
                                <textarea name="address" id="address" class="form-control" rows="3" placeholder="Masukkan alamat lengkap">{{ $employee->address }}</textarea>
                            </div>

                            <div class="form-group">
                                <label for="education">Pendidikan Terakhir</label>
                                <select name="education" id="education" class="form-control">
                                    <option value="">Pilih Pendidikan</option>
                                    @foreach(['SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'] as $e)
                                        <option value="{{ $e }}" {{ $employee->education == $e ? 'selected' : '' }}>{{ $e }}</option>
                                    @endforeach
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
                                        <input type="text" name="no_ktp" id="no_ktp" class="form-control" value="{{ $employee->no_ktp }}" placeholder="Masukkan NIK KTP">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="npwp">NPWP</label>
                                        <input type="text" name="npwp" id="npwp" class="form-control" value="{{ $employee->npwp }}" placeholder="Masukkan nomor NPWP">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bpjs_tk">BPJS Ketenagakerjaan</label>
                                        <input type="text" name="bpjs_tk" id="bpjs_tk" class="form-control" value="{{ $employee->bpjs_tk }}" placeholder="Masukkan nomor BPJS Ketenagakerjaan">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bpjs_kes">BPJS Kesehatan</label>
                                        <input type="text" name="bpjs_kes" id="bpjs_kes" class="form-control" value="{{ $employee->bpjs_kes }}" placeholder="Masukkan nomor BPJS Kesehatan">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    </div>
                    </div>

                    {{-- Submit Buttons --}}
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Update Karyawan
                        </button>
                        <a href="{{ route('employees.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>

                {{-- Rekening Bank --}}
                <div class="panel panel-default" id="emp-bank-section" style="border-top: 4px solid #6f42c1;">
                    <div class="panel-heading" style="background:#6f42c1; color:#fff;">
                        <h4 class="panel-title"><i class="fa fa-bank"></i> Rekening Bank</h4>
                    </div>
                    <div class="panel-body">
                        <div id="emp-bank-accounts-list">
                            <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                        </div>
                        <div style="margin-top: 10px;">
                            <button type="button" class="btn btn-success btn-sm" id="btn-add-emp-bank">
                                <i class="fa fa-plus"></i> Tambah Rekening
                            </button>
                        </div>
                        <div id="emp-bank-form-wrapper" style="display:none; margin-top:15px;">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <span id="emp-bank-form-title">Tambah Rekening</span>
                                    <button type="button" class="close" id="btn-cancel-emp-bank"><span>&times;</span></button>
                                </div>
                                <div class="panel-body">
                                    <input type="hidden" id="emp_bank_account_id">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank <span class="text-danger">*</span></label>
                                                <select id="emp_ba_bank_id" class="form-control select2-emp-bank" required>
                                                    <option value="">-- Pilih Bank --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. Rekening <span class="text-danger">*</span></label>
                                                <input type="text" id="emp_ba_account_number" class="form-control" placeholder="Nomor rekening">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nama Pemilik <span class="text-danger">*</span></label>
                                                <input type="text" id="emp_ba_account_name" class="form-control" placeholder="Nama sesuai rekening">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Cabang</label>
                                                <input type="text" id="emp_ba_branch" class="form-control" placeholder="Cabang bank">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Catatan</label>
                                                <input type="text" id="emp_ba_notes" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group" style="margin-top:25px;">
                                                <label><input type="checkbox" id="emp_ba_is_primary"> Rekening Utama</label>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-save-emp-bank">
                                        <i class="fa fa-save"></i> Simpan Rekening
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    let currentEmpId = {{ $employee->id }};
    let empBankLoaded = false;
    let empBankListLoaded = false;

    // ===================== SIGNATURE PREVIEW =====================
    $('#signature').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#edit_signature_preview').html('<img src="' + e.target.result + '" alt="Preview" style="max-height: 60px; margin-bottom: 5px;"><br><small class="text-muted"><i class="fa fa-upload"></i> Tanda tangan baru akan diupload</small>');
            }
            reader.readAsDataURL(file);
        }
    });

    // ===================== FORM SUBMIT (AJAX) =====================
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

    // ===================== EMPLOYEE BANK ACCOUNT LOGIC =====================
    function loadEmpBankList(callback) {
        if (empBankListLoaded) { callback(); return; }
        $.get("{{ route('banks.list') }}", function(res) {
            if (res.success) {
                empBankListLoaded = true;
                const opts = res.data.map(b => `<option value="${b.id}">${b.bank_code ? b.bank_code + ' - ' : ''}${b.bank_name}</option>`).join('');
                $('#emp_ba_bank_id').append(opts);
            }
            $('#emp_ba_bank_id').select2({
                placeholder: '-- Pilih Bank --',
                allowClear: true,
                dropdownParent: $('#emp-bank-section'),
                width: '100%'
            });
            callback();
        });
    }

    function loadEmpBankAccounts(empId) {
        $.get("{{ route('bank-accounts.index') }}", { type: 'employee', id: empId }, function(res) {
            const list = $('#emp-bank-accounts-list');
            if (!res.success || res.data.length === 0) {
                list.html('<p class="text-muted text-center">Belum ada rekening bank.</p>');
                return;
            }
            let html = '<table class="table table-bordered table-sm"><thead><tr><th>Bank</th><th>No. Rekening</th><th>Nama</th><th>Cabang</th><th>Utama</th><th>Aksi</th></tr></thead><tbody>';
            res.data.forEach(function(acc) {
                const bankName = acc.bank ? (acc.bank.bank_code ? acc.bank.bank_code + ' - ' : '') + acc.bank.bank_name : '-';
                const primary = acc.is_primary ? '<span class="badge badge-success">Utama</span>' : '';
                html += `<tr>
                    <td>${bankName}</td>
                    <td>${acc.account_number}</td>
                    <td>${acc.account_name}</td>
                    <td>${acc.branch || '-'}</td>
                    <td>${primary}</td>
                    <td>
                        <button class="btn btn-xs btn-warning btn-edit-emp-bank"
                            data-id="${acc.id}" data-bank_id="${acc.bank_id}"
                            data-account_number="${acc.account_number}" data-account_name="${acc.account_name}"
                            data-branch="${acc.branch || ''}" data-notes="${acc.notes || ''}"
                            data-is_primary="${acc.is_primary ? 1 : 0}">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-xs btn-danger btn-delete-emp-bank" data-id="${acc.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            list.html(html);
        });
    }

    loadEmpBankList(function() {
        loadEmpBankAccounts(currentEmpId);
        empBankLoaded = true;
    });

    $('#btn-add-emp-bank').on('click', function() {
        $('#emp_bank_account_id').val('');
        $('#emp_ba_account_number, #emp_ba_account_name, #emp_ba_branch, #emp_ba_notes').val('');
        $('#emp_ba_is_primary').prop('checked', false);
        $('#emp-bank-form-title').text('Tambah Rekening');
        loadEmpBankList(function() {
            $('#emp_ba_bank_id').val('').trigger('change');
            $('#emp-bank-form-wrapper').show();
        });
    });

    $(document).on('click', '.btn-edit-emp-bank', function() {
        const d = $(this).data();
        $('#emp_bank_account_id').val(d.id);
        $('#emp_ba_account_number').val(d.account_number);
        $('#emp_ba_account_name').val(d.account_name);
        $('#emp_ba_branch').val(d.branch);
        $('#emp_ba_notes').val(d.notes);
        $('#emp_ba_is_primary').prop('checked', d.is_primary == 1);
        $('#emp-bank-form-title').text('Edit Rekening');
        loadEmpBankList(function() {
            $('#emp_ba_bank_id').val(d.bank_id).trigger('change');
            $('#emp-bank-form-wrapper').show();
        });
    });

    $('#btn-cancel-emp-bank').on('click', function() { $('#emp-bank-form-wrapper').hide(); });

    $('#btn-save-emp-bank').on('click', function() {
        const accountId = $('#emp_bank_account_id').val();
        const payload = {
            bank_id: $('#emp_ba_bank_id').val(),
            account_number: $('#emp_ba_account_number').val(),
            account_name: $('#emp_ba_account_name').val(),
            branch: $('#emp_ba_branch').val(),
            notes: $('#emp_ba_notes').val(),
            is_primary: $('#emp_ba_is_primary').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        if (!payload.bank_id || !payload.account_number || !payload.account_name) {
            Swal.fire('Perhatian', 'Bank, No. Rekening, dan Nama wajib diisi.', 'warning');
            return;
        }
        let url, method;
        if (accountId) {
            url = "{{ url('portal/bank-accounts') }}/" + accountId;
            method = 'PUT';
        } else {
            url = "{{ route('bank-accounts.store') }}";
            method = 'POST';
            payload.type = 'employee';
            payload.id = currentEmpId;
        }
        $.ajax({
            url, method, data: payload,
            success: function(res) {
                if (res.success) {
                    $('#emp-bank-form-wrapper').hide();
                    loadEmpBankAccounts(currentEmpId);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-emp-bank', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus rekening ini?', icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#d33',
            confirmButtonText: 'Hapus', cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/bank-accounts') }}/" + id,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function() {
                        loadEmpBankAccounts(currentEmpId);
                        Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1500, showConfirmButton: false });
                    }
                });
            }
        });
    });
    // ===================== END EMPLOYEE BANK ACCOUNT LOGIC =====================
});
</script>
@endpush