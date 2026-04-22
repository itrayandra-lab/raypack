@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('penerimaan-barang.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tujuan <span class="text-danger">*</span></label>
                                <select name="destination" class="form-control select2" required>
                                    <option value="">Pilih Tujuan</option>
                                    @foreach($destinations as $dest)
                                        <option value="{{ $dest }}" {{ old('destination') == $dest ? 'selected' : '' }}>
                                            {{ $dest }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="received_date" class="form-control"
                                    value="{{ old('received_date', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>No Surat Jalan</label>
                                <input type="text" name="delivery_note" class="form-control"
                                    value="{{ old('delivery_note') }}" placeholder="No. Surat Jalan">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="supplier_id" class="form-control select2-supplier">
                                    <option value="">Pilih atau ketik nama supplier...</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>
                                            {{ $sup->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Jika tidak ada, ketik nama supplier secara manual</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer</label>
                                <select name="customer_id" class="form-control select2">
                                    <option value="">Pilih Customer</option>
                                    @foreach($customers as $cust)
                                        <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                            {{ $cust->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nama Pengirim</label>
                                <input type="text" name="sender_name" class="form-control"
                                    value="{{ old('sender_name') }}" placeholder="Nama pengirim barang">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Surat Jalan (File)</label>
                                <input type="file" name="attachment_file" class="form-control"
                                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                <small class="text-muted">jpg, jpeg, png, pdf, doc, docx — maks 10MB</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="notes" class="form-control" rows="2"
                                    placeholder="Keterangan tambahan...">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h4 style="margin:0;">Item Barang <span class="text-danger">*</span></h4>
                        <button type="button" id="add-row" class="btn btn-success btn-sm">
                            <i class="fa fa-plus"></i> Tambah Item
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="items-table">
                            <thead>
                                <tr>
                                    <th width="30%">Deskripsi Barang</th>
                                    <th width="10%">Netto</th>
                                    <th width="10%">Satuan</th>
                                    <th width="10%">Qty</th>
                                    <th width="20%">Keterangan</th>
                                    <th width="12%">Lampiran</th>
                                    <th width="8%"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body"></tbody>
                        </table>
                    </div>

                    <div class="row" style="margin-top:16px;">
                        <div class="col-md-12">
                            <a href="{{ route('penerimaan-barang.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="row-template">
    @include('pages.admin.logistics_lab.penerimaan_barang._item_row')
</template>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
var rowIndex = 0;

function initSelect2InRow(row) {
    row.find('.select2-unit').select2({ placeholder: 'Satuan', allowClear: true, width: '100%' });
}

function addRow() {
    var template = document.getElementById('row-template').innerHTML;
    var html = template.replace(/__IDX__/g, rowIndex);
    var $row = $(html);
    $('#items-body').append($row);
    initSelect2InRow($row);
    rowIndex++;
}

$(document).ready(function () {
    $('.select2').select2({ placeholder: '-- Pilih --', allowClear: true });

    // Supplier: bisa pilih dari list atau freetext
    $('.select2-supplier').select2({
        placeholder: 'Pilih atau ketik nama supplier...',
        allowClear: true,
        tags: true,
        createTag: function(params) {
            return { id: params.term, text: params.term + ' (manual)', newTag: true };
        }
    });
    addRow();

    $('#add-row').on('click', function () { addRow(); });

    $(document).on('click', '.remove-row', function () {
        if ($('#items-body tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            alert('Minimal harus ada 1 item.');
        }
    });
});
</script>
@endpush