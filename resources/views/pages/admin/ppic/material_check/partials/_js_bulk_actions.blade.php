@push('scripts')
<script>
    // ===== BULK PR =====
    $('#btn-bulk-pr').on('click', function() {
        if (!lastPreviewData || !lastPreviewData.details) {
            Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
            return;
        }
        var eligible = lastPreviewData.details.filter(function(d) {
            return d.status_ketersediaan === 'KURANG' && !d.pr_submitted;
        });
        if (eligible.length === 0) {
            Swal.fire('Info', 'Tidak ada item yang perlu diajukan pembelian.', 'info');
            return;
        }

        var tbody = $('#bulk-pr-tbody').empty();
        $.each(eligible, function(i, d) {
            var previewRow = $('#preview-tbody tr[data-detail-id="' + d.id + '"]');
            var suppId = previewRow.data('supplier-id') || '';
            var tr = $('<tr>');
            tr.append('<td>' + (i + 1) + '</td>');
            tr.append('<td><input type="hidden" name="items[' + i + '][detail_id]" value="' + d.id +
                '"><strong>' + d.nama_bahan + '</strong></td>');
            tr.append('<td>' + d.selisih_kekurangan_formatted + ' gr</td>');
            tr.append('<td><input type="number" name="items[' + i +
                '][qty]" class="form-control input-sm" value="' + d.selisih_kekurangan +
                '" step="0.001" min="0.001" style="width:120px;" required></td>');
            tr.append('<td><select name="items[' + i +
                '][supplier_id]" class="form-control input-sm bulk-pr-supplier" style="width:100%;" data-ing-master-id="' +
                (d.ingredient_master_id || '') + '" data-selected-supplier="' + suppId +
                '"><option value="">-- Pilih --</option></select></td>');
            tbody.append(tr);
        });

        $('#modal-bulk-pr').modal('show');
        $('.bulk-pr-supplier').each(function() {
            var sel = $(this);
            var ingMasterId = sel.data('ing-master-id');
            if (ingMasterId) {
                $.get('{{ route('ppic.material-check.get-suppliers', $data->id) }}', {
                    ingredient_master_id: ingMasterId
                }, function(res) {
                    if (res.suppliers) {
                        $.each(res.suppliers, function(j, s) {
                            sel.append('<option value="' + s.id + '">' + s.text +
                                '</option>');
                        });
                        var selected = sel.data('selected-supplier');
                        if (selected && res.suppliers.some(function(s) {
                                return s.id == selected;
                            })) {
                            sel.val(selected);
                        } else if (res.suppliers.length === 1) {
                            sel.val(res.suppliers[0].id);
                        }
                    }
                });
            }
        });
    });

    // ===== BULK BOOKING =====
    $('#btn-bulk-booking').on('click', function() {
        if (!lastPreviewData || !lastPreviewData.details) {
            Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
            return;
        }
        var eligible = lastPreviewData.details.filter(function(d) {
            return (d.status_ketersediaan === 'CUKUP' || d.status_ketersediaan === 'KURANG') && !d
                .is_unlimited && !d.is_booked && d.stok_gudang > 0;
        });
        if (eligible.length === 0) {
            Swal.fire('Info', 'Tidak ada item yang bisa dibooking.', 'info');
            return;
        }

        var uom = lastPreviewData.uom || 'gr';
        var tbody = $('#bulk-booking-tbody').empty();
        $.each(eligible, function(i, d) {
            var targetQty = (d.status_ketersediaan === 'CUKUP' && !d.is_partially_booked) ? parseFloat(d
                .qty_kebutuhan) : Math.min(parseFloat(d.selisih_kekurangan) || 0, parseFloat(d
                .stok_gudang) || 0);
            targetQty = parseFloat(targetQty.toFixed(3));
            var tr = $('<tr data-detail-id="' + d.id + '" data-ing-master-id="' + (d
                .ingredient_master_id || '') + '" data-qty-kebutuhan="' + targetQty + '">');
            tr.append('<td class="bulk-idx">' + (i + 1) + '</td>');
            tr.append('<td><strong>' + d.nama_bahan + '</strong></td>');
            tr.append('<td class="bulk-kebutuhan">' + formatNum(targetQty) + ' ' + uom + '</td>');
            tr.append(
                '<td class="bulk-batch-info"><span class="text-muted"><i class="fa fa-spinner fa-pulse"></i> Mencari batch...</span></td>'
                );
            tr.append('<td class="bulk-qty"></td>');
            tr.append('<td class="bulk-sisa"></td>');
            tr.append('<td class="bulk-status"><span class="label label-warning">Pending</span></td>');
            tbody.append(tr);
        });

        var modal = $('#modal-bulk-booking');
        modal.modal('show');
        $('#btn-submit-bulk-booking').prop('disabled', true);

        var idx = 0;
        var totalDetail = eligible.length;

        function cascadeNext() {
            if (idx >= totalDetail) {
                $('#bulk-booking-loading').hide();
                $('#btn-submit-bulk-booking').prop('disabled', false);
                return;
            }
            var row = tbody.find('tr').eq(idx);
            var detailId = row.data('detail-id');
            var ingMasterId = row.data('ing-master-id');
            var qtyKebutuhan = row.data('qty-kebutuhan');

            $.get('{{ route('ppic.material-check.get-batches-cascade') }}', {
                ingredient_master_id: ingMasterId
            }, function(res) {
                if (res.success === false || !res.batches || res.batches.length === 0) {
                    row.find('.bulk-batch-info').html(
                        '<span class="text-danger">Batch tidak tersedia</span>');
                    row.find('.bulk-status').html('<span class="label label-danger">Gagal</span>');
                    idx++;
                    cascadeNext();
                    return;
                }

                var allBatches = res.batches;
                var remaining = qtyKebutuhan;
                var dataBatches = [];
                var batchInfo = '';
                var totalTaken = 0;

                for (var bi = 0; bi < allBatches.length && remaining > 0; bi++) {
                    var b = allBatches[bi];
                    var avail = parseFloat(b.qty_available) || 0;
                    if (avail <= 0) continue;

                    var take = Math.min(avail, remaining);
                    take = parseFloat(take.toFixed(3));
                    if (take <= 0) continue;

                    if (dataBatches.length > 0) batchInfo += '<br>';
                    var bn = b.text.split(' —')[0];
                    batchInfo += '<small>' + bn + ' — ' + formatNum(take) + ' ' + uom + '</small>';
                    dataBatches.push({
                        stock_id: b.id,
                        qty: take
                    });
                    totalTaken += take;
                    remaining -= take;
                    remaining = parseFloat(remaining.toFixed(3));
                }

                row.find('.bulk-batch-info').html(batchInfo ||
                    '<span class="text-danger">Tidak ada batch</span>');
                row.find('.bulk-qty').text(formatNum(totalTaken) + ' ' + uom);

                var sisaStok = 0;
                if (dataBatches.length > 0) {
                    var lastStockId = dataBatches[dataBatches.length - 1].stock_id;
                    var lastBatch = null;
                    for (var bi = 0; bi < allBatches.length; bi++) {
                        if (parseInt(allBatches[bi].id) === parseInt(lastStockId)) {
                            lastBatch = allBatches[bi];
                            break;
                        }
                    }
                    if (lastBatch) {
                        var lastAvail = parseFloat(lastBatch.qty_available) || 0;
                        var lastTaken = dataBatches[dataBatches.length - 1].qty;
                        sisaStok = lastAvail - lastTaken;
                    }
                }

                if (remaining > 0) {
                    row.find('.bulk-sisa').html('<span class="text-warning">Kurang ' + formatNum(
                        remaining) + ' ' + uom + '</span>');
                    row.find('.bulk-status').html('<span class="label label-warning">Kurang</span>');
                } else {
                    row.find('.bulk-sisa').text(formatNum(sisaStok) + ' ' + uom);
                    row.find('.bulk-status').html('<span class="label label-success">Siap</span>');
                }
                row.data('batches', dataBatches);
            }).always(function() {
                idx++;
                cascadeNext();
            });
        }

        $('#bulk-booking-loading').show();
        cascadeNext();
    });

    // ===== BULK PR FORM SUBMIT =====
    $('#form-bulk-pr').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        $.ajax({
            url: '{{ route('ppic.material-check.bulk-purchase-request', $data->id) }}',
            method: 'POST',
            data: form.serialize(),
            success: function(res) {
                if (res.success) {
                    Swal.fire('Berhasil', res.message, 'success').then(function() {
                        $('#modal-bulk-pr').modal('hide');
                        calculatePreview();
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function(xhr) {
                var msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Ajukan Semua');
            }
        });
    });

    // ===== BULK BOOKING FORM SUBMIT =====
    $('#form-bulk-booking').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        var items = [];
        $('#bulk-booking-tbody tr').each(function() {
            var row = $(this);
            var batches = row.data('batches');
            var detailId = row.data('detail-id');
            if (batches && batches.length > 0) {
                items.push({
                    formula_detail_id: detailId,
                    batches: batches
                });
            }
        });

        if (items.length === 0) {
            Swal.fire('Info', 'Tidak ada item siap untuk dibooking.', 'info');
            btn.prop('disabled', false).html('<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
            return;
        }

        $.ajax({
            url: '{{ route('ppic.material-check.bulk-booking', $data->id) }}',
            method: 'POST',
            data: JSON.stringify({
                _token: '{{ csrf_token() }}',
                items: items,
                keterangan: form.find('[name="keterangan"]').val()
            }),
            contentType: 'application/json',
            success: function(res) {
                if (res.success) {
                    Swal.fire('Berhasil', res.message, 'success').then(function() {
                        $('#modal-bulk-booking').modal('hide');
                        calculatePreview();
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function(xhr) {
                var msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html(
                    '<i class="fa fa-bookmark"></i> Konfirmasi Booking Semua');
            }
        });
    });

    // ===== BULK CANCEL PR =====
    $('#btn-bulk-cancel-pr').on('click', function() {
        if (!lastPreviewData || !lastPreviewData.details) {
            Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
            return;
        }
        var eligible = lastPreviewData.details.filter(function(d) {
            return d.pr_submitted && !d.po_sent && d.status_ketersediaan !== 'CUKUP';
        });
        if (eligible.length === 0) {
            Swal.fire('Info', 'Tidak ada pengajuan yang bisa dibatalkan.', 'info');
            return;
        }

        var list = '<ul>';
        $.each(eligible, function(i, d) {
            list += '<li>' + d.nama_bahan + '</li>';
        });
        list += '</ul>';

        $('#bulk-cancel-title').html('<i class="fa fa-times"></i> Batalkan Pengajuan Pembelian');
        $('#bulk-cancel-info').html('<i class="fa fa-exclamation-triangle"></i> <strong>' + eligible.length +
            ' pengajuan</strong> berikut akan dibatalkan:');
        $('#bulk-cancel-items').html(list);
        $('#form-bulk-cancel').data('type', 'pr');
        $('#form-bulk-cancel').data('detail-ids', eligible.map(function(d) {
            return d.id;
        }));
        $('#btn-submit-bulk-cancel').html('<i class="fa fa-times"></i> Ya, Batalkan Semua');
        $('#modal-bulk-cancel').modal('show');
    });

    // ===== BULK CANCEL BOOKING =====
    $('#btn-bulk-cancel-booking').on('click', function() {
        if (!lastPreviewData || !lastPreviewData.details) {
            Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
            return;
        }
        var eligible = lastPreviewData.details.filter(function(d) {
            return d.booked_pending_qty > 0;
        });
        if (eligible.length === 0) {
            Swal.fire('Info', 'Tidak ada booking yang bisa dibatalkan.', 'info');
            return;
        }

        var list = '<ul>';
        $.each(eligible, function(i, d) {
            list += '<li>' + d.nama_bahan + '</li>';
        });
        list += '</ul>';

        $('#bulk-cancel-title').html('<i class="fa fa-unlock"></i> Batalkan Booking Massal');
        $('#bulk-cancel-info').html('<i class="fa fa-exclamation-triangle"></i> <strong>' + eligible.length +
            ' booking</strong> berikut akan dibatalkan dan stok dikembalikan ke gudang:');
        $('#bulk-cancel-items').html(list);
        $('#form-bulk-cancel').data('type', 'booking');
        $('#form-bulk-cancel').data('detail-ids', eligible.map(function(d) {
            return d.id;
        }));
        $('#btn-submit-bulk-cancel').html('<i class="fa fa-unlock"></i> Ya, Batalkan Booking');
        $('#modal-bulk-cancel').modal('show');
    });

    // ===== BULK CANCEL FORM SUBMIT =====
    $('#form-bulk-cancel').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var type = form.data('type');
        var detailIds = form.data('detail-ids');
        var btn = form.find('[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        var url = type === 'pr' ?
            '{{ route('ppic.material-check.bulk-cancel-purchase-request', $data->id) }}' :
            '{{ route('ppic.material-check.bulk-cancel-booking', $data->id) }}';

        $.ajax({
            url: url,
            method: 'POST',
            data: JSON.stringify({
                _token: '{{ csrf_token() }}',
                detail_ids: detailIds
            }),
            contentType: 'application/json',
            success: function(res) {
                if (res.success) {
                    Swal.fire('Berhasil', res.message, 'success').then(function() {
                        $('#modal-bulk-cancel').modal('hide');
                        calculatePreview();
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function(xhr) {
                var msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-times"></i> Ya, Batalkan Semua');
            }
        });
    });

    // ===== BULK KONFIRMASI GUDANG =====
    $('#btn-bulk-konfirmasi').on('click', function() {
        if (!lastPreviewData || !lastPreviewData.details) {
            Swal.fire('Info', 'Silakan hitung ulang preview terlebih dahulu.', 'info');
            return;
        }
        var eligible = lastPreviewData.details.filter(function(d) {
            return d.status_ketersediaan === 'KURANG';
        });
        if (eligible.length === 0) {
            Swal.fire('Info', 'Tidak ada item yang perlu dikonfirmasi ke gudang.', 'info');
            return;
        }

        var tbody = $('#bulk-konfirmasi-tbody').empty();
        $.each(eligible, function(i, d) {
            var statusTxt =
                '<span class="text-muted"><i class="fa fa-clock-o"></i> Belum dikonfirmasi</span>';
            if (d.action_requests && d.action_requests.total > 0) {
                statusTxt = '<span class="text-warning"><i class="fa fa-comment"></i> ' + d
                    .action_requests.total + ' pengajuan</span>';
            }
            var supplierName = d.supplier || '-';
            tbody.append('<tr>' +
                '<td>' + (i + 1) + '</td>' +
                '<td><input type="hidden" name="items[' + i + '][detail_id]" value="' +
                d.id + '"><input type="hidden" name="items[' + i + '][nama]" value="' +
                $('<span>').text(d.nama_bahan || '').html() +
                '"><input type="hidden" name="items[' + i + '][supplier]" value="' + $(
                    '<span>').text(supplierName).html() +
                '"><input type="hidden" name="items[' + i + '][qty]" value="' + d
                .selisih_kekurangan + '"><input type="hidden" name="items[' + i +
                '][qty_kebutuhan]" value="' + d.qty_kebutuhan +
                '"><input type="hidden" name="items[' + i +
                '][stok_tersedia]" value="' + d.stok_gudang + '"><strong>' + $('<span>')
                .text(d.nama_bahan || '').html() + '</strong></td>' +
                '<td>' + formatNum(d.selisih_kekurangan) + ' gr</td>' +
                '<td>' + statusTxt + '</td>' +
                '</tr>');
        });

        var $sel = $('#bulk-konfirmasi-receiver');
        $sel.empty().append('<option value="">-- Pilih Penerima --</option>');
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.select2('destroy');
        }
        $sel.select2({
            dropdownParent: $('#modal-bulk-konfirmasi'),
            placeholder: '-- Pilih Penerima --',
            minimumInputLength: 0,
            ajax: {
                url: '{{ route('discussion.users-by-division') }}',
                dataType: 'json',
                delay: 300,
                data: function(params) {
                    return {
                        division_code: 'WHS',
                        search: params.term,
                        page: params.page || 1
                    };
                },
                processResults: function(res) {
                    return {
                        results: res.results,
                        pagination: res.pagination
                    };
                },
                cache: true,
            },
        });

        $('#modal-bulk-konfirmasi').modal('show');
    });

    // ===== BULK KONFIRMASI FORM SUBMIT =====
    $('#form-bulk-konfirmasi').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $('#btn-submit-bulk-konfirmasi');
        var receiverId = $('#bulk-konfirmasi-receiver').val();
        if (!receiverId) {
            Swal.fire('Peringatan', 'Pilih penerima terlebih dahulu', 'warning');
            return;
        }

        var items = [];
        $form.find('input[name^="items"]').each(function() {
            var name = $(this).attr('name');
            var match = name.match(/items\[(\d+)\]\[(\w+)\]/);
            if (match) {
                var idx = match[1];
                var key = match[2];
                if (!items[idx]) items[idx] = {};
                items[idx][key] = $(this).val();
            }
        });
        items = items.filter(Boolean);

        if (items.length === 0) {
            Swal.fire('Peringatan', 'Tidak ada item yang dipilih.', 'warning');
            return;
        }

        var notesTemplate = $('#bulk-konfirmasi-notes-template').val();

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

        var sent = 0;
        var errors = 0;
        var sendNext = function(i) {
            if (i >= items.length) {
                var msg = sent + ' pesan berhasil dikirim';
                if (errors > 0) msg += ', ' + errors + ' gagal';
                Swal.fire(sent > 0 ? 'Berhasil' : 'Gagal', msg, sent > 0 ? 'success' : 'error');
                $btn.prop('disabled', false).html(
                    '<i class="fa fa-paper-plane"></i> Kirim Semua');
                if (sent > 0) {
                    $('#modal-bulk-konfirmasi').modal('hide');
                }
                return;
            }
            var item = items[i];
            var notes = notesTemplate
                .replace(/\{nama_bahan\}/g, item.nama)
                .replace(/\{supplier\}/g, item.supplier || '-')
                .replace(/\{qty_kebutuhan\}/g, formatNum(parseFloat(item.qty_kebutuhan)))
                .replace(/\{qty\}/g, formatNum(parseFloat(item.qty)))
                .replace(/\{stok_tersedia\}/g, formatNum(parseFloat(item.stok_tersedia)));

            $.ajax({
                url: '{{ route('discussion.action-request.send') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    receiver_id: receiverId,
                    context_type: '{{ addslashes(get_class($data)) }}',
                    context_id: '{{ $data->id }}',
                    action_type: 'warehouse_material_check',
                    notes: notes,
                    detail_id: item.detail_id,
                    qty_kebutuhan: item.qty,
                    prod_display: $('#konfirmasi-prod-display').val(),
                    po_number: $('#konfirmasi-po').val(),
                    silent: i < items.length - 1 ? 1 : 0,
                },
                success: function(res) {
                    if (res.success) sent++;
                    else errors++;
                },
                error: function() {
                    errors++;
                },
                complete: function() {
                    sendNext(i + 1);
                },
            });
        };
        sendNext(0);
    });
</script>
@endpush
