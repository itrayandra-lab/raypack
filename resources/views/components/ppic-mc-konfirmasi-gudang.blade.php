@props(['poItem', 'po' => null])
@php
    $_brandN = $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-';
    $_prodN = $poItem->product ? $poItem->product->name : '-';
    $_poN = $po ? $po->po_number : '-';
    $_prodDisplayModal = $_brandN . ' ' . $_prodN;
@endphp
<div class="modal fade" id="modal-konfirmasi-gudang" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-comments text-info"></i> Konfirmasi ke Gudang</h4>
            </div>
            <form id="form-konfirmasi-gudang" method="POST">
                @csrf
                <input type="hidden" name="detail_id" id="konfirmasi-detail-id">
                <input type="hidden" name="qty_kebutuhan" id="konfirmasi-qty-hidden">
                <input type="hidden" name="prod_display" id="konfirmasi-prod-display" value="{{ $_prodDisplayModal }}">
                <input type="hidden" name="po_number" id="konfirmasi-po" value="{{ $_poN }}">
                <div class="modal-body">
                    <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                        <tr><th style="width:30%;">Produk</th><td>{{ $_prodDisplayModal }}</td></tr>
                        <tr><th>PO Produksi</th><td>{{ $_poN }}</td></tr>
                        <tr><th>Bahan</th><td><strong id="konfirmasi-nama-bahan"></strong></td></tr>
                        <tr><th>Kebutuhan</th><td id="konfirmasi-qty"></td></tr>
                    </table>
                    <div id="konfirmasi-status" style="display:none;margin-bottom:8px;"></div>
                    <div class="form-group">
                        <label>Kirim ke <span class="text-danger">*</span></label>
                        <select name="receiver_id" id="konfirmasi-receiver" class="form-control" required>
                            <option value="">-- Pilih Penerima --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pesan <span class="text-danger">*</span></label>
                        <textarea name="notes" class="form-control" rows="3" required placeholder="Tanyakan ketersediaan bahan..." id="konfirmasi-notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info"><i class="fa fa-paper-plane"></i> Kirim</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(document).on('click', '.btn-konfirmasi-gudang', function() {
        var id = $(this).data('detail-id');
        var nama = $(this).data('nama');
        var qty = $(this).data('qty');
        var qtyKebutuhan = $(this).data('qty-kebutuhan');
        var stokTersedia = $(this).data('stok-tersedia');
        var supplier = $(this).data('supplier') || '-';
        $('#konfirmasi-detail-id').val(id);
        $('#konfirmasi-nama-bahan').text(nama);
        $('#konfirmasi-qty').text(formatNum(qty) + ' gr');
        $('#konfirmasi-qty-hidden').val(qty);
        $('#konfirmasi-notes').val('Mohon cek ketersediaan bahan berikut:\n\n*Bahan:* ' + nama +
            '\n*Supplier:* ' + supplier + '\n*Kebutuhan:* ' + formatNum(qtyKebutuhan) +
            ' gr\n*Kekurangan:* ' + formatNum(qty) + ' gr\n*Stok tersedia saat ini:* ' + formatNum(
                stokTersedia) +
            ' gr\n*Produk:* {{ $_prodDisplayModal }}\n*PO:* {{ $_poN }}\n\nTolong cek segera.');

        var $sel = $('#konfirmasi-receiver');
        $sel.empty().append('<option value="">-- Pilih Penerima --</option>');
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.select2('destroy');
        }
        $sel.select2({
            dropdownParent: $('#modal-konfirmasi-gudang'),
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

        var $statusEl = $('#konfirmasi-status');
        $statusEl.hide().empty();
        $.get('{{ route('discussion.action-request.status') }}', {
            context_type: '{{ addslashes(get_class($data)) }}',
            context_id: '{{ $data->id }}',
            detail_id: id,
        }, function(res) {
            if (res.actions && res.actions.length) {
                var html =
                    '<div style="border:1px solid #ddd;border-radius:4px;padding:8px;margin-bottom:8px;font-size:12px;background:#f9f9f9;">' +
                    '<div style="font-weight:700;margin-bottom:4px;"><i class="fa fa-history"></i> Riwayat Pengajuan</div>';
                $.each(res.actions, function(i, a) {
                    var label, color;
                    if (a.status === 'pending') {
                        label = '⏳ Menunggu konfirmasi';
                        color = '#f39c12';
                    } else if (a.status === 'approved') {
                        label = '✅ Ada';
                        color = '#27ae60';
                    } else if (a.status === 'rejected') {
                        label = '❌ Tidak Ada';
                        color = '#e74c3c';
                    } else {
                        label = '🚫 Dibatalkan';
                        color = '#999';
                    }
                    html += '<div style="border-left:3px solid ' + color +
                        ';padding:4px 8px;margin-bottom:4px;background:#fff;border-radius:2px;">' +
                        '<div style="font-weight:600;color:' + color + ';">' + label +
                        '</div>' +
                        '<div style="color:#666;">oleh ' + $('<span>').text(a.requester_name ||
                            '').html() + ' • ' + a.created_at + '</div>' +
                        (a.keterangan ?
                            '<div style="color:#555;font-size:11px;white-space:normal;"><b>Keterangan:</b> ' +
                            $('<span>').text(a.keterangan).html() + '</div>' : '') +
                        (a.resolved_by_name ?
                            '<div style="color:#666;font-size:11px;">Direspon oleh ' + $(
                                '<span>').text(a.resolved_by_name).html() + (a.resolved_at ?
                                ' • ' + a.resolved_at : '') + '</div>' : '') +
                        '</div>';
                });
                html += '</div>';
                $statusEl.html(html).show();
            }
        });
        $('#modal-konfirmasi-gudang').modal('show');
    });

    $('#form-konfirmasi-gudang').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

        var receiverId = $('#konfirmasi-receiver').val();
        if (!receiverId) {
            Swal.fire('Peringatan', 'Pilih penerima terlebih dahulu', 'warning');
            btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim');
            return;
        }

        $.ajax({
            url: '{{ route('discussion.action-request.send') }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                receiver_id: receiverId,
                context_type: '{{ addslashes(get_class($data)) }}',
                context_id: '{{ $data->id }}',
                action_type: 'warehouse_material_check',
                notes: form.find('textarea[name="notes"]').val(),
                detail_id: $('#konfirmasi-detail-id').val(),
                qty_kebutuhan: $('#konfirmasi-qty-hidden').val(),
                prod_display: $('#konfirmasi-prod-display').val(),
                po_number: $('#konfirmasi-po').val(),
            },
            success: function(res) {
                if (res.success) {
                    $('#modal-konfirmasi-gudang').modal('hide');
                    Swal.fire('Berhasil', 'Pesan berhasil dikirim ke gudang', 'success');
                }
            },
            error: function(xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim');
            },
        });
    });
</script>
@endpush
