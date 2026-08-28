@push('scripts')
<script>
    // ===== BOOKING (multi-batch alokasi) =====
    var bookingIngredientId = null;
    var bookingKebutuhan = 0;

    function updateBookingTotal() {
        var total = 0;
        $('#booking-batch-rows .batch-qty').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        var kebutuhan = bookingKebutuhan;
        var sisa = parseFloat((kebutuhan - total).toFixed(3));
        $('#booking-total-alokasi').text(total.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3
        }));

        var $status = $('#booking-status');
        if (total === 0) {
            $status.html('').hide();
        } else if (sisa > 0) {
            $status.html(
                '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Masih kurang <strong>' +
                sisa.toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 3
                }) +
                '</strong> — tambah batch lain</span>'
            ).show();
        } else if (sisa < 0) {
            $status.html(
                '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> Kelebihan <strong>' +
                Math.abs(sisa).toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 3
                }) +
                '</strong></span>'
            ).show();
        } else {
            $status.html(
                '<span class="text-success"><i class="fa fa-check-circle"></i> Tepat sesuai kebutuhan <strong>' +
                kebutuhan.toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 3
                }) + '</strong></span>'
            ).show();
        }
    }

    function updateBatchHint($row, qtyAvail, qtyInput, uom) {
        var $hint = $row.find('.batch-qty-hint');
        if (!qtyAvail) {
            $hint.html('');
            return;
        }
        var sisa = parseFloat((qtyAvail - qtyInput).toFixed(3));
        if (sisa < 0) {
            $hint.html(
                '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> Melebihi stok batch! Sisa stok: <strong>0 ' +
                uom + '</strong></span>');
        } else {
            $hint.html('<span class="text-muted"><i class="fa fa-cubes"></i> Sisa stok: <strong>' + sisa.toLocaleString(
                'id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 3
                }) + ' ' + uom + '</strong></span>');
        }
    }

    function reindexBookingRows() {
        $('#booking-batch-rows .batch-row').each(function(i) {
            $(this).find('[name^="batches["]').each(function() {
                $(this).attr('name', $(this).attr('name').replace(/batches\[\d+\]/, 'batches[' + i +
                    ']'));
            });
            $(this).find('.batch-select-ajax').attr('data-row-idx', i);
            var isOnly = $('#booking-batch-rows .batch-row').length === 1;
            $(this).find('.btn-remove-batch-row').prop('disabled', isOnly);
        });
    }

    function getSisaBooking() {
        var total = 0;
        $('#booking-batch-rows .batch-qty').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        return Math.max(0, parseFloat((bookingKebutuhan - total).toFixed(3)));
    }

    function cascadeNextBooking(afterStockId) {
        $.ajax({
            url: '{{ route('ppic.material-check.get-batches-cascade') }}',
            data: {
                ingredient_master_id: bookingIngredientId
            },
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
                var rowCount = $('#booking-batch-rows .batch-row').length;
                var uomSymbol = $('#form-booking').data('uom') || '';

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
                    '<select name="batches[' + rowCount +
                    '][stock_id]" class="form-control batch-select-cascade" required>' +
                    optionsHtml +
                    '</select></div></div>' +
                    '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                    '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                    '<div class="input-group">' +
                    '<input type="number" name="batches[' + rowCount +
                    '][qty]" class="form-control batch-qty" step="0.001" min="0.001" required placeholder="0" value="">' +
                    '<span class="input-group-addon">' + uomSymbol + '</span></div></div>' +
                    '<div class="col-md-1" style="padding-top:22px;">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris"><i class="fa fa-times"></i></button></div></div></div>';

                $('#booking-batch-rows').append(html);
                $('#booking-batch-rows .btn-remove-batch-row').prop('disabled', false);
                reindexBookingRows();

                var $newSelect = $('#booking-batch-rows .batch-row:last .batch-select-cascade');
                if ($newSelect.data('select2')) $newSelect.select2('destroy');
                $newSelect.select2({
                    placeholder: '-- Pilih Batch --',
                    allowClear: true,
                    dropdownParent: $('#modal-booking')
                });

                var $newRow = $('#booking-batch-rows .batch-row:last');
                var $newQty = $newRow.find('.batch-qty');
                var newAvail = parseFloat(nextBatch.qty_available) || 0;
                var totalLain = 0;
                $('#form-booking').find('.batch-qty').not($newQty).each(function() {
                    totalLain += parseFloat($(this).val()) || 0;
                });
                var sisa = Math.max(0, parseFloat((bookingKebutuhan - totalLain).toFixed(3)));

                $newRow.attr('data-qty-available', newAvail);
                var autoQty = Math.min(newAvail, sisa);
                autoQty = parseFloat(autoQty.toFixed(3));
                $newQty.val(autoQty > 0 ? autoQty : '');
                updateBatchHint($newRow, newAvail, autoQty, uomSymbol);
                updateBookingTotal();

                if (newAvail > 0 && sisa > newAvail) {
                    cascadeNextBooking(nextBatch.id);
                }
            }
        });
    }

    function initBookingSelect2($select, selectedStockId) {
        if ($select.data('select2')) $select.select2('destroy');
        $select.select2({
            ajax: {
                url: '{{ route('ppic.material-check.get-batches') }}',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return {
                        ingredient_master_id: bookingIngredientId,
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
                if (data.is_empty) return $('<span style="color:#a94442;"><i class="fa fa-ban"></i> ' + data
                    .text + '</span>');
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
            var data = e.params.data;
            var qtyAvail = parseFloat(data.qty_available) || 0;
            var $row = $(this).closest('.batch-row');
            var $qtyInput = $row.find('.batch-qty');
            var uom = $('#form-booking').data('uom') || '';

            $row.attr('data-qty-available', qtyAvail);

            var totalLain = 0;
            $('#form-booking').find('.batch-qty').not($qtyInput).each(function() {
                totalLain += parseFloat($(this).val()) || 0;
            });
            var sisa = Math.max(0, parseFloat((bookingKebutuhan - totalLain).toFixed(3)));

            var autoQty = Math.min(qtyAvail, sisa);
            autoQty = parseFloat(autoQty.toFixed(3));
            $qtyInput.val(autoQty > 0 ? autoQty : '');

            updateBatchHint($row, qtyAvail, autoQty, uom);
            updateBookingTotal();

            if (qtyAvail > 0 && sisa > qtyAvail) {
                cascadeNextBooking(data.id);
            }
        }).on('select2:clear', function() {
            var $row = $(this).closest('.batch-row');
            $row.removeAttr('data-qty-available');
            $row.find('.batch-qty').val('');
            $row.find('.batch-qty-hint').html('');
            updateBookingTotal();
        });
    }

    $(document).on('click', '.btn-booking', function() {
        var detailId = $(this).data('detail-id');
        var row = $(this).closest('tr');
        var nama = row.find('strong').first().text().trim();
        bookingIngredientId = row.data('ingredient-id');
        bookingKebutuhan = parseFloat(row.find('.col-kebutuhan').text().replace(/\./g, '').replace(',', '.')) ||
            0;
        var btnMax = parseFloat($(this).data('max'));
        if (!isNaN(btnMax) && btnMax > 0) {
            bookingKebutuhan = Math.min(bookingKebutuhan, btnMax);
        }
        var stok;
        var btnStok = parseFloat($(this).data('stok'));
        if (!isNaN(btnStok)) {
            stok = btnStok;
        } else {
            var stokText = row.find('.col-stok').text().replace(/[^\d,]/g, '').replace(',', '.');
            stok = parseFloat(stokText) || 0;
        }
        var uom = row.data('uom') || '';

        $('#booking-nama-title').text(nama);
        $('#booking-detail-id').val(detailId);
        $('#booking-kebutuhan-info').text(formatNum(bookingKebutuhan));
        $('#booking-sisa-stok-info').text(formatNum(stok));
        $('#booking-total-alokasi').text('0');
        $('#booking-status').html('').hide();
        $('#form-booking').data('qty-kebutuhan', bookingKebutuhan);
        $('#form-booking').data('uom', uom);
        $('.uom-label').text(uom);

        var produk = $('#form-booking').data('produk') || '';
        $('#form-booking').find('textarea[name="keterangan"]').val('Booking dari PPIC untuk ' + produk);

        $('#booking-batch-rows').html(
            '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
            '<div class="row"><div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
            '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
            '<select class="form-control batch-select-ajax" name="batches[0][stock_id]" data-row-idx="0" required>' +
            '<option value="">-- Pilih Batch --</option></select></div></div>' +
            '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
            '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
            '<div class="input-group">' +
            '<input type="number" class="form-control batch-qty" name="batches[0][qty]" step="0.001" min="0.001" required placeholder="0">' +
            '<span class="input-group-addon">' + uom + '</span></div>' +
            '<small class="batch-qty-hint" style="font-size:11px;"></small></div></div>' +
            '<div class="col-md-1" style="padding-top:22px;">' +
            '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" disabled><i class="fa fa-times"></i></button>' +
            '</div></div></div>'
        );

        $('#modal-booking').modal('show');
    });

    $('#modal-booking').on('shown.bs.modal', function() {
        var $modal = $(this);
        var $select = $('#booking-batch-rows .batch-row:first .batch-select-ajax');
        var $firstRow = $('#booking-batch-rows .batch-row:first');
        var $qtyInput = $firstRow.find('.batch-qty');
        var uom = $('#form-booking').data('uom') || '';

        $.ajax({
            url: '{{ route('ppic.material-check.get-batches-cascade') }}',
            data: {
                ingredient_master_id: bookingIngredientId
            },
            dataType: 'json',
            success: function(res) {
                if (!res.batches || res.batches.length === 0) return;

                var allBatches = res.batches;
                var firstBatch = allBatches[0];

                if ($select.data('select2')) $select.select2('destroy');

                var optionsHtml = '';
                for (var j = 0; j < allBatches.length; j++) {
                    var b = allBatches[j];
                    var sel = parseInt(b.id) === parseInt(firstBatch.id) ? ' selected' : '';
                    optionsHtml += '<option value="' + b.id + '"' + sel + '>' + b.text +
                    '</option>';
                }
                $select.html(optionsHtml);

                $select.select2({
                    placeholder: '-- Pilih Batch --',
                    allowClear: true,
                    dropdownParent: $modal
                });

                var firstAvail = parseFloat(firstBatch.qty_available) || 0;
                var autoQty = Math.min(firstAvail, bookingKebutuhan);
                autoQty = parseFloat(autoQty.toFixed(3));
                $firstRow.attr('data-qty-available', firstAvail);
                $qtyInput.val(autoQty > 0 ? autoQty : '');
                updateBatchHint($firstRow, firstAvail, autoQty, uom);
                updateBookingTotal();

                if (firstAvail > 0 && bookingKebutuhan > firstAvail) {
                    cascadeNextBooking(firstBatch.id);
                }
            }
        });
    });

    $('#modal-booking').on('hidden.bs.modal', function() {
        $('#booking-batch-rows .batch-row select').each(function() {
            if ($(this).data('select2')) $(this).select2('destroy');
        });
        $('#form-booking')[0].reset();
        $('#booking-batch-rows').html(
            '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
            '<div class="row"><div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
            '<select class="form-control batch-select-ajax" name="batches[0][stock_id]" data-row-idx="0">' +
            '<option value="">-- Pilih Batch --</option></select></div></div>' +
            '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
            '<div class="input-group">' +
            '<input type="number" class="form-control batch-qty" name="batches[0][qty]" step="0.001" min="0.001" placeholder="0">' +
            '<span class="input-group-addon uom-label"></span></div>' +
            '<small class="batch-qty-hint" style="font-size:11px;"></small></div></div>' +
            '<div class="col-md-1" style="padding-top:22px;">' +
            '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" disabled><i class="fa fa-times"></i></button>' +
            '</div></div></div>'
        );
        $('#booking-total-alokasi').text('0');
        $('#booking-status').html('').hide();
    });

    $(document).on('click', '.btn-add-batch-row', function() {
        var rowCount = $('#booking-batch-rows .batch-row').length;
        var uomSymbol = $('#form-booking').data('uom') || '';
        var sisaQty = getSisaBooking();

        var html =
            '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
            '<div class="row"><div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
            '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
            '<select name="batches[' + rowCount +
            '][stock_id]" class="form-control batch-select-ajax" data-row-idx="' + rowCount + '" required>' +
            '<option value="">-- Pilih Batch --</option></select></div></div>' +
            '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
            '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
            '<div class="input-group">' +
            '<input type="number" name="batches[' + rowCount +
            '][qty]" class="form-control batch-qty" step="0.001" min="0.001" required placeholder="0" value="' +
            (sisaQty > 0 ? sisaQty : '') + '">' +
            '<span class="input-group-addon">' + uomSymbol + '</span></div>' +
            '<small class="text-info batch-qty-hint" style="font-size:11px;">' + (sisaQty > 0 ?
                '<i class="fa fa-info-circle"></i> Sisa kebutuhan: ' + sisaQty.toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 3
                }) + ' ' + uomSymbol : '') + '</small></div></div>' +
            '<div class="col-md-1" style="padding-top:22px;">' +
            '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris"><i class="fa fa-times"></i></button></div></div></div>';

        $('#booking-batch-rows').append(html);
        var $newSelect = $('#booking-batch-rows .batch-row:last .batch-select-ajax');
        initBookingSelect2($newSelect);
        $('#booking-batch-rows .btn-remove-batch-row').prop('disabled', false);
        updateBookingTotal();
    });

    $(document).on('click', '.btn-remove-batch-row', function() {
        var $row = $(this).closest('.batch-row');
        $row.find('select').each(function() {
            if ($(this).data('select2')) $(this).select2('destroy');
        });
        $row.remove();
        reindexBookingRows();
        updateBookingTotal();
        if ($('#booking-batch-rows .batch-row').length === 1) {
            $('#booking-batch-rows .btn-remove-batch-row').prop('disabled', true);
        }
    });

    $(document).on('input change', '.batch-qty', function() {
        var $row = $(this).closest('.batch-row');
        var qtyAvail = parseFloat($row.attr('data-qty-available')) || 0;
        var qtyInput = parseFloat($(this).val()) || 0;
        var uom = $('#form-booking').data('uom') || '';
        if (qtyAvail > 0) updateBatchHint($row, qtyAvail, qtyInput, uom);
        updateBookingTotal();
    });

    $('#form-booking').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');

        var allValid = true;
        form.find('.batch-select-ajax, .batch-select-cascade').each(function() {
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

        var formData = form.serialize();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Booking...');
        $.ajax({
            url: '{{ route('ppic.material-check.booking-multi', $data->id) }}',
            method: 'POST',
            data: formData,
            success: function(res) {
                if (res.success) {
                    $('#modal-booking').modal('hide');
                    Swal.fire('Berhasil', res.message, 'success');
                    calculatePreview();
                }
            },
            error: function(xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html(
                    '<i class="fa fa-bookmark"></i> Konfirmasi Booking');
            }
        });
    });

    $(document).on('click', '.btn-batal-booking', function() {
        var id = $(this).data('detail-id');
        Swal.fire({
            title: 'Batalkan Booking?',
            text: 'Booking untuk bahan ini akan dibatalkan dan stok dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dd4b39',
            confirmButtonText: 'Ya, Batalkan!',
            cancelButtonText: 'Batal',
            showLoaderOnConfirm: true,
            preConfirm: function() {
                return new Promise(function(resolve, reject) {
                    $.post('{{ route('ppic.material-check.cancel-booking', $data->id) }}', {
                        _token: '{{ csrf_token() }}',
                        formula_detail_id: id
                    }, function(res) {
                        resolve(res);
                    }).fail(function(xhr) {
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr
                            .responseJSON.message;
                        Swal.showValidationMessage(msg);
                        reject(msg);
                    });
                });
            },
            allowOutsideClick: function() {
                return !Swal.isLoading();
            }
        }).then(function(result) {
            if (result.isConfirmed && result.value && result.value.success) {
                Swal.fire('Berhasil', result.value.message, 'success');
                calculatePreview();
            }
        });
    });
</script>
@endpush
