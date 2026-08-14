@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Formula Header Info -->
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> Informasi Formulasi
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">No. Formulasi:</th>
                                <td>{{ $header->formula ? $header->formula->formula_no : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nama Produk:</th>
                                <td>{{ $header->formula ? $header->formula->product_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Customer:</th>
                                <td>{{ $header->formula && $header->formula->customer ? $header->formula->customer->full_name : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">No Percobaan:</th>
                                <td>{{ $header->formula ? $header->formula->trial_no : '-' }}</td>
                            </tr>
                            <tr>
                                <th>No. Request:</th>
                                <td>{{ $header->request ? $header->request->no_request : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Stability Test Form -->
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-edit"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <form id="stabilityHeaderForm" action="{{ route('stability-headers.update', $header->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="formula_id" value="{{ $header->formula_id }}">
                    <input type="hidden" name="request_id" value="{{ $header->request_id }}">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="data_no">Data No</label>
                                <input type="text" id="data_no" name="data_no" class="form-control" value="{{ old('data_no', $header->data_no) }}" disabled>
                            </div>
                        </div>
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
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="overall_status">Overall Status <span class="text-danger">*</span></label>
                                <select id="overall_status" name="overall_status" class="form-control" required>
                                    <option value="">-- Pilih Status --</option>
                                    @foreach(['Stabil','Stabil dg Catatan','Tidak Stabil','Proses','Masih Doc Aja','Tidak Lanjut'] as $status)
                                    <option value="{{ $status }}" {{ old('overall_status', $header->overall_status) == $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="completion_date">Completion Date</label>
                                <input type="date" id="completion_date" name="completion_date" class="form-control" value="{{ old('completion_date', $header->completion_date ? $header->completion_date->format('Y-m-d') : '') }}">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="final_conclusion">Final Conclusion</label>
                                <textarea id="final_conclusion" name="final_conclusion" class="form-control" rows="3" placeholder="Kesimpulan akhir stability...">{{ old('final_conclusion', $header->final_conclusion) }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="packaging_note">Packaging Note</label>
                                <textarea id="packaging_note" name="packaging_note" class="form-control" rows="3" placeholder="Catatan kemasan...">{{ old('packaging_note', $header->packaging_note) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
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
<style>
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
</style>
@endpush
