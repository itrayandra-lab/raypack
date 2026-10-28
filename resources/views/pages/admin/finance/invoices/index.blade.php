@extends('layouts.admin.app')

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Data Invoices</h3>
                <div class="pull-right" style="margin-top: -25px;">
                    @can('create invoices')
                        <a href="{{ route('invoices.create') }}" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Buat Invoice
                        </a>
                    @endcan
                    @can('export invoices')
                        <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalExportExcel">
                            <i class="fa fa-file-excel-o"></i> Export Excel
                        </button>
                    @endcan
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="invoice-table" class="table table-striped table-bordered dt-responsive" cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No Invoice</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Purchase Order</th>
                                <th>Supplier</th>
                                <th>Customer</th>
                                <th>Rincian Tagihan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Generate From PO -->
<div id="modal-generate" class="modal fade" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Generate Invoice from PO</h4>
            </div>
            <form id="form-generate">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Pilih Purchase Order <span class="text-danger">*</span></label>
                                <select name="po_id" id="po_id" class="form-control select2" style="width: 100%;" required>
                                    <option value="">-- Pilih PO --</option>
                                    @foreach($pos as $po)
                                        <option value="{{ $po->id }}" data-supplier="{{ $po->supplier->supplier_name ?? '-' }}">
                                            {{ $po->po_number }} ({{ $po->supplier->supplier_name ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Pilih Rekening Bank <span class="text-danger">*</span></label>
                                <select name="bank_account_id" id="bank_account_id" class="form-control" required>
                                    <option value="">-- Pilih Bank --</option>
                                    @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->id }}">
                                            {{ $acc->bank->bank_name ?? 'Bank' }} - {{ $acc->account_number }} ({{ $acc->account_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tipe Invoice <span class="text-danger">*</span></label>
                                <select name="type" id="type" class="form-control" required>
                                    <option value="PROFORMA">Proforma Invoice</option>
                                    <option value="FINAL">Final Invoice</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Basis Kuantitas <span class="text-danger">*</span></label>
                                <select name="basis_kuantitas" id="basis_kuantitas" class="form-control" required>
                                    <option value="PO">Sesuai PO</option>
                                    <option value="INPUT_MANUAL">Input Manual</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pajak (PPN) <span class="text-danger">*</span></label>
                                <select name="tax_attribute_id" class="form-control" required>
                                    <option value="">Non PPN</option>
                                    @foreach($taxes as $tax)
                                        <option value="{{ $tax->id }}">{{ $tax->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="items-preview-container" style="display: none; margin-top: 20px;">
                        <h5>Rincian Item</h5>
                        <table class="table table-condensed table-bordered">
                            <thead>
                                <tr>
                                    <th>Item / Deskripsi</th>
                                    <th width="120">Qty (PO)</th>
                                    <th width="150">Qty Kirim (Invoice)</th>
                                    <th width="150">Harga (Satuan)</th>
                                    <th width="200">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="items-list"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-generate">Generate</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Export Excel -->
<div id="modalExportExcel" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-file-excel-o text-success"></i> Export Excel Invoice</h4>
            </div>
            <form action="{{ route('invoices.export-excel') }}" method="GET" target="_blank">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Awal <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_awal" class="form-control"
                                       value="{{ date('Y-01-01') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Akhir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_akhir" class="form-control"
                                       value="{{ date('Y-12-31') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Filter Opsional</label>
                        <div class="btn-group btn-group-justified" data-toggle="buttons">
                            <label class="btn btn-default active">
                                <input type="radio" name="filter_type" value="" checked> Semua
                            </label>
                            <label class="btn btn-default">
                                <input type="radio" name="filter_type" value="invoice"> No Invoice
                            </label>
                            <label class="btn btn-default">
                                <input type="radio" name="filter_type" value="po"> No PO
                            </label>
                            <label class="btn btn-default">
                                <input type="radio" name="filter_type" value="customer"> Customer
                            </label>
                        </div>
                    </div>
                    <div class="form-group" id="filter-field-container">
                        <div id="filter-none" class="text-muted" style="padding:6px 0">
                            <small>Tampilkan semua invoice tanpa filter tambahan.</small>
                        </div>
                        <div id="filter-invoice" style="display:none">
                            <select name="no_invoice" class="form-control select2-export-invoice" style="width:100%"></select>
                        </div>
                        <div id="filter-po" style="display:none">
                            <select name="no_po" class="form-control select2-export-po" style="width:100%"></select>
                        </div>
                        <div id="filter-customer" style="display:none">
                            <select name="customer" class="form-control select2-export-customer" style="width:100%"></select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Format Export</label>
                        <div class="btn-group btn-group-justified">
                            <label class="btn btn-success" id="btn-format-simple">
                                <input type="radio" name="format" value="simple" checked> Simple
                            </label>
                            <label class="btn btn-default" id="btn-format-full">
                                <input type="radio" name="format" value="full"> Full Data
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nama File</label>
                        <input type="text" name="filename" class="form-control" id="export-filename" placeholder="Nama file...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-download"></i> Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        var table = $('#invoice-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('invoices.index') }}",
                error: function(xhr, error, code) {
                    console.log('Ajax error:', xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                    });
                }
            },
            columns: [
                {data: 'DT_RowIndex',  name: 'DT_RowIndex', orderable: false, searchable: false, width: '40px'},
                {data: 'invoice_no',   name: 't_invoices.invoice_no'},
                {data: 'col_tanggal',  name: 't_invoices.created_at', orderable: true, searchable: false},
                {data: 'col_status',   name: 't_invoices.type', orderable: false, searchable: false},
                {data: 'col_po',       name: 't_purchase_orders.po_number', orderable: false, searchable: true},
                {data: 'col_supplier', name: 'm_supplier.supplier_name', orderable: false, searchable: true},
                {data: 'col_customer', name: 'm_customer.nama_customer', orderable: false, searchable: true},
                {data: 'col_tagihan',  name: 't_invoices.grand_total', orderable: false, searchable: false},
                {data: 'action',       name: 'action', orderable: false, searchable: false, width: '80px'}
            ]
        });

        // Filter events
        var filterTimer;
        $('#filter-po, #filter-supplier').on('keyup', function() {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(function() {
                table.ajax.reload();
            }, 400);
        });

        $('#btn-reset-filter').on('click', function() {
            $('#filter-po').val('');
            $('#filter-supplier').val('');
            table.ajax.reload();
        });

        $('#po_id').change(function() {
            var poId = $(this).val();
            if(!poId) {
                $('#items-preview-container').hide();
                return;
            }
            
            // Fetch PO data
            $.get("{{ url('portal/purchase-orders-in') }}/" + poId, function(res) {
                // Auto set tax based on PO
                if (res.tax_status == 1) {
                    $('[name="tax_attribute_id"]').val({{ $defaultTaxId ?? 'null' }});
                } else {
                    $('[name="tax_attribute_id"]').val("");
                }

                var html = '';
                res.items.forEach(function(item, idx) {
                    // Label item: [Deskripsi] - [MEREK Produk]
                    // Merek kapital semua, produk kapital di awal kata.
                    var prodName = '';
                    if (item.item_type === 'INGREDIENT' && item.ingredient) {
                        prodName = item.ingredient.ingredient_name || '';
                    } else if (item.item_type === 'PACKAGING' && item.packaging) {
                        prodName = item.packaging.full_name || item.packaging.package_name || '';
                    } else if (item.product) {
                        prodName = item.product.name || '';
                    }
                    var descText = (item.description || '').trim();
                    var brandText = ((item.brand && item.brand.brand_name)
                        || (item.product && item.product.brand && item.product.brand.brand_name)
                        || (res.brand && res.brand.brand_name)
                        || '').trim().toUpperCase();
                    var brandProduct = [brandText, titleCase(prodName.trim())]
                        .filter(function(part) { return part !== ''; })
                        .join(' ');
                    var label = [descText, brandProduct]
                        .filter(function(part) { return part !== ''; })
                        .join(' - ');
                    if (!label) label = '-';

                    html += `<tr>
                        <td>
                            <input type="hidden" name="items[${idx}][description]" value="${label}">
                            <input type="hidden" name="items[${idx}][netto]" value="${item.netto || 0}">
                            ${label}
                        </td>
                        <td class="text-center">${item.qty}</td>
                        <td>
                            <input type="number" name="items[${idx}][qty]" class="form-control input-sm item-qty" 
                                value="${item.qty}" step="any" min="0">
                        </td>
                        <td>
                            <input type="number" name="items[${idx}][price]" class="form-control input-sm item-price" 
                                value="${item.price_per_qty || item.unit_price}" step="any">
                        </td>
                        <td>
                            <input type="text" class="form-control input-sm item-subtotal" readonly value="0">
                        </td>
                    </tr>`;
                });
                $('#items-list').html(html);
                $('#items-preview-container').show();
                calculateItems();
            });
        });

        $(document).on('input', '.item-qty, .item-price', function() {
            calculateItems();
        });

        function calculateItems() {
            $('#items-list tr').each(function() {
                var qty = parseFloat($(this).find('.item-qty').val()) || 0;
                var prc = parseFloat($(this).find('.item-price').val()) || 0;
                $(this).find('.item-subtotal').val((qty*prc).toLocaleString('id-ID'));
            });
        }

        // Kapital di awal tiap kata (contoh: "CHAVIVA ..." -> "Chaviva ...").
        function titleCase(s) {
            return String(s || '').toLowerCase().replace(/(^|\s)\S/g, function(c) { return c.toUpperCase(); });
        }

        $('#form-generate').submit(function(e) {
            e.preventDefault();
            var poId = $('#po_id').val();
            var btn = $('#btn-submit-generate');
            btn.prop('disabled', true).text('Processing...');

            $.ajax({
                url: "{{ url('portal/invoices/generate-from-po') }}/" + poId,
                type: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    $('#modal-generate').modal('hide');
                    Swal.fire("Berhasil!", res.message, "success");
                    table.ajax.reload();
                    btn.prop('disabled', false).text('Generate');
                },
                error: function(err) {
                    Swal.fire("Gagal!", err.responseJSON.message || "Terjadi kesalahan", "error");
                    btn.prop('disabled', false).text('Generate');
                }
            });
        });
        $(document).on('click', '.btn-delete', function(e) {
            e.preventDefault();
            var id  = $(this).data('id');
            var no  = $(this).data('no');
            Swal.fire({
                title: 'Hapus Invoice?',
                text: 'Invoice ' + no + ' akan dihapus permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('portal/invoices') }}/" + id,
                        type: 'POST',
                        data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                        success: function(res) {
                            Swal.fire('Terhapus!', res.message || 'Invoice berhasil dihapus.', 'success');
                            table.ajax.reload();
                        },
                        error: function(err) {
                            Swal.fire('Gagal!', err.responseJSON?.message || 'Terjadi kesalahan.', 'error');
                        }
                    });
                }
            });
        });

        $(document).on('click', '.btn-convert', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            Swal.fire({
                title: "Konversi ke Final Invoice?",
                text: "Sistem akan membuat invoice FINAL baru dengan item yang sama.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, Konversi",
                cancelButtonText: "Batal"
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('portal/invoices') }}/" + id + "/convert",
                        type: "POST",
                        data: { _token: "{{ csrf_token() }}", basis_kuantitas: 'PO' },
                        success: function(res) {
                            Swal.fire("Berhasil!", res.message, "success");
                            table.ajax.reload();
                        },
                        error: function(err) {
                            Swal.fire("Gagal!", err.responseJSON.message || "Terjadi kesalahan", "error");
                        }
                    });
                }
            });
        });

        // ── Export modal Select2 + filter toggle ──
        function initExportSelect(selector, url) {
            if ($(selector).data('select2')) $(selector).select2('destroy');
            $(selector).select2({
                dropdownParent: $('#modalExportExcel'),
                placeholder: 'Ketik untuk mencari...',
                allowClear: true,
                minimumInputLength: 1,
                ajax: {
                    url: url,
                    dataType: 'json',
                    delay: 250,
                    data: function(params) { return { q: params.term }; },
                    processResults: function(data) { return { results: data.results }; },
                    cache: true
                }
            });
        }

        $('#modalExportExcel').on('shown.bs.modal', function() {
            initExportSelect('.select2-export-invoice', "{{ route('invoices.search-invoices') }}");
            initExportSelect('.select2-export-po', "{{ route('invoices.search-pos') }}");
            initExportSelect('.select2-export-customer', "{{ route('invoices.search-customers') }}");

            // Clear values when modal opens
            $('.select2-export-invoice, .select2-export-po, .select2-export-customer').val(null).trigger('change');
            $('input[name="filter_type"][value=""]').trigger('click');
            $('input[name="format"][value="simple"]').prop('checked', true).trigger('change');
        });

        $('input[name="filter_type"]').on('change', function() {
            var val = $(this).val();
            $('#filter-field-container > div').hide();
            if (!val) {
                $('#filter-none').show();
            } else {
                $('#filter-' + val).show();
            }
        });

        function updateExportFilename() {
            var format = $('input[name="format"]:checked').val() || 'simple';
            var prefix = format === 'simple' ? 'Invoice_Simple' : 'Invoice_Full';
            var tglAwal = $('input[name="tgl_awal"]').val() || '';
            var tglAkhir = $('input[name="tgl_akhir"]').val() || '';
            var filename = prefix;
            if (tglAwal) filename += '_' + tglAwal;
            if (tglAkhir) filename += '_' + tglAkhir;
            $('#export-filename').val(filename);
        }

        $('input[name="format"]').on('change', function() {
            $('#btn-format-simple, #btn-format-full').removeClass('btn-success').addClass('btn-default');
            $('#btn-format-' + $(this).val()).removeClass('btn-default').addClass('btn-success');
            updateExportFilename();
        });

        $('input[name="tgl_awal"], input[name="tgl_akhir"]').on('change', function() {
            updateExportFilename();
        });

        $('#modalExportExcel').on('hidden.bs.modal', function() {
            $('.select2-export-invoice, .select2-export-po, .select2-export-customer').each(function() {
                if ($(this).data('select2')) $(this).select2('destroy');
            });
        });
    });
</script>
@endpush
