<script>
$(document).ready(function() {
    $('#btn-refresh-stock').on('click', function() {
        Swal.fire({
            title: 'Refresh Stok?',
            text: 'Data stok terkini akan diperbarui.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Refresh!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memperbarui...',
                    text: 'Mohon tunggu',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: '{{ route("ppic.packaging-check.refresh-stock", $check->id) }}',
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message || 'Stok berhasil diperbarui',
                            timer: 1500,
                            showConfirmButton: true
                        }).then(() => { location.reload(); });
                    },
                    error: function(xhr) {
                        var msg = 'Terjadi kesalahan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire({ icon: 'error', title: 'Error', text: msg });
                    }
                });
            }
        });
    });
// ─── Utility ────────────────────────────────────────────────────────────
function updateTotalAlokasi(detailId) {
    var total = 0;
    $('#batch-rows-' + detailId + ' .batch-qty').each(function() {
        total += parseFloat($(this).val()) || 0;
    });
    var fmt = parseFloat(total.toFixed(3)).toString();
    $('#total-alokasi-' + detailId).text(fmt);

    var kebutuhan = parseFloat($('.form-alokasi[data-detail-id="' + detailId + '"]').data('qty-kebutuhan')) || 0;
    var sisa = kebutuhan - total;
    var statusDiv = $('#alokasi-status-' + detailId);

    if (total === 0) {
        statusDiv.hide();
    } else if (sisa > 0) {
        statusDiv.html('<div class="alert alert-danger" style="padding:6px 10px;font-size:12px;margin:0;">' +
            '<i class="fa fa-exclamation-triangle"></i> Masih kurang <strong>' + parseFloat(sisa.toFixed(3)).toString() + '</strong>.</div>');
        statusDiv.show();
    } else if (sisa < 0) {
        statusDiv.html('<div class="alert alert-warning" style="padding:6px 10px;font-size:12px;margin:0;">' +
            '<i class="fa fa-info-circle"></i> Melebihi kebutuhan (' + parseFloat(Math.abs(sisa).toFixed(3)).toString() + ').</div>');
        statusDiv.show();
    } else {
        statusDiv.html('<div class="alert alert-success" style="padding:6px 10px;font-size:12px;margin:0;">' +
            '<i class="fa fa-check"></i> Tepat sesuai kebutuhan.</div>');
        statusDiv.show();
    }
}

function getSisaKebutuhan(detailId) {
    var kebutuhan = parseFloat($('.form-alokasi[data-detail-id="' + detailId + '"]').data('qty-kebutuhan')) || 0;
    var total = 0;
    $('#batch-rows-' + detailId + ' .batch-qty').each(function() {
        total += parseFloat($(this).val()) || 0;
    });
    return Math.max(0, kebutuhan - total);
}

function reindexBatchRows(detailId) {
    $('#batch-rows-' + detailId + ' .batch-row').each(function(idx) {
        $(this).find('[name^="batches["]').each(function() {
            var name = $(this).attr('name');
            name = name.replace(/batches\[\d+\]/, 'batches[' + idx + ']');
            $(this).attr('name', name);
        });
        $(this).find('.batch-select-ajax').attr('data-row-idx', idx);
    });
}

function updateBatchHint($row, qtyAvail, qtyInput, uom) {
    var hint = $row.find('.batch-qty-hint');
    if (hint.length === 0) {
        hint = $('<small class="batch-qty-hint text-muted" style="display:block;font-size:10px;"></small>');
        $row.find('.batch-qty').closest('.form-group').append(hint);
    }
    if (qtyInput > qtyAvail) {
        hint.html('<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Melebihi stok batch!</span>');
    } else {
        var sisa = qtyAvail - qtyInput;
        hint.html('Sisa batch: ' + parseFloat(sisa.toFixed(3)).toString() + ' ' + uom);
    }
}

// ─── Helper: format qty for display ────────────────────────────────────
function fmtBatchQty(val) {
    val = parseFloat(val) || 0;
    if (val == Math.floor(val)) return val.toLocaleString('id-ID');
    return parseFloat(val.toFixed(3)).toString().replace('.', ',');
}

// ─── Helper: format cascade batch text ─────────────────────────────────
function batchOptionText(b) {
    var avail = fmtBatchQty(b.qty_available);
    var exp = b.expiry_date ? new Date(b.expiry_date).toLocaleDateString('id-ID') : '-';
    return b.batch_number + ' — Tersedia: ' + avail + ' | Exp: ' + exp;
}

// ─── Cascade ────────────────────────────────────────────────────────────
function cascadeNextBatch(detailId, packagingTypeId, afterStockId, kebutuhan, uom, form) {
    $.getJSON('{{ route("ppic.packaging-check.get-batches-cascade") }}', {
        packaging_type_id: packagingTypeId
    }, function(allBatches) {
        var sorted = allBatches.sort(function(a, b) {
            var qa = parseFloat(a.qty_available) || 0;
            var qb = parseFloat(b.qty_available) || 0;
            if (qa !== qb) return qa - qb;
            if (a.expiry_date !== b.expiry_date) {
                if (!a.expiry_date) return 1;
                if (!b.expiry_date) return -1;
                return a.expiry_date < b.expiry_date ? -1 : 1;
            }
            return a.id - b.id;
        });

        var nextIdx = -1;
        for (var i = 0; i < sorted.length; i++) {
            if (sorted[i].id == afterStockId) {
                nextIdx = i + 1;
                break;
            }
        }
        if (nextIdx < 0 || nextIdx >= sorted.length) {
            if (kebutuhan > 0) {
                var statusDiv = $('#alokasi-status-' + detailId);
                statusDiv.html('<div class="alert alert-warning" style="padding:6px 10px;font-size:12px;margin:0;">' +
                    '<i class="fa fa-info-circle"></i> Stok batch tidak mencukupi. Kekurangan: <strong>' + kebutuhan + '</strong> ' + uom +
                    '. Ajukan pengadaan jika perlu.</div>');
                statusDiv.show();
            }
            return;
        }

        var nextBatch = sorted[nextIdx];
        var rowCount = $('#batch-rows-' + detailId + ' .batch-row').length;
        var qtyAvail = parseFloat(nextBatch.qty_available) || 0;
        var qtyToUse = Math.min(qtyAvail, kebutuhan);

        var optionsHtml = '';
        for (var j = 0; j < sorted.length; j++) {
            var b = sorted[j];
            var sel = parseInt(b.id) === parseInt(nextBatch.id) ? ' selected' : '';
            optionsHtml += '<option value="' + b.id + '"' + sel + '>' + batchOptionText(b) + '</option>';
        }

        var newRow = '' +
            '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
            '<div class="row">' +
            '<div class="col-md-7">' +
            '<div class="form-group" style="margin-bottom:6px;">' +
            '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
            '<select name="batches[' + rowCount + '][stock_id]" class="form-control batch-select-cascade" ' +
            'data-detail-id="' + detailId + '" ' +
            'data-packaging-type-id="' + packagingTypeId + '" ' +
            'data-row-idx="' + rowCount + '" required>' +
            optionsHtml +
            '</select>' +
            '</div>' +
            '</div>' +
            '<div class="col-md-4">' +
            '<div class="form-group" style="margin-bottom:6px;">' +
            '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
            '<div class="input-group">' +
            '<input type="number" name="batches[' + rowCount + '][qty]" class="form-control batch-qty" ' +
            'data-detail-id="' + detailId + '" step="0.001" min="0.001" required placeholder="0" ' +
            'value="' + qtyToUse + '">' +
            '<span class="input-group-addon">' + uom + '</span>' +
            '</div>' +
            '</div>' +
            '</div>' +
            '<div class="col-md-1" style="padding-top:22px;">' +
            '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris">' +
            '<i class="fa fa-times"></i>' +
            '</button>' +
            '</div>' +
            '</div>' +
            '</div>';

        $('#batch-rows-' + detailId).append(newRow);

        // Init non-AJAX Select2 for cascade row
        var $newSelect = $('#batch-rows-' + detailId + ' .batch-row:last .batch-select-cascade');
        if ($newSelect.data('select2')) $newSelect.select2('destroy');
        $newSelect.select2({
            placeholder: '-- Pilih Batch --',
            allowClear: true,
            dropdownParent: form.closest('.modal')
        });

        // Attach data-qty-available for hint
        $newSelect.closest('.batch-row').find('.batch-qty').data('qty-avail', qtyAvail);

        $('#batch-rows-' + detailId + ' .btn-remove-batch-row').prop('disabled', false);
        reindexBatchRows(detailId);
        updateTotalAlokasi(detailId);

        var sisaSetelah = getSisaKebutuhan(detailId);
        if (sisaSetelah > 0 && qtyToUse >= qtyAvail) {
            cascadeNextBatch(detailId, packagingTypeId, nextBatch.id, sisaSetelah, uom, form);
        }
    });
}

// ─── Batch Select2 init ────────────────────────────────────────────────
function initBatchSelect2($select, packagingTypeId, detailId, selectedStockId) {
    if ($select.data('select2')) $select.select2('destroy');
    $select.select2({
        ajax: {
            url: '{{ route("ppic.packaging-check.get-batches") }}',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return {
                    q: params.term || '',
                    p: params.page || 1,
                    packaging_type_id: packagingTypeId,
                    selected_stock_id: selectedStockId || ''
                };
            },
            processResults: function(data) {
                return {
                    results: data.results,
                    pagination: data.pagination
                };
            },
            cache: true
        },
        minimumInputLength: 0,
        placeholder: '-- Pilih Batch --',
        allowClear: true,
        templateResult: function(data) {
            if (data.loading) return data.text;
            var avail = parseFloat(data.qty_available) || 0;
            if (avail <= 0) {
                return $('<span><s>' + data.text + '</s> <span class="text-danger">(stok habis)</span></span>');
            }
            return data.text;
        },
        templateSelection: function(data) {
            return data.text || '-- Pilih Batch --';
        }
    }).on('select2:selecting', function(e) {
        var data = e.params.args.data;
        var avail = parseFloat(data.qty_available) || 0;
        if (avail <= 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Stok Habis',
                text: 'Batch ini tidak memiliki stok tersedia.'
            });
        }
    }).on('select2:select', function(e) {
        var data = e.params.data;
        var $row = $(this).closest('.batch-row');
        var qtyAvail = parseFloat(data.qty_available) || 0;
        var qtyInput = parseFloat($row.find('.batch-qty').val()) || 0;
        var uom = $('.form-alokasi[data-detail-id="' + detailId + '"]').data('uom') || '';

        if (qtyInput > qtyAvail) {
            $row.find('.batch-qty').val(qtyAvail);
            qtyInput = qtyAvail;
        }

        updateBatchHint($row, qtyAvail, qtyInput, uom);
        updateTotalAlokasi(detailId);

        var sisa = getSisaKebutuhan(detailId);
        if (sisa > 0 && qtyInput >= qtyAvail && qtyAvail > 0) {
            cascadeNextBatch(detailId, packagingTypeId, data.id, sisa, uom, $(this).closest('form'));
        }
    }).on('select2:clear', function() {
        var $row = $(this).closest('.batch-row');
        $row.find('.batch-qty').val('');
        $row.find('.batch-qty-hint').remove();
        updateTotalAlokasi(detailId);
    });

    if (selectedStockId) {
        var preselected = $select.find('option[value="' + selectedStockId + '"]');
        if (preselected.length) {
            $select.val(selectedStockId).trigger('change');
        }
    }
}

// ─── Supplier select ────────────────────────────────────────────────────
function loadSuppliers(packagingTypeId, $supSelect, selectedId) {
    if (!packagingTypeId) {
        $supSelect.html('<option value="">Tidak ada supplier</option>');
        return;
    }
    $.getJSON('{{ route("ppic.packaging-check.get-suppliers") }}', {
        packaging_type_id: packagingTypeId
    }, function(data) {
        $supSelect.empty();
        $supSelect.append('<option value="">-- Pilih Supplier --</option>');
        $.each(data, function(i, s) {
            var selected = (selectedId && s.id == selectedId) ? 'selected' : '';
            $supSelect.append('<option value="' + s.id + '" ' + selected + '>' + s.text + '</option>');
        });
    });
}

// ─── Initialize Select2 on page load (like material check) ────────────
$('.batch-select-ajax').each(function() {
    var $select = $(this);
    var packagingTypeId = $select.data('packaging-type-id');
    var detailId = $select.data('detail-id');
    var selectedStockId = $select.data('selected-stock-id') || '';
    if (packagingTypeId) {
        initBatchSelect2($select, packagingTypeId, detailId, selectedStockId);
    }
});

// ─── Event Handlers ─────────────────────────────────────────────────────

// Batch qty change
$(document).on('input change', '.batch-qty', function() {
    var detailId = $(this).data('detail-id');
    var $row = $(this).closest('.batch-row');
    var $select = $row.find('.batch-select-ajax');
    var qtyInput = parseFloat($(this).val()) || 0;
    var uom = $('.form-alokasi[data-detail-id="' + detailId + '"]').data('uom') || '';

    // AJAX Select2: get qty from selected data
    if ($select.length && $select.select2('data') && $select.select2('data')[0]) {
        var qtyAvail = parseFloat($select.select2('data')[0].qty_available) || 0;
        updateBatchHint($row, qtyAvail, qtyInput, uom);
    } else {
        // Cascade Select2: get qty from data-qty-avail
        var qtyAvail = parseFloat($(this).data('qty-avail')) || 0;
        if (qtyAvail > 0) {
            updateBatchHint($row, qtyAvail, qtyInput, uom);
        }
    }
    updateTotalAlokasi(detailId);
});

// Add batch row
$(document).on('click', '.btn-add-batch-row', function() {
    var detailId = $(this).data('detail-id');
    var packagingTypeId = $(this).data('packaging-type-id');
    var rowCount = $('#batch-rows-' + detailId + ' .batch-row').length;
    var uom = $('.form-alokasi[data-detail-id="' + detailId + '"]').data('uom') || '';
    var sisaKebutuhan = getSisaKebutuhan(detailId);

    var newRow = '' +
        '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
        '<div class="row">' +
        '<div class="col-md-7">' +
        '<div class="form-group" style="margin-bottom:6px;">' +
        '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
        '<select name="batches[' + rowCount + '][stock_id]" class="form-control batch-select-ajax" ' +
        'data-detail-id="' + detailId + '" ' +
        'data-packaging-type-id="' + packagingTypeId + '" ' +
        'data-selected-stock-id="" ' +
        'data-row-idx="' + rowCount + '" required>' +
        '<option value="">-- Pilih Batch --</option>' +
        '</select>' +
        '</div>' +
        '</div>' +
        '<div class="col-md-4">' +
        '<div class="form-group" style="margin-bottom:6px;">' +
        '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
        '<div class="input-group">' +
        '<input type="number" name="batches[' + rowCount + '][qty]" class="form-control batch-qty" ' +
        'data-detail-id="' + detailId + '" step="0.001" min="0.001" required placeholder="0" ' +
        'value="' + sisaKebutuhan + '">' +
        '<span class="input-group-addon">' + uom + '</span>' +
        '</div>' +
        '</div>' +
        '</div>' +
        '<div class="col-md-1" style="padding-top:22px;">' +
        '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris">' +
        '<i class="fa fa-times"></i>' +
        '</button>' +
        '</div>' +
        '</div>' +
        '</div>';

    $('#batch-rows-' + detailId).append(newRow);

    var $newSelect = $('#batch-rows-' + detailId + ' .batch-row:last .batch-select-ajax');
    initBatchSelect2($newSelect, packagingTypeId, detailId, '');

    var removeBtns = $('#batch-rows-' + detailId + ' .btn-remove-batch-row');
    removeBtns.prop('disabled', false);
    updateTotalAlokasi(detailId);
});

// Remove batch row
$(document).on('click', '.btn-remove-batch-row', function() {
    var $row = $(this).closest('.batch-row');
    var $select = $row.find('.batch-select-ajax, .batch-select-cascade');
    var detailId = $select.data('detail-id') || $row.find('.batch-qty').data('detail-id');
    if ($select.data('select2')) $select.select2('destroy');
    $row.remove();
    var rows = $('#batch-rows-' + detailId + ' .batch-row');
    if (rows.length <= 1) {
        rows.find('.btn-remove-batch-row').prop('disabled', true);
    }
    reindexBatchRows(detailId);
    updateTotalAlokasi(detailId);
});

// ─── FORM SUBMIT: Alokasi ──────────────────────────────────────────────
$(document).on('submit', '.form-alokasi', function(e) {
    e.preventDefault();
    var $form = $(this);
    var detailId = $form.data('detail-id');
    var $submitBtn = $form.find('.btn-submit-alokasi');

    var valid = true;
    $form.find('.batch-select-ajax').each(function() {
        if (!$(this).val()) {
            valid = false;
            $(this).closest('.form-group').addClass('has-error');
        } else {
            $(this).closest('.form-group').removeClass('has-error');
        }
    });

    if (!valid) {
        Swal.fire({ icon: 'warning', title: 'Lengkapi Data', text: 'Pilih batch untuk semua baris.' });
        return;
    }

    $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

    $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: $form.serialize(),
        success: function(response) {
            $submitBtn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking');
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                html: response.message || 'Booking berhasil.',
                timer: 2000,
                showConfirmButton: true
            }).then(function() {
                location.reload();
            });
        },
        error: function(xhr) {
            $submitBtn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking');
            var msg = 'Terjadi kesalahan';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
        }
    });
});

// ─── MODAL ALOKASI: Show ────────────────────────────────────────────────
$(document).on('shown.bs.modal', '[id^="modal-alokasi-"]', function() {
    var $modal = $(this);
    var $form = $modal.find('.form-alokasi');
    var detailId = $form.data('detail-id');
    var packagingTypeId = $modal.find('.batch-select-ajax, .batch-select-cascade').first().data('packaging-type-id');
    var kebutuhan = parseFloat($form.data('qty-kebutuhan')) || 0;
    var uom = $form.data('uom') || '';
    var $firstRow = $modal.find('.batch-row:first');
    var $firstSelect = $firstRow.find('.batch-select-ajax, .batch-select-cascade').first();

    // Fetch all batches via cascade endpoint
    $.getJSON('{{ route("ppic.packaging-check.get-batches-cascade") }}', {
        packaging_type_id: packagingTypeId
    }, function(allBatches) {
        if (!allBatches || allBatches.length === 0) {
            // No cascade data — re-init AJAX Select2 for manual search
            if ($firstSelect.data('select2')) $firstSelect.select2('destroy');
            initBatchSelect2($firstSelect, packagingTypeId, detailId, '');
            return;
        }

        // Destroy AJAX Select2, will re-init with pre-populated options
        if ($firstSelect.data('select2')) $firstSelect.select2('destroy');

        var firstBatch = allBatches[0];

        // Build all options
        var optionsHtml = '';
        for (var j = 0; j < allBatches.length; j++) {
            var b = allBatches[j];
            var sel = parseInt(b.id) === parseInt(firstBatch.id) ? ' selected' : '';
            optionsHtml += '<option value="' + b.id + '"' + sel + '>' + batchOptionText(b) + '</option>';
        }
        $firstSelect.html(optionsHtml);

        // Re-init Select2 non-AJAX (searchable via pre-populated options)
        $firstSelect.select2({
            placeholder: '-- Pilih Batch --',
            allowClear: true,
            dropdownParent: $modal
        });

        // Auto-fill qty
        var qtyAvail = parseFloat(firstBatch.qty_available) || 0;
        var qtyToUse = Math.min(qtyAvail, kebutuhan);
        $firstRow.find('.batch-qty').val(qtyToUse > 0 ? qtyToUse : '');

        updateTotalAlokasi(detailId);

        if (kebutuhan > qtyAvail && qtyAvail > 0) {
            cascadeNextBatch(detailId, packagingTypeId, firstBatch.id, kebutuhan - qtyAvail, uom, $form);
        }
    });
});

// ─── MODAL ALOKASI: Hidden ─────────────────────────────────────────────
$(document).on('hidden.bs.modal', '[id^="modal-alokasi-"]', function() {
    var $modal = $(this);
    var $rows = $modal.find('.batch-row');
    $rows.not(':first').find('select').each(function() {
        if ($(this).data('select2')) $(this).select2('destroy');
    });
    $rows.not(':first').remove();
    var $firstSelect = $rows.first().find('.batch-select-ajax, .batch-select-cascade');
    if ($firstSelect.data('select2')) $firstSelect.select2('destroy');
    $firstSelect.val('').find('option:not(:first)').remove();
    $rows.first().find('.batch-qty').val('');
    $modal.find('.btn-remove-batch-row').prop('disabled', true);
    $modal.find('#alokasi-status-' + $modal.find('.form-alokasi').data('detail-id')).hide();
    updateTotalAlokasi($modal.find('.form-alokasi').data('detail-id'));
});

// ─── CANCEL BOOKING ─────────────────────────────────────────────────────
$(document).on('click', '.btn-batal-alokasi', function() {
    var $btn = $(this);
    var detailId = $btn.data('detail-id');
    var checkId = $btn.data('check-id');
    var url = $btn.data('url');

    Swal.fire({
        title: 'Batalkan Booking?',
        text: 'Semua alokasi untuk bahan ini akan dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Batalkan!',
        cancelButtonText: 'Batal'
    }).then(function(result) {
        if (result.isConfirmed) {
            $.ajax({
                url: url,
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    detail_id: detailId
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: true
                    }).then(function() {
                        location.reload();
                    });
                },
                error: function(xhr) {
                    var msg = 'Gagal membatalkan booking';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
                }
            });
        }
    });
});

// ─── FORM SUBMIT: Single PR ────────────────────────────────────────────
$(document).on('submit', '.form-ajukan-pr', function(e) {
    e.preventDefault();
    var $form = $(this);
    var $submitBtn = $form.find('.btn-submit-pr');

    $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengajukan...');

    $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: $form.serialize(),
        success: function(response) {
            $submitBtn.prop('disabled', false).html('<i class="fa fa-shopping-cart"></i> Ajukan ke Purchasing');
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                html: response.message,
                timer: 3000,
                showConfirmButton: true
            }).then(function() {
                location.reload();
            });
        },
        error: function(xhr) {
            $submitBtn.prop('disabled', false).html('<i class="fa fa-shopping-cart"></i> Ajukan ke Purchasing');
            var msg = 'Gagal mengajukan';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
        }
    });
});

// ─── BULK PR ───────────────────────────────────────────────────────────
$(document).on('change', '#check-all', function() {
    var checked = $(this).prop('checked');
    $('.check-detail').each(function() {
        $(this).prop('checked', checked);
    });
    updateBulkBar();
});

$(document).on('change', '.check-detail', function() {
    updateBulkBar();
    var total = $('.check-detail').length;
    var checked = $('.check-detail:checked').length;
    if (checked === total) {
        $('#check-all').prop('checked', true).prop('indeterminate', false);
    } else if (checked === 0) {
        $('#check-all').prop('checked', false).prop('indeterminate', false);
    } else {
        $('#check-all').prop('indeterminate', true);
    }
});

function updateBulkBar() {
    var submitCount = $('.check-detail:checked[data-action="submit"]').length;
    var cancelCount = $('.check-detail:checked[data-action="cancel"]').length;
    var cancelBookingCount = $('.check-detail:checked[data-action="cancel-booking"]').length;

    if (submitCount > 0) {
        $('#btn-bulk-ajukan').show();
        $('#submit-count').text(submitCount);
    } else {
        $('#btn-bulk-ajukan').hide();
    }

    if (cancelCount > 0) {
        $('#btn-bulk-cancel-pr').show();
        $('#cancel-count').text(cancelCount);
    } else {
        $('#btn-bulk-cancel-pr').hide();
    }

    if (cancelBookingCount > 0) {
        $('#btn-bulk-cancel-booking').show();
        $('#cancel-booking-count').text(cancelBookingCount);
    } else {
        $('#btn-bulk-cancel-booking').hide();
    }
}

$(document).on('click', '#btn-bulk-ajukan', function() {
    var items = [];
    $('.check-detail:checked[data-action="submit"]').each(function() {
        items.push({
            id: $(this).val(),
            nama: $(this).data('nama'),
            qty: $(this).data('qty'),
            supplier: $(this).data('supplier'),
            supplier_name: $(this).data('supplier-name'),
            required_date: $(this).data('required-date')
        });
    });

    if (items.length === 0) return;

    $('#bulk-modal-subtitle').text('(' + items.length + ' item)');
    var tbody = $('#bulk-items-tbody').empty();
    $.each(items, function(i, item) {
        tbody.append(
            '<tr>' +
            '<td>' + (i + 1) + '</td>' +
            '<td>' + item.nama + '</td>' +
            '<td>' + item.qty + '</td>' +
            '<td>' + (item.supplier_name || item.supplier || '-') + '</td>' +
            '</tr>'
        );
    });
    $('#modal-bulk-ajukan').modal('show');
});

$(document).on('click', '#btn-submit-bulk-pr', function() {
    var $btn = $(this);
    var detailIds = [];
    $('.check-detail:checked[data-action="submit"]').each(function() {
        detailIds.push($(this).val());
    });

    if (detailIds.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Tidak ada item', text: 'Pilih item yang akan diajukan.' });
        return;
    }

    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengajukan...');

    $.ajax({
        url: '{{ route("ppic.packaging-check.bulk-purchase-request", $check->id) }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            detail_ids: detailIds,
            required_date: $('#bulk-required-date').val(),
            note: $('#bulk-note').val()
        },
        success: function(response) {
            $btn.prop('disabled', false).html('<i class="fa fa-shopping-cart"></i> Ajukan Semua ke Purchasing');
            $('#modal-bulk-ajukan').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                html: response.message,
                timer: 3000,
                showConfirmButton: true
            }).then(function() {
                location.reload();
            });
        },
        error: function(xhr) {
            $btn.prop('disabled', false).html('<i class="fa fa-shopping-cart"></i> Ajukan Semua ke Purchasing');
            var msg = 'Gagal';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
        }
    });
});

// ─── BULK CANCEL PR ────────────────────────────────────────────────────
$(document).on('click', '#btn-bulk-cancel-pr', function() {
    var detailIds = [];
    $('.check-detail:checked[data-action="cancel"]').each(function() {
        detailIds.push($(this).val());
    });

    if (detailIds.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Tidak ada item', text: 'Pilih item yang sudah diajukan untuk dibatalkan.' });
        return;
    }

    Swal.fire({
        icon: 'question',
        title: 'Batalkan ' + detailIds.length + ' Pengajuan?',
        html: 'Semua PR item yang dipilih akan dihapus.<br><small class="text-muted">Item yang sudah memiliki PO tidak dapat dibatalkan.</small>',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonText: 'Tidak',
        confirmButtonText: 'Ya, Batalkan Semua'
    }).then(function(result) {
        if (!result.isConfirmed) return;

        var $btn = $('#btn-bulk-cancel-pr');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Membatalkan...');

        $.ajax({
            url: '{{ route("ppic.packaging-check.bulk-cancel-purchase-request", $check->id) }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                detail_ids: detailIds
            },
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    html: response.message,
                    timer: 3000,
                    showConfirmButton: true
                }).then(function() {
                    location.reload();
                });
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-times"></i> Batalkan Semua Terpilih');
                var msg = 'Gagal membatalkan.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            }
        });
    });
});

// ─── BULK CANCEL BOOKING ────────────────────────────────────────────
$(document).on('click', '#btn-bulk-cancel-booking', function() {
    var detailIds = [];
    $('.check-detail:checked[data-action="cancel-booking"]').each(function() {
        detailIds.push($(this).val());
    });

    if (detailIds.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Tidak ada item', text: 'Pilih item yang sudah dibooking untuk dibatalkan.' });
        return;
    }

    Swal.fire({
        icon: 'question',
        title: 'Batalkan ' + detailIds.length + ' Booking?',
        html: 'Booking yang dipilih akan dibatalkan dan stok dikembalikan.',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonText: 'Tidak',
        confirmButtonText: 'Ya, Batalkan Semua'
    }).then(function(result) {
        if (!result.isConfirmed) return;

        var $btn = $('#btn-bulk-cancel-booking');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Membatalkan...');

        $.ajax({
            url: '{{ route("ppic.packaging-check.bulk-cancel-booking", $check->id) }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                detail_ids: detailIds
            },
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    html: response.message,
                    timer: 3000,
                    showConfirmButton: true
                }).then(function() {
                    location.reload();
                });
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-undo"></i> Batalkan Booking');
                var msg = 'Gagal membatalkan booking.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            }
        });
    });
});

// ─── SUPPLIER MODAL ────────────────────────────────────────────────────
$(document).on('show.bs.modal', '[id^="modal-ubah-"]', function() {
    var $modal = $(this);
    var $select = $modal.find('select[name="supplier_id"]');
    var packagingTypeId = $modal.find('input[name="packaging_type_id"]').val();
    var currentSupplier = $select.data('current-supplier') || '';

    $select.select2({
        dropdownParent: $modal,
        placeholder: '-- Cari Supplier --',
        allowClear: true,
        width: '100%',
        ajax: {
            url: '{{ route("ppic.packaging-check.get-suppliers") }}',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return {
                    q: params.term || '',
                    packaging_type_id: packagingTypeId
                };
            },
            processResults: function(data) {
                return { results: data };
            },
            cache: true
        },
        minimumInputLength: 0,
        templateResult: function(data) {
            if (data.loading) return data.text;
            return data.text;
        },
        templateSelection: function(data) {
            return data.text || '-- Cari Supplier --';
        }
    });

    if (currentSupplier) {
        $.ajax({
            url: '{{ route("ppic.packaging-check.get-suppliers") }}',
            dataType: 'json',
            data: {
                q: '',
                packaging_type_id: packagingTypeId,
                selected_id: currentSupplier
            },
            success: function(data) {
                var selected = data.find(function(s) { return s.id == currentSupplier; });
                if (selected) {
                    var $option = new Option(selected.text, selected.id, true, true);
                    $select.append($option).trigger('change');
                }
            }
        });
    }
});

$(document).on('hidden.bs.modal', '[id^="modal-ubah-"]', function() {
    var $select = $(this).find('select[name="supplier_id"]');
    if ($select.data('select2')) {
        $select.select2('destroy');
    }
});

// ─── PR PROGRESS ───────────────────────────────────────────────────────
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
        url: '{{ route("ppic.packaging-check.get-pr-progress") }}',
        type: 'GET',
        data: { pr_item_id: prItemId },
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

// ─── BULK BOOKING ──────────────────────────────────────────────────────
var bulkBookingData = [];

$('#btn-bulk-booking').on('click', function() {
    var $modal = $('#modal-bulk-booking');
    var uomSymbol = 'unit';

    $('#bulk-booking-tbody').empty();
    $('#bulk-booking-items').hide();
    $('#btn-submit-bulk-booking').prop('disabled', true);
    bulkBookingData = [];

    var eligibleRows = [];
    $('table.table-bordered tbody tr').each(function() {
        var detailId = $(this).data('detail-id');
        if (!detailId) return;

        var statusCell = $(this).find('td:eq(6)');
        var statusText = statusCell.find('.label').text().trim();
        var actionCell = $(this).find('td:eq(8)');

        if (statusText === 'CUKUP' && actionCell.find('.btn-success').length > 0) {
            var nama = $(this).find('td:eq(2)').text().trim();
            var kebutuhanRaw = $(this).find('td:eq(4)').text().trim().split(' ')[0];
            var kebutuhan = parseFloat(kebutuhanRaw.replace(/\./g, '').replace(',', '.')) || 0;
            var sisaStokRaw = $(this).find('td:eq(5)').text().trim().split(' ')[0];
            var sisaStok = parseFloat(sisaStokRaw.replace(/\./g, '').replace(',', '.')) || 0;
            var packagingTypeId = null;

            var modalId = 'modal-alokasi-' + detailId;
            var $modalForm = $('#' + modalId).find('.form-alokasi');
            var $select = $modalForm.find('.batch-select-ajax');
            if ($select.length) {
                packagingTypeId = $select.data('packaging-type-id');
            }

            eligibleRows.push({
                detailId: detailId,
                nama: nama,
                kebutuhan: kebutuhan,
                sisaStok: sisaStok,
                packagingTypeId: packagingTypeId,
                uom: uomSymbol
            });
        }
    });

    if (eligibleRows.length === 0) {
        Swal.fire({
            icon: 'info',
            title: 'Tidak Ada',
            text: 'Tidak ada kemasan yang perlu dibooking.'
        });
        return;
    }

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

    $('#bulk-booking-subtitle').text('— ' + eligibleRows.length + ' kemasan');
    $('#bulk-booking-loading').hide();
    $('#bulk-booking-items').show();
    $modal.modal('show');

    var completed = 0;

    eligibleRows.forEach(function(row, index) {
        if (!row.packagingTypeId) {
            updateBulkRowPkg(index, null, 'TIDAK ADA DATA');
            completed++;
            checkBulkBookingCompletePkg(eligibleRows.length, completed);
            return;
        }

        $.ajax({
            url: '{{ route("ppic.packaging-check.get-batches-cascade") }}',
            data: { packaging_type_id: row.packagingTypeId },
            dataType: 'json',
            success: function(res) {
                var batches = res || [];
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
                        batch_text: b.batch_number,
                        batch_number: b.batch_number
                    });
                    sisa = parseFloat((sisa - take).toFixed(3));
                }

                if (selectedBatches.length > 0) {
                    var totalQty = selectedBatches.reduce(function(sum, b) { return sum + b.qty; }, 0);
                    var st = totalQty >= row.kebutuhan ? 'CUKUP' : 'KURANG';
                    updateBulkRowPkg(index, selectedBatches, st, row, uomSymbol);

                    bulkBookingData.push({
                        detail_id: row.detailId,
                        batches: selectedBatches.map(function(b) {
                            return { stock_id: b.stock_id, qty: b.qty };
                        })
                    });
                } else {
                    updateBulkRowPkg(index, null, 'TANPA STOK');
                }

                completed++;
                checkBulkBookingCompletePkg(eligibleRows.length, completed);
            },
            error: function() {
                updateBulkRowPkg(index, null, 'ERROR');
                completed++;
                checkBulkBookingCompletePkg(eligibleRows.length, completed);
            }
        });
    });
});

function updateBulkRowPkg(index, selectedBatches, status, row, uom) {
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

function checkBulkBookingCompletePkg(total, completed) {
    if (completed >= total && bulkBookingData.length > 0) {
        $('#btn-submit-bulk-booking').prop('disabled', false);
    }
}

$('#btn-submit-bulk-booking').on('click', function() {
    if (bulkBookingData.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian',
            text: 'Tidak ada kemasan yang bisa dibooking.'
        });
        return;
    }

    var keterangan = $('#bulk-booking-keterangan').val();
    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

    $.ajax({
        url: '{{ route("ppic.packaging-check.bulk-booking", $check->id) }}',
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

$('#modal-bulk-booking').on('hidden.bs.modal', function() {
    $('#btn-submit-bulk-booking').prop('disabled', false)
        .html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
    $('#bulk-booking-tbody').empty();
    $('#bulk-booking-loading').hide();
    $('#bulk-booking-items').hide();
    bulkBookingData = [];
});

// ─── BULK MODAL: reset on hidden ───────────────────────────────────────
$('#modal-bulk-ajukan').on('hidden.bs.modal', function() {
    $('#bulk-items-tbody').empty();
});

});
</script>