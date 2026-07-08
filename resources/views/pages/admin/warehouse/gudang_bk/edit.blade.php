@extends('layouts.admin.app')
@section('title', 'Edit Stok Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Edit Stok: <strong>{{ $stock->batch_number }}</strong></h3>
            </div>
            <div class="panel-body">

                <form id="form-edit-stock" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{-- Row 0: Batch Number (editable) --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Batch Number <span class="text-danger">*</span></label>
                                <input type="text" name="batch_number" class="form-control"
                                       value="{{ $stock->batch_number }}" required>
                            </div>
                        </div>
                    </div>

                    {{-- Row 1: Bahan Pengemas | UOM | Supplier --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Bahan Pengemas <span class="text-danger">*</span></label>
                                <select name="item_id" id="item_id" class="form-control select2" required>
                                    <option value="">-- Pilih Bahan Pengemas --</option>
                                    @foreach($items as $item)
                                        @php
                                            $parts = [];
                                            if ($item->product && $item->product->brand) {
                                                $parts[] = strtolower($item->product->brand->brand_name);
                                            }
                                            $parts[] = strtolower($item->package_name);
                                            if ($item->product) {
                                                $parts[] = strtolower($item->product->name);
                                            }
                                            if ($item->netto && $item->uom) {
                                                $netto = $item->netto;
                                                if (floor($netto) == $netto) $netto = (int)$netto;
                                                $parts[] = $netto . ' ' . $item->uom->symbol;
                                            }
                                            if ($item->supplier) {
                                                $parts[] = strtolower($item->supplier->supplier_name);
                                            }
                                            $display = implode(' ', $parts);
                                        @endphp
                                        <option value="{{ $item->id }}" {{ $stock->item_id == $item->id ? 'selected' : '' }}>
                                            {{ $display }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Satuan (UOM) <span class="text-danger">*</span></label>
                                <select name="uom_id" id="uom_id" class="form-control select2" disabled>
                                    <option value="">-- Pilih Bahan Pengemas Dulu --</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}" data-symbol="{{ $uom->symbol }}" {{ $stock->uom_id == $uom->id ? 'selected' : '' }}>
                                            {{ $uom->name }} ({{ $uom->symbol }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="supplier_id" class="form-control" disabled>
                                    <option value="">-- Pilih Bahan Pengemas Dulu --</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}" {{ $stock->supplier_id == $sup->id ? 'selected' : '' }}>
                                            {{ $sup->supplier_name ?? $sup->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="supplier_id" id="supplier_id_hidden" value="{{ $stock->supplier_id }}">
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: [Gudang hidden] | Tanggal Masuk | Tanggal Kedaluwarsa --}}
                    <div class="row">
                        <div class="col-md-4" style="display:none">
                            <div class="form-group">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control select2" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}" {{ $stock->warehouse_id == $wh->id ? 'selected' : '' }}>
                                            {{ $wh->wh_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control"
                                       value="{{ $stock->date_in?->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Kedaluwarsa</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="{{ $stock->expiry_date?->format('Y-m-d') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Row 3: Qty fields (bisa diedit) --}}
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty Total <span class="text-danger">*</span></label>
                                <input type="number" name="qty_total" class="form-control"
                                       value="{{ $stock->getRawOriginal('qty_total') + 0 }}" step="0.001" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty Tersedia</label>
                                <input type="number" name="qty_available" class="form-control"
                                       value="{{ $stock->getRawOriginal('qty_available') + 0 }}" step="0.001" min="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Qty Reserved (Booking)</label>
                                <input type="number" name="qty_reserved" class="form-control"
                                       value="{{ $stock->getRawOriginal('qty_reserved') + 0 }}" step="0.001" min="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Satuan</label>
                                <input type="text" class="form-control" readonly
                                       value="{{ $stock->originalUom ? $stock->originalUom->symbol : ($stock->uom ? $stock->uom->symbol : '-') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Row 4: Referensi PO | Upload COA | Catatan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Referensi PO</label>
                                <input type="text" name="po_reference" class="form-control"
                                       value="{{ $stock->po_reference }}" placeholder="No. PO (opsional)">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Upload COA Baru</label>
                                <input type="file" name="coa_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                <span class="help-block text-muted">
                                    @if($stock->coa && $stock->coa->file_path)
                                        <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank">
                                            <i class="fa fa-file-pdf-o"></i> COA Saat Ini
                                        </a>
                                    @else
                                        Belum ada COA
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="note" class="form-control" rows="3" placeholder="Catatan tambahan...">{{ $stock->note }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    {{-- Sibling Batches --}}
                    @if(isset($siblingStocks) && $siblingStocks->count() > 1)
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <strong><i class="fa fa-cubes"></i> Batch dalam grup ini</strong>
                        </div>
                        <div class="panel-body" style="max-height:250px;overflow-y:auto;">
                            <table class="table table-bordered table-condensed table-striped">
                                <thead>
                                    <tr>
                                        <th>Batch Number</th>
                                        <th>Qty Total</th>
                                        <th>Qty Tersedia</th>
                                        <th>Status QC</th>
                                        <th>#</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($siblingStocks as $sib)
                                    <tr class="{{ $sib->id === $stock->id ? 'info' : '' }}">
                                        <td>{{ $sib->batch_number }}</td>
                                        <td>{{ fmt_qty($sib->qty_total) }} {{ uom_lowest_label($sib->uom) }}</td>
                                        <td>{{ fmt_qty($sib->qty_available) }}</td>
                                        <td>{{ $sib->status_qc }}</td>
                                        <td>
                                            @if($sib->id !== $stock->id)
                                            <a href="{{ route('warehouse.gudang-bk.edit', $sib) }}" class="btn btn-xs btn-default">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            @else
                                            <span class="label label-info">Sedang diedit</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    <button type="submit" class="btn btn-primary" id="btn-submit">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </form>

                {{-- Hapus Stok --}}
                <hr style="margin-top: 30px; margin-bottom: 20px;">
                <div class="alert alert-danger">
                    <h4><i class="fa fa-warning"></i> Zona Berbahaya</h4>
                    <p>Menghapus stok akan menghapus semua riwayat movement terkait. Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <button type="button" class="btn btn-danger" id="btn-delete">
                    <i class="fa fa-trash"></i> Hapus Stok Ini
                </button>
                <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-default pull-right">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({ placeholder: '-- Pilih --', allowClear: true });

    // Saat bahan pengemas berubah, auto-pilih supplier & uom
    $('#item_id').on('change', function () {
        var packagingId = $(this).val();
        var $uomSelect = $('#uom_id');
        var $supplierSelect = $('#supplier_id');

        $uomSelect.val('').prop('disabled', true);
        $supplierSelect.empty().append('<option value="">-- Memuat... --</option>').prop('disabled', true);
        $('#supplier_id_hidden').val('');

        if (!packagingId) {
            $supplierSelect.empty().append('<option value="">-- Pilih Bahan Pengemas Dulu --</option>');
            $uomSelect.val('').prop('disabled', true).trigger('change.select2');
            return;
        }

        $.get('{{ route("warehouse.gudang-bk.suppliers-by-packaging") }}', { packaging_type_id: packagingId })
            .done(function (res) {
                // Supplier
                $supplierSelect.empty();
                if (res.suppliers && res.suppliers.length > 0) {
                    var sup = res.suppliers[0];
                    $supplierSelect.append(
                        $('<option>').val(sup.id).text(sup.supplier_name).prop('selected', true)
                    );
                    $('#supplier_id_hidden').val(sup.id);
                } else {
                    $supplierSelect.append('<option value="">Tidak ada supplier</option>');
                    $('#supplier_id_hidden').val('');
                }
                $supplierSelect.prop('disabled', true);

                // UOM
                if (res.uom && res.has_uom) {
                    $uomSelect.val(res.uom.id).prop('disabled', true);
                } else {
                    $uomSelect.prop('disabled', false).val('');
                }
                $uomSelect.trigger('change.select2');
            })
            .fail(function () {
                $supplierSelect.empty().append('<option value="">-- Gagal memuat --</option>');
                $uomSelect.val('').prop('disabled', false).trigger('change.select2');
            });
    });

    // Submit form via AJAX
    $('#form-edit-stock').on('submit', function (e) {
        e.preventDefault();
        
        const $btn = $('#btn-submit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route("warehouse.gudang-bk.update", $stock) }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message || 'Stok berhasil diupdate',
                    showConfirmButton: false,
                    timer: 1500
                }).then(() => {
                    window.location.href = '{{ route("warehouse.gudang-bk.index") }}';
                });
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Perubahan');
                
                let errorMsg = 'Terjadi kesalahan saat menyimpan';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    errorMsg = errors.join('<br>');
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    html: errorMsg
                });
            }
        });
    });

    // Delete stock
    $('#btn-delete').on('click', function () {
        Swal.fire({
            title: 'Yakin Hapus Stok?',
            html: 'Batch: <strong>{{ $stock->batch_number }}</strong><br><br>' +
                  'Semua riwayat movement akan ikut terhapus.<br>' +
                  '<span class="text-danger">Tindakan ini TIDAK DAPAT DIBATALKAN!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("warehouse.gudang-bk.destroy", $stock) }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'DELETE'
                    },
                    success: function (response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message || 'Stok berhasil dihapus',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            window.location.href = '{{ route("warehouse.gudang-bk.index") }}';
                        });
                    },
                    error: function (xhr) {
                        let errorMsg = 'Gagal menghapus stok';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: errorMsg
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush
