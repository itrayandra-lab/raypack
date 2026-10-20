@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $isEdit = isset($coa);
    $action = $isEdit ? route('qc.coa-finished-goods.update', $coa) : route('qc.coa-finished-goods.store');
    $coaItems = $isEdit ? $coa->items->keyBy(fn ($item) => $item->section . '|' . $item->parameter) : collect();
    $microbiology = ['As', 'Cd', 'Pb', 'Alt', 'Kapang Khamir', 'Staphylococcus aureus', 'Psedomonas aeruginosa', 'Candida albicans'];
    $parameters = ['Appearance', 'Color', 'Odor', 'Ph', 'Viscosity'];
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title">{{ $isEdit ? 'Edit' : 'Buat' }} COA Produk Jadi</h3></div>
            <div class="panel-body">
                @if($errors->any())
                    <div class="alert alert-danger"><ul style="margin:0;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <form method="POST" action="{{ $action }}" id="coa-form">
                    @csrf
                    @if($isEdit) @method('PUT') @endif

                    @if($isEdit)
                        <input type="hidden" name="production_item_id" value="{{ $coa->production_item_id }}">
                        <div class="panel panel-default">
                            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Batch Produksi</h4></div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-sm-4"><div class="form-group" style="margin-bottom:0;"><label>Batch Number</label><input class="form-control" value="{{ $coa->batch_number }}" readonly></div></div>
                                    <div class="col-sm-4"><div class="form-group" style="margin-bottom:0;"><label>Brand</label><input class="form-control" value="{{ $coa->brand_name ?? '-' }}" readonly></div></div>
                                    <div class="col-sm-4"><div class="form-group" style="margin-bottom:0;"><label>Name of Product</label><input class="form-control" value="{{ $coa->product_name }}" readonly></div></div>
                                </div>
                                <div class="row" style="margin-top:10px;">
                                    <div class="col-sm-4"><div class="form-group" style="margin-bottom:0;"><label>Batch Quantity</label><input class="form-control" value="{{ $coa->batch_quantity !== null ? number_format((float) $coa->batch_quantity, (float) $coa->batch_quantity == (int) $coa->batch_quantity ? 0 : 3, ',', '.') . ' ' . ($coa->uom ?? '') : '-' }}" readonly></div></div>
                                    <div class="col-sm-4"><div class="form-group" style="margin-bottom:0;"><label>Expired Date</label><input class="form-control" value="{{ $coa->exp_date?->format('F Y') ?? '-' }}" readonly></div></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="panel panel-default">
                            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Batch Produksi</h4></div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-sm-12">
                                        <div class="form-group">
                                            <label for="production_item_id">Batch Number *</label>
                                            <select id="production_item_id" name="production_item_id" class="form-control" required>
                                                <option value="">-- Pilih Batch Number Produksi --</option>
                                                @foreach($batches as $batch)
                                                <option value="{{ $batch->id }}" {{ (string) old('production_item_id') === (string) $batch->id ? 'selected' : '' }}>
                                                    {{ $batch->batch_no }} — {{ trim(($batch->brand_name ?? '') . ' ' . ($batch->product_name ?? '')) }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @if($batches->isEmpty())
                                            <p class="help-block" style="margin-bottom:0;">Belum ada batch produksi dengan Checking Ruahan berstatus diterima yang belum dibuatkan COA.</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-3"><div class="form-group" style="margin-bottom:0;"><label>Brand</label><input id="brand_name" class="form-control" readonly></div></div>
                                    <div class="col-sm-3"><div class="form-group" style="margin-bottom:0;"><label>Name of Product</label><input id="product_name" class="form-control" readonly></div></div>
                                    <div class="col-sm-3"><div class="form-group" style="margin-bottom:0;"><label>Batch Quantity</label><input id="batch_quantity" class="form-control" readonly></div></div>
                                    <div class="col-sm-3"><div class="form-group" style="margin-bottom:0;"><label>Expired Date</label><input id="exp_date" class="form-control" readonly></div></div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-calendar"></i> Tanggal &amp; Lot</h4></div>
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-sm-4">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label for="manufacturing_date">Manufacturing Date *</label>
                                        <input type="date" id="manufacturing_date" name="manufacturing_date" class="form-control" required value="{{ old('manufacturing_date', $isEdit ? $coa->manufacturing_date?->format('Y-m-d') : '') }}">
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label for="lot_number">Lot Number</label>
                                        <input type="text" id="lot_number" name="lot_number" class="form-control" maxlength="100" value="{{ old('lot_number', $isEdit ? $coa->lot_number : '') }}">
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label for="filling_date">Filling Date *</label>
                                        <input type="date" id="filling_date" name="filling_date" class="form-control" required value="{{ old('filling_date', $isEdit ? $coa->filling_date?->format('Y-m-d') : '') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-flask"></i> Parameters Checking</h4></div>
                        <div class="panel-body">
                            <div id="batch-alert" class="alert alert-danger" style="display:none;"></div>
                            <div class="table-responsive" style="margin-bottom:0;">
                                <table class="table table-bordered table-striped" id="physical-table" style="margin-bottom:0;">
                                    <thead><tr><th>Parameters Checking</th><th>Specification</th><th>Results</th><th>Remarks</th></tr></thead>
                                    <tbody>
                                        @foreach($parameters as $parameter)
                                        @php $physical = $coaItems->get('physico_chemical|' . $parameter); @endphp
                                        <tr>
                                            <td>{{ $parameter }}</td>
                                            <td id="spec-{{ $loop->index }}">{{ $physical->specification ?? '-' }}</td>
                                            <td id="result-{{ $loop->index }}">{{ $physical->result ?? '-' }}</td>
                                            <td id="remarks-{{ $loop->index }}">{{ $physical->remarks ?? '-' }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-bug"></i> Microbiology Test</h4></div>
                        <div class="panel-body">
                            <div class="table-responsive" style="margin-bottom:0;">
                                <table class="table table-bordered" id="microbiology-table" style="margin-bottom:0;">
                                    <thead><tr><th>Parameters</th><th>Results</th><th>Remarks</th></tr></thead>
                                    <tbody>
                                        @foreach($microbiology as $index => $parameter)
                                        @php
                                            $microItem = $coaItems->get('microbiology|' . $parameter);
                                            $microResult = old("microbiology.{$index}.result", $microItem->result ?? '');
                                            $microRemarks = old("microbiology.{$index}.remarks", $microItem->remarks ?? '');
                                        @endphp
                                        <tr>
                                            <td>{{ $parameter }}</td>
                                            <td><input type="text" name="microbiology[{{ $index }}][result]" class="form-control" maxlength="255" value="{{ $microResult }}"></td>
                                            <td><input type="text" name="microbiology[{{ $index }}][remarks]" class="form-control" maxlength="255" value="{{ $microRemarks }}"></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <a href="{{ $isEdit ? route('qc.coa-finished-goods.show', $coa) : route('qc.coa-finished-goods.index') }}" class="btn btn-default">Batal</a>
                        <button type="submit" class="btn btn-primary" {{ !$isEdit && $batches->isEmpty() ? 'disabled' : '' }}><i class="fa fa-save"></i> Simpan COA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@if(!isset($coa))
@push('scripts')
<script>
$(function () {
    const $batch = $('#production_item_id');
    const fields = ['brand_name', 'product_name', 'batch_quantity', 'exp_date'];
    function clearPreview() {
        fields.forEach(function (id) { $('#' + id).val(''); });
        $('#physical-table tbody tr').each(function (index) {
            $('#spec-' + index + ', #result-' + index + ', #remarks-' + index).text('-');
        });
    }

    $batch.on('change', function () {
        const id = $(this).val();
        $('#batch-alert').hide().text('');
        clearPreview();
        if (!id) return;

        $.get('{{ route('qc.coa-finished-goods.batch-data', ['item' => '__ITEM__']) }}'.replace('__ITEM__', id))
            .done(function (response) {
                const batch = response.batch;
                $('#brand_name').val(batch.brand_name || '-');
                $('#product_name').val(batch.product_name || '-');
                const quantity = batch.batch_quantity === null ? '-' : Number(batch.batch_quantity).toLocaleString('id-ID', { maximumFractionDigits: 3 }) + ' ' + (batch.uom || '');
                $('#batch_quantity').val(quantity.trim());
                var expDate = batch.exp_date || '-';
                var isoMatch = /^(\d{4})-(\d{2})-(\d{2})/.exec(expDate);
                if (isoMatch) {
                    var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                    expDate = months[parseInt(isoMatch[2], 10) - 1] + ' ' + isoMatch[1];
                }
                $('#exp_date').val(expDate);
                response.parameters.forEach(function (parameter, index) {
                    $('#spec-' + index).text(parameter.specification || '-');
                    $('#result-' + index).text(parameter.result || '-');
                    $('#remarks-' + index).text(parameter.remarks || '-');
                });
            })
            .fail(function (xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Data batch tidak dapat dimuat. Silakan coba kembali.';
                $('#batch-alert').text(message).show();
            });
    });

    if ($batch.val()) $batch.trigger('change');
});
</script>
@endpush
@endif
