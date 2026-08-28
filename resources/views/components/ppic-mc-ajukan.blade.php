@props(['poItem'])
<div class="modal fade" id="modal-ajukan" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pengadaan: <strong id="ajukan-nama-title"></strong></h4>
            </div>
            <form id="form-ajukan" method="POST">
                @csrf
                <input type="hidden" name="detail_id" id="ajukan-detail-id">
                <input type="hidden" name="child_ingredient_id" id="ajukan-child-ingredient-id">
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i> Kekurangan: <strong id="ajukan-kekurangan-info"></strong>
                    </div>
                    <div class="form-group">
                        <label>Qty Pengajuan <span class="text-danger">*</span></label>
                        <input type="number" name="qty" id="ajukan-qty" class="form-control" step="0.001" min="0.001" required>
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <select name="supplier_id" id="ajukan-supplier" class="form-control">
                            <option value="">-- Pilih Supplier (Opsional) --</option>
                        </select>
                        <small class="text-muted">Pilih supplier jika sudah tahu supplier yang diinginkan</small>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                        <input type="date" name="required_date" class="form-control" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required>
                    </div>
                    <input type="hidden" name="submission_type" value="purchasing">
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="notes" class="form-control" rows="2">Pengajuan dari PPIC untuk Brand {{ $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : '-' }} Produk {{ $poItem->product ? $poItem->product->name : '-' }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="fa fa-paper-plane"></i> Ajukan Pembelian</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(document).on('click', '.btn-ajukan', function() {
        var id = $(this).data('detail-id');
        var childIngId = $(this).data('child-ingredient-id');
        var suppId = $(this).data('supplier-id');
        var qty = $(this).data('qty');
        var nama = $(this).data('nama');
        $('#ajukan-detail-id').val(id);
        $('#ajukan-child-ingredient-id').val(childIngId || '');
        $('#ajukan-nama-title').text(nama);
        $('#ajukan-kekurangan-info').text(formatNum(qty));
        $('#ajukan-qty').val(qty);

        var ingId = childIngId || $(this).closest('tr').data('ingredient-id');
        $('#ajukan-supplier').empty().append('<option value="">-- Pilih Supplier (Opsional) --</option>');
        if (ingId) {
            $.get('{{ route('ppic.material-check.get-suppliers', $data->id) }}', {
                ingredient_master_id: ingId
            }, function(res) {
                if (res.suppliers && res.suppliers.length) {
                    $.each(res.suppliers, function(i, s) {
                        $('#ajukan-supplier').append('<option value="' + s.id + '">' + s.text +
                            '</option>');
                    });
                    if (suppId) $('#ajukan-supplier').val(suppId);
                }
            });
        }

        $('#form-ajukan').attr('action',
            '{{ route('ppic.material-check.create-purchase-request', $data->id) }}');
        $('#modal-ajukan').modal('show');
    });

    $('#form-ajukan').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengajukan...');
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(res) {
                if (res.success) {
                    $('#modal-ajukan').modal('hide');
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
                    '<i class="fa fa-paper-plane"></i> Ajukan Pembelian');
            }
        });
    });

    $(document).on('click', '.btn-batalkan', function() {
        var id = $(this).data('detail-id');
        var childIngId = $(this).data('child-ingredient-id');
        var btn = $(this);
        Swal.fire({
            title: 'Batalkan Pengajuan?',
            text: 'Pengajuan pembelian untuk bahan ini akan dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dd4b39',
            confirmButtonText: 'Ya, Batalkan!',
            cancelButtonText: 'Batal',
            showLoaderOnConfirm: true,
            preConfirm: function() {
                return new Promise(function(resolve, reject) {
                    $.post('{{ route('ppic.material-check.cancel-purchase-request', $data->id) }}', {
                        _token: '{{ csrf_token() }}',
                        detail_id: id,
                        child_ingredient_id: childIngId || ''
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
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i>');
                Swal.fire('Berhasil', result.value.message, 'success');
                calculatePreview();
            }
        });
    });
</script>
@endpush
