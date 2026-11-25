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
                                    <div class="col-md-6"><div class="form-group"><label>Batch Number</label><input class="form-control" value="{{ $coa->batch_number }}" readonly></div></div>
                                    <div class="col-md-6"><div class="form-group"><label>Name of Product</label><input class="form-control" value="{{ $coa->product_name }}" readonly></div></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4"><div class="form-group" style="margin-bottom:0;"><label>Brand</label><input class="form-control" value="{{ $coa->brand_name ?? '-' }}" readonly></div></div>
                                    <div class="col-md-4"><div class="form-group" style="margin-bottom:0;"><label>Batch Quantity</label><input class="form-control" value="{{ $coa->batch_quantity !== null ? number_format((float) $coa->batch_quantity, (float) $coa->batch_quantity == (int) $coa->batch_quantity ? 0 : 3, ',', '.') . ' ' . ($coa->uom ?? '') : '-' }}" readonly></div></div>
                                    <div class="col-md-4"><div class="form-group" style="margin-bottom:0;"><label>Expired Date</label><input class="form-control" value="{{ $coa->exp_date?->format('F Y') ?? '-' }}" readonly></div></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="panel panel-default">
                            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Batch Produksi</h4></div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Batch Number</label>
                                            {{-- Dibuat dari job list: batch sudah ditentukan, tidak bisa diganti. --}}
                                            <input type="text" class="form-control" value="{{ $selectedBatchRow->batch_no ?? '' }}" readonly style="background:#f5f5f5;">
                                            <input type="hidden" id="production_item_id" name="production_item_id" value="{{ $selectedBatchRow->id ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="col-md-6"><div class="form-group"><label>Name of Product</label><input id="product_name" class="form-control" readonly></div></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4"><div class="form-group" style="margin-bottom:0;"><label>Brand</label><input id="brand_name" class="form-control" readonly></div></div>
                                    <div class="col-md-4"><div class="form-group" style="margin-bottom:0;"><label>Batch Quantity</label><input id="batch_quantity" class="form-control" readonly></div></div>
                                    <div class="col-md-4"><div class="form-group" style="margin-bottom:0;"><label>Expired Date</label><input id="exp_date" class="form-control" readonly></div></div>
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
                            @foreach($parameters as $parameter)
                                @if(\App\Support\CoaTranslation::hasDictionary($parameter))<datalist id="dl-{{ $loop->index }}"></datalist>@endif
                            @endforeach
                            <div id="batch-alert" class="alert alert-danger" style="display:none;"></div>
                            <div class="table-responsive" style="margin-bottom:0;">
                                <table class="table table-bordered table-striped" id="physical-table" style="margin-bottom:0;">
                                    <thead><tr><th>Parameters Checking</th><th>Specification</th><th>Results</th><th>Remarks</th></tr></thead>
                                    <tbody>
                                        @foreach($parameters as $parameter)
                                        @php $physical = $coaItems->get('physico_chemical|' . $parameter); @endphp
                                        <tr>
                                            <td>{{ $parameter }}</td>
                                            <td>@if(\App\Support\QcUnit::isViscosity($parameter))<div class="input-group">@endif<input type="text" id="spec-{{ $loop->index }}" name="physical[{{ $loop->index }}][specification]" @if(\App\Support\CoaTranslation::hasDictionary($parameter)) list="dl-{{ $loop->index }}" @endif class="form-control" maxlength="255" value="{{ old('physical.' . $loop->index . '.specification', \App\Support\QcUnit::normalize($parameter, $physical->specification ?? '')) }}">@if(\App\Support\QcUnit::isViscosity($parameter))<span class="input-group-addon">mPa.s</span></div>@endif</td>
                                            <td>@if(\App\Support\QcUnit::isViscosity($parameter))<div class="input-group">@endif<input type="text" id="result-{{ $loop->index }}" name="physical[{{ $loop->index }}][result]" @if(\App\Support\CoaTranslation::hasDictionary($parameter)) list="dl-{{ $loop->index }}" @endif class="form-control" maxlength="255" value="{{ old('physical.' . $loop->index . '.result', \App\Support\QcUnit::normalize($parameter, $physical->result ?? '')) }}">@if(\App\Support\QcUnit::isViscosity($parameter))<span class="input-group-addon">mPa.s</span></div>@endif</td>
                                            <td><input type="text" id="remarks-{{ $loop->index }}" name="physical[{{ $loop->index }}][remarks]" class="form-control" maxlength="255" value="{{ old('physical.' . $loop->index . '.remarks', $physical->remarks ?? '') }}"></td>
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
                        <button type="submit" class="btn btn-primary" ><i class="fa fa-save"></i> Simpan COA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var DICT = @json(collect($parameters)->map(fn ($p) => \App\Support\CoaTranslation::pairs($p) ?: null)->values());
    var lang = 'en';

    function norm(v) { return String(v || '').trim().toLowerCase().replace(/\s+/g, ' '); }
    function esc(v) { return String(v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

    // Terjemahkan nilai sebuah baris parameter ke bahasa tujuan; nilai tak dikenal dibiarkan.
    function translate(idx, value, to) {
        var d = DICT[idx];
        if (! d || ! value) return value;
        var from = to === 'en' ? 0 : 1, target = to === 'en' ? 1 : 0, key = norm(value);
        for (var i = 0; i < d.length; i++) {
            if (norm(d[i][from]) === key) return d[i][target];
        }
        return value;
    }

    function fillDatalists() {
        DICT.forEach(function (d, idx) {
            var el = document.getElementById('dl-' + idx);
            if (! d || ! el) return;
            var seen = {}, html = '';
            d.forEach(function (pair) {
                var v = lang === 'en' ? pair[1] : pair[0];
                if (! seen[v]) { seen[v] = true; html += '<option value="' + esc(v) + '"></option>'; }
            });
            el.innerHTML = html;
        });
    }

    // Dipakai skrip pemilihan batch: nilai dari server (Inggris) ditampilkan sesuai bahasa aktif.
    window.coaLangTranslate = function (idx, value) { return translate(idx, value, lang); };

    fillDatalists();
})();
</script>
@endpush

@if(!isset($coa))
@push('scripts')
<script>
$(function () {
    const $batch = $('#production_item_id');
    const fields = ['brand_name', 'product_name', 'batch_quantity', 'exp_date'];
    let keepOldPhysical = @json(! empty(old('physical')));

    function clearPreview() {
        fields.forEach(function (id) { $('#' + id).val(''); });
        if (keepOldPhysical) return;
        $('#physical-table tbody tr').each(function (index) {
            $('#spec-' + index + ', #result-' + index + ', #remarks-' + index).val('');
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
                // Nilai awal dari Checking Ruahan; setelah itu bisa diedit. Saat kembali dari error validasi, nilai lama dipertahankan.
                if (keepOldPhysical) {
                    keepOldPhysical = false;
                    return;
                }
                response.parameters.forEach(function (parameter, index) {
                    var tr = window.coaLangTranslate || function (i, v) { return v; };
                    $('#spec-' + index).val(tr(index, parameter.specification || ''));
                    $('#result-' + index).val(tr(index, parameter.result || ''));
                    $('#remarks-' + index).val(parameter.remarks || '');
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
