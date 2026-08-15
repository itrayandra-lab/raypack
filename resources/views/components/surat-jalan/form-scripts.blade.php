@php
    $d = $delivery;
@endphp
<script>
    var SJ = {
        mode: @json($mode),
        isFg: false,
        selectedProduct: null,
        targetRow: null,
        editAddressId: @json($d ? $d->customer_address_id : null),
    };

    var SJRoute = {
        generateNumber: @json(route('surat-jalan.generate-number')),
        searchPo: @json(route('surat-jalan.search-po')),
        getPoDetail: @json(route('surat-jalan.get-po-detail')),
        getAddresses: @json(route('surat-jalan.get-addresses')),
        searchItems: @json(route('surat-jalan.search-items')),
        batchData: @json(route('surat-jalan.batch-data')),
    };

    function fmtQty(v) {
        var n = parseFloat(v);
        return isNaN(n) ? 0 : n;
    }

    function fmtNum(v) {
        var n = parseFloat(v);
        return isNaN(n) ? '' : n.toLocaleString('id-ID');
    }

    function parseNum(v) {
        if (v === null || v === undefined || v === '') return '';
        return String(v).trim().replace(/\./g, '').replace(/,/g, '.');
    }

    function currentCategoryCode() {
        return $('#category_id option:selected').data('code') || '';
    }

    function currentCustomerCode() {
        return $('#customer_id option:selected').data('code') || '';
    }

    function syncFgColumn() {
        SJ.isFg = currentCategoryCode() === 'FG';
        var hasPo = !!$('#po_id').val();
        $('.na-th, .na-col').toggle(SJ.isFg);
        $('.qtypo-th, .qtypo-col').toggle(hasPo);
        $('.btn-batch-row').toggle(SJ.isFg);
    }

    function syncAddressMode() {
        var hasPo = !!$('#po_id').val();
        $('#address-select-wrap').toggle(hasPo);
        $('#address-manual-wrap').toggle(!hasPo);
        if (hasPo) {
            var opt = $('#customer_address_id').find('option:selected');
            $('#delivery_address').val(opt.data('address') || '');
        } else {
            $('#customer_address_id').val('').trigger('change.select2');
            $('#delivery_address').val($('#delivery_address_manual').val() || '');
        }
    }

    function refreshNumber() {
        if (SJ.mode === 'edit') return;
        $.getJSON(SJRoute.generateNumber, {
            delivery_date: $('#delivery_date').val(),
            category_code: currentCategoryCode(),
            customer_code: currentCustomerCode()
        }).done(function (res) {
            $('#sj_no').val(res.sj_no || '');
        });
    }

    function renumberRows() {
        $('#items-table tbody tr').each(function (i) {
            $(this).find('.row-no').text(i + 1);
        });
    }

    function addRow(p, extra) {
        var qtyPo = (p.qty_po !== null && p.qty_po !== undefined && p.qty_po !== '') ? p.qty_po : '';
        var tr = $('<tr>').attr({
            'data-item-type': p.item_type || 'product',
            'data-item-id': p.item_id || '',
            'data-product-id': p.product_id || ''
        });

        tr.append($('<td>').addClass('text-center row-no').text($('#items-table tbody tr').length + 1));
        tr.append($('<td>').append($('<input>').addClass('form-control input-sm item-nama').val(p.nama_produk || '')));
        tr.append($('<td>').addClass('na-col').append($('<input>').addClass('form-control input-sm item-na').val(p.na_number || '')));
        tr.append($('<td>').addClass('qtypo-col').append(
            $('<input>').addClass('form-control input-sm item-qtypo text-right').attr({ type: 'text', readonly: true }).val(fmtNum(qtyPo))
        ));
        tr.append($('<td>').append(
            $('<input>').addClass('form-control input-sm item-qty text-right').attr({ type: 'text', inputmode: 'decimal' }).val(fmtNum(extra.qty))
        ));
        tr.append($('<td>').append(
            $('<input>').addClass('form-control input-sm item-batch').val(extra.batch)
        ));
        tr.append($('<td>').append(
            $('<input>').addClass('form-control input-sm item-ket').val(extra.ket)
        ));

        var actTd = $('<td>');
        if (SJ.isFg && p.product_id) {
            actTd.append($('<button>').addClass('btn btn-info btn-xs btn-pilih-batch btn-batch-row').attr('title', 'Pilih Batch dari Gudang Produk Jadi').html('<i class="fa fa-cube"></i> Batch'));
        }
        actTd.append($('<button>').addClass('btn btn-danger btn-xs btn-remove-row').attr('title', 'Hapus').html('<i class="fa fa-trash"></i>'));
        tr.append(actTd);

        $('#items-table tbody').append(tr);
        syncFgColumn();
        renumberRows();
    }

    function openBatchModal(productId, productName) {
        SJ.targetRow = null;
        $('#batchModalProduct').text('- ' + productName);
        $('#batchModalTable tbody').empty();
        $('#batchModalAlert').html('');
        $('#btn-add-without-batch').show();

        $.getJSON(SJRoute.batchData, { product_id: productId })
            .done(function (res) {
                if (!res.success) {
                    $('#batchModalAlert').html('<div class="alert alert-danger">' + (res.message || 'Terjadi kesalahan.') + '</div>');
                } else if (!res.data.length) {
                    $('#batchModalAlert').html('<div class="alert alert-warning">Tidak ada batch tersedia di Gudang Produk Jadi untuk produk ini.</div>');
                } else {
                    $.each(res.data, function (i, b) {
                        var tr = $('<tr>');
                        tr.append($('<td>').append($('<input>').attr('type', 'checkbox').addClass('batch-check')));
                        tr.append($('<td>').text(b.batch_no));
                        tr.append($('<td>').text(b.produk_label || '-'));
                        tr.append($('<td>').addClass('text-right').attr('data-qty', b.qty_available).text(Number(b.qty_available).toLocaleString('id-ID')));
                        tr.append($('<td>').text(b.info_dus || '-'));
                        tr.append($('<td>').append(
                            $('<input>').addClass('form-control input-sm batch-qty').attr({ type: 'number', min: 0, step: 'any', value: b.qty_available })
                        ));
                        $('#batchModalTable tbody').append(tr);
                    });
                }
                $('#batchModal').modal('show');
            })
            .fail(function () {
                $('#batchModalAlert').html('<div class="alert alert-danger">Gagal memuat data batch.</div>');
                $('#batchModal').modal('show');
            });
    }

    function getSelectedBatches() {
        var selected = [];
        $('#batchModalTable tbody tr').each(function () {
            var $tr = $(this);
            if ($tr.find('.batch-check').prop('checked')) {
                selected.push({
                    batch: $tr.find('td').eq(1).text(),
                    qty: fmtQty($tr.find('.batch-qty').val()),
                    info_dus: $tr.find('td').eq(4).text()
                });
            }
        });
        return selected;
    }

    $(function () {
        $('#po_id').select2({
            placeholder: 'Cari No. PO...',
            allowClear: true,
            ajax: {
                url: SJRoute.searchPo,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term };
                },
                processResults: function (data) {
                    return { results: data.results };
                },
                cache: true
            },
            minimumInputLength: 0
        });

        $('#customer_id').select2({
            placeholder: 'Pilih Customer...',
            allowClear: true
        });

        $('#customer_address_id').select2({
            placeholder: 'Pilih Alamat Pengiriman...',
            allowClear: true
        });

        $('#product_select').select2({
            placeholder: 'Cari / pilih produk...',
            allowClear: true,
            ajax: {
                url: SJRoute.searchItems,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        po_id: $('#po_id').val(),
                        category: currentCategoryCode()
                    };
                },
                processResults: function (data) {
                    return { results: data.results };
                },
                cache: true
            },
            minimumInputLength: 0
        });

        @if($d && $d->po)
            var $poSel = $('#po_id');
            $poSel.append($('<option>').val(@json($d->po_id)).text(@json($d->po->po_number)));
            $poSel.val(@json($d->po_id)).trigger('change');
        @endif

        $('#delivery_date, #category_id, #customer_id').on('change', function () {
            refreshNumber();
        });

        $('#category_id').on('change', function () {
            syncFgColumn();
            $('#product_select').val(null).trigger('change');
        });

        $('#customer_id').on('change', function () {
            var cid = $(this).val();
            var $addr = $('#customer_address_id');
            $addr.empty().append('<option value="">-- Pilih Alamat --</option>');
            $('#phone_number').val('');
            $('#address_name').val('');

            if (!cid) {
                refreshNumber();
                return;
            }

            $.getJSON(SJRoute.getAddresses, { customer_id: cid })
                .done(function (res) {
                    $.each(res.data, function (i, a) {
                        var label = (a.name ? a.name + ' - ' : '') + a.address;
                        $addr.append($('<option>')
                            .val(a.id)
                            .text(label)
                            .data('phone', a.phone_number || '')
                            .data('address', a.address || '')
                            .data('name', a.name || '')
                            .data('receiver', a.receiver_name || ''));
                    });
                    if (SJ.mode === 'edit' && SJ.editAddressId) {
                        if ($addr.find('option[value="' + SJ.editAddressId + '"]').length) {
                            $addr.val(SJ.editAddressId).trigger('change');
                        }
                    }
                });
        });

        $('#customer_address_id').on('change', function () {
            var opt = $(this).find('option:selected');
            $('#phone_number').val(opt.data('phone') || '');
            $('#delivery_address').val(opt.data('address') || '');
            $('#address_name').val(opt.data('name') || '');
            var receiver = opt.data('receiver') || '';
            if (receiver) {
                $('#receiver_name').val(receiver);
            }
        });

        $('#delivery_address_manual').on('input', function () {
            $('#delivery_address').val($(this).val());
        });

        $('#po_id').on('change', function () {
            var poId = $(this).val();
            $('#product_select').val(null).trigger('change');
            syncAddressMode();
            if (!poId) {
                $('#po_date').val('');
                refreshNumber();
                syncFgColumn();
                return;
            }
            $.getJSON(SJRoute.getPoDetail, { po_id: poId })
                .done(function (res) {
                    if (!res.success) return;
                    var data = res.data;
                    $('#po_date').val(data.po_date_display || '');

                    var $cust = $('#customer_id');
                    if ($cust.find('option[value="' + data.customer_id + '"]').length) {
                        $cust.val(data.customer_id).trigger('change');
                    }

                    if (data.category_code) {
                        var $cat = $('#category_id');
                        $cat.find('option').each(function () {
                            if ($(this).data('code') === data.category_code) {
                                $cat.val(this.value).trigger('change');
                            }
                        });
                    }
                    refreshNumber();
                    syncFgColumn();
                    syncAddressMode();
                });
        });

        $('#btn-add-product').on('click', function () {
            var sel = $('#product_select').val();
            var data = $('#product_select').select2('data')[0];
            if (!sel || !data) {
                Swal.fire('Perhatian', 'Pilih produk terlebih dahulu.', 'warning');
                return;
            }

            SJ.selectedProduct = {
                item_type: data.item_type || 'product',
                item_id: data.item_id || null,
                product_id: data.product_id || null,
                nama_produk: data.nama_produk || '',
                na_number: data.na_number || '',
                qty_po: data.qty_po
            };

            if (SJ.isFg) {
                openBatchModal(data.product_id, data.nama_produk);
            } else {
                addRow(SJ.selectedProduct, { qty: '', batch: '', ket: '' });
                $('#product_select').val(null).trigger('change');
            }
        });

        $('#btn-add-manual').on('click', function () {
            addRow({
                item_type: 'other',
                item_id: null,
                product_id: null,
                nama_produk: '',
                na_number: '',
                qty_po: null
            }, { qty: '', batch: '', ket: '' });
        });

        $('#items-table').on('click', '.btn-remove-row', function () {
            $(this).closest('tr').remove();
            renumberRows();
        });

        $('#items-table').on('click', '.btn-pilih-batch', function () {
            var $tr = $(this).closest('tr');
            var productId = $tr.data('product-id');
            var name = $tr.find('.item-nama').val();
            if (!productId) {
                Swal.fire('Perhatian', 'Produk ini tidak memiliki data batch di Gudang Produk Jadi.', 'warning');
                return;
            }
            SJ.targetRow = $tr;
            $('#batchModalProduct').text('- ' + name);
            $('#batchModalTable tbody').empty();
            $('#batchModalAlert').html('');
            $('#btn-add-without-batch').hide();

            $.getJSON(SJRoute.batchData, { product_id: productId })
                .done(function (res) {
                    if (!res.success) {
                        $('#batchModalAlert').html('<div class="alert alert-danger">' + (res.message || 'Terjadi kesalahan.') + '</div>');
                    } else if (!res.data.length) {
                        $('#batchModalAlert').html('<div class="alert alert-warning">Tidak ada batch tersedia di Gudang Produk Jadi untuk produk ini.</div>');
                    } else {
                        $.each(res.data, function (i, b) {
                            var tr = $('<tr>');
                            tr.append($('<td>').append($('<input>').attr('type', 'checkbox').addClass('batch-check')));
                            tr.append($('<td>').text(b.batch_no));
                            tr.append($('<td>').text(b.produk_label || '-'));
                            tr.append($('<td>').addClass('text-right').attr('data-qty', b.qty_available).text(Number(b.qty_available).toLocaleString('id-ID')));
                            tr.append($('<td>').text(b.info_dus || '-'));
                            tr.append($('<td>').append(
                                $('<input>').addClass('form-control input-sm batch-qty').attr({ type: 'number', min: 0, step: 'any', value: b.qty_available })
                            ));
                            $('#batchModalTable tbody').append(tr);
                        });
                    }
                    $('#batchModal').modal('show');
                })
                .fail(function () {
                    $('#batchModalAlert').html('<div class="alert alert-danger">Gagal memuat data batch.</div>');
                    $('#batchModal').modal('show');
                });
        });

        $('#btn-apply-batch').on('click', function () {
            var selected = getSelectedBatches();
            if (!selected.length) {
                Swal.fire('Perhatian', 'Pilih minimal satu batch.', 'warning');
                return;
            }

            var totalQty = 0;
            var batches = [];
            var kets = [];
            $.each(selected, function (i, s) {
                totalQty += s.qty;
                batches.push(s.batch);
                var ket = '';
                if (s.info_dus && s.info_dus !== '-') {
                    ket = s.info_dus;
                }
                kets.push(ket);
            });
            var ketText = kets.join('; ');

            if (SJ.targetRow) {
                var $tr = SJ.targetRow;
                $tr.find('.item-qty').val(fmtNum(totalQty));
                $tr.find('.item-batch').val(batches.join(', '));
                $tr.find('.item-ket').val(ketText);
                SJ.targetRow = null;
            } else {
                addRow(SJ.selectedProduct, { qty: totalQty, batch: batches.join(', '), ket: ketText });
                $('#product_select').val(null).trigger('change');
            }
            $('#batchModal').modal('hide');
        });

        $('#btn-add-without-batch').on('click', function () {
            if (!SJ.targetRow) {
                addRow(SJ.selectedProduct, { qty: '', batch: '', ket: '' });
                $('#product_select').val(null).trigger('change');
            }
            $('#batchModal').modal('hide');
        });

        $('#form-surat-jalan').on('submit', function () {
            var items = [];
            $('#items-table tbody tr').each(function () {
                var $tr = $(this);
                items.push({
                    item_type: $tr.data('item-type') || 'product',
                    item_id: $tr.data('item-id') || null,
                    product_id: $tr.data('product-id') || null,
                    nama_produk: $tr.find('.item-nama').val(),
                    na_number: $tr.find('.item-na').val(),
                    qty_po: parseNum($tr.find('.item-qtypo').val()),
                    qty: parseNum($tr.find('.item-qty').val()),
                    batch_no: $tr.find('.item-batch').val(),
                    keterangan: $tr.find('.item-ket').val()
                });
            });

            $('#items_json').remove();
            $('<input>')
                .attr({ type: 'hidden', id: 'items_json', name: 'items_json' })
                .val(JSON.stringify(items))
                .appendTo('#form-surat-jalan');
        });

        $(document).on('blur', '.item-qty', function () {
            var n = parseFloat(parseNum($(this).val()));
            $(this).val(isNaN(n) ? '' : n.toLocaleString('id-ID'));
        });

        syncFgColumn();
        syncAddressMode();
        refreshNumber();
    });
</script>
