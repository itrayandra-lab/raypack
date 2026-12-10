@php
    $d = $delivery;
@endphp
<script>
    var SJ = {
        mode: @json($mode),
        isFg: false,
        sjManual: false,
        selectedProduct: null,
        targetRow: null,
        submitting: false,
        editAddressId: @json($d ? $d->customer_address_id : null),
        deliveryId: @json($d ? $d->id : null),
        poExistingData: null,
    };

    var SJRoute = {
        generateNumber: @json(route('surat-jalan.generate-number')),
        searchPo: @json(route('surat-jalan.search-po')),
        getPoDetail: @json(route('surat-jalan.get-po-detail')),
        checkPo: @json(route('surat-jalan.check-po')),
        getAddresses: @json(route('surat-jalan.get-addresses')),
        storeAddress: @json(route('customer-addresses.store')),
        getProductions: @json(route('surat-jalan.get-productions')),
        storeStock: @json(route('surat-jalan.store-stock')),
        searchItems: @json(route('surat-jalan.search-items')),
        searchManualItems: @json(route('surat-jalan.search-manual-items')),
        batchData: @json(route('surat-jalan.batch-data')),
    };

    var SJUoms = @json(($uoms ?? collect())->map(fn($u) => ['id' => $u->id, 'label' => $u->symbol ?: $u->name])->values());

    function buildUomSelect(selected) {
        var sel = $('<select>').addClass('form-control input-sm item-uom');
        sel.append($('<option>').val('').text('--'));
        $.each(SJUoms, function (i, u) {
            var opt = $('<option>').val(u.id).text(u.label);
            if (String(u.id) === String(selected)) { opt.prop('selected', true); }
            sel.append(opt);
        });
        return sel;
    }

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
        // Registrasi: item hanya No, Nama Produk, Qty, Keterangan (tanpa picker produk, satuan & batch)
        SJ.isReg = currentCategoryCode() === 'REG';
        // Registrasi: judul kolom jadi No. SPK / No. Addendum (data tetap di nama_produk)
        $('.nama-produk-th').text(SJ.isReg ? 'No. SPK / No. Addendum' : 'Nama Produk');
        var hasPo = !!$('#po_id').val();
        $('.na-th, .na-col').toggle(SJ.isFg);
        $('.qtypo-th, .qtypo-col').toggle(hasPo && !SJ.isReg);
        $('.uom-th, .uom-col, .batch-th, .batch-col').toggle(!SJ.isReg);
        $('.sj-picker-col').toggle(!SJ.isReg);
        $('.btn-batch-row').toggle(SJ.isFg);
        // Tambah stok hanya berlaku untuk kategori Finish Good
        $('#link-add-stock').toggle(SJ.isFg);
    }

    function syncAddressMode() {
        var hasCustomer = !!$('#customer_id').val();
        $('#address-select-wrap').toggle(hasCustomer);
        $('#address-manual-wrap').toggle(!hasCustomer);
        if (hasCustomer) {
            var opt = $('#customer_address_id').find('option:selected');
            var selectedAddress = opt.data('address') || '';
            $('#delivery_address').val(selectedAddress || $('#delivery_address_manual').val() || '');
        } else {
            $('#customer_address_id').val('').trigger('change.select2');
            $('#delivery_address').val($('#delivery_address_manual').val() || '');
        }
    }

    function refreshNumber() {
        if (SJ.mode === 'edit') return;
        // Hormati nomor yang diketik manual; auto hanya bila belum diubah / kosong
        if (SJ.sjManual && $('#sj_no').val()) return;
        $.getJSON(SJRoute.generateNumber, {
            delivery_date: $('#delivery_date').val(),
            category_code: currentCategoryCode(),
            customer_code: currentCustomerCode(),
            company_id: $('#company_id').val() || null
        }).done(function (res) {
            $('#sj_no').val(res.sj_no || '');
            $('#sj_no_manual').val('0');
        });
    }

    function escapeHtml(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    }

    function poFmtQty(value) {
        if (value === null || value === undefined || value === '') return '-';
        var n = parseFloat(value);
        return isNaN(n) ? '-' : n.toLocaleString('id-ID', { maximumFractionDigits: 3 });
    }

    function poStatusBadge(status, label) {
        var classes = {
            draft: 'label-default',
            warehouse: 'label-info',
            qc: 'label-primary',
            driver: 'label-warning',
            received: 'label-success',
            pending: 'label-default',
            cancelled: 'label-danger'
        };
        return '<span class="label ' + (classes[status] || 'label-default') + '">'
            + escapeHtml(label || status || '-') + '</span>';
    }

    function hidePoExistingAlert() {
        $('#po-existing-alert-row').hide();
        $('#po-existing-alert-text').empty();
        SJ.poExistingData = null;
    }

    function checkPoExisting(poId) {
        if (!poId) {
            hidePoExistingAlert();
            return;
        }

        $.getJSON(SJRoute.checkPo, { po_id: poId, exclude_id: SJ.deliveryId || '' })
            .done(function (res) {
                if (!res.success || !res.exists) {
                    hidePoExistingAlert();
                    return;
                }

                SJ.poExistingData = res;
                var first = (res.deliveries || [])[0] || {};
                var text = '<strong>' + escapeHtml(first.sj_no) + '</strong>'
                    + ' &middot; ' + escapeHtml(first.delivery_date)
                    + ' &middot; ' + poStatusBadge(first.status, first.status_label);

                if (res.count > 1) {
                    text += ' <span class="text-muted">dan ' + (res.count - 1) + ' surat jalan lainnya</span>';
                }

                text += '<br><span style="font-size:11px;">Klik <strong>Cek</strong> untuk melihat rincian barang dan qty.</span>';
                $('#po-existing-alert-text').html(text);
                $('#po-existing-alert-row').show();
            })
            .fail(hidePoExistingAlert);
    }

    function renderPoExistingModal() {
        var res = SJ.poExistingData;
        if (!res || !res.deliveries || !res.deliveries.length) return;

        $('#poExistingModalPo').text(res.po_number ? '— ' + res.po_number : '');

        var html = '';
        res.deliveries.forEach(function (d) {
            var itemRows = (d.items || []).map(function (item, i) {
                return '<tr>'
                    + '<td class="text-center">' + escapeHtml(item.row_number || (i + 1)) + '</td>'
                    + '<td><strong>' + escapeHtml(item.nama_produk || '-') + '</strong>'
                    + (item.na_number ? '<br><small class="text-muted">NA: ' + escapeHtml(item.na_number) + '</small>' : '')
                    + '</td>'
                    + '<td class="text-right">' + poFmtQty(item.qty_po) + '</td>'
                    + '<td class="text-right">' + poFmtQty(item.qty) + '</td>'
                    + '<td class="text-right">' + poFmtQty(item.qty_dispatched) + '</td>'
                    + '<td>' + escapeHtml(item.uom || '-') + '</td>'
                    + '<td>' + escapeHtml(item.batch_no || '-') + '</td>'
                    + '<td>' + escapeHtml(item.keterangan || '-') + '</td>'
                    + '</tr>';
            }).join('');

            if (!itemRows) {
                itemRows = '<tr><td colspan="8" class="text-center text-muted">Tidak ada item.</td></tr>';
            }

            html += '<div style="background:#fff;border:1px solid #e1e6ec;border-radius:8px;margin-bottom:14px;overflow:hidden;">'
                + '<div style="padding:10px 12px;background:#eef4f8;border-bottom:1px solid #e1e6ec;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center;">'
                + '<div><div style="font-size:14px;font-weight:700;color:#2c3e50;">' + escapeHtml(d.sj_no) + '</div>'
                + '<div style="font-size:11px;color:#6b7c8d;">' + escapeHtml(d.delivery_date) + ' &middot; '
                + escapeHtml(d.customer_name || '-') + ' &middot; ' + escapeHtml(d.company_name || '-') + '</div></div>'
                + '<div>' + poStatusBadge(d.status, d.status_label) + '</div>'
                + '</div>'
                + '<div class="table-responsive"><table class="table table-bordered table-condensed" style="margin-bottom:0;font-size:12px;">'
                + '<thead><tr style="background:#f8fafc;">'
                + '<th style="width:32px;">#</th><th>Produk</th>'
                + '<th class="text-right">Qty PO</th><th class="text-right">Qty SJ</th><th class="text-right">Qty Keluar</th>'
                + '<th>UOM</th><th>Batch</th><th>Keterangan</th></tr></thead>'
                + '<tbody>' + itemRows + '</tbody></table></div>'
                + '<div style="padding:8px 12px;font-size:11px;color:#6b7c8d;border-top:1px solid #eef1f4;">'
                + 'Penerima: ' + escapeHtml(d.receiver_name || '-')
                + (d.delivery_address ? ' &middot; Alamat: ' + escapeHtml(d.delivery_address) : '')
                + '</div></div>';
        });

        $('#poExistingModalBody').html(html);
        $('#poExistingModal').modal('show');
    }

    function renumberRows() {
        $('#items-table tbody tr').each(function (i) {
            $(this).find('.row-no').text(i + 1);
        });
    }

    // Sel Nama Produk: dropdown master untuk FG/BB/KMS, teks bebas untuk lainnya (BRG)
    function namaCell(p) {
        var category = currentCategoryCode();
        var td = $('<td>');
        if (category === 'FG' || category === 'BB' || category === 'KMS') {
            var sel = $('<select>').addClass('form-control input-sm manual-item-select').attr('data-category', category);
            if (p.nama_produk && (p.item_id || p.product_id)) {
                sel.append($('<option>').val('selected').text(p.nama_produk).prop('selected', true));
            } else {
                sel.append($('<option>').val('').text('-- Cari / Pilih --'));
            }
            td.append(sel);
            td.append($('<input>').attr('type', 'hidden').addClass('item-nama').val(p.nama_produk || ''));
        } else {
            td.append($('<input>').addClass('form-control input-sm item-nama').val(p.nama_produk || ''));
        }
        return td;
    }

    // Inisialisasi dropdown master di sel Nama Produk (didefinisikan dulu
    // agar selalu tersedia saat addRow dipanggil)
    function initManualSelect(element) {
        element.select2({
            placeholder: 'Cari / pilih...',
            allowClear: true,
            width: '100%',
            dropdownParent: $(document.body),
            ajax: {
                // Sama persis seperti dropdown Cari / Pilih Produk
                url: SJRoute.searchItems,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        po_id: $('#po_id').val(),
                        category: element.data('category')
                    };
                },
                processResults: function (data) {
                    return { results: data.results };
                },
                cache: true
            },
            minimumInputLength: 0
        }).on('select2:select', function (e) {
            var d = e.params.data;
            var $tr = $(this).closest('tr');
            $tr.attr({
                'data-item-type': d.item_type || 'other',
                'data-item-id': d.item_id || '',
                'data-po-item-id': d.po_item_id || '',
                'data-product-id': d.product_id || ''
            });
            $tr.find('.item-nama').val(d.nama_produk || d.text || '');
            $tr.find('.item-na').val(d.na_number || '');
            if (d.qty_po !== null && d.qty_po !== undefined && d.qty_po !== '') {
                $tr.find('.item-qtypo').val(fmtNum(d.qty_po));
            }
        }).on('select2:clear', function () {
            var $tr = $(this).closest('tr');
            $tr.attr({ 'data-item-type': 'other', 'data-item-id': '', 'data-po-item-id': '', 'data-product-id': '' });
            $tr.find('.item-nama').val('');
            $tr.find('.item-na').val('');
        });
    }

    function addRow(p, extra) {
        var qtyPo = (p.qty_po !== null && p.qty_po !== undefined && p.qty_po !== '') ? p.qty_po : '';
        var tr = $('<tr>').attr({
            'data-item-type': p.item_type || 'product',
            'data-item-id': p.item_id || '',
            'data-po-item-id': p.po_item_id || '',
            'data-product-id': p.product_id || ''
        });

        tr.append($('<td>').addClass('text-center row-no').text($('#items-table tbody tr').length + 1));
        tr.append(namaCell(p));
        tr.append($('<td>').addClass('na-col').append($('<input>').addClass('form-control input-sm item-na').val(p.na_number || '')));
        tr.append($('<td>').addClass('qtypo-col').append(
            $('<input>').addClass('form-control input-sm item-qtypo text-right').attr({ type: 'text', readonly: true }).val(fmtNum(qtyPo))
        ));
        tr.append($('<td>').append(
            $('<input>').addClass('form-control input-sm item-qty text-right').attr({ type: 'text', inputmode: 'decimal' }).val(fmtNum(extra.qty))
        ));
        tr.append($('<td>').addClass('uom-col').append(buildUomSelect(extra.uom_id)));
        tr.append($('<td>').addClass('batch-col').append(
            $('<input>').addClass('form-control input-sm item-batch').val(extra.batch)
        ));
        tr.append($('<td>').append(
            $('<input>').addClass('form-control input-sm item-ket').val(extra.ket)
        ));

        var actTd = $('<td>');
        if (SJ.isFg && p.product_id) {
            actTd.append($('<button>').addClass('btn btn-info btn-xs btn-pilih-batch btn-batch-row').attr({ 'title': 'Fitur Batch belum release', 'disabled': true }).html('<i class="fa fa-lock"></i> Batch'));
        }
        actTd.append($('<button>').addClass('btn btn-danger btn-xs btn-remove-row').attr('title', 'Hapus').html('<i class="fa fa-trash"></i>'));
        tr.append(actTd);

        $('#items-table tbody').append(tr);
        tr.find('.manual-item-select').each(function () { initManualSelect($(this)); });
        syncFgColumn();
        renumberRows();
    }

    function openBatchModal(productId, productName) {
        SJ.targetRow = null;
        SJ.stockProduct = { id: productId, name: productName };
        $('#batchModalProduct').text('- ' + productName);
        $('#batchModalTable tbody').empty();
        $('#batchModalAlert').html('');
        $('#btn-add-without-batch').show();

        $.getJSON(SJRoute.batchData, { product_id: productId, po_id: $('#po_id').val() || '' })
            .done(function (res) {
                if (!res.success) {
                    $('#batchModalAlert').html('<div class="alert alert-danger">' + (res.message || 'Terjadi kesalahan.') + '</div>');
                } else if (!res.data.length) {
                    $('#batchModalAlert').html('<div class="alert alert-warning">Tidak ada batch tersedia di Gudang Produk Jadi untuk produk ini.<br><button type="button" class="btn btn-success btn-sm btn-open-stock" style="margin-top:8px;"><i class="fa fa-plus"></i> Tambah Stok</button></div>');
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
                    return {
                        q: params.term,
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

        $('#customer_id').select2({
            placeholder: 'Pilih Customer...',
            allowClear: true
        });

        $('#customer_address_id').select2({
            placeholder: 'Pilih Alamat Pengiriman...',
            allowClear: true
        });

        var lockAddProduct = true;

        if (lockAddProduct) {
            $('#product_select').prop('disabled', true);
        }

        var productSelectOptions = {
            placeholder: 'Cari / pilih produk...',
            allowClear: true,
            width: '100%',
            dropdownParent: $(document.body),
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
        };

        if (lockAddProduct) {
            productSelectOptions.templateSelection = function () {
                return $('<span><i class="fa fa-lock"></i> Belum Release</span>');
            };
        }

        $('#product_select').select2(productSelectOptions);

        if (lockAddProduct) {
            $('#btn-add-product')
                .prop('disabled', true)
                .attr('title', 'Fitur Tambah Produk belum release')
                .html('<i class="fa fa-lock"></i> Belum Release');
            $('#product_select').next('.select2-container')
                .addClass('select2-container--disabled')
                .attr('title', 'Fitur Tambah Produk belum release');
        }

        // Terapkan kolom sesuai kategori saat halaman dibuka (mode edit / REG)
        syncFgColumn();

        $('#delivery_date, #category_id, #customer_id, #company_id').on('change', function () {
            refreshNumber();
        });

        // Tandai bila nomor diubah manual agar tidak ditimpa generator otomatis.
        // Jika dikosongkan, generator otomatis aktif lagi.
        $('#sj_no').on('input', function () {
            SJ.sjManual = !!$(this).val();
            $('#sj_no_manual').val(SJ.sjManual ? '1' : '0');
            if (!$(this).val()) { refreshNumber(); }
        });

        $('#category_id').on('change', function () {
            syncFgColumn();
            $('#product_select').val(null).trigger('change');
            // Daftar PO mengikuti kategori: reset pilihan PO saat kategori berubah,
            // kecuali perubahannya berasal dari pemilihan PO itu sendiri
            if (SJ.suppressPoReset) {
                SJ.suppressPoReset = false;
            } else {
                $('#po_id').val(null).trigger('change');
            }
        });

        $('#customer_id').on('change', function () {
            var cid = $(this).val();
            var $addr = $('#customer_address_id');
            $addr.empty().append('<option value="">-- Pilih Alamat --</option>');
            $('#phone_number').val('');
            $('#address_name').val('');

            syncAddressMode();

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
                    } else if (SJ.mode !== 'edit') {
                        var $first = $addr.find('option').filter(function () {
                            return this.value !== '';
                        }).first();
                        if ($first.length) {
                            $addr.val($first.val()).trigger('change');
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

        // Muat ulang daftar alamat tersimpan customer, lalu pilih alamat tertentu
        function reloadAddresses(customerId, preselectId) {
            var $addr = $('#customer_address_id');
            if (!customerId) return;
            $.getJSON(SJRoute.getAddresses, { customer_id: customerId })
                .done(function (res) {
                    $addr.empty().append('<option value="">-- Pilih Alamat --</option>');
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
                    if (preselectId) {
                        var addr = null;
                        $.each(res.data, function (i, a) {
                            if (String(a.id) === String(preselectId)) { addr = a; }
                        });
                        if ($('#address-select-wrap').is(':visible')) {
                            $addr.val(preselectId).trigger('change');
                        } else if (addr) {
                            // Mode manual (tanpa PO): isi langsung ke input manual
                            $('#delivery_address_manual').val(addr.address || '');
                            $('#delivery_address').val(addr.address || '');
                            $('#phone_number').val(addr.phone_number || '');
                            $('#address_name').val(addr.name || '');
                            if (addr.receiver_name) { $('#receiver_name').val(addr.receiver_name); }
                        }
                    }
                });
        }

        // Buka modal tambah alamat (wajib sudah pilih customer)
        $('.btn-add-address').on('click', function () {
            var customerId = $('#customer_id').val();
            if (!customerId) {
                Swal.fire('Perhatian', 'Pilih Customer terlebih dahulu sebelum menambah alamat.', 'warning');
                return;
            }
            $('#addAddressCustomerName').text($('#customer_id option:selected').text());
            $('#addAddressForm')[0].reset();
            $('#addAddressModal').modal('show');
        });

        // Simpan alamat baru ke CRM customer
        $('#addAddressForm').on('submit', function (e) {
            e.preventDefault();
            var customerId = $('#customer_id').val();
            if (!customerId) {
                Swal.fire('Perhatian', 'Pilih Customer terlebih dahulu.', 'warning');
                return;
            }
            var $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true);
            $.ajax({
                url: SJRoute.storeAddress,
                method: 'POST',
                data: $(this).serialize() + '&_token={{ csrf_token() }}&customer_id=' + customerId,
                success: function (res) {
                    $btn.prop('disabled', false);
                    $('#addAddressModal').modal('hide');
                    $('#addAddressForm')[0].reset();
                    reloadAddresses(customerId, res.data ? res.data.id : null);
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: (res.message || 'Alamat berhasil ditambahkan.') + ' Tersimpan ke CRM customer.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                },
                error: function (xhr) {
                    $btn.prop('disabled', false);
                    var message = 'Terjadi kesalahan';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan', text: message });
                }
            });
        });

        $('#btn-check-po-existing').on('click', renderPoExistingModal);

        $('#po_id').on('change', function () {
            var poId = $(this).val();
            $('#product_select').val(null).trigger('change');
            syncAddressMode();
            checkPoExisting(poId);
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
                                SJ.suppressPoReset = true;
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
                po_item_id: data.po_item_id || null,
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
            // Sel nama otomatis dropdown untuk FG/BB/KMS, teks bebas untuk BRG
            addRow({
                item_type: 'other',
                item_id: null,
                po_item_id: null,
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

        $('#form-surat-jalan').on('submit', function (e) {
            e.preventDefault();
            if (SJ.submitting) return;
            SJ.submitting = true;

            var items = [];
            $('#items-table tbody tr').each(function () {
                var $tr = $(this);
                items.push({
                    item_type: $tr.data('item-type') || 'product',
                    item_id: $tr.data('item-id') || null,
                    po_item_id: $tr.data('po-item-id') || null,
                    product_id: $tr.data('product-id') || null,
                    nama_produk: $tr.find('.item-nama').val(),
                    na_number: $tr.find('.item-na').val(),
                    qty_po: parseNum($tr.find('.item-qtypo').val()),
                    qty: parseNum($tr.find('.item-qty').val()),
                    uom_id: $tr.find('.item-uom').val() || null,
                    batch_no: $tr.find('.item-batch').val(),
                    keterangan: $tr.find('.item-ket').val()
                });
            });

            $('#items_json').remove();
            $('<input>')
                .attr({ type: 'hidden', id: 'items_json', name: 'items_json' })
                .val(JSON.stringify(items))
                .appendTo('#form-surat-jalan');

            var form = this;
            var $btn = $(form).find('button[type="submit"]');
            var btnHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message || 'Data berhasil disimpan.',
                        confirmButtonColor: '#28a745',
                        allowOutsideClick: false
                    }).then(function () {
                        window.location.href = res.redirect_url || '{{ route('surat-jalan.index') }}';
                    });
                },
                error: function (xhr) {
                    SJ.submitting = false;
                    $btn.prop('disabled', false).html(btnHtml);

                    var message = 'Terjadi kesalahan.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }

                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan', text: message });
                }
            });
        });

        $(document).on('blur', '.item-qty', function () {
            var n = parseFloat(parseNum($(this).val()));
            $(this).val(isNaN(n) ? '' : n.toLocaleString('id-ID'));
        });

        // ===== Tambah Stok (khusus Finish Good) =====
        // Buka modal stok untuk produk yang sedang dipilih di #product_select
        function openStockModalForSelected() {
            var data = $('#product_select').select2('data')[0];
            var category = currentCategoryCode();
            if (category !== 'FG') {
                Swal.fire('Perhatian', 'Tambah stok hanya berlaku untuk kategori Finish Good.', 'warning');
                return;
            }
            if (!data || !data.product_id) {
                Swal.fire('Perhatian', 'Pilih produk finish good terlebih dahulu.', 'warning');
                return;
            }
            openStockModal(data);
        }

        // Buka modal stok FG dengan konteks produk
        function openStockModal(item) {
            $('#addStockForm')[0].reset();
            $('#stk-dus-table tbody').empty();
            $('#stk-dus-total').text('0');
            $('#stk_category').val('FG');
            $('#stk_product_id').val(item.product_id || '');
            $('#stk_ingredient_id').val('');
            $('#stk_packaging_id').val('');

            $('#stockModalCategory').text('(Finish Good)');
            $('#stockModalProduct').text('- ' + (item.nama_produk || ''));

            var $prod = $('#stk_production_item_id');
            $prod.html('<option value="">Memuat batch produksi...</option>');
            $.getJSON(SJRoute.getProductions, { product_id: item.product_id })
                .done(function (res) {
                    $prod.html('<option value="">-- Pilih Batch Produksi --</option>');
                    $.each(res.data || [], function (i, p) {
                        $prod.append($('<option>').val(p.id)
                            .text(p.batch_no)
                            .data('uom-id', p.uom_id || '')
                            .data('batch', p.batch_no || ''));
                    });
                    if (!res.data || !res.data.length) {
                        $prod.html('<option value="">-- Belum ada batch produksi untuk produk ini --</option>');
                    }
                })
                .fail(function () {
                    $prod.html('<option value="">-- Gagal memuat batch produksi --</option>');
                });

            $('#batchModal').modal('hide');
            $('#stockModal').modal('show');
        }

        // Tombol "Tambah Stok" dari modal batch (stok FG kosong)
        $(document).on('click', '.btn-open-stock', function () {
            if (SJ.stockProduct && SJ.stockProduct.id) {
                openStockModal({ product_id: SJ.stockProduct.id, nama_produk: SJ.stockProduct.name });
            }
        });

        // Link "Tambah Stok" di panel barang (BB/KMS/FG)
        $('#link-add-stock').on('click', function () {
            openStockModalForSelected();
        });

        // Isi otomatis batch + satuan saat pilih batch produksi
        $('#stk_production_item_id').on('change', function () {
            var opt = $(this).find('option:selected');
            if (!$('#stk_batch_number').val()) {
                $('#stk_batch_number').val(opt.data('batch') || opt.text().split(' (')[0] || '');
            }
            if (opt.data('uom-id') && !$('#stk_uom_id').val()) {
                $('#stk_uom_id').val(opt.data('uom-id'));
            }
        });

        // Baris dus dinamis
        function dusNextNo() {
            var max = 0;
            $('#stk-dus-table tbody .dus-no').each(function () {
                max = Math.max(max, parseInt($(this).val()) || 0);
            });
            return max + 1;
        }
        function dusRecalc() {
            var total = 0;
            $('#stk-dus-table tbody .dus-qty').each(function () {
                total += parseFloat($(this).val()) || 0;
            });
            $('#stk-dus-total').text(total);
        }
        $('#btn-add-dus-row').on('click', function () {
            var tr = $('<tr>')
                .append($('<td>').append($('<input>').addClass('form-control input-sm dus-no').attr({ type: 'number', min: 1 }).val(dusNextNo())))
                .append($('<td>').append($('<input>').addClass('form-control input-sm dus-qty').attr({ type: 'number', min: 0.01, step: 'any', placeholder: 'Qty' })))
                .append($('<td>').append($('<button>').attr('type', 'button').addClass('btn btn-danger btn-xs btn-remove-dus').html('<i class="fa fa-trash"></i>')));
            $('#stk-dus-table tbody').append(tr);
        });
        $(document).on('click', '.btn-remove-dus', function () {
            $(this).closest('tr').remove();
            dusRecalc();
        });
        $(document).on('input', '.dus-qty', function () {
            dusRecalc();
        });

        // Simpan stok baru (khusus Finish Good)
        $('#addStockForm').on('submit', function (e) {
            e.preventDefault();
            var payload = $(this).serialize() + '&_token={{ csrf_token() }}';

            var dus = [];
            $('#stk-dus-table tbody tr').each(function () {
                dus.push({
                    box_number: $(this).find('.dus-no').val(),
                    total_units: $(this).find('.dus-qty').val()
                });
            });
            if (!dus.length) {
                Swal.fire('Perhatian', 'Tambahkan minimal 1 dus.', 'warning');
                return;
            }
            payload += '&' + $.param({ dus: dus });

            var $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true);
            $.ajax({
                url: SJRoute.storeStock,
                method: 'POST',
                data: payload,
                success: function (res) {
                    $btn.prop('disabled', false);
                    $('#stockModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Stok Dibuat!',
                        text: res.message,
                        timer: 3500,
                        showConfirmButton: false
                    }).then(function () {
                        // Refresh daftar batch supaya langsung terlihat (setelah QC release)
                        if (SJ.stockProduct && SJ.stockProduct.id) {
                            openBatchModal(SJ.stockProduct.id, SJ.stockProduct.name || '');
                        }
                    });
                },
                error: function (xhr) {
                    $btn.prop('disabled', false);
                    var message = 'Terjadi kesalahan';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    Swal.fire({ icon: 'error', title: 'Gagal Menyimpan Stok', text: message });
                }
            });
        });

        @if($d && $d->po)
            var $poSel = $('#po_id');
            $poSel.append($('<option>').val(@json($d->po_id)).text(@json($d->po->po_number)));
            $poSel.val(@json($d->po_id)).trigger('change');
        @endif

        syncFgColumn();
        syncAddressMode();
        refreshNumber();

        // Tekan Enter di dalam input tabel item tidak boleh submit form
        $('#items-table').on('keypress', 'input, select', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                return false;
            }
        });
    });
</script>
