@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            // ===== MULTI-BATCH ALOKASI =====

            // Hitung total alokasi dan update status realtime
            function updateTotalAlokasi(detailId) {
                var total = 0;
                $('#batch-rows-' + detailId + ' .batch-qty').each(function() {
                    total += parseFloat($(this).val()) || 0;
                });
                total = parseFloat(total.toFixed(3));

                var form = $('[data-detail-id="' + detailId + '"].form-alokasi');
                var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                var uom = form.data('uom') || '';
                var sisa = parseFloat((kebutuhan - total).toFixed(3));

                // Update total display
                $('#total-alokasi-' + detailId).text(parseFloat(total.toFixed(3)).toString());

                // Update status realtime
                var $status = $('#alokasi-status-' + detailId);
                if (total === 0) {
                    $status.html('').hide();
                } else if (sisa > 0) {
                    $status.html(
                        '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' +
                        'Masih kurang <strong>' + parseFloat(sisa.toFixed(3)) + ' ' + uom +
                        '</strong> — tambah batch lain</span>'
                    ).show();
                } else if (sisa < 0) {
                    $status.html(
                        '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> ' +
                        'Kelebihan <strong>' + parseFloat(Math.abs(sisa).toFixed(3)) + ' ' + uom +
                        '</strong></span>'
                    ).show();
                } else {
                    $status.html(
                        '<span class="text-success"><i class="fa fa-check-circle"></i> ' +
                        'Tepat sesuai kebutuhan <strong>' + kebutuhan + ' ' + uom + '</strong></span>'
                    ).show();
                }
            }

            // Hitung sisa kebutuhan yang belum dialokasi
            function getSisaKebutuhan(detailId) {
                var form = $('[data-detail-id="' + detailId + '"].form-alokasi');
                var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                var total = 0;
                $('#batch-rows-' + detailId + ' .batch-qty').each(function() {
                    total += parseFloat($(this).val()) || 0;
                });
                return Math.max(0, parseFloat((kebutuhan - total).toFixed(3)));
            }

            // Update nama field batches[idx] saat row ditambah/dihapus
            function reindexBatchRows(detailId) {
                $('#batch-rows-' + detailId + ' .batch-row').each(function(i) {
                    $(this).find('[name^="batches["]').each(function() {
                        var name = $(this).attr('name');
                        var newName = name.replace(/batches\[\d+\]/, 'batches[' + i + ']');
                        $(this).attr('name', newName);
                    });
                    $(this).find('.batch-select-ajax').attr('data-row-idx', i);
                    var isOnly = $('#batch-rows-' + detailId + ' .batch-row').length === 1;
                    $(this).find('.btn-remove-batch-row').prop('disabled', isOnly);
                });
            }

            // Update hint sisa stok per batch row
            function updateBatchHint($row, qtyAvail, qtyInput, uom) {
                var $hint = $row.find('.batch-qty-hint');
                if ($hint.length === 0) {
                    $row.find('.batch-qty').closest('.form-group').append(
                        '<small class="batch-qty-hint" style="font-size:11px;"></small>'
                    );
                    $hint = $row.find('.batch-qty-hint');
                }
                if (!qtyAvail) {
                    $hint.html('');
                    return;
                }
                var sisa = parseFloat((qtyAvail - qtyInput).toFixed(3));
                if (sisa < 0) {
                    $hint.html(
                        '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' +
                        'Melebihi stok batch! Sisa stok: <strong>0 ' + uom + '</strong></span>'
                    );
                } else {
                    $hint.html(
                        '<span class="text-muted"><i class="fa fa-cubes"></i> ' +
                        'Sisa stok: <strong>' + parseFloat(sisa.toFixed(3)) + ' ' + uom + '</strong></span>'
                    );
                }
            }

            // Cascade: add next FEFO batch row (Select2 pre-populated)
            function cascadeNextBatch(detailId, ingredientId, afterStockId, kebutuhan, uom, form) {
                $.ajax({
                    url: '{{ route('ppic.material-check.get-batches-cascade') }}',
                    data: { ingredient_master_id: ingredientId },
                    dataType: 'json',
                    success: function(res) {
                        if (!res.batches || res.batches.length === 0) return;

                        var allBatches = res.batches;
                        var nextIdx = -1;
                        for (var i = 0; i < allBatches.length; i++) {
                            if (parseInt(allBatches[i].id) === parseInt(afterStockId)) {
                                nextIdx = i + 1;
                                break;
                            }
                        }
                        if (nextIdx < 0 || nextIdx >= allBatches.length) return;

                        var nextBatch = allBatches[nextIdx];
                        var rowCount = $('#batch-rows-' + detailId + ' .batch-row').length;
                        var uomSymbol = uom || '';

                        var optionsHtml = '';
                        for (var j = 0; j < allBatches.length; j++) {
                            var b = allBatches[j];
                            var sel = parseInt(b.id) === parseInt(nextBatch.id) ? ' selected' : '';
                            optionsHtml += '<option value="' + b.id + '"' + sel + '>' + b.text + '</option>';
                        }

                        var html =
                            '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                            '<div class="row">' +
                            '<div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                            '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
                            '<select name="batches[' + rowCount + '][stock_id]" class="form-control batch-select-cascade" required>' +
                            optionsHtml +
                            '</select></div></div>' +
                            '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                            '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                            '<div class="input-group">' +
                            '<input type="number" name="batches[' + rowCount +
                            '][qty]" class="form-control batch-qty"' +
                            ' data-detail-id="' + detailId + '" step="0.001" min="0.001" required placeholder="0"' +
                            ' value="">' +
                            '<span class="input-group-addon">' + uomSymbol + '</span></div></div>' +
                            '<div class="col-md-1" style="padding-top:22px;">' +
                            '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris">' +
                            '<i class="fa fa-times"></i></button></div></div></div>';

                        $('#batch-rows-' + detailId).append(html);

                        $('#batch-rows-' + detailId + ' .btn-remove-batch-row').prop('disabled', false);
                        reindexBatchRows(detailId);

                        // Init Select2 (non-AJAX, pre-populated) biar searchable
                        var $newSelect = $('#batch-rows-' + detailId + ' .batch-row:last .batch-select-cascade');
                        if ($newSelect.data('select2')) $newSelect.select2('destroy');
                        $newSelect.select2({
                            placeholder: '-- Pilih Batch --',
                            allowClear: true,
                            dropdownParent: form.closest('.modal')
                        });

                        // Direct auto-fill qty
                        var $newRow = $('#batch-rows-' + detailId + ' .batch-row:last');
                        var $newQty = $newRow.find('.batch-qty');
                        var newAvail = parseFloat(nextBatch.qty_available) || 0;
                        var totalLain = 0;
                        form.find('.batch-qty').not($newQty).each(function() {
                            totalLain += parseFloat($(this).val()) || 0;
                        });
                        var sisa = Math.max(0, parseFloat((kebutuhan - totalLain).toFixed(3)));

                        $newRow.attr('data-qty-available', newAvail);
                        var autoQty = Math.min(newAvail, sisa);
                        autoQty = parseFloat(autoQty.toFixed(3));
                        $newQty.val(autoQty > 0 ? autoQty : '');
                        updateBatchHint($newRow, newAvail, autoQty, uom);
                        updateTotalAlokasi(detailId);

                        // Recurse if still short
                        if (newAvail > 0 && sisa > newAvail) {
                            cascadeNextBatch(detailId, ingredientId, nextBatch.id, kebutuhan, uom, form);
                        }
                    }
                });
            }

            // Update hint saat qty input berubah
            $(document).on('input change', '.batch-qty', function() {
                var $row = $(this).closest('.batch-row');
                var detailId = $(this).data('detail-id');
                var qtyAvail = parseFloat($row.attr('data-qty-available')) || 0;
                var qtyInput = parseFloat($(this).val()) || 0;
                var form = $(this).closest('.form-alokasi');
                var uom = form.data('uom') || '';

                if (qtyAvail > 0) {
                    updateBatchHint($row, qtyAvail, qtyInput, uom);
                }
                updateTotalAlokasi(detailId);
            });

            // Tambah batch row baru
            $(document).on('click', '.btn-add-batch-row', function() {
                var detailId = $(this).data('detail-id');
                var ingredientId = $(this).data('ingredient-id');
                var rowCount = $('#batch-rows-' + detailId + ' .batch-row').length;
                var newIdx = rowCount;
                var uomSymbol = $(this).closest('form').data('uom') || '';

                // Hitung sisa kebutuhan untuk auto-fill qty
                var sisaQty = getSisaKebutuhan(detailId);

                var html =
                    '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                    '<div class="row">' +
                    '<div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                    '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
                    '<select name="batches[' + newIdx +
                    '][stock_id]" class="form-control batch-select-ajax"' +
                    ' data-detail-id="' + detailId + '" data-ingredient-id="' + ingredientId +
                    '" data-row-idx="' + newIdx + '" required>' +
                    '<option value="">-- Pilih Batch --</option></select></div></div>' +
                    '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                    '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                    '<div class="input-group">' +
                    '<input type="number" name="batches[' + newIdx +
                    '][qty]" class="form-control batch-qty"' +
                    ' data-detail-id="' + detailId + '" step="0.001" min="0.001" required placeholder="0"' +
                    ' value="' + (sisaQty > 0 ? sisaQty : '') + '">' +
                    '<span class="input-group-addon">' + uomSymbol + '</span></div>' +
                    '<small class="text-info batch-qty-hint" style="font-size:11px;">' +
                    (sisaQty > 0 ? '<i class="fa fa-info-circle"></i> Sisa kebutuhan: ' + sisaQty + ' ' +
                        uomSymbol : '') +
                    '</small></div></div>' +
                    '<div class="col-md-1" style="padding-top:22px;">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris">' +
                    '<i class="fa fa-times"></i></button></div></div></div>';

                $('#batch-rows-' + detailId).append(html);

                // Init Select2 untuk row baru
                var newSelect = $('#batch-rows-' + detailId + ' .batch-row:last .batch-select-ajax');
                initBatchSelect2(newSelect, ingredientId, detailId);

                // Enable semua tombol hapus
                $('#batch-rows-' + detailId + ' .btn-remove-batch-row').prop('disabled', false);

                // Update total
                updateTotalAlokasi(detailId);
            });

            // Hapus batch row
            $(document).on('click', '.btn-remove-batch-row', function() {
                var $row = $(this).closest('.batch-row');
                var detailId = $row.find('.batch-select-ajax').data('detail-id')
                    || $row.find('.batch-qty').data('detail-id');
                $row.remove();
                reindexBatchRows(detailId);
                updateTotalAlokasi(detailId);
                // Disable tombol hapus jika hanya 1 row
                if ($('#batch-rows-' + detailId + ' .batch-row').length === 1) {
                    $('#batch-rows-' + detailId + ' .btn-remove-batch-row').prop('disabled', true);
                }
            });

            // Update total saat qty berubah
            $(document).on('input change', '.batch-qty', function() {
                var detailId = $(this).data('detail-id');
                updateTotalAlokasi(detailId);
            });

            // Fungsi init Select2 untuk batch select
            function initBatchSelect2($select, ingredientId, detailId, selectedStockId) {
                if ($select.data('select2')) $select.select2('destroy');
                $select.select2({
                    ajax: {
                        url: '{{ route('ppic.material-check.get-batches') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                ingredient_master_id: ingredientId,
                                search: params.term,
                                page: params.page || 1,
                                selected_stock_id: params.term ? '' : (selectedStockId || '')
                            };
                        },
                        processResults: function(data, params) {
                            params.page = params.page || 1;
                            return {
                                results: data.results,
                                pagination: {
                                    more: data.pagination.more
                                }
                            };
                        },
                        cache: true
                    },
                    placeholder: '-- Pilih Batch --',
                    allowClear: true,
                    minimumInputLength: 0,
                    templateResult: function(data) {
                        if (data.loading) return data.text;
                        if (data.is_empty) {
                            return $('<span style="color:#a94442;"><i class="fa fa-ban"></i> ' + data
                                .text + '</span>');
                        }
                        return $('<span>' + data.text + '</span>');
                    },
                    language: {
                        searching: function() {
                            return 'Mencari...';
                        },
                        noResults: function() {
                            return 'Tidak ada hasil';
                        },
                        loadingMore: function() {
                            return 'Memuat lebih banyak...';
                        }
                    }
                }).on('select2:selecting', function(e) {
                    // Blokir pemilihan batch yang stoknya habis
                    if (e.params.args.data.is_empty) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Stok Habis',
                            text: 'Batch ' + e.params.args.data.batch_number +
                                ' sudah tidak memiliki stok tersedia.',
                            confirmButtonColor: '#f39c12'
                        });
                    }
                }).on('select2:select', function(e) {
                    // Auto-fill qty dengan qty_available dari batch yang dipilih
                    var data = e.params.data;
                    var qtyAvail = parseFloat(data.qty_available) || 0;
                    var $row = $(this).closest('.batch-row');
                    var $qtyInput = $row.find('.batch-qty');
                    var form = $(this).closest('.form-alokasi');
                    var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                    var uom = form.data('uom') || '';

                    // Simpan qty_available di data attribute row untuk dipakai saat qty berubah
                    $row.attr('data-qty-available', qtyAvail);

                    // Hitung sisa kebutuhan sebelum row ini diisi
                    var totalLain = 0;
                    form.find('.batch-qty').not($qtyInput).each(function() {
                        totalLain += parseFloat($(this).val()) || 0;
                    });
                    var sisaKebutuhan = Math.max(0, parseFloat((kebutuhan - totalLain).toFixed(3)));

                    // Auto-fill: min(qty_available, sisa_kebutuhan)
                    var autoQty = Math.min(qtyAvail, sisaKebutuhan);
                    autoQty = parseFloat(autoQty.toFixed(3));
                    $qtyInput.val(autoQty > 0 ? autoQty : '');

                    // Update hint sisa stok
                    updateBatchHint($row, qtyAvail, autoQty, uom);
                    updateTotalAlokasi(detailId);

                    // Cascade: if batch qty is not enough, auto-add next FEFO batch
                    if (qtyAvail > 0 && sisaKebutuhan > qtyAvail) {
                        cascadeNextBatch(detailId, ingredientId, data.id, kebutuhan, uom, form);
                    }
                }).on('select2:clear', function() {
                    var $row = $(this).closest('.batch-row');
                    $row.removeAttr('data-qty-available');
                    $row.find('.batch-qty').val('');
                    $row.find('.batch-qty-hint').html('');
                    updateTotalAlokasi(detailId);
                });
            }

            // Initialize Select2 untuk batch select dengan AJAX
            $('.batch-select-ajax').each(function() {
                var $select = $(this);
                var ingredientId = $select.data('ingredient-id');
                var detailId = $select.data('detail-id');
                var selectedStockId = $select.data('selected-stock-id') || '';
                initBatchSelect2($select, ingredientId, detailId, selectedStockId);
            });

            // Event handler untuk perubahan batch - tidak perlu fetch UOM lagi
            // Satuan sudah fixed dari check->uom (satuan produksi terkecil)

            // Saat modal Ubah Supplier dibuka, load supplier berdasarkan bahan baku saat ini
            $('[id^="modal-ubah-"]').on('show.bs.modal', function() {
                var detailId = $(this).attr('id').replace('modal-ubah-', '');
                var supSelect = $('#sup-select-' + detailId);
                var masterId = supSelect.closest('form').find('input[name="ingredient_master_id"]').val();
                var currentSup = supSelect.data('current-supplier');
                if (masterId) loadSuppliers(masterId, supSelect, currentSup);
            });

            // AJAX Submit untuk form Ajukan PR
            $(document).on('submit', '.form-ajukan-pr', function(e) {
                e.preventDefault();

                var form = $(this);
                var submitBtn = form.find('.btn-submit-pr');
                var originalBtnHtml = submitBtn.html();
                var formData = form.serialize();
                var actionUrl = form.attr('action');

                // Disable button dan tampilkan loading
                submitBtn.prop('disabled', true)
                    .html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

                // Disable semua input
                form.find('input, select, textarea, button').prop('disabled', true);

                $.ajax({
                    url: actionUrl,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            // Tutup modal
                            form.closest('.modal').modal('hide');

                            // Tampilkan SweetAlert success
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#3c8dbc'
                            }).then(function() {
                                // Reload halaman atau redirect
                                if (response.redirect) {
                                    window.location.href = response.redirect;
                                } else {
                                    window.location.reload();
                                }
                            });
                        } else {
                            // Enable kembali form
                            form.find('input, select, textarea, button').prop('disabled',
                            false);
                            submitBtn.html(originalBtnHtml);

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message ||
                                    'Terjadi kesalahan saat memproses permintaan.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    },
                    error: function(xhr) {
                        // Enable kembali form
                        form.find('input, select, textarea, button').prop('disabled', false);
                        submitBtn.html(originalBtnHtml);

                        var errorMessage = 'Terjadi kesalahan saat memproses permintaan.';

                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            } else if (xhr.responseJSON.errors) {
                                // Validation errors
                                var errors = xhr.responseJSON.errors;
                                errorMessage = '<ul style="text-align:left;">';
                                $.each(errors, function(key, value) {
                                    errorMessage += '<li>' + value[0] + '</li>';
                                });
                                errorMessage += '</ul>';
                            }
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: errorMessage,
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            });

            // Reset form saat modal ditutup
            $('[id^="modal-ajukan-"]').on('hidden.bs.modal', function() {
                var form = $(this).find('.form-ajukan-pr');
                form.find('input, select, textarea, button').prop('disabled', false);
                form.find('.btn-submit-pr').html(
                '<i class="fa fa-shopping-cart"></i> Ajukan');
            });

            // ===== AJAX SUBMIT FORM ALOKASI =====
            $(document).on('submit', '.form-alokasi', function(e) {
                e.preventDefault();

                var form = $(this);
                var submitBtn = form.find('.btn-submit-alokasi');
                var origHtml = submitBtn.html();
                var actionUrl = form.attr('action');
                var detailId = form.data('detail-id');

                // Validasi stock_id dipilih
                var allValid = true;
                form.find('.batch-select-ajax').each(function() {
                    if (!$(this).val()) {
                        allValid = false;
                        return false;
                    }
                });

                if (!allValid) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih stok bahan baku untuk semua baris.',
                        confirmButtonColor: '#f39c12'
                    });
                    return;
                }

                // Serialize DULU sebelum disable (disabled fields tidak ikut serialize)
                var formData = form.serialize();

                // Disable & loading
                submitBtn.prop('disabled', true)
                    .html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
                form.find('input, select, textarea, button').prop('disabled', true);

                $.ajax({
                    url: actionUrl,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            form.closest('.modal').modal('hide');

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#00a65a'
                            }).then(function() {
                                window.location.reload();
                            });
                        } else {
                            form.find('input, select, textarea, button').prop('disabled',
                            false);
                            submitBtn.html(origHtml);

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message || 'Terjadi kesalahan.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    },
                    error: function(xhr) {
                        form.find('input, select, textarea, button').prop('disabled', false);
                        submitBtn.html(origHtml);

                        var msg = 'Terjadi kesalahan saat memproses alokasi.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            } else if (xhr.responseJSON.errors) {
                                msg = '<ul style="text-align:left;margin:0;">';
                                $.each(xhr.responseJSON.errors, function(k, v) {
                                    msg += '<li>' + v[0] + '</li>';
                                });
                                msg += '</ul>';
                            }
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: msg,
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            });

            // Auto-fetch FEFO batches & auto-select saat modal dibuka
            $('[id^="modal-alokasi-"]').on('shown.bs.modal', function() {
                var $modal = $(this);
                var detailId = $modal.attr('id').replace('modal-alokasi-', '');
                var form = $modal.find('.form-alokasi');
                var ingredientId = form.find('.batch-select-ajax').data('ingredient-id');
                var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                var uom = form.data('uom') || '';

                if (!ingredientId) return;

                var $firstRow = $('#batch-rows-' + detailId + ' .batch-row:first');
                var $select = $firstRow.find('.batch-select-ajax');

                // Fetch semua batch urutan FEFO
                $.ajax({
                    url: '{{ route('ppic.material-check.get-batches-cascade') }}',
                    data: { ingredient_master_id: ingredientId },
                    dataType: 'json',
                    success: function(res) {
                        if (!res.batches || res.batches.length === 0) return;

                        var allBatches = res.batches;
                        var firstBatch = allBatches[0];

                        // Hancurkan Select2 AJAX dulu, lalu re-init dengan pre-populated options
                        if ($select.data('select2')) $select.select2('destroy');

                        // Populate select, auto-select FEFO pertama
                        var optionsHtml = '';
                        for (var j = 0; j < allBatches.length; j++) {
                            var b = allBatches[j];
                            var sel = parseInt(b.id) === parseInt(firstBatch.id) ? ' selected' : '';
                            optionsHtml += '<option value="' + b.id + '"' + sel + '>' + b.text + '</option>';
                        }
                        $select.html(optionsHtml);

                        // Init Select2 non-AJAX biar searchable
                        $select.select2({
                            placeholder: '-- Pilih Batch --',
                            allowClear: true,
                            dropdownParent: $modal
                        });

                        // Auto-fill qty
                        var firstBatch = allBatches[0];
                        var firstAvail = parseFloat(firstBatch.qty_available) || 0;
                        var $qtyInput = $firstRow.find('.batch-qty');

                        var totalLain = 0;
                        form.find('.batch-qty').not($qtyInput).each(function() {
                            totalLain += parseFloat($(this).val()) || 0;
                        });
                        var sisa = Math.max(0, parseFloat((kebutuhan - totalLain).toFixed(3)));

                        var autoQty = Math.min(firstAvail, sisa);
                        autoQty = parseFloat(autoQty.toFixed(3));
                        $firstRow.attr('data-qty-available', firstAvail);
                        $qtyInput.val(autoQty > 0 ? autoQty : '');

                        updateBatchHint($firstRow, firstAvail, autoQty, uom);
                        updateTotalAlokasi(detailId);

                        // Cascade jika masih kurang
                        if (firstAvail > 0 && sisa > firstAvail) {
                            cascadeNextBatch(detailId, ingredientId, firstBatch.id, kebutuhan, uom, form);
                        }
                    }
                });
            });

            // Reset form alokasi saat modal ditutup
            $('[id^="modal-alokasi-"]').on('hidden.bs.modal', function() {
                var detailId = $(this).attr('id').replace('modal-alokasi-', '');
                var form = $(this).find('.form-alokasi');
                form.find('input[type="number"], textarea').not('[readonly]').val('');
                form.find('input, select, textarea, button').prop('disabled', false);
                form.find('.btn-submit-alokasi').html('<i class="fa fa-bookmark"></i> Konfirmasi Booking');
                // Hapus semua row kecuali yang pertama
                var $rows = $('#batch-rows-' + detailId + ' .batch-row');
                // Destroy Select2 cascade rows dulu sebelum dihapus
                $rows.not(':first').find('select').each(function() {
                    if ($(this).data('select2')) $(this).select2('destroy');
                });
                $rows.not(':first').remove();
                // Reset row pertama
                var $firstSelect = $rows.first().find('.batch-select-ajax');
                if ($firstSelect.data('select2')) $firstSelect.select2('destroy');
                $firstSelect.val(null).trigger('change');
                $rows.first().find('.batch-qty').val('');
                $rows.first().find('.batch-qty-hint').html('');
                $firstSelect.removeAttr('data-qty-available');
                $rows.first().find('.btn-remove-batch-row').prop('disabled', true);
                $('#total-alokasi-' + detailId).text('0');
                $('#alokasi-status-' + detailId).html('').hide();
            });

            // ===== PR PROGRESS TREE =====
            $(document).on('click', '.btn-pr-progress', function() {
                var prItemId = $(this).data('pr-item-id');
                var nama = $(this).data('nama');

                $('#pr-progress-item-name').text('— ' + nama);
                $('#pr-progress-body').html(
                    '<div class="text-center" style="padding:30px;">' +
                    '<i class="fa fa-spinner fa-spin fa-2x text-muted"></i>' +
                    '<p class="text-muted" style="margin-top:10px;">Memuat data...</p>' +
                    '</div>'
                );
                $('#modal-pr-progress').modal('show');

                $.ajax({
                    url: '{{ route('ppic.material-check.get-pr-progress') }}',
                    type: 'GET',
                    data: {
                        pr_item_id: prItemId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (!response.success) {
                            $('#pr-progress-body').html(
                                '<div class="alert alert-danger">Gagal memuat data.</div>');
                            return;
                        }

                        var html = '<div class="pr-progress-tree">';

                        $.each(response.steps, function(i, step) {
                            var statusClass = step.status || 'pending';
                            html += '<div class="pr-progress-step ' + statusClass +
                            '">';
                            html += '<div class="pr-step-icon"><i class="fa ' + step
                                .icon + '"></i></div>';
                            html += '<div class="pr-step-content">';
                            html += '<p class="step-title">' + step.title + '</p>';
                            html += '<p class="step-subtitle">' + step.subtitle +
                            '</p>';
                            html += '<p class="step-detail">' + step.detail + '</p>';

                            // Tampilkan batch list jika ada
                            if (step.batches && step.batches.length > 0) {
                                html += '<div class="pr-step-batches">';
                                $.each(step.batches, function(j, batch) {
                                    var cls = batch.status.replace(' ', '-');
                                    html += '<span class="batch-item ' + cls +
                                        '">';
                                    html += '<strong>' + batch.batch +
                                        '</strong> — ' + batch.qty;
                                    if (batch.expiry !== '-') html +=
                                        ' &nbsp;·&nbsp; Kadaluarsa: ' + batch
                                        .expiry;
                                    html +=
                                        ' &nbsp;<span style="font-size:10px;font-weight:600;">' +
                                        (batch.label || batch.status) +
                                        '</span>';
                                    html += '</span>';
                                });
                                html += '</div>';
                            }

                            html += '</div></div>';
                        });

                        html += '</div>';
                        $('#pr-progress-body').html(html);
                    },
                    error: function() {
                        $('#pr-progress-body').html(
                            '<div class="alert alert-danger">Gagal memuat data progress.</div>'
                            );
                    }
                });
            });

            // ===== BATAL AJUKAN PR =====
            $(document).on('click', '.btn-batal-ajukan', function() {
                var btn = $(this);
                var detailId = btn.data('detail-id');
                var nama = btn.data('nama');

                Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan Pengajuan?',
                    html: 'Batalkan pengajuan PR untuk <strong>' + nama + '</strong>?',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#d33',
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

                    $.ajax({
                        url: '{{ route('ppic.material-check.cancel-purchase-request', $check->id) }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            detail_id: detailId,
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: response.message,
                                    confirmButtonColor: '#3c8dbc'
                                }).then(function() {
                                    window.location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message,
                                });
                                btn.prop('disabled', false).html('<i class="fa fa-times"></i> Batal');
                            }
                        },
                        error: function(xhr) {
                            var msg = 'Terjadi kesalahan.';
                            if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: msg,
                            });
                            btn.prop('disabled', false).html('<i class="fa fa-times"></i> Batal');
                        }
                    });
                });
            });

            // ===== BATAL ALOKASI =====
            $(document).on('click', '.btn-batal-alokasi', function() {
                var btn = $(this);
                var detailId = btn.data('detail-id');
                var url = btn.data('url');

                Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan Booking?',
                    html: 'Stok yang sudah dibooking akan <strong>dikembalikan</strong> ke gudang.',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa fa-times"></i> Ya, Batalkan',
                    cancelButtonText: 'Tidak',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    // Loading state
                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            detail_id: detailId
                        },
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    html: response.message,
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#00a65a'
                                }).then(function() {
                                    window.location.href = response.redirect ||
                                        window.location.href;
                                });
                            } else {
                                btn.prop('disabled', false).html(
                                    '<i class="fa fa-times"></i>');
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message,
                                    confirmButtonColor: '#d33'
                                });
                            }
                        },
                        error: function(xhr) {
                            btn.prop('disabled', false).html(
                                '<i class="fa fa-times"></i>');
                            var msg = 'Terjadi kesalahan saat membatalkan alokasi.';
                            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr
                                .responseJSON.message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: msg,
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                });
            });

            // ===== BATAL BOOKING SEMUA =====
            $(document).on('click', '#btn-bulk-cancel-booking', function () {
                var btn = $(this);
                var url = btn.data('url');

                Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan Semua Booking?',
                    html: 'Semua stok yang sudah dibooking akan <strong>dikembalikan</strong> ke gudang.',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa fa-times"></i> Ya, Batalkan Semua',
                    cancelButtonText: 'Tidak',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    html: response.message,
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#00a65a'
                                }).then(function () {
                                    window.location.href = response.redirect || window.location.href;
                                });
                            } else {
                                btn.prop('disabled', false).html('<i class="fa fa-times"></i> Batal Booking Semua');
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message,
                                    confirmButtonColor: '#d33'
                                });
                            }
                        },
                        error: function (xhr) {
                            btn.prop('disabled', false).html('<i class="fa fa-times"></i> Batal Booking Semua');
                            var msg = 'Terjadi kesalahan saat membatalkan booking.';
                            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: msg,
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                });
            });

            // ===== CHECKBOX & BULK AJUKAN =====

            // Check All
            $('#check-all').on('change', function() {
                var checked = $(this).is(':checked');
                $('.check-detail').prop('checked', checked);
                updateBulkBar();
            });

            // Individual checkbox
            $(document).on('change', '.check-detail', function() {
                var total = $('.check-detail').length;
                var totalChecked = $('.check-detail:checked').length;
                $('#check-all').prop('indeterminate', totalChecked > 0 && totalChecked < total);
                $('#check-all').prop('checked', totalChecked === total && total > 0);
                updateBulkBar();
            });

            function updateBulkBar() {
                var count = $('.check-detail:checked').length;
                $('#selected-count').text(count);
                if (count > 0) {
                    $('#bulk-action-bar').show();
                } else {
                    $('#bulk-action-bar').hide();
                }
            }

            // Klik tombol Ajukan Semua Terpilih
            $('#btn-bulk-ajukan').on('click', function() {
                var checked = $('.check-detail:checked');
                if (checked.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih minimal 1 item untuk diajukan.'
                    });
                    return;
                }

                // Build preview table
                var tbody = $('#bulk-items-tbody');
                tbody.empty();
                checked.each(function(i) {
                    var nama = $(this).data('nama');
                    var qty = $(this).data('qty');
                    var uom = '{{ $check->uom ? $check->uom->symbol : '' }}';
                    tbody.append(
                        '<tr>' +
                        '<td>' + (i + 1) + '</td>' +
                        '<td><strong>' + nama + '</strong></td>' +
                        '<td>' + qty + ' <small class="text-muted">' + uom + '</small></td>' +
                        '<td><small class="text-muted">Auto dari data bahan baku</small></td>' +
                        '</tr>'
                    );
                });

                $('#bulk-modal-subtitle').text('— ' + checked.length + ' item');
                $('#modal-bulk-ajukan').modal('show');
            });

            // Submit Bulk PR
            $('#btn-submit-bulk-pr').on('click', function() {
                var requiredDate = $('#bulk-required-date').val();
                var note = $('#bulk-note').val();
                var detailIds = [];

                $('.check-detail:checked').each(function() {
                    detailIds.push($(this).val());
                });

                if (!requiredDate) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Tanggal dibutuhkan harus diisi.'
                    });
                    return;
                }

                if (detailIds.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Tidak ada item yang dipilih.'
                    });
                    return;
                }

                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

                var submissionType = $('#bulk-submission-type').val();

                $.ajax({
                    url: '{{ route('ppic.material-check.bulk-purchase-request', $check->id) }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        detail_ids: detailIds,
                        required_date: requiredDate,
                        note: note,
                        submission_type: submissionType
                    },
                    dataType: 'json',
                    success: function(response) {
                        $('#modal-bulk-ajukan').modal('hide');

                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#3c8dbc'
                            }).then(function() {
                                window.location.href = response.redirect;
                            });
                        } else {
                            btn.prop('disabled', false).html(
                                '<i class="fa fa-shopping-cart"></i> Ajukan Semua'
                                );
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html(
                            '<i class="fa fa-shopping-cart"></i> Ajukan Semua'
                            );
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                            else if (xhr.responseJSON.errors) {
                                msg = '<ul style="text-align:left;">';
                                $.each(xhr.responseJSON.errors, function(k, v) {
                                    msg += '<li>' + v[0] + '</li>';
                                });
                                msg += '</ul>';
                            }
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: msg
                        });
                    }
                });
            });

            // Reset modal bulk saat ditutup
            $('#modal-bulk-ajukan').on('hidden.bs.modal', function() {
                $('#btn-submit-bulk-pr').prop('disabled', false)
                    .html('<i class="fa fa-shopping-cart"></i> Ajukan Semua');
            });

            // Saat modal Ubah Supplier dibuka, load supplier berdasarkan bahan baku saat ini (duplicate removed)
            $('[id^="modal-ubah-"]').on('show.bs.modal', function() {
                var detailId = $(this).attr('id').replace('modal-ubah-', '');
                var supSelect = $('#sup-select-' + detailId);
                var masterId = supSelect.closest('form').find('input[name="ingredient_master_id"]').val();
                var currentSup = supSelect.data('current-supplier');
                if (masterId) loadSuppliers(masterId, supSelect, currentSup);
            });

            function loadSuppliers(masterId, $supSelect, selectedId) {
                if (!masterId) {
                    $supSelect.html('<option value="">-- Tidak ada data --</option>');
                    return;
                }
                $supSelect.html('<option value="">Memuat...</option>').prop('disabled', true);
                $.get('{{ route('ppic.material-check.get-suppliers', $check->id) }}', {
                        ingredient_master_id: masterId
                    })
                    .done(function(data) {
                        var opts = '<option value="">-- Pilih Supplier (opsional) --</option>';
                        $.each(data, function(i, s) {
                            var sel = (selectedId && s.id == selectedId) ? 'selected' : '';
                            opts += '<option value="' + s.id + '" ' + sel + '>' + s.name + '</option>';
                        });
                        $supSelect.html(opts).prop('disabled', false);
                    })
                    .fail(function() {
                        $supSelect.html('<option value="">Gagal memuat</option>').prop('disabled', false);
                    });
            }

            // ===== REVISI FORMULASI — SELECT2 AJAX =====

            // Init Select2 non-AJAX untuk .revision-select (Bahan Baku Lama — data kecil)
            function initRevisionSelect2($modal, $select) {
                if ($select.data('select2')) $select.select2('destroy');
                $select.select2({
                    placeholder: '-- Pilih --',
                    allowClear: true,
                    dropdownParent: $modal
                });
            }

            // Init Select2 AJAX untuk .ingredient-ajax (Bahan Baku Baru — scroll pagination)
            function initIngredientAjax($select, $modal, excludeId) {
                if ($select.data('select2')) $select.select2('destroy');
                $select.select2({
                    ajax: {
                        url: '{{ route('ppic.material-check.get-ingredient-masters') }}',
                        dataType: 'json',
                        delay: 300,
                        data: function(params) {
                            return {
                                search: params.term,
                                page: params.page || 1,
                                exclude_id: excludeId || ''
                            };
                        },
                        processResults: function(data, params) {
                            params.page = params.page || 1;
                            return {
                                results: data.results,
                                pagination: { more: data.pagination.more }
                            };
                        },
                        cache: true
                    },
                    placeholder: '-- Pilih --',
                    allowClear: true,
                    minimumInputLength: 0,
                    dropdownParent: $modal
                });
            }

            // Per-detail revision modal
            $(document).on('shown.bs.modal', '[id^="modal-revisi-"]', function() {
                if ($(this).is('#modal-revisi-formulasi')) return;
                var $modal = $(this);
                // Init non-AJAX (Bahan Baku Lama)
                $modal.find('.revision-select:not(.ingredient-ajax)').each(function() {
                    initRevisionSelect2($modal, $(this));
                });
                // Init AJAX (Bahan Baku Baru)
                $modal.find('.ingredient-ajax').each(function() {
                    var $select = $(this);
                    var excludeId = $modal.find('input[name*="old_ingredient_master_id"]').val() || '';
                    initIngredientAjax($select, $modal, excludeId);
                });
            });

            // Global revision modal
            $('#modal-revisi-formulasi').on('shown.bs.modal', function() {
                var $modal = $(this);
                // Init non-AJAX (Bahan Baku Lama)
                $modal.find('.revision-select:not(.ingredient-ajax)').each(function() {
                    initRevisionSelect2($modal, $(this));
                });
                // Init AJAX (Bahan Baku Baru)
                $modal.find('.ingredient-ajax').each(function() {
                    initIngredientAjax($(this), $modal);
                });
            });

            // Tambah item di modal revisi per-detail
            var detailRevisionIdx = {};
            $(document).on('click', '.btn-add-item', function() {
                var target = $(this).data('target');
                var detailId = $(this).data('detail');
                if (!detailRevisionIdx[detailId]) detailRevisionIdx[detailId] = 1;
                var idx = detailRevisionIdx[detailId]++;

                var $container = $('#' + target);
                var excludeId = $container.closest('.modal').find('input[name*="old_ingredient_master_id"]').val() || '';

                var html =
                    '<div class="revision-item panel panel-default" style="padding:10px;margin-bottom:8px;">' +
                    '<div class="row">' +
                    '<div class="col-md-3"><label>Tipe <span class="text-danger">*</span></label>' +
                    '<select name="items[' + idx +
                    '][type]" class="form-control item-type" required>' +
                    '<option value="replace">Ganti Bahan Baku</option>' +
                    '<option value="add">Tambah Bahan Baku</option>' +
                    '</select></div>' +
                    '<div class="col-md-4 col-old"><label>Bahan Baku Lama</label>' +
                    '<select name="items[' + idx + '][old_ingredient_master_id]" class="form-control revision-select">' +
                    existingIngredients + '</select></div>' +
                    '<div class="col-md-4"><label>Bahan Baku Baru <span class="text-danger">*</span></label>' +
                    '<select name="items[' + idx +
                    '][new_ingredient_master_id]" class="form-control revision-select ingredient-ajax" required>' +
                    '<option value="">-- Pilih --</option></select></div>' +
                    '<div class="col-md-1" style="padding-top:24px;">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-global-item"><i class="fa fa-times"></i></button>' +
                    '</div></div></div>';

                $container.append(html);

                var $modal = $container.closest('.modal');
                // Init non-AJAX untuk Bahan Baku Lama
                $container.find('.revision-item:last .revision-select:not(.ingredient-ajax)').each(function() {
                    initRevisionSelect2($modal, $(this));
                });
                // Init AJAX untuk Bahan Baku Baru
                $container.find('.revision-item:last .ingredient-ajax').each(function() {
                    initIngredientAjax($(this), $modal, excludeId);
                });
            });

            // Tambah item di modal revisi global
            var globalIdx = 1;
            var existingIngredients = '<option value="">-- Pilih dari formulasi --</option>' +
                @foreach ($check->details as $d)
                    '<option value="{{ $d->ingredient_master_id }}">{{ addslashes($d->ingredientMaster ? $d->ingredientMaster->name : '-') }}</option>' +
                @endforeach
            '';

            $('#btn-add-global-item').on('click', function() {
                var idx = globalIdx++;
                var html =
                    '<div class="revision-item panel panel-default" style="padding:10px;margin-bottom:8px;">' +
                    '<div class="row">' +
                    '<div class="col-md-3"><label>Tipe <span class="text-danger">*</span></label>' +
                    '<select name="items[' + idx +
                    '][type]" class="form-control global-item-type" required>' +
                    '<option value="replace">Ganti Bahan Baku</option>' +
                    '<option value="add">Tambah Bahan Baku</option>' +
                    '</select></div>' +
                    '<div class="col-md-4 col-old-wrap"><label>Bahan Baku Lama</label>' +
                    '<select name="items[' + idx + '][old_ingredient_master_id]" class="form-control revision-select">' +
                    existingIngredients + '</select></div>' +
                    '<div class="col-md-4"><label>Bahan Baku Baru <span class="text-danger">*</span></label>' +
                    '<select name="items[' + idx +
                    '][new_ingredient_master_id]" class="form-control revision-select ingredient-ajax" required>' +
                    '<option value="">-- Pilih --</option></select></div>' +
                    '<div class="col-md-1" style="padding-top:24px;">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-global-item"><i class="fa fa-times"></i></button>' +
                    '</div></div></div>';
                $('#global-revision-items').append(html);

                var $modal = $('#modal-revisi-formulasi');
                // Init non-AJAX untuk Bahan Baku Lama
                $('#global-revision-items .revision-item:last .revision-select:not(.ingredient-ajax)').each(function() {
                    initRevisionSelect2($modal, $(this));
                });
                // Init AJAX untuk Bahan Baku Baru
                $('#global-revision-items .revision-item:last .ingredient-ajax').each(function() {
                    initIngredientAjax($(this), $modal);
                });
            });

            // Hapus item
            $(document).on('click', '.btn-remove-global-item', function() {
                $(this).closest('.revision-item').remove();
            });

            // Toggle kolom "Bahan Baku Lama" untuk tipe Tambah (per-detail)
            $(document).on('change', '.item-type', function() {
                var $row = $(this).closest('.revision-item');
                if ($(this).val() === 'add') {
                    $row.find('.col-old').hide();
                    $row.find('[name*="old_ingredient_master_id"]').val('');
                } else {
                    $row.find('.col-old').show();
                }
            });

            // Toggle kolom "Bahan Baku Lama" untuk tipe Tambah (global)
            $(document).on('change', '.global-item-type', function() {
                var $row = $(this).closest('.revision-item');
                if ($(this).val() === 'add') {
                    $row.find('.col-old-wrap').hide();
                    $row.find('[name*="old_ingredient_master_id"]').val('');
                } else {
                    $row.find('.col-old-wrap').show();
                }
            });

            // ===== BULK BOOKING SEMUANYA =====
            var bulkBookingData = [];

            // Klik tombol Booking Semuanya — langsung buka modal, proses realtime per baris
            $('#btn-bulk-booking').on('click', function() {
                var $modal = $('#modal-bulk-booking');
                var uomSymbol = '{{ $check->uom ? $check->uom->symbol : '' }}';

                // Reset
                $('#bulk-booking-tbody').empty();
                $('#bulk-booking-items').hide();
                $('#btn-submit-bulk-booking').prop('disabled', true);
                bulkBookingData = [];

                // Collect eligible details from the table
                var eligibleRows = [];
                $('table.table-bordered tbody tr').each(function() {
                    var detailId = $(this).data('detail-id');
                    if (!detailId) return;

                    var statusCell = $(this).find('td:eq(7)');
                    var statusText = statusCell.find('.label').text().trim();
                    var actionCell = $(this).find('td:eq(9)');

                    if (statusText === 'CUKUP' && actionCell.find('.btn-success').length > 0) {
                        var nama = $(this).find('td:eq(2)').text().trim();
                        var kebutuhanRaw = $(this).find('td:eq(5)').text().trim().split(' ')[0];
                        var kebutuhan = parseFloat(kebutuhanRaw.replace(/\./g, '').replace(',', '.')) || 0;
                        var sisaStokRaw = $(this).find('td:eq(6)').text().trim().split(' ')[0];
                        var sisaStok = parseFloat(sisaStokRaw.replace(/\./g, '').replace(',', '.')) || 0;
                        var ingredientId = null;

                        var modalId = 'modal-alokasi-' + detailId;
                        var $modalForm = $('#' + modalId).find('.form-alokasi');
                        var $select = $modalForm.find('.batch-select-ajax');
                        if ($select.length) {
                            ingredientId = $select.data('ingredient-id');
                        }

                        eligibleRows.push({
                            detailId: detailId,
                            nama: nama,
                            kebutuhan: kebutuhan,
                            sisaStok: sisaStok,
                            ingredientId: ingredientId,
                            uom: uomSymbol
                        });
                    }
                });

                if (eligibleRows.length === 0) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Tidak Ada',
                        text: 'Tidak ada bahan baku yang perlu dibooking.'
                    });
                    return;
                }

                // Langsung render semua baris dengan loading, lalu buka modal
                $('#bulk-booking-tbody').empty();
                eligibleRows.forEach(function(row, index) {
                    $('#bulk-booking-tbody').append(
                        '<tr data-bulk-row-idx="' + index + '">' +
                        '<td>' + (index + 1) + '</td>' +
                        '<td><strong>' + row.nama + '</strong></td>' +
                        '<td>' + row.kebutuhan + ' <small class="text-muted">' + uomSymbol + '</small></td>' +
                        '<td class="bulk-batch-cell"><i class="fa fa-spinner fa-spin text-muted"></i> <small class="text-muted">Mencari batch...</small></td>' +
                        '<td class="bulk-qty-cell">—</td>' +
                        '<td class="bulk-sisa-cell">—</td>' +
                        '<td class="bulk-status-cell"><span class="label label-default">MEMPROSES</span></td>' +
                        '</tr>'
                    );
                });

                $('#bulk-booking-subtitle').text('— ' + eligibleRows.length + ' bahan baku');
                $('#bulk-booking-loading').hide();
                $('#bulk-booking-items').show();
                $modal.modal('show');

                // Fetch cascade batches untuk setiap baris secara paralel
                var completed = 0;

                eligibleRows.forEach(function(row, index) {
                    if (!row.ingredientId) {
                        updateBulkRow(index, null, 'TIDAK ADA DATA');
                        completed++;
                        checkBulkBookingComplete(eligibleRows.length, completed);
                        return;
                    }

                    $.ajax({
                        url: '{{ route('ppic.material-check.get-batches-cascade') }}',
                        data: { ingredient_master_id: row.ingredientId },
                        dataType: 'json',
                        success: function(res) {
                            var batches = res.batches || [];
                            var selectedBatches = [];
                            var sisa = row.kebutuhan;

                            for (var i = 0; i < batches.length && sisa > 0; i++) {
                                var b = batches[i];
                                var avail = parseFloat(b.qty_available) || 0;
                                if (avail <= 0) continue;
                                var take = Math.min(avail, sisa);
                                selectedBatches.push({
                                    stock_id: b.id,
                                    qty: parseFloat(take.toFixed(3)),
                                    batch_text: b.text,
                                    batch_number: b.text.split(' ')[0]
                                });
                                sisa = parseFloat((sisa - take).toFixed(3));
                            }

                            if (selectedBatches.length > 0) {
                                var totalQty = selectedBatches.reduce(function(sum, b) { return sum + b.qty; }, 0);
                                var st = totalQty >= row.kebutuhan ? 'CUKUP' : 'KURANG';
                                updateBulkRow(index, selectedBatches, st, row, uomSymbol);

                                bulkBookingData.push({
                                    detail_id: row.detailId,
                                    batches: selectedBatches.map(function(b) {
                                        return { stock_id: b.stock_id, qty: b.qty };
                                    })
                                });
                            } else {
                                updateBulkRow(index, null, 'TANPA STOK');
                            }

                            completed++;
                            checkBulkBookingComplete(eligibleRows.length, completed);
                        },
                        error: function() {
                            updateBulkRow(index, null, 'ERROR');
                            completed++;
                            checkBulkBookingComplete(eligibleRows.length, completed);
                        }
                    });
                });
            });

            function updateBulkRow(index, selectedBatches, status, row, uom) {
                var $tr = $('#bulk-booking-tbody tr[data-bulk-row-idx="' + index + '"]');
                if (!$tr.length) return;

                if (selectedBatches && selectedBatches.length > 0) {
                    var batchInfo = selectedBatches.map(function(b) { return b.batch_number; }).join(', ');
                    var totalQty = selectedBatches.reduce(function(sum, b) { return sum + b.qty; }, 0);
                    var sisaStokSetelah = Math.max(0, parseFloat((row.sisaStok - totalQty).toFixed(3)));

                    var labelClass = status === 'CUKUP' ? 'success' : 'warning';
                    var statusHtml = '<span class="label label-' + labelClass + '">' + status + '</span>';

                    var sisa = parseFloat((row.sisaStok - totalQty).toFixed(3));
                    if (sisa === 0) {
                        statusHtml += '<br><small class="text-success" style="font-size:10px;"><i class="fa fa-check-circle"></i> Tepat sesuai kebutuhan</small>';
                    } else if (sisa > 0) {
                        statusHtml += '<br><small class="text-info" style="font-size:10px;"><i class="fa fa-arrow-up"></i> Sisa stok: ' + sisa + ' ' + uom + '</small>';
                    } else if (status === 'KURANG') {
                        var kurang = parseFloat((row.kebutuhan - totalQty).toFixed(3));
                        statusHtml += '<br><small class="text-danger" style="font-size:10px;"><i class="fa fa-exclamation-circle"></i> Masih kurang ' + kurang + ' ' + uom + '</small>';
                    }

                    $tr.find('.bulk-batch-cell').html('<small>' + batchInfo + '</small>');
                    $tr.find('.bulk-qty-cell').html(parseFloat(totalQty.toFixed(3)) + ' <small class="text-muted">' + uom + '</small>');
                    $tr.find('.bulk-sisa-cell').html(sisaStokSetelah + ' <small class="text-muted">' + uom + '</small>');
                    $tr.find('.bulk-status-cell').html(statusHtml);
                } else {
                    var errMsg = status || 'Tidak ada stok tersedia';
                    $tr.addClass('danger');
                    $tr.find('.bulk-batch-cell').html('<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' + errMsg + '</span>');
                    $tr.find('.bulk-qty-cell').html('—');
                    $tr.find('.bulk-sisa-cell').html('—');
                    $tr.find('.bulk-status-cell').html('<span class="label label-danger">' + (status || 'GAGAL') + '</span>');
                }
            }

            function checkBulkBookingComplete(total, completed) {
                if (completed >= total && bulkBookingData.length > 0) {
                    $('#btn-submit-bulk-booking').prop('disabled', false);
                }
            }

            // Submit bulk booking
            $('#btn-submit-bulk-booking').on('click', function() {
                if (bulkBookingData.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Tidak ada bahan baku yang bisa dibooking.'
                    });
                    return;
                }

                var keterangan = $('#bulk-booking-keterangan').val();
                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

                $.ajax({
                    url: '{{ route('ppic.material-check.bulk-booking', $check->id) }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        bookings: bulkBookingData,
                        keterangan: keterangan
                    },
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        $('#modal-bulk-booking').modal('hide');

                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#00a65a'
                            }).then(function() {
                                window.location.reload();
                            });
                        } else {
                            btn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                            else if (xhr.responseJSON.errors) {
                                msg = '<ul style="text-align:left;">';
                                $.each(xhr.responseJSON.errors, function(k, v) {
                                    msg += '<li>' + v[0] + '</li>';
                                });
                                msg += '</ul>';
                            }
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: msg
                        });
                    }
                });
            });

            // Reset modal
            $('#modal-bulk-booking').on('hidden.bs.modal', function() {
                $('#btn-submit-bulk-booking').prop('disabled', false)
                    .html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
                $('#bulk-booking-tbody').empty();
                $('#bulk-booking-loading').hide();
                $('#bulk-booking-items').hide();
                bulkBookingData = [];
            });
        });
    </script>
@endpush
