@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-plus"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Petunjuk:</strong> Pilih formulasi terlebih dahulu, kemudian lengkapi data stability test.
                </div>

                <form id="stabilityHeaderForm" action="{{ route('stability-headers.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="formula_id">Formulasi <span class="text-danger">*</span></label>
                                <select class="form-control" id="formula_id" name="formula_id" required style="width:100%;">
                                    <option value="">-- Pilih Formulasi --</option>
                                </select>
                                <input type="hidden" name="request_id" id="request_id">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="data_no">Data No <span class="text-danger">*</span></label>
                                <input type="text" id="data_no" name="data_no" class="form-control" value="{{ old('data_no', $dataNo) }}">
                                <small class="text-muted">Terisi otomatis (urut tahun, lanjut dari No terbesar), bisa diubah manual</small>
                            </div>
                        </div>
                    </div>

                    <!-- Formula Info Display -->
                    <div id="formula-info" style="display: none;">
                        <div class="well well-sm">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th width="40%">No. Formulasi:</th>
                                            <td id="info-formula-no">-</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Produk:</th>
                                            <td id="info-product-name">-</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Brand:</th>
                                            <td id="info-brand-name">-</td>
                                        </tr>
                                        <tr>
                                            <th>Customer:</th>
                                            <td id="info-customer">-</td>
                                        </tr>
                                        <tr>
                                            <th>No. Request:</th>
                                            <td id="info-request-no">-</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th width="40%">No Percobaan:</th>
                                            <td id="info-trial-no">-</td>
                                        </tr>
                                        <tr>
                                            <th>Netto:</th>
                                            <td id="info-netto">-</td>
                                        </tr>
                                        <tr>
                                            <th>Total %:</th>
                                            <td id="info-total-percentage">-</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Produk Request:</th>
                                            <td id="info-request-product">-</td>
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
                                <input type="date" id="dev_date" name="dev_date" class="form-control" value="{{ old('dev_date', date('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="day">Hari</label>
                                @php
                                    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                                    $today = $days[(int) date('N') - 1];
                                @endphp
                                <select id="day" name="day" class="form-control">
                                    <option value="">-- Pilih Hari --</option>
                                    @foreach($days as $d)
                                    <option value="{{ $d }}" {{ old('day', $today) == $d ? 'selected' : '' }}>{{ $d }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="overall_status">Status</label>
                                <select id="overall_status" name="overall_status" class="form-control" required>
                                    <option value="">-- Pilih Status --</option>
                                    @foreach(['Stabil','Stabil dg Catatan','Tidak Stabil','Proses','Masih Doc Aja','Tidak Lanjut'] as $status)
                                    <option value="{{ $status }}" {{ (old('overall_status') ?: 'Proses') == $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Observasi Minggu 1 -->
                    <div class="well well-sm">
                        <h4 class="panel-title" style="margin-bottom:12px;">
                            <i class="fa fa-calendar-check-o"></i> Detail Observasi Minggu 1
                            <small class="text-muted">(akan dibuat otomatis saat simpan)</small>
                        </h4>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="detail_actual_date">Tanggal Observasi <span class="text-danger">*</span></label>
                                    <input type="date" id="detail_actual_date" name="detail_actual_date" class="form-control" value="{{ old('detail_actual_date', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Titik Stabtest</label>
                                    <input type="text" class="form-control" value="1 minggu" disabled>
                                    <input type="hidden" name="detail_point_type" value="1 minggu">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Minggu</label>
                                    <input type="text" class="form-control" value="1" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <a data-toggle="collapse" href="#collapseObservasi" aria-expanded="false" class="text-primary" style="cursor:pointer;">
                                <i class="fa fa-plus-square-o"></i> Lengkapi Data Observasi
                                <i class="fa fa-angle-down pull-right"></i>
                            </a>
                        </div>

                        <div id="collapseObservasi" class="collapse">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="detail_color">Warna</label>
                                        <input type="text" id="detail_color" name="detail_color" class="form-control" placeholder="Contoh: Putih susu" value="{{ old('detail_color') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="detail_odor">Bau/Bocor (Kemasan)</label>
                                        <input type="text" id="detail_odor" name="detail_odor" class="form-control" placeholder="Contoh: Khas" value="{{ old('detail_odor') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="detail_texture">Bentuk</label>
                                        <input type="text" id="detail_texture" name="detail_texture" class="form-control" placeholder="Contoh: Lembut" value="{{ old('detail_texture') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
<label for="detail_suhu">Suhu</label>
                                    <select id="detail_temperature" name="detail_temperature" class="form-control">
                                        <option value="">-- Pilih Suhu --</option>
                                        @foreach(['Suhu Ruangan','Climatic Chamber','Suhu Matahari','Suhu Kulkas'] as $temp)
                                        <option value="{{ $temp }}" {{ old('detail_temperature') == $temp ? 'selected' : '' }}>{{ $temp }}</option>
                                        @endforeach
                                    </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="detail_ph_result">PH/Fungsi (Kemasan)</label>
                                        <input type="text" id="detail_ph_result" name="detail_ph_result" class="form-control" placeholder="Contoh: 5.81" value="{{ old('detail_ph_result') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="detail_physical_test_result">Viscositas</label>
                                        <input type="text" id="detail_physical_test_result" name="detail_physical_test_result" class="form-control" placeholder="Contoh: Memenuhi syarat" value="{{ old('detail_physical_test_result') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
<label for="detail_visual_observation_status">Hasil yang Terlihat</label>
                                    <select id="detail_visual_observation_status" name="detail_visual_observation_status" class="form-control">
                                        <option value="">-- Pilih Hasil --</option>
                                        @foreach(['Tidak Stabil','Stabil'] as $hasil)
                                        <option value="{{ $hasil }}" {{ old('detail_visual_observation_status') == $hasil ? 'selected' : '' }}>{{ $hasil }}</option>
                                        @endforeach
                                    </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="detail_homogeneity">Homogenitas</label>
                                        <input type="text" id="detail_homogeneity" name="detail_homogeneity" class="form-control" placeholder="Contoh: Homogen" value="{{ old('detail_homogeneity') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="detail_remarks_status">Status Catatan</label>
                                        <input type="text" id="detail_remarks_status" name="detail_remarks_status" class="form-control" placeholder="Contoh: OK" value="{{ old('detail_remarks_status') }}">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="detail_remarks">Catatan</label>
                                        <textarea id="detail_remarks" name="detail_remarks" class="form-control" rows="2" placeholder="Catatan observasi...">{{ old('detail_remarks') }}</textarea>
                                    </div>
                                </div>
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
                    @endphp

                    <div class="row">
                        @foreach($roles as $role => $label)
                            @php
                                $sid = old("signoffs.$role.employee_id", $defaultSigners[$role] ?? null);
                                $sname = $sid ? optional(\App\Models\Employee::find($sid))->name : null;
                                $stitle = old("signoffs.$role.title", \App\Models\StabilitySignoff::TITLES[$role]);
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
                            <i class="fa fa-save"></i> Simpan Stability Test
                        </button>
                        <a href="{{ route('stability-headers.index') }}" class="btn btn-default">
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

                    $('#formula-info').show();
                })
                .fail(function() {
                    Swal.fire('Error', 'Gagal mengambil data formulasi', 'error');
                });
        } else {
            $('#formula-info').hide();
            $('#request_id').val('');
        }
    });

    $('#dev_date').on('change', function() {
        const val = $(this).val();
        if (val) {
            $('#detail_actual_date').val(val);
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
