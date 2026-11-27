@extends('layouts.admin.app')

@section('title', 'Buat Quotation')

@section('content')
<div class="row">
    <div class="col-md-12">
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ $quotation ? route('costing.quotations.update', $quotation) : route('costing.quotations.store') }}" id="quotation-form">
            @if($quotation) @method('PUT') @endif
            @csrf
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $quotation ? "Edit Quotation ".$quotation->label() : "Buat Quotation" }}</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="customer_id">Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customer_id" class="form-control" required></select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="company_id">Perusahaan <span class="text-danger">*</span></label>
                            <select name="company_id" id="company_id" class="form-control" required>
                                <option value="">-- Pilih Perusahaan --</option>
                                @foreach($companies as $company)
                                    <option value="{{ $company->id }}" {{ (string) $initialCompanyId === (string) $company->id ? 'selected' : '' }}>{{ $company->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="quotation_type">Tipe Quotation <span class="text-danger">*</span></label>
                            <select id="quotation_type" class="form-control" {{ $quotation ? 'disabled' : '' }}>
                                <option value="hpp" {{ ($quotationType ?? 'hpp') === 'hpp' ? 'selected' : '' }}>HPP (Produk)</option>
                                <option value="jasa" {{ ($quotationType ?? 'hpp') === 'jasa' ? 'selected' : '' }}>Jasa</option>
                            </select>
                            <input type="hidden" name="type" id="quotation_type_value" value="{{ $quotationType ?? 'hpp' }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="quotation_no">No Quotation</label>
                            <input type="text" name="quotation_no" id="quotation_no" class="form-control" value="{{ old('quotation_no', $quotationNo) }}" maxlength="30" placeholder="CS/NNN/ddmmyy" {{ $quotation ? 'readonly' : '' }}>
                            @if(! $quotation)
                                <small class="text-muted">Boleh diubah (migrasi). Nomor berikutnya melanjutkan nomor terakhir.</small>
                            @endif
                        </div>
                    </div>

                    <div id="wrap-hpp">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="quotation-items" style="font-size:13px;">
                            <thead>
                                <tr>
                                    <th style="width:45px">No</th>
                                    <th>Nama Item</th>
                                    <th style="width:90px">MoQ (Pcs)</th>
                                    <th style="width:90px">Netto (g/ml)</th>
                                    <th style="width:150px">Penawaran Harga/Pcs</th>
                                    <th>Ket</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6">
                                        <button type="button" class="btn btn-default btn-sm" id="add-item-block"><i class="fa fa-plus"></i> Tambah Produk</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    </div>

                    {{-- Tipe Jasa: nama item, harga, dan keterangan diinput manual --}}
                    <div id="wrap-jasa" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="jasa-items" style="font-size:13px;">
                            <thead>
                                <tr>
                                    <th style="width:45px">No</th>
                                    <th>Nama Item</th>
                                    <th style="width:180px">Harga (Rp)</th>
                                    <th>Keterangan</th>
                                    <th style="width:45px"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="5">
                                        <button type="button" class="btn btn-default btn-sm" id="add-jasa-row"><i class="fa fa-plus"></i> Tambah Item</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    </div>
                    <div class="form-group">
                        <label>Keterangan untuk Customer</label>
                        <div class="muted" style="margin-bottom:6px;">Centang keterangan yang ditampilkan ke customer dan di surat penawaran. Daftar diambil dari Parameter Biaya dengan jenis Quotation.</div>
                        @forelse($quotationNotes as $note)
                            <div style="margin-bottom:4px;">
                                <label style="font-weight:normal;cursor:pointer;">
                                    <input type="checkbox" name="notes[]" value="{{ $note->id }}" {{ in_array($note->id, $initialNoteIds ?? []) ? 'checked' : '' }} style="margin-right:6px;">{{ $note->name }}
                                </label>
                            </div>
                        @empty
                            <p class="text-muted">Belum ada parameter dengan jenis Quotation. Tambahkan di menu Parameter Biaya.</p>
                        @endforelse
                </div>
                </div>
                <div class="panel-footer text-right">
                    <a class="btn btn-default" href="{{ route('costing.quotations.index') }}">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ $quotation ? "Simpan Perubahan" : "Simpan Quotation" }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const hppOptions = @json($hppOptions);
    const hppRowsUrl = @json(url('portal/costing/quotations/hpp-rows')) + '/';
    const escapeHtml = value => $('<div>').text(value ?? '').html().replace(/"/g, '&quot;');
    const fmt = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value) || 0);
    const fmtNetto = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(Number(value) || 0);
    let blockCounter = 0;

    $('#customer_id').select2({
        width: '100%',
        placeholder: 'Cari customer...',
        ajax: {
            url: @json(route('costing.customer-search')),
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '', page: params.page || 1 }),
            processResults: data => ({ results: data.results, pagination: { more: data.pagination.more } })
        }
    });

    function renumberBlocks() {
        $('#quotation-items tbody.item-block').each(function (i) {
            $(this).find('.block-no').text(i + 1);
        });
    }

    function addBlock() {
        const idx = blockCounter++;
        $('#quotation-items').append(`<tbody class="item-block" data-idx="${idx}"></tbody>`);
        const $block = $('#quotation-items tbody.item-block[data-idx="' + idx + '"]');
        renderBlock($block, '', null);
    }

    function renderBlock($block, hppId, data) {
        const idx = $block.data('idx');
        const options = hppOptions.map(o => `<option value="${o.id}" ${String(o.id) === String(hppId) ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('');
        const itemCode = $block.find('.item-code').val() || '';
        const lockNote = data && data.is_locked ? ' disabled' : '';
        const currentStatus = (hppId && initialStatuses[hppId]) || $block.find('.item-status').val() || 'draft';
        const statusSelect = '<label style="margin-top:6px;font-size:12px;margin-bottom:2px;">Status</label><select class="form-control input-sm item-status" name="items[' + idx + '][status]">' + statusOptions.map(o => '<option value="' + o[0] + '"' + (o[0] === currentStatus ? ' selected' : '') + '>' + o[1] + '</option>').join('') + '</select>';
        const head = `
            <td class="text-center block-no" rowspan="${data && data.rows.length ? data.rows.length : 1}"></td>
            <td rowspan="${data && data.rows.length ? data.rows.length : 1}">
                <select class="form-control input-sm select-hpp" name="items[${idx}][hpp_calculation_id]" required>
                    <option value="">-- Pilih No HPP --</option>${options}
                </select>
                <div class="product-name" style="margin-top:6px;font-weight:bold;">${data ? escapeHtml(data.product_name + ' (' + data.formula_number + ')') : 'Pilih No HPP untuk memuat produk'}</div>
                ${statusSelect}
                ${data && data.is_locked ? '<div class="text-danger small">HPP terkunci: keterangan tidak bisa diubah.</div>' : ''}
                <button type="button" class="btn btn-danger btn-xs remove-block" style="margin-top:6px;"><i class="fa fa-times"></i> Hapus produk</button>
            </td>`;

        let html = '';
        if (!data || !data.rows.length) {
            html = `<tr>${head}<td colspan="4" class="text-center text-muted">${data ? 'HPP ini belum punya baris harga per MOQ.' : 'Belum ada baris harga.'}</td></tr>`;
        } else {
            data.rows.forEach((row, j) => {
                const cells = `
                    <td class="text-right">${fmt(row.moq)}</td>
                    <td class="text-right">${fmtNetto(row.netto_ml)}</td>
                    <td class="text-right"><strong>${fmt(row.offer_price)}</strong></td>
                    <td>
                        <input type="hidden" name="items[${idx}][rows][${j}][id]" value="${row.id}">
                        <textarea class="form-control input-sm" rows="2" name="items[${idx}][rows][${j}][keterangan]" maxlength="500"${lockNote}>${escapeHtml(row.keterangan)}</textarea>
                    </td>`;
                html += `<tr>${j === 0 ? head : ''}${cells}</tr>`;
            });
        }

        if ($block.find('.select-hpp').hasClass('select2-hidden-accessible')) { $block.find('.select-hpp').select2('destroy'); }
        $block.html(html);
        $block.find('.select-hpp').select2({ width: '100%', placeholder: 'Pilih No HPP' });
        renumberBlocks();
    }

    // Tipe Jasa: baris nama item, harga, dan keterangan (tanpa HPP, MoQ, netto).
    function renumberJasa() {
        $('#jasa-items tbody tr').each(function (i) { $(this).find('.jasa-no').text(i + 1); });
    }

    // Harga: titik otomatis untuk ribuan (2000 -> 2.000), koma untuk desimal; nilai asli dikirim lewat input hidden.
    function formatPrice(value) {
        if (value === null || value === undefined || value === '') return '';
        const [int, dec] = String(value).split('.');
        const grouped = String(int).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return dec && Number(dec) !== 0 ? grouped + ',' + dec.replace(/0+$/, '') : grouped;
    }

    $('#jasa-items').on('input', '.jasa-price-display', function () {
        const raw = this.value.replace(/[^\d,]/g, '');
        const commaIndex = raw.indexOf(',');
        const intPart = (commaIndex >= 0 ? raw.slice(0, commaIndex) : raw).replace(/^0+(?=\d)/, '');
        const decPart = commaIndex >= 0 ? raw.slice(commaIndex + 1).replace(/,/g, '').slice(0, 2) : null;
        this.value = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (decPart !== null ? ',' + decPart : '');
        $(this).siblings('.jasa-price').val(intPart === '' ? '' : intPart + (decPart ? '.' + decPart : ''));
    });

    function addJasaRow(item) {
        item = item || {};
        const idx = blockCounter++;
        $('#jasa-items tbody').append(`
            <tr>
                <td class="text-center jasa-no"></td>
                <td>
                    <input type="hidden" name="items[${idx}][item_id]" value="${item.id || ''}">
                    <input type="hidden" name="items[${idx}][status]" value="${item.status || 'draft'}">
                    <input type="text" class="form-control input-sm" name="items[${idx}][item_name]" maxlength="255" placeholder="Nama item" value="${escapeHtml(item.name)}" required>
                </td>
                <td>
                    <input type="text" inputmode="decimal" autocomplete="off" class="form-control input-sm text-right jasa-price-display" placeholder="Harga" value="${formatPrice(item.price)}" required>
                    <input type="hidden" class="jasa-price" name="items[${idx}][price]" value="${item.price ?? ''}">
                </td>
                <td><textarea class="form-control input-sm" rows="2" name="items[${idx}][keterangan]" maxlength="500" placeholder="Keterangan">${escapeHtml(item.keterangan)}</textarea></td>
                <td class="text-center"><button type="button" class="btn btn-danger btn-xs remove-jasa" aria-label="Hapus item"><i class="fa fa-times"></i></button></td>
            </tr>`);
        renumberJasa();
    }

    // Tampilkan tabel sesuai tipe; input tabel yang tidak aktif dinonaktifkan agar tidak ikut terkirim.
    function applyType(type) {
        const isJasa = type === 'jasa';
        $('#quotation_type_value').val(type);
        $('#wrap-hpp').toggle(!isJasa).find(':input').prop('disabled', isJasa);
        $('#wrap-jasa').toggle(isJasa).find(':input').prop('disabled', !isJasa);
        if (isJasa && $('#jasa-items tbody tr').length === 0) { addJasaRow(); }
        if (!isJasa && $('#quotation-items tbody.item-block').length === 0) { addBlock(); }
    }

    function loadRows($block, hppId) {
        if (!hppId) {
            renderBlock($block, '', null);
            return;
        }
        $.getJSON(hppRowsUrl + hppId, function (data) {
            renderBlock($block, hppId, data);
        });
    }

    $('#add-item-block').on('click', addBlock);
    $('#add-jasa-row').on('click', () => addJasaRow());
    $('#jasa-items').on('click', '.remove-jasa', function () {
        $(this).closest('tr').remove();
        renumberJasa();
    });
    $('#quotation_type').on('change', function () { applyType($(this).val()); });

    $('#quotation-items').on('change', '.select-hpp', function () {
        loadRows($(this).closest('tbody.item-block'), $(this).val());
    });

    $('#quotation-items').on('click', '.remove-block', function () {
        const $block = $(this).closest('tbody.item-block');
        if ($block.find('.select-hpp').hasClass('select2-hidden-accessible')) { $block.find('.select-hpp').select2('destroy'); }
        $block.remove();
        renumberBlocks();
    });

    $('#quotation-form').on('submit', function (e) {
        const isJasa = $('#quotation_type_value').val() === 'jasa';
        if ((isJasa ? $('#jasa-items tbody tr') : $('#quotation-items tbody.item-block')).length === 0) {
            e.preventDefault();
            Swal.fire('Data belum lengkap', isJasa ? 'Tambahkan minimal satu item.' : 'Tambahkan minimal satu produk.', 'warning');
        }
    });

    const initialHppIds = @json($initialHppIds);
    const initialStatuses = @json($initialStatuses);
    const statusOptions = [['draft', 'Draft'], ['disetujui', 'Disetujui'], ['revisi', 'Revisi']];
    const initialCustomer = @json($initialCustomer);
    if (initialCustomer) {
        $('#customer_id').append(new Option(initialCustomer.text, initialCustomer.id, true, true)).trigger('change');
    }
    const quotationType = @json($quotationType ?? 'hpp');
    const initialItems = @json($initialItems);
    if (quotationType === 'jasa') {
        initialItems.forEach(item => addJasaRow(item));
    } else if (initialHppIds.length === 0) {
        addBlock();
    } else {
        initialHppIds.forEach(function (hppId) {
            addBlock();
            const $block = $('#quotation-items tbody.item-block').last();
            $block.find('.select-hpp').val(String(hppId)).trigger('change.select2');
            loadRows($block, hppId);
        });
    }
    applyType(quotationType);
})();
</script>
@endpush
