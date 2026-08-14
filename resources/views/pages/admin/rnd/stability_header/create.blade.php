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

                    <!-- Formula Selection -->
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4 class="panel-title">1. Pilih Formulasi</h4>
                        </div>
                        <div class="panel-body">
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
                            </div>

                            <!-- Formula Info Display -->
                            <div id="formula-info" class="row" style="display: none;">
                                <div class="col-md-12">
                                    <div class="panel-group" id="accordion">
                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseBasic">
                                                        <i class="fa fa-info-circle"></i> Informasi Dasar
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseBasic" class="panel-collapse collapse in">
                                                <div class="panel-body">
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
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="panel panel-default">
                                            <div class="panel-heading">
                                                <h4 class="panel-title">
                                                    <a data-toggle="collapse" data-parent="#accordion" href="#collapseRequest" class="collapsed">
                                                        <i class="fa fa-file-text-o"></i> Informasi Request
                                                        <i class="fa fa-angle-down pull-right"></i>
                                                    </a>
                                                </h4>
                                            </div>
                                            <div id="collapseRequest" class="panel-collapse collapse">
                                                <div class="panel-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">No. Request:</th>
                                                                    <td id="info-request-no">-</td>
                                                                </tr>
                                                                <tr>
                                                                    <th>Nama Produk:</th>
                                                                    <td id="info-request-product">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <table class="table table-borderless">
                                                                <tr>
                                                                    <th width="40%">Customer:</th>
                                                                    <td id="info-request-customer">-</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stability Test Data -->
                    <div class="panel panel-success">
                        <div class="panel-heading">
                            <h4 class="panel-title">2. Data Stability Test</h4>
                        </div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="data_no">Data No <span class="text-danger">*</span></label>
                                        <input type="text" id="data_no" name="data_no" class="form-control" value="{{ old('data_no', $dataNo) }}" disabled>
                                        <small class="text-muted">Otomatis dibuat berdasarkan kode perusahaan & tahun</small>
                                    </div>
                                </div>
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
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="overall_status">Overall Status <span class="text-danger">*</span></label>
                                        <select id="overall_status" name="overall_status" class="form-control" required>
                                            <option value="">-- Pilih Status --</option>
                                            @foreach(['Stabil','Stabil dg Catatan','Tidak Stabil','Proses','Masih Doc Aja','Tidak Lanjut'] as $status)
                                            <option value="{{ $status }}" {{ old('overall_status') == $status ? 'selected' : '' }}>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="completion_date">Completion Date</label>
                                        <input type="date" id="completion_date" name="completion_date" class="form-control" value="{{ old('completion_date') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="final_conclusion">Final Conclusion</label>
                                        <textarea id="final_conclusion" name="final_conclusion" class="form-control" rows="3" placeholder="Kesimpulan akhir stability...">{{ old('final_conclusion') }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="packaging_note">Packaging Note</label>
                                        <textarea id="packaging_note" name="packaging_note" class="form-control" rows="3" placeholder="Catatan kemasan...">{{ old('packaging_note') }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Simpan Stability Test
                                </button>
                                <a href="{{ route('stability-headers.index') }}" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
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
    .panel-title a {
        display: block;
        text-decoration: none;
        color: #333;
    }
    .panel-title a:hover {
        text-decoration: none;
        color: #337ab7;
    }
    .panel-title a .fa-angle-down {
        transition: transform 0.3s;
    }
    .panel-title a.collapsed .fa-angle-down {
        transform: rotate(-90deg);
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

    $('#formula_id').on('change', function() {
        const val = $(this).val();
        if (val) {
            $('#formula-info').show();
            $('#info-formula-no, #info-product-name, #info-customer, #info-trial-no, #info-netto, #info-total-percentage').text('...');
            $('#info-request-no, #info-request-product, #info-request-customer').text('-');
            $('#request_id').val('');

            $.get("{{ route('stability-headers.formula-info', ':id') }}".replace(':id', val))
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
                        $('#info-request-customer').text(data.request.customer_name);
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
});
</script>
@endpush
