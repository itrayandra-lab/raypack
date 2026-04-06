@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('prototype-requests.update', $prototypeRequest->id) }}" method="POST">
                    @csrf @method('PUT')

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>No Request</label>
                                <input type="text" class="form-control" value="{{ $prototypeRequest->no_request }}" disabled>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No Formulasi <span class="text-danger">*</span></label>
                                <select name="no_formulasi" class="form-control select2" required>
                                    <option value="">Pilih No Formulasi</option>
                                    @foreach($formulas as $formula)
                                        <option value="{{ $formula->formula_no }}"
                                            {{ old('no_formulasi', $prototypeRequest->no_formulasi) == $formula->formula_no ? 'selected' : '' }}>
                                            {{ $formula->formula_no }}
                                            @if($formula->product_name) — {{ $formula->product_name }}@endif
                                        </option>
                                    @endforeach
                                    {{-- Jika no_formulasi yang tersimpan tidak ada di list (company berubah), tetap tampilkan --}}
                                    @if($prototypeRequest->no_formulasi && !$formulas->contains('formula_no', $prototypeRequest->no_formulasi))
                                        <option value="{{ $prototypeRequest->no_formulasi }}" selected>
                                            {{ $prototypeRequest->no_formulasi }} (company berbeda)
                                        </option>
                                    @endif
                                </select>
                                @if($formulas->isEmpty())
                                    <small class="text-warning"><i class="fa fa-exclamation-triangle"></i> Tidak ada formulasi untuk company yang dipilih.</small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Netto <span class="text-danger">*</span></label>
                                <input type="text" name="netto" id="netto" class="form-control input-number"
                                    value="{{ old('netto') ? number_format((int)old('netto'), 0, ',', '.') : number_format((int)$prototypeRequest->netto, 0, ',', '.') }}"
                                    required autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="satuan_id" class="form-control select2" required>
                                    <option value="">Pilih Satuan</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}"
                                            {{ old('satuan_id', $prototypeRequest->satuan_id) == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->symbol }} - {{ $uom->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Quantity <span class="text-danger">*</span></label>
                                <input type="text" name="quantity" id="quantity" class="form-control input-number"
                                    value="{{ old('quantity') ? number_format((int)old('quantity'), 0, ',', '.') : number_format((int)$prototypeRequest->quantity, 0, ',', '.') }}"
                                    required autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Kemasan</label>
                                <input type="text" name="kemasan" class="form-control"
                                    value="{{ old('kemasan', $prototypeRequest->kemasan) }}">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="4">{{ old('keterangan', $prototypeRequest->keterangan) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <a href="{{ route('prototype-requests.show', $prototypeRequest->id) }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Perubahan
                            </button>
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
    .select2-container--default .select2-selection--single {
        height: 34px;
        border: 1px solid #ccc;
        border-radius: 4px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 34px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 34px;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({ placeholder: '-- Pilih --', allowClear: true });

    // Format ribuan saat mengetik
    $(document).on('input', '.input-number', function () {
        var raw = $(this).val().replace(/\./g, '').replace(/[^0-9]/g, '');
        if (raw !== '') $(this).val(Number(raw).toLocaleString('id-ID'));
        else $(this).val('');
    });

    // Strip titik sebelum submit agar nilai numerik bersih
    $('form').on('submit', function () {
        $('.input-number').each(function () {
            $(this).val($(this).val().replace(/\./g, ''));
        });
    });
});
</script>
@endpush
