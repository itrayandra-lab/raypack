@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-pencil"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Petunjuk:</strong> Ubah informasi header stability test di bawah ini.
                </div>

                <form id="stabilityHeaderForm" action="{{ route('stability-headers.update', $header->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="formula_id">Formulasi <span class="text-danger">*</span></label>
                                <select class="form-control" id="formula_id" name="formula_id" required style="width:100%;">
                                    <option value="">-- Pilih Formulasi --</option>
                                    @if($header->formula)
                                    <option value="{{ $header->formula->id }}" selected>{{ $header->formula->formula_no }} - {{ $header->formula->product_name }}</option>
                                    @endif
                                </select>
                                <input type="hidden" name="request_id" id="request_id" value="{{ old('request_id', $header->request_id) }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="data_no">Data No</label>
                                <input type="text" id="data_no" name="data_no" class="form-control" value="{{ old('data_no', $header->data_no) }}">
                                <small class="text-muted">Otomatis dibuat berdasarkan kode perusahaan &amp; tahun, dapat diubah manual</small>
                            </div>
                        </div>
                    </div>

                    <!-- Formula Info Display -->
                    <div id="formula-info">
                        <div class="well well-sm">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th width="40%">No. Formulasi:</th>
                                            <td id="info-formula-no">{{ $header->formula ? $header->formula->formula_no : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Produk:</th>
                                            <td id="info-product-name">{{ $header->formula ? $header->formula->product_name : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Brand:</th>
                                            <td id="info-brand-name">
                                                @if($header->formula && $header->formula->product && $header->formula->product->brand)
                                                    {{ $header->formula->product->brand->brand_name }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Customer:</th>
                                            <td id="info-customer">{{ $header->formula && $header->formula->customer ? $header->formula->customer->full_name : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>No. Request:</th>
                                            <td id="info-request-no">{{ $header->request ? $header->request->no_request : '-' }}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th width="40%">No Percobaan:</th>
                                            <td id="info-trial-no">{{ $header->formula ? $header->formula->trial_no : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Netto:</th>
                                            <td id="info-netto">
                                                @if($header->formula)
                                                    {{ rtrim(rtrim(number_format($header->formula->netto, 3), '0'), '.') . ' ' . $header->formula->unit }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Total %:</th>
                                            <td id="info-total-percentage">
                                                @if($header->formula)
                                                    {{ rtrim(rtrim(number_format($header->formula->total_percentage, 4), '0'), '.') }}%
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Nama Produk Request:</th>
                                            <td id="info-request-product">{{ $header->request ? $header->request->product_name : '-' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dev_date">Tanggal Develop</label>
                                <input type="date" id="dev_date" name="dev_date" class="form-control" value="{{ old('dev_date', $header->dev_date ? $header->dev_date->format('Y-m-d') : '') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="day">Hari</label>
                                @php
                                    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                                @endphp
                                <select id="day" name="day" class="form-control">
                                    <option value="">-- Pilih Hari --</option>
                                    @foreach($days as $d)
                                    <option value="{{ $d }}" {{ old('day', $header->day) == $d ? 'selected' : '' }}>{{ $d }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="overall_status">Status</label>
                                <select id="overall_status" name="overall_status" class="form-control" required>
                                    <option value="">-- Pilih Status --</option>
                                    @foreach($overallStatuses as $status)
                                    <option value="{{ $status }}" {{ old('overall_status', $header->overall_status) == $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="final_conclusion">Kesimpulan Akhir</label>
                                <textarea id="final_conclusion" name="final_conclusion" class="form-control" rows="4" placeholder="Kesimpulan akhir...">{{ old('final_conclusion', $header->final_conclusion) }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="rnd_note">Catatan RND</label>
                                <textarea id="rnd_note" name="rnd_note" class="form-control" rows="4" placeholder="Catatan RND...">{{ old('rnd_note', $header->rnd_note) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="test_summary">Ringkasan Stabtest</label>
                                <textarea id="test_summary" name="test_summary" class="form-control" rows="5"
                                          placeholder="Contoh:&#10;Titik stabtest: 1 minggu, 2 minggu, 1 bulan, 3 bulan&#10;Kemasan yang digunakan: botol PET 100 ml + pump&#10;Catatan lainnya: ...">{{ old('test_summary', $header->test_summary) }}</textarea>
                                <small class="text-muted">Gambaran keseluruhan stabtest ini: titik stabtest, kemasan yang digunakan, dan catatan lainnya. Berbeda dengan Catatan RND.</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="completion_date">Tanggal Selesai</label>
                                <input type="date" id="completion_date" name="completion_date" class="form-control" value="{{ old('completion_date', $header->completion_date ? $header->completion_date->format('Y-m-d') : '') }}">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5 class="mb-3"><i class="fa fa-pencil-square-o"></i> <strong>Penandatangan</strong></h5>

                    @php
                        $roles = [
                            'prepared'     => 'Disusun Oleh',
                            'reviewed'     => 'Diperiksa Oleh',
                            'acknowledged' => 'Diketahui Oleh',
                        ];
                        $signoffByRole = $header->signoffs->keyBy('role');
                    @endphp

                    <div class="row">
                        @foreach($roles as $role => $label)
                            @php
                                $so = $signoffByRole->get($role);
                                $sid = old("signoffs.$role.employee_id", $so->employee_id ?? null);
                                $sname = $sid ? optional(\App\Models\Employee::find($sid))->name : null;
                                $stitle = old("signoffs.$role.title", $so->title ?: \App\Models\StabilitySignoff::TITLES[$role]);
                            @endphp
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="{{ $role }}_employee_id">{{ $label }}</label>
                                    <select id="{{ $role }}_employee_id" name="signoffs[{{ $role }}][employee_id]" class="form-control signer-select" style="width:100%;">
                                        @if($sid)
                                            <option value="{{ $sid }}" selected>{{ $sname }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="{{ $role }}_title">Jabatan</label>
                                    <input type="text" id="{{ $role }}_title" name="signoffs[{{ $role }}][title]" class="form-control" value="{{ $stitle }}">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" id="btnSubmit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('stability-headers.show', $header->id) }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; }
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    $('#formula_id').select2({
        ajax: {
            url: '{{ route("formulation-verification.search-formulas") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more },
                };
            },
            cache: true
        },
        placeholder: '-- Pilih Formulasi --',
        minimumInputLength: 1,
        allowClear: true,
        width: '100%',
    });

    $('.signer-select').select2({
        ajax: {
            url: '{{ route("stability-headers.search-employees") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: { more: data.pagination.more },
                };
            },
            cache: true
        },
        placeholder: '-- Cari Karyawan --',
        minimumInputLength: 0,
        allowClear: true,
        tags: true,
        width: '100%',
    });

    $('#formula_id').on('change', function() {
        const val = $(this).val();
        if (val) {
            $('#formula-info').show();
            $('#info-formula-no, #info-product-name, #info-brand-name, #info-customer, #info-trial-no, #info-netto, #info-total-percentage').text('...');
            $('#info-request-no, #info-request-product').text('-');
            $('#request_id').val('');

            $.get("{{ route('stability-headers.formula-info', ':id') }}".replace(':id', val))
                .done(function(data) {
                    $('#info-formula-no').text(data.formula_no);
                    $('#info-product-name').text(data.product_name);
                    $('#info-brand-name').text(data.brand_name);
                    $('#info-customer').text(data.customer_name);
                    $('#info-trial-no').text(data.trial_no);
                    $('#info-netto').text(data.netto);
                    $('#info-total-percentage').text(data.total_percentage + '%');

                    if (data.request) {
                        $('#info-request-no').text(data.request.no_request);
                        $('#info-request-product').text(data.request.product_name);
                        $('#request_id').val(data.request.id);
                    }
                })
                .fail(function() {
                    Swal.fire('Error', 'Gagal mengambil data formulasi', 'error');
                });
        } else {
            $('#formula-info').hide();
            $('#request_id').val('');
        }
    });

    $('#stabilityHeaderForm').on('submit', function(e) {
        e.preventDefault();

        const $btn = $('#btnSubmit');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                    }).then(function() {
                        window.location.href = response.redirect;
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    message = errors.join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire('Gagal', message, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });
});
</script>
@endpush
