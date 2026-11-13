@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<style>
    .prices-tabs.nav-tabs {
        border-bottom: 2px solid #00a995;
        background: #f8f9fa;
        border-radius: 5px 5px 0 0;
        padding: 8px 8px 0;
        margin-bottom: 15px;
    }
    .prices-tabs.nav-tabs > li {
        margin-bottom: -2px;
    }
    .prices-tabs.nav-tabs > li > a {
        border: 1px solid transparent;
        border-radius: 4px 4px 0 0;
        padding: 10px 22px;
        color: #555 !important;
        font-weight: 600;
        background: transparent;
        line-height: 1.5;
        transition: all .2s ease;
    }
    .prices-tabs.nav-tabs > li > a:hover {
        background: #e9ecef !important;
        color: #00a995 !important;
    }
    .prices-tabs.nav-tabs > li.active > a,
    .prices-tabs.nav-tabs > li.active > a:focus,
    .prices-tabs.nav-tabs > li.active > a:hover {
        background: #00a995;
        color: #ffffff !important;
        border: 1px solid #00a995;
        border-bottom-color: #00a995;
    }
    .material-prices-table {
        min-width: 760px;
        margin-bottom: 0;
    }
    .material-prices-table > thead > tr > th {
        background: #f5f7f8;
        color: #344054;
        font-weight: 600;
        vertical-align: middle;
        white-space: nowrap;
    }
    .material-prices-table > tbody > tr > td {
        vertical-align: middle;
        padding: 10px 12px;
    }
    .material-prices-table .material-price-action {
        text-align: center;
        white-space: nowrap;
    }
    .material-prices-table .material-price-action .btn {
        min-width: 125px;
    }
    .material-prices-table .material-price-value {
        white-space: nowrap;
        font-weight: 600;
    }
    @media (max-width: 767px) {
        .material-prices-table {
            min-width: 680px;
        }
    }
</style>
<div class="row">
    <div class="col-md-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                <strong>Berhasil!</strong> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                <strong>Gagal!</strong> {{ session('error') }}
            </div>
        @endif

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="display:inline-block;">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div style="position: relative;">
                    <ul class="nav nav-tabs prices-tabs" role="tablist" style="margin-bottom: 15px;">
                        <li role="presentation" class="{{ $activeTab === 'produk-jadi' ? 'active' : '' }}">
                            <a href="#tab-produk-jadi" data-toggle="tab" role="tab">Produk Jadi</a>
                        </li>
                        <li role="presentation" class="{{ $activeTab === 'bahan-pengemas' ? 'active' : '' }}">
                            <a href="#tab-bahan-pengemas" data-toggle="tab" role="tab">Bahan Pengemas</a>
                        </li>
                        <li role="presentation" class="{{ $activeTab === 'bahan-baku' ? 'active' : '' }}">
                            <a href="#tab-bahan-baku" data-toggle="tab" role="tab">Bahan Baku</a>
                        </li>
                    </ul>
                    <div class="btn-group pull-right" style="position:absolute; top:0; right:0;">
                        <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#modalExport">
                            <i class="fa fa-file-excel-o"></i> Export
                        </button>
                        <div class="btn-group">
                            <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown">
                                <i class="fa fa-file-o"></i> Template <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a href="{{ route('prices.template', 'product_variant') }}"><i class="fa fa-download"></i> Produk Jadi</a></li>
                                <li><a href="{{ route('prices.template', 'packaging_type') }}"><i class="fa fa-download"></i> Bahan Pengemas</a></li>
                                <li><a href="{{ route('prices.template', 'ingredients_technical') }}"><i class="fa fa-download"></i> Bahan Baku</a></li>
                            </ul>
                        </div>
                        @can('create raw prices')
                        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalImport">
                            <i class="fa fa-upload"></i> Import Excel
                        </button>
                        @endcan
                    </div>
                </div>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane {{ $activeTab === 'produk-jadi' ? 'active' : '' }}" id="tab-produk-jadi">
                        <table id="table-produk-jadi" class="table table-bordered table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:50px">No</th>
                                    <th>Nama Produk</th>
                                    <th style="width:35%">MOQ</th>
                                    <th style="width:190px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div role="tabpanel" class="tab-pane {{ $activeTab === 'bahan-pengemas' ? 'active' : '' }}" id="tab-bahan-pengemas">
                        <table id="table-bahan-pengemas" class="table table-striped table-bordered table-hover material-prices-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:5%">No</th>
                                    <th style="width:30%">Nama Produk</th>
                                    <th style="width:23%">Supplier</th>
                                    <th style="width:20%">Harga /Pcs</th>
                                    <th style="width:22%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div role="tabpanel" class="tab-pane {{ $activeTab === 'bahan-baku' ? 'active' : '' }}" id="tab-bahan-baku">
                        <table id="table-bahan-baku" class="table table-striped table-bordered table-hover material-prices-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:5%">No</th>
                                    <th style="width:30%">Nama Produk</th>
                                    <th style="width:23%">Supplier</th>
                                    <th style="width:20%">Harga /Kg</th>
                                    <th style="width:22%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@canany(['create raw prices', 'edit raw prices'])
<div class="modal fade" id="materialPriceModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="materialPriceForm">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title" id="material-price-modal-title"><i class="fa fa-plus"></i> Tambah Harga</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="_method" id="material-price-method" value="POST">
                    <p><strong id="material-price-name"></strong></p>
                    <div class="row">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label id="material-price-label">Harga /Kg <span class="text-danger">*</span></label>
                                <input type="text" class="form-control price-amount-input" inputmode="decimal" autocomplete="off" placeholder="Contoh: 1.000,001" required>
                                <input type="hidden" name="price" class="price-amount-value">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Mata Uang <span class="text-danger">*</span></label>
                                <select name="currency_code" class="form-control" required>
                                    <option value="">Pilih mata uang</option>
                                    @foreach($currencyOptions as $currencyOption)
                                    <option value="{{ $currencyOption['code'] }}">{{ $currencyOption['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Harga</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcanany

<!-- Modal Export Excel -->
<div class="modal fade" id="modalExport" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('prices.export') }}" method="GET">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-file-excel-o"></i> Export Harga ke Excel</h4>
                </div>
                <div class="modal-body">
                    <p>Pilih kategori yang mau di-export. Setiap kategori menjadi satu sheet.</p>
                    <label style="display:block; font-weight:normal; cursor:pointer; margin-bottom:8px;">
                        <input type="checkbox" name="categories[]" value="product_variant" checked style="position:static; opacity:1; margin:0 8px 0 0; vertical-align:middle;"> Produk Jadi
                    </label>
                    <label style="display:block; font-weight:normal; cursor:pointer; margin-bottom:8px;">
                        <input type="checkbox" name="categories[]" value="packaging_type" checked style="position:static; opacity:1; margin:0 8px 0 0; vertical-align:middle;"> Bahan Pengemas
                    </label>
                    <label style="display:block; font-weight:normal; cursor:pointer; margin-bottom:8px;">
                        <input type="checkbox" name="categories[]" value="ingredients_technical" checked style="position:static; opacity:1; margin:0 8px 0 0; vertical-align:middle;"> Bahan Baku
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-download"></i> Export</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="modalImport" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('prices.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-upload"></i> Import Harga dari Excel</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Kategori <span class="text-danger">*</span></label>
                        <select name="context_type" class="form-control" required>
                            <option value="">-- Pilih kategori --</option>
                            <option value="product_variant">Produk Jadi</option>
                            <option value="packaging_type">Bahan Pengemas</option>
                            <option value="ingredients_technical">Bahan Baku</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>File Excel (.xlsx/.xls)</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div class="alert alert-info" style="margin-bottom:0;">
                        Gunakan template dari tombol <strong>Template</strong> sesuai kategori. Kolom <strong>ID</strong> dari file Export bisa dibiarkan agar data langsung terhubung ke item. Baris dengan Start Qty / End Qty yang sama akan diperbarui, yang lain ditambahkan sebagai harga baru.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-upload"></i> Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var getDataUrl = '{{ route("prices.get-data") }}';
    var materialPriceUrl = '{{ url("portal/prices") }}';
    var currencyOptionsUrl = '{{ route("prices.currency-options") }}';

    function parsePriceInput(value) {
        var input = String(value).replace(/[^\d.,]/g, '');
        var commaIndex = input.lastIndexOf(',');
        var integerPart;
        var decimalPart = '';
        var hasDecimal = commaIndex >= 0;

        if (hasDecimal) {
            integerPart = input.slice(0, commaIndex).replace(/\D/g, '');
            decimalPart = input.slice(commaIndex + 1).replace(/\D/g, '').slice(0, 3);
        } else {
            var dotIndex = input.lastIndexOf('.');
            var trailingDigits = dotIndex >= 0 ? input.length - dotIndex - 1 : 0;
            var dotIsDecimal = input.indexOf('.') === dotIndex && trailingDigits > 0 && trailingDigits < 3;
            integerPart = (dotIsDecimal ? input.slice(0, dotIndex) : input).replace(/\D/g, '');
            if (dotIsDecimal) {
                hasDecimal = true;
                decimalPart = input.slice(dotIndex + 1).replace(/\D/g, '').slice(0, 3);
            }
        }

        integerPart = integerPart.replace(/^0+(?=\d)/, '');
        var displayInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var display = displayInteger + (hasDecimal ? ',' + decimalPart : '');
        var value = integerPart + (hasDecimal && decimalPart ? '.' + decimalPart : '');

        return { display: display, value: value };
    }

    function formatPriceValue(value) {
        var normalized = String(value || '0').trim();
        if (normalized.indexOf(',') >= 0) {
            normalized = normalized.replace(/\./g, '').replace(',', '.');
        }
        var parts = normalized.split('.');
        var integerPart = (parts[0] || '0').replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        var decimalPart = (parts[1] || '').replace(/\D/g, '').slice(0, 3).replace(/0+$/, '');
        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return integerPart + (decimalPart ? ',' + decimalPart : '');
    }

    $(document).on('input', '.price-amount-input', function () {
        var parsed = parsePriceInput(this.value);
        this.value = parsed.display;
        $(this).siblings('.price-amount-value').val(parsed.value);
    });

    var tableProdukJadi = $('#table-produk-jadi').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: getDataUrl, data: { type: 'product_variant' } },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', orderable: false, searchable: false },
            { data: 'moq', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        language: { processing: 'Memuat data...', emptyTable: 'Tidak ada data' }
    });

    var tableBahanPengemas = $('#table-bahan-pengemas').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        scrollX: true,
        ajax: { url: getDataUrl, data: { type: 'packaging_type' } },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, width: '5%' },
            { data: 'name', orderable: false, searchable: false, width: '30%' },
            { data: 'supplier', orderable: false, searchable: false, width: '23%' },
            { data: 'price', orderable: false, searchable: false, width: '20%', className: 'material-price-value' },
            { data: 'action', orderable: false, searchable: false, width: '22%', className: 'material-price-action' },
        ],
        language: { processing: 'Memuat data...', emptyTable: 'Tidak ada data' }
    });

    var tableBahanBaku = $('#table-bahan-baku').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        scrollX: true,
        ajax: { url: getDataUrl, data: { type: 'ingredients_technical' } },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, width: '5%' },
            { data: 'name', orderable: false, searchable: false, width: '30%' },
            { data: 'supplier', orderable: false, searchable: false, width: '23%' },
            { data: 'price', orderable: false, searchable: false, width: '20%', className: 'material-price-value' },
            { data: 'action', orderable: false, searchable: false, width: '22%', className: 'material-price-action' },
        ],
        language: { processing: 'Memuat data...', emptyTable: 'Tidak ada data' }
    });

    @canany(['create raw prices', 'edit raw prices'])
    $(document).on('click', '.btn-add-material-price, .btn-edit-material-price', function () {
        var $button = $(this);
        var isEdit = $button.hasClass('btn-edit-material-price');
        var $form = $('#materialPriceForm');
        $form[0].reset();
        var contextType = $button.data('context-type');
        var contextId = $button.data('context-id');
        $('#material-price-label').html((contextType === 'packaging_type' ? 'Harga /Pcs' : 'Harga /Kg') + ' <span class="text-danger">*</span>');
        var url = materialPriceUrl + '/' + contextType + '/' + contextId;
        var $currencySelect = $form.find('[name=currency_code]');
        var $trigger = $button;
        $trigger.prop('disabled', true);

        $.getJSON(currencyOptionsUrl)
            .done(function (currencies) {
                $currencySelect.empty().append($('<option>', {
                    value: '',
                    text: 'Pilih mata uang'
                }));
                $.each(currencies, function (_, currency) {
                    $currencySelect.append($('<option>', {
                        value: currency.code,
                        text: currency.label
                    }));
                });

                if (isEdit) {
                    url += '/' + $button.data('price-id');
                    $form.find('.price-amount-input').val(formatPriceValue($button.data('price')));
                    $form.find('[name=price]').val($button.data('price'));
                    var currencyCode = $button.data('currency-code');
                    if ($currencySelect.find('option').filter(function () {
                        return this.value === currencyCode;
                    }).length === 0) {
                        $currencySelect.append($('<option>', {
                            value: currencyCode,
                            text: currencyCode + ' (mata uang tersimpan)'
                        }));
                    }
                    $currencySelect.val(currencyCode);
                }

                $form.attr('action', url);
                $('#material-price-method').val(isEdit ? 'PUT' : 'POST');
                $('#material-price-modal-title').html('<i class="fa fa-' + (isEdit ? 'pencil' : 'plus') + '"></i> ' + (isEdit ? 'Edit Harga' : 'Tambah Harga'));
                $('#material-price-name').text($button.data('name'));
                $('#materialPriceModal').modal('show');
                if (!currencies.length) {
                    Swal.fire('Mata uang belum tersedia', 'Tambahkan parameter dengan jenis Kurs dan status Aktif di Parameter Biaya.', 'warning');
                }
            })
            .fail(function (xhr) {
                Swal.fire('Gagal memuat mata uang', xhr.responseJSON?.message || 'Daftar Kurs dari Parameter Biaya tidak dapat dimuat.', 'error');
            })
            .always(function () {
                $trigger.prop('disabled', false);
            });
    });

    $('#materialPriceForm').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        $form.find('.price-amount-input').trigger('input');
        var $button = $form.find('button[type=submit]');
        $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize()
        })
        .done(function () {
            $('#materialPriceModal').modal('hide');
            tableBahanPengemas.ajax.reload(null, false);
            tableBahanBaku.ajax.reload(null, false);
            Swal.fire('Berhasil', 'Harga berhasil disimpan.', 'success');
        })
        .fail(function (xhr) {
            var message = xhr.responseJSON?.message || 'Gagal menyimpan harga.';
            Swal.fire('Error', message, 'error');
        })
        .always(function () {
            $button.prop('disabled', false).text('Simpan Harga');
        });
    });
    @endcanany

    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('href');
        if (target === '#tab-produk-jadi') tableProdukJadi.draw();
        else if (target === '#tab-bahan-pengemas') tableBahanPengemas.columns.adjust().draw(false);
        else if (target === '#tab-bahan-baku') tableBahanBaku.columns.adjust().draw(false);
    });
});
</script>
@endpush
