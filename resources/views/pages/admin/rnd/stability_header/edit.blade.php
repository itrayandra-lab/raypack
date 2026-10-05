@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="stabilityHeaderForm" action="{{ route('stability-headers.update', $header->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="formula_id">Formulasi <span class="text-danger">*</span></label>
                                <select class="form-control" id="formula_id" name="formula_id" required style="width:100%;">
                                    <option value="{{ $header->formula_id }}" selected>{{ $header->formula ? $header->formula->formula_no . ' - ' . $header->formula->product_name : '-- Pilih Formulasi --' }}</option>
                                </select>
                                <input type="hidden" name="request_id" id="request_id" value="{{ $header->request_id }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="data_no">Data No <span class="text-danger">*</span></label>
                                <input type="text" id="data_no" name="data_no" class="form-control" value="{{ old('data_no', $header->data_no) }}" disabled>
                                <input type="hidden" name="data_no" value="{{ old('data_no', $header->data_no) }}">
                                <small class="text-muted">Otomatis dibuat berdasarkan kode perusahaan & tahun</small>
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
                                <input type="date" id="dev_date" name="dev_date" class="form-control" value="{{ old('dev_date', $header->dev_date ? $header->dev_date->format('Y-m-d') : '') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="day">Hari</label>
                                <select id="day" name="day" class="form-control">
                                    <option value="">-- Pilih Hari --</option>
                                    @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $d)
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
                                    @foreach(['Stabil','Stabil dg Catatan','Tidak Stabil','Proses','Masih Doc Aja','Tidak Lanjut'] as $status)
                                    <option value="{{ $status }}" {{ old('overall_status', $header->overall_status) == $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" id="btnSubmit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Perubahan
                        </button>
                        <a href="{{ route('stability-headers.show', $header->id) }}" class="btn btn-info">
                            <i class="fa fa-eye"></i> Lihat Detail
                        </a>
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

    function loadFormulaInfo(id, showLoading) {
        if (showLoading) {
            $('#info-formula-no, #info-product-name, #info-customer, #info-trial-no, #info-netto, #info-total-percentage').text('...');
            $('#info-request-no, #info-request-product').text('-');
        }

        $.get("{{ route('stability-headers.formula-info', ':id') }}".replace(':id', id))
            .done(function(data) {
                $('#info-formula-no').text(data.formula_no);
                $('#info-product-name').text(data.product_name);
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
    }

    const currentFormulaId = $('#formula_id').val();
    if (currentFormulaId) {
        loadFormulaInfo(currentFormulaId, false);
    }

    $('#formula_id').on('change', function() {
        const val = $(this).val();
        if (val) {
            $('#request_id').val('');
            loadFormulaInfo(val, true);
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
            data: $(this).serialize() + '&_method=PUT',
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
