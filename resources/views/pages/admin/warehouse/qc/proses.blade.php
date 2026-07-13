@extends('layouts.admin.app')
@section('title', 'Proses Quality Control')

@push('styles')
<style>
.stock-info-box {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 12px;
    margin-bottom: 15px;
}
.stock-info-box .info-item {
    margin-bottom: 8px;
}
.stock-info-box .info-item strong {
    display: inline-block;
    width: 120px;
    color: #555;
}
.qty-validation {
    font-size: 12px;
    margin-top: 5px;
}
.qty-validation.text-success {
    color: #3c763d;
}
.qty-validation.text-danger {
    color: #a94442;
}
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Proses Quality Control</h3>
            </div>
            <div class="panel-body">

                {{-- Info Stok --}}
                <div class="stock-info-box">
                    <h4 style="margin-top: 0; margin-bottom: 12px; font-size: 16px;">
                        <i class="fa fa-cube"></i> Informasi Stok
                    </h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item">
                                <strong>Batch Number:</strong>
                                <span>{{ $stock->batch_number }}</span>
                            </div>
                            <div class="info-item">
                                <strong>Nama Item:</strong>
                                <span>
                                    @if($stock->item_type === 'PackagingType')
                                        {{ $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-' }}
                                    @else
                                        {{ $stock->ingredientTechnical?->ingredient_name ?? '-' }}
                                    @endif
                                </span>
                            </div>
                            <div class="info-item">
                                <strong>Supplier:</strong>
                                <span>
                                    @if($stock->supplier)
                                        {{ $stock->supplier->prefix ? $stock->supplier->prefix . ' ' . $stock->supplier->supplier_name : $stock->supplier->supplier_name }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <strong>Qty Total:</strong>
                                <span id="qty-total-display">
                                    @php
                                        $qty = rtrim(rtrim(number_format($stock->qty_total, 3, '.', ','), '0'), '.');
                                    @endphp
                                    {{ $qty }} {{ $stock->convertedUom?->symbol ?? '-' }}
                                </span>
                                @if($stock->original_uom_id && $stock->converted_uom_id && $stock->original_uom_id != $stock->converted_uom_id)
                                    <br>
                                    <small style="color: #999;">
                                        <i class="fa fa-info-circle"></i> 
                                        Asli: {{ rtrim(rtrim(number_format($stock->original_qty, 3, '.', ','), '0'), '.') }} {{ $stock->originalUom?->symbol ?? '-' }}
                                        → Konversi: {{ $qty }} {{ $stock->convertedUom?->symbol ?? '-' }}
                                    </small>
                                @endif
                            </div>
                            <div class="info-item">
                                <strong>Qty Reserved:</strong>
                                <span id="qty-reserved-display">
                                    @php
                                        $qtyReserved = rtrim(rtrim(number_format($stock->qty_reserved, 3, '.', ','), '0'), '.');
                                    @endphp
                                    {{ $qtyReserved }} {{ $stock->uom?->symbol ?? '-' }}
                                </span>
                            </div>
                            <div class="info-item">
                                <strong>Tanggal Masuk:</strong>
                                <span>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</span>
                            </div>
                            <div class="info-item">
                                <strong>Expired Date:</strong>
                                <span>
                                    @if($stock->expiry_date)
                                        @php
                                            $expired = \Carbon\Carbon::parse($stock->expiry_date);
                                            $now = \Carbon\Carbon::today();
                                            $diffDays = $now->diffInDays($expired, false);
                                        @endphp
                                        {{ $expired->format('d/m/Y') }}
                                        @if($diffDays < 0)
                                            <span class="label label-danger">Expired</span>
                                        @elseif($diffDays <= 30)
                                            <span class="label label-warning">{{ $diffDays }} hari lagi</span>
                                        @else
                                            <span class="label label-success">Aktif</span>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </span>
                            </div>
                            <div class="info-item">
                                <strong>Status QC:</strong>
                                <span>
                                    @php
                                        $badgeMap = ['Check QC' => 'warning', 'Karantina' => 'info'];
                                        $badge = $badgeMap[$stock->status_qc] ?? 'default';
                                    @endphp
                                    <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- History Sampling --}}
                    @php
                        $samplingHistory = $stock->movements()->where('movement_type', 'Sampling')->orderBy('created_at', 'desc')->get();
                        $totalSampling = abs($samplingHistory->sum('qty_change'));
                    @endphp
                    @if($samplingHistory->isNotEmpty())
                        <hr style="margin: 12px 0;">
                        <div style="background: #fff3cd; border-left: 3px solid #ffc107; padding: 8px 12px; border-radius: 4px;">
                            <strong><i class="fa fa-flask"></i> History Sampling:</strong>
                            <div style="margin-top: 6px;">
                                @foreach($samplingHistory as $sampling)
                                    <div style="font-size: 12px; color: #666; margin-bottom: 4px;">
                                        • {{ \Carbon\Carbon::parse($sampling->created_at)->format('d/m/Y H:i') }} - 
                                        <strong>{{ rtrim(rtrim(number_format(abs($sampling->qty_change), 3, '.', ','), '0'), '.') }} {{ $stock->uom?->symbol }}</strong>
                                        @if($sampling->original_qty && $sampling->original_uom_id != $sampling->converted_uom_id)
                                            <span style="color: #999;">({{ rtrim(rtrim(number_format($sampling->original_qty, 3, '.', ','), '0'), '.') }} {{ $sampling->originalUom?->symbol }})</span>
                                        @endif
                                    </div>
                                @endforeach
                                <div style="margin-top: 6px; padding-top: 6px; border-top: 1px solid #ffc107;">
                                    <strong>Total Sampling: {{ rtrim(rtrim(number_format($totalSampling, 3, '.', ','), '0'), '.') }} {{ $stock->uom?->symbol }}</strong>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Form Proses QC --}}
                <form id="form-qc" enctype="multipart/form-data">
                    @csrf

                    <div class="form-group" id="group-qty-sampling">
                        <label>Qty Sampling</label>
                        <div class="input-group">
                            <input type="number" name="qty_sampling" id="qty-sampling" class="form-control"
                                   step="1" min="0" onwheel="this.blur()"
                                   placeholder="Kosongkan jika tidak ada sampling">
                            <span class="input-group-btn">
                                <select name="uom_sampling" id="uom-sampling" class="form-control" style="height: 34px; width: 80px; border-left: 1px solid #ccc;">
                                    @if($stock->original_uom_id && $stock->converted_uom_id && $stock->original_uom_id != $stock->converted_uom_id)
                                        {{-- Ada konversi: tampilkan kedua satuan --}}
                                        <option value="{{ $stock->convertedUom?->symbol ?? 'gr' }}" data-factor="1" selected>
                                            {{ $stock->convertedUom?->symbol ?? 'gr' }}
                                        </option>
                                        <option value="{{ $stock->originalUom?->symbol ?? 'kg' }}" data-factor="{{ $stock->originalUom?->symbol == 'kg' || $stock->originalUom?->symbol == 'L' ? '1000' : '1' }}">
                                            {{ $stock->originalUom?->symbol ?? 'kg' }}
                                        </option>
                                    @else
                                        {{-- Tidak ada konversi: hanya satu satuan --}}
                                        <option value="{{ $stock->uom?->symbol ?? 'pcs' }}" data-factor="1" selected>
                                            {{ $stock->uom?->symbol ?? 'pcs' }}
                                        </option>
                                    @endif
                                </select>
                            </span>
                        </div>
                        <input type="hidden" name="qty_sampling_converted" id="qty-sampling-converted" value="0">
                        <span class="help-block">Jumlah qty yang diambil sebagai sampel (opsional).</span>
                        <div id="qty-validation" class="qty-validation"></div>
                    </div>

                    <div class="form-group" id="group-status">
                        <label>Status QC <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Release" {{ $stock->status_qc == 'Release' ? 'selected' : '' }}>Release</option>
                            <option value="Tolak" {{ $stock->status_qc == 'Tolak' ? 'selected' : '' }}>Tolak</option>
                            <option value="Karantina" {{ $stock->status_qc == 'Karantina' ? 'selected' : '' }}>Karantina</option>
                        </select>
                        @if(in_array($stock->status_qc, ['Karantina', 'Check QC']))
                            <small class="text-info"><i class="fa fa-info-circle"></i> Status saat ini: <strong>{{ $stock->status_qc }}</strong>. Anda bisa mengubahnya.</small>
                        @endif
                    </div>

                    <div class="form-group" id="group-notes">
                        <label>Catatan</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3"
                                  placeholder="Catatan hasil QC (opsional)..."></textarea>
                    </div>

                    <div class="form-group" id="group-coa-file">
                        <label>Upload COA (Certificate of Analysis)</label>
                        
                        @if($stock->coa)
                            <div style="background: #f5f5f5; border-left: 3px solid #5bc0de; padding: 10px 12px; margin-bottom: 10px;">
                                @php
                                    $ext = pathinfo($stock->coa->file_path, PATHINFO_EXTENSION);
                                    $icon = $ext === 'pdf' ? 'fa-file-pdf-o' : 'fa-file-image-o';
                                @endphp
                                <i class="fa {{ $icon }}" style="color: #5bc0de; margin-right: 6px;"></i>
                                <strong>COA:</strong>
                                <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank" style="margin-left: 6px;">
                                    <i class="fa fa-external-link"></i> Lihat File
                                </a>
                                <span style="color: #999; font-size: 12px; margin-left: 8px;">(upload baru akan mengganti)</span>
                            </div>
                        @else
                            <div style="background: #f9f9f9; border-left: 3px solid #ccc; padding: 10px 12px; margin-bottom: 10px; color: #999;">
                                <i class="fa fa-file-o" style="margin-right: 6px;"></i>
                                <strong>COA:</strong> Belum ada COA yang diupload
                            </div>
                        @endif
                        
                        <input type="file" name="coa_file" id="coa-file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <span class="help-block">Format: PDF, JPG, PNG — Maks 5MB</span>
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <a href="{{ route('warehouse.qc.antrian') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary" id="btn-submit">
                                <i class="fa fa-check"></i> Simpan Hasil QC
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const stockId = {{ $stock->id }};
    const qtyTotal = parseFloat({{ $stock->qty_total }});
    const qtyReserved = parseFloat({{ $stock->qty_reserved }});
    const convertedUomSymbol = "{{ $stock->convertedUom?->symbol ?? $stock->uom?->symbol ?? 'gr' }}";

    // Function untuk convert qty berdasarkan satuan yang dipilih
    function convertQty() {
        const qtyInput = parseFloat($('#qty-sampling').val()) || 0;
        const selectedOption = $('#uom-sampling option:selected');
        const factor = parseFloat(selectedOption.data('factor')) || 1;
        const selectedUom = selectedOption.val();
        
        // Convert ke satuan terkecil
        const qtyConverted = qtyInput * factor;
        
        // Update hidden field
        $('#qty-sampling-converted').val(qtyConverted);
        
        return {
            qtyInput: qtyInput,
            qtyConverted: qtyConverted,
            selectedUom: selectedUom,
            factor: factor
        };
    }

    // Validasi qty sampling real-time
    function validateQty() {
        const result = convertQty();
        const $validation = $('#qty-validation');
        
        if (result.qtyInput === 0) {
            $validation.html('').removeClass('text-success text-danger');
            return true;
        }

        if (result.qtyConverted > qtyTotal) {
            $validation.html('<i class="fa fa-times-circle"></i> Qty sampling melebihi qty total (' + qtyTotal.toFixed(3).replace(/\.?0+$/, '') + ' ' + convertedUomSymbol + ')')
                .removeClass('text-success').addClass('text-danger');
            return false;
        } else {
            const qtyAfter = qtyTotal - result.qtyConverted;
            let message = '<i class="fa fa-check-circle"></i> Qty setelah sampling: ' + qtyAfter.toFixed(3).replace(/\.?0+$/, '') + ' ' + convertedUomSymbol;
            
            // Tampilkan info konversi jika user pilih satuan besar
            if (result.factor > 1) {
                message += ' <span style="color:#999;">(Input: ' + result.qtyInput + ' ' + result.selectedUom + ' = ' + result.qtyConverted.toFixed(3).replace(/\.?0+$/, '') + ' ' + convertedUomSymbol + ')</span>';
            }
            
            $validation.html(message)
                .removeClass('text-danger').addClass('text-success');
            return true;
        }
    }

    // Event listener untuk input dan dropdown
    $('#qty-sampling, #uom-sampling').on('input change', function () {
        validateQty();
    });

    // Submit form via AJAX
    $('#form-qc').on('submit', function (e) {
        e.preventDefault();

        const result = convertQty();
        const status = $('#status').val();

        // Validasi
        if (!status) {
            Swal.fire('Error', 'Status QC harus dipilih', 'error');
            return;
        }

        if (result.qtyConverted > qtyTotal) {
            Swal.fire('Error', 'Qty sampling melebihi qty total', 'error');
            return;
        }

        // Disable button
        const $btn = $('#btn-submit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        // Prepare FormData
        const formData = new FormData(this);

        // AJAX submit
        $.ajax({
            url: "{{ route('warehouse.qc.update', $stock) }}",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message || 'Status QC berhasil diperbarui',
                    showConfirmButton: false,
                    timer: 1500
                }).then(() => {
                    window.location.href = "{{ route('warehouse.qc.antrian') }}";
                });
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Simpan Hasil QC');
                
                let errorMsg = 'Terjadi kesalahan';
                
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        errorMsg = Object.values(errors).flat().join('<br>');
                    }
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    html: errorMsg
                });
            }
        });
    });
});
</script>
@endpush
