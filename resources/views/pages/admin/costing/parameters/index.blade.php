@extends('layouts.admin.app')

@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info">
            Isi nama, jenis, tahap, nilai, dan status. Untuk biaya operasional, MOQ bersifat opsional. Contoh kurs: nama <strong>Kurs USD</strong>, jenis <strong>Kurs</strong>, nilai <strong>18500</strong>. Nilai kurs dicatat saja dan belum dikonversi otomatis. MOQ saat ini disimpan sebagai acuan dan belum otomatis memilih biaya pada kalkulasi.
        </div>

        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $page }}</h3></div>
            <div class="panel-body">
                @can('manage costing parameters')
                    <button type="button" id="add-parameter" class="btn btn-success btn-sm m-b-15" data-toggle="modal" data-target="#parameterModal">
                        <i class="fa fa-plus"></i> Tambah Parameter
                    </button>
                @endcan

                <div class="table-responsive">
                    <table id="parameters-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Parameter</th>
                                <th>Jenis</th>
                                <th>Nilai</th>
                                <th>MOQ</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@can('manage costing parameters')
<div class="modal fade" id="parameterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="parameterModalTitle">Tambah Parameter</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="parameter-form" action="{{ route('costing.parameters.store') }}" method="POST" autocomplete="off">
                @csrf
                <input type="hidden" name="_method" id="parameter_method" value="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="parameter_code">Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase" id="parameter_code" name="code" maxlength="40" pattern="[A-Za-z0-9_-]+" placeholder="Contoh: RATE_HPP_DOLAR" required>
                        <small class="text-muted" id="parameter-code-help">Gunakan huruf, angka, garis bawah, atau tanda hubung.</small>
                    </div>
                    <div class="form-group">
                        <label for="parameter_name">Nama Parameter <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="parameter_name" name="name" maxlength="100" placeholder="Contoh: PPN HPP, Kurs USD, Biaya Filling" required>
                    </div>
                    <div class="form-group">
                        <label for="parameter_type">Jenis <span class="text-danger">*</span></label>
                        <select class="form-control" id="parameter_type" name="parameter_type" required>
                            <option value="">Pilih Jenis</option>
                            <option value="tax">Pajak</option>
                            <option value="exchange_rate">Kurs</option>
                            <option value="operational_cost">Biaya Operasional</option>
                            <option value="quotation">Quotation</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="parameter_application_stage">Tahap <span class="text-danger">*</span></label>
                        <select class="form-control" id="parameter_application_stage" name="application_stage" required>
                            <option value="">Pilih Tahap</option>
                            <option value="hpp">HPP</option>
                            <option value="quotation">Penawaran</option>
                            <option value="both">Keduanya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="parameter_value">Nilai <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="parameter_value" name="value" min="0" step="0.0001" required>
                        <small class="text-muted" id="parameter-value-help">Isi nilai parameter.</small>
                    </div>
                    <div class="form-group" id="basis-quantity-group" style="display:none">
                        <label for="parameter_basis_quantity">MOQ / Basis Quantity</label>
                        <input type="number" class="form-control" id="parameter_basis_quantity" name="basis_quantity" min="0" step="0.0001" placeholder="Contoh: 500">
                        <small class="text-muted">Isi jumlah minimum yang menjadi acuan biaya. Kosongkan jika biaya tidak bertingkat.</small>
                    </div>
                    <div class="form-group">
                        <label for="parameter_is_active">Status <span class="text-danger">*</span></label>
                        <select class="form-control" id="parameter_is_active" name="is_active" required>
                            <option value="1">Aktif</option>
                            <option value="0">Tidak Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="parameter-submit">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const table = $('#parameters-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('costing.parameters.index') }}",
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal memuat parameter',
                    text: xhr.status + ' ' + xhr.statusText
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'type_label', name: 'parameter_type' },
            { data: 'value_label', name: 'value' },
            { data: 'basis_quantity_label', name: 'basis_quantity', orderable: false },
            { data: 'status_label', name: 'is_active', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    const form = $('#parameter-form');
    const modal = $('#parameterModal');

    function resetParameterForm() {
        form[0].reset();
        form.attr('action', "{{ route('costing.parameters.store') }}");
        $('#parameter_method').val('POST');
        $('#parameterModalTitle').text('Tambah Parameter');
        $('#parameter_is_active').val('1');
        $('#parameter_basis_quantity').val('');
        $('#parameter_code').prop('readonly', false);
        $('#parameter-code-help').text('Gunakan huruf, angka, garis bawah, atau tanda hubung.');
        $('#parameter-submit').html('<i class="fa fa-save"></i> Simpan');
        updateValueHelp();
    }

    function updateValueHelp() {
        const type = $('#parameter_type').val();
        const helpText = {
            tax: 'Masukkan nilai persentase, misalnya 11 untuk 11%.',
            exchange_rate: 'Masukkan nilai kurs dalam Rupiah, misalnya 18500. Tidak ada konversi otomatis.',
            operational_cost: 'Masukkan nominal biaya dalam Rupiah.',
            quotation: 'Masukkan nominal biaya dalam Rupiah.'
        };
        $('#parameter-value-help').text(helpText[type] || 'Isi nilai parameter.');
        $('#parameter_value').attr('max', type === 'tax' ? '100' : '');
        $('#basis-quantity-group').toggle(type === 'operational_cost');
    }

    function showErrors(xhr) {
        if (xhr.responseJSON && xhr.responseJSON.errors) {
            const messages = Object.values(xhr.responseJSON.errors).map(errors => errors[0]).join('<br>');
            Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: messages });
            return;
        }
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan sistem.'
        });
    }

    $('#add-parameter').on('click', resetParameterForm);
    $('#parameter_type').on('change', updateValueHelp);

    $(document).on('click', '.edit-parameter', function () {
        const data = JSON.parse($(this).attr('data-parameter'));
        resetParameterForm();
        $('#parameterModalTitle').text('Ubah Parameter');
        $('#parameter_code').val(data.code);
        const isSystemCode = ['VAT_HPP', 'VAT_QUOTATION', 'PRICE_DIVISOR', 'DEFAULT_ADDITION'].includes(data.code);
        $('#parameter_code').prop('readonly', isSystemCode);
        $('#parameter-code-help').text(isSystemCode
            ? 'Kode sistem tidak dapat diubah karena digunakan oleh kalkulasi internal.'
            : 'Gunakan huruf, angka, garis bawah, atau tanda hubung.');
        $('#parameter_name').val(data.name);
        $('#parameter_type').val(data.parameter_type);
        $('#parameter_application_stage').val(data.application_stage);
        $('#parameter_value').val(data.value);
        $('#parameter_basis_quantity').val(data.basis_quantity ?? '');
        $('#parameter_is_active').val(data.is_active ? '1' : '0');
        $('#parameter_method').val('PUT');
        form.attr('action', "{{ route('costing.parameters.index') }}/" + data.id);
        $('#parameter-submit').html('<i class="fa fa-save"></i> Simpan Perubahan');
        updateValueHelp();
        modal.modal('show');
    });

    // Duplikat: isi form tambah dengan data parameter yang ada; kode harus diisi baru.
    $(document).on('click', '.duplicate-parameter', function () {
        const data = JSON.parse($(this).attr('data-parameter'));
        resetParameterForm();
        $('#parameterModalTitle').text('Duplikat Parameter');
        $('#parameter_code').val('').prop('readonly', false);
        $('#parameter-code-help').text('Kode harus unik. Isi kode baru untuk salinan ini.');
        $('#parameter_name').val(data.name + ' (Salinan)');
        $('#parameter_type').val(data.parameter_type);
        $('#parameter_application_stage').val(data.application_stage);
        $('#parameter_value').val(data.value);
        $('#parameter_basis_quantity').val(data.basis_quantity ?? '');
        $('#parameter_is_active').val(data.is_active ? '1' : '0');
        $('#parameter_method').val('POST');
        form.attr('action', "{{ route('costing.parameters.store') }}");
        $('#parameter-submit').html('<i class="fa fa-save"></i> Simpan Salinan');
        updateValueHelp();
        modal.modal('show');
    });

    $('#parameter_code').on('input', function () {
        this.value = this.value.toUpperCase();
    });

    form.on('submit', function (e) {
        e.preventDefault();
        const submit = $('#parameter-submit');
        const original = submit.html();
        submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function (response) {
                modal.modal('hide');
                table.ajax.reload(null, false);
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            },
            error: showErrors,
            complete: function () {
                submit.prop('disabled', false).html(original);
            }
        });
    });

    $(document).on('submit', '.delete-parameter-form', function (e) {
        e.preventDefault();
        const deleteForm = $(this);
        Swal.fire({
            title: 'Hapus parameter?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: deleteForm.attr('action'),
                method: 'POST',
                data: deleteForm.serialize(),
                success: function (response) {
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: response.message, timer: 2000, showConfirmButton: false });
                },
                error: showErrors
            });
        });
    });
});
</script>
@endpush
