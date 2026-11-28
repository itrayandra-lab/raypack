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
.inspection-card {
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 16px;
    margin: 5px 0 20px;
    background: #fff;
}
.inspection-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}
.inspection-head h4 { margin: 0; font-size: 16px; }
.inspection-qcno strong { margin-left: 6px; font-size: 15px; }
.inspection-table { margin-bottom: 15px; }
.inspection-table thead th { background: #bfbfbf; vertical-align: middle; }
.inspection-table td { vertical-align: middle; }
.coa-box {
    background: #f9f9f9;
    border-left: 3px solid #ccc;
    padding: 8px 12px;
    margin-bottom: 8px;
    color: #999;
}
.coa-box.coa-has { border-left-color: #5bc0de; background: #f5f5f5; color: #555; }
.coa-box i { margin-right: 6px; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Proses Quality Control - {{ $stock->batch_number }}</h3>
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
                                <strong>Supplier:</strong>
                                <span>{{ $stock->supplier ? trim(($stock->supplier->prefix ? $stock->supplier->prefix . ' ' : '') . $stock->supplier->supplier_name) : '-' }}</span>
                            </div>
                            <div class="info-item">
                                <strong>Nama Item:</strong>
                                <span>
                                    @if($stock->item_type === 'PackagingType')
                                        {{ $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-' }}
                                    @elseif($stock->item_type === 'FinishGoodItem')
                                        @php
                                            $product = $stock->item;
                                            $brand = optional(optional($product)->brand)->brand_name;
                                        @endphp
                                        {{ $product ? trim(($brand ? $brand . ' ' : '') . $product->name) : $stock->produk_label }}
                                    @else
                                        {{ $stock->produk_label }}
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
                                    {{ $qty }} {{ $stock->convertedUom?->symbol ?? $stock->uom?->symbol ?? '-' }}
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
                        // Qty sampling tercatat dalam satuan terkecil (satuan konversi stok), bukan satuan asal.
                        $smallUom = $stock->convertedUom?->symbol ?? $stock->uom?->symbol;
                    @endphp
                    @if($samplingHistory->isNotEmpty())
                        <hr style="margin: 12px 0;">
                        <div style="background: #fff3cd; border-left: 3px solid #ffc107; padding: 8px 12px; border-radius: 4px;">
                            <strong><i class="fa fa-flask"></i> History Sampling:</strong>
                            <div style="margin-top: 6px;">
                                @foreach($samplingHistory as $sampling)
                                    <div style="font-size: 12px; color: #666; margin-bottom: 4px;">
                                        • {{ \Carbon\Carbon::parse($sampling->created_at)->format('d/m/Y H:i') }} - 
                                        <strong>{{ rtrim(rtrim(number_format(abs($sampling->qty_change), 3, '.', ','), '0'), '.') }} {{ $sampling->convertedUom?->symbol ?? $smallUom }}</strong>
                                        @if($sampling->original_qty && $sampling->original_uom_id != $sampling->converted_uom_id)
                                            <span style="color: #999;">({{ rtrim(rtrim(number_format($sampling->original_qty, 3, '.', ','), '0'), '.') }} {{ $sampling->originalUom?->symbol }})</span>
                                        @endif
                                    </div>
                                @endforeach
                                <div style="margin-top: 6px; padding-top: 6px; border-top: 1px solid #ffc107;">
                                    <strong>Total Sampling: {{ rtrim(rtrim(number_format($totalSampling, 3, '.', ','), '0'), '.') }} {{ $smallUom }}</strong>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Form Proses QC --}}
                <form id="form-qc" enctype="multipart/form-data">
                    @csrf

                    {{-- Aksi utama: sampling + status --}}
                    <div class="row">
                        @if($isPackaging ?? false)
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Type</label>
                                <select name="qc_type" id="qc-type" class="form-control">
                                    <option value="P" {{ ($qcType ?? 'P') === 'P' ? 'selected' : '' }}>P - Primer</option>
                                    <option value="S" {{ ($qcType ?? 'P') === 'S' ? 'selected' : '' }}>S - Setiker</option>
                                    <option value="T" {{ ($qcType ?? 'P') === 'T' ? 'selected' : '' }}>T - Unit Box</option>
                                </select>
                            </div>
                        </div>
                        @endif
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>No. QC</label>
                                <input type="text" name="qc_no" class="form-control" id="qc-no-input" value="{{ $qcNo }}" maxlength="50">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tanggal</label>
                                <input type="date" name="tanggal" class="form-control"
                                       value="{{ old('tanggal', ($inspection?->tanggal ?? now())->format('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="{{ ($isPackaging ?? false) ? 'col-md-3' : 'col-md-4' }}">
                            <div class="form-group" id="group-qty-sampling">
                                <label>Qty Sampling</label>
                                <div class="input-group">
                                    <input type="number" name="qty_sampling" id="qty-sampling" class="form-control"
                                           step="1" min="0" onwheel="this.blur()"
                                           placeholder="Kosongkan jika tidak ada sampling"
                                           @if($totalSampling > 0) value="{{ rtrim(rtrim(number_format($totalSampling, 3, '.', ''), '0'), '.') }}" disabled @endif>
                                    <span class="input-group-btn">
                                        <select name="uom_sampling" id="uom-sampling" class="form-control" style="height: 34px; width: 80px; border-left: 1px solid #ccc;" {{ $totalSampling > 0 ? 'disabled' : '' }}>
                                            @php
                                                // Satuan sampling: satuan dasar stok, pasangannya ml<->gr (dianggap 1:1), dan satuan asal bila lebih besar.
                                                $baseSym = $stock->convertedUom?->symbol ?? $stock->uom?->symbol ?? 'pcs';
                                                $sampUoms = [[$baseSym, 1]];
                                                if (in_array($baseSym, ['ml', 'gr'], true)) {
                                                    $sampUoms[] = [$baseSym === 'ml' ? 'gr' : 'ml', 1];
                                                }
                                                $origSym = $stock->originalUom?->symbol;
                                                if ($stock->original_uom_id && $stock->converted_uom_id && $stock->original_uom_id != $stock->converted_uom_id && $origSym) {
                                                    $sampUoms[] = [$origSym, in_array($origSym, ['kg', 'L'], true) ? 1000 : 1];
                                                }
                                            @endphp
                                            @foreach($sampUoms as $k => [$sym, $factor])
                                                <option value="{{ $sym }}" data-factor="{{ $factor }}" {{ $k === 0 ? 'selected' : '' }}>{{ $sym }}</option>
                                            @endforeach
                                        </select>
                                    </span>
                                </div>
                                <input type="hidden" name="qty_sampling_converted" id="qty-sampling-converted" value="0">
                                @if($totalSampling > 0)
                                    <small class="text-muted" id="sampling-locked-note">
                                        Sudah disampling (lihat History Sampling).
                                        <a href="#" id="btn-add-sampling">Tambah sampling baru</a>
                                    </small>
                                @endif
                                <div id="qty-validation" class="qty-validation"></div>
                            </div>
                        </div>
                        <div class="{{ ($isPackaging ?? false) ? 'col-md-3' : 'col-md-4' }}">
                            <div class="form-group" id="group-status">
                                <label>Status QC / Hasil Pemeriksaan <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-control" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Release" {{ $stock->status_qc == 'Release' ? 'selected' : '' }}>Release (Lulus)</option>
                                    <option value="Tolak" {{ $stock->status_qc == 'Tolak' ? 'selected' : '' }}>Tolak</option>
                                    <option value="Karantina" {{ $stock->status_qc == 'Karantina' ? 'selected' : '' }}>Karantina (Pending)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Lembar pemeriksaan --}}
                    <div class="inspection-card" id="group-inspection">
                        <div class="inspection-head">
                            <h4><i class="fa fa-clipboard"></i> Lembar Pemeriksaan <small class="text-muted">{{ $qcNo }}</small></h4>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered inspection-table">
                                <thead>
                                    <tr>
                                        <th style="width:50px;" class="text-center">No.</th>
                                        <th style="width:22%;">Tes</th>
                                        <th>Spesifikasi</th>
                                        <th>Hasil</th>
                                        <th style="width:160px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($testRows as $i => $row)
                                        @if(!empty($row['section']) && ($i === 0 || $testRows[$i - 1]['section'] !== $row['section']))
                                            <tr><td colspan="5" class="text-center" style="background:#ffff00;font-weight:bold;">{{ $row['section'] }}</td></tr>
                                        @endif
                                        <tr>
                                            <td class="text-center">{{ $row['no'] ?? ($i + 1) }}</td>
                                            <td>{{ $row['tes'] }}</td>
                                            @php $isVisc = \App\Support\QcUnit::isViscosity($row['tes']); @endphp
                                            <td>@if($isVisc)<div class="input-group">@endif<input type="text" name="tests[{{ $i }}][spesifikasi]" data-point="{{ !empty($row['section']) ? $row['section'] . ' - ' . $row['tes'] : $row['tes'] }}" class="form-control" value=""{{ \App\Support\QcUnit::normalize($row['tes'], $row['spesifikasi']) }}" maxlength="255">@if($isVisc)<span class="input-group-addon">mPa.s</span></div>@endif</td>
                                            <td>@if($isVisc)<div class="input-group">@endif<input type="text" name="tests[{{ $i }}][hasil]" class="form-control" value="{{ \App\Support\QcUnit::normalize($row['tes'], $row['hasil']) }}" maxlength="255">@if($isVisc)<span class="input-group-addon">mPa.s</span></div>@endif</td>
                                            <td>
                                                <select name="tests[{{ $i }}][status]" class="form-control">
                                                    <option value="">-</option>
                                                    <option value="sesuai" {{ ($row['status'] ?? '') === 'sesuai' ? 'selected' : '' }}>Sesuai</option>
                                                    <option value="tidak_sesuai" {{ ($row['status'] ?? '') === 'tidak_sesuai' ? 'selected' : '' }}>Tidak Sesuai</option>
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Kesimpulan</label>
                            <textarea name="kesimpulan" class="form-control" rows="3" placeholder="Kesimpulan pemeriksaan...">{{ old('kesimpulan', $inspection?->kesimpulan) }}</textarea>
                        </div>
                        @if($inspection)
                            <div style="margin-top: 12px;">
                                <a href="{{ route('warehouse.qc.pdf', $stock) }}" target="_blank" class="btn btn-default btn-sm">
                                    <i class="fa fa-file-pdf-o"></i> Preview / Cetak PDF
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Foto pengecekan --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group" id="group-photos">
                                <label>Foto Pengecekan</label>
                                <div id="qc-photo-list" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
                                    @foreach($stock->qcPhotos as $photo)
                                        <div class="qc-photo" style="position:relative;">
                                            <a href="{{ asset('storage/' . $photo->file_path) }}" target="_blank" rel="noopener">
                                                <img src="{{ asset('storage/' . $photo->file_path) }}" alt="Foto QC" style="height:90px; border:1px solid #ddd; border-radius:4px;">
                                            </a>
                                            <button type="button" class="btn btn-danger btn-xs btn-delete-photo" data-url="{{ route('warehouse.qc.photo.destroy', $photo) }}" style="position:absolute; top:2px; right:2px;"><i class="fa fa-times"></i></button>
                                        </div>
                                    @endforeach
                                </div>
                                <input type="file" name="photos[]" id="qc-photos" class="form-control" accept="image/png,image/jpeg,image/webp" multiple>
                                <span class="help-block">Format: JPG, PNG, WEBP — maks 5MB per foto, sampai 10 foto. Foto tersimpan saat Simpan Hasil QC.</span>
                            </div>
                        </div>
                    </div>

                    {{-- COA --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" id="group-coa-file">
                                <label>Upload COA (Certificate of Analysis)</label>
                                @if($stock->coa)
                                    @php
                                        $ext = pathinfo($stock->coa->file_path, PATHINFO_EXTENSION);
                                        $icon = $ext === 'pdf' ? 'fa-file-pdf-o' : 'fa-file-image-o';
                                    @endphp
                                    <div class="coa-box coa-has">
                                        <i class="fa {{ $icon }}"></i>
                                        <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank">
                                            <i class="fa fa-external-link"></i> Lihat COA
                                        </a>
                                        <span class="text-muted">(upload baru akan mengganti)</span>
                                    </div>
                                @else
                                    <div class="coa-box">
                                        <i class="fa fa-file-o"></i> Belum ada COA yang diupload
                                    </div>
                                @endif
                                <input type="file" name="coa_file" id="coa-file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                <span class="help-block">Format: PDF, JPG, PNG — Maks 5MB</span>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="text-right">
                        <a href="{{ url()->previous() }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary" id="btn-submit">
                            <i class="fa fa-check"></i> Simpan Hasil QC
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(!empty($specCreate))
    @include('components.qc_spec_create', ['specCreate' => $specCreate])
@endif
<script>
$(document).ready(function () {
    const stockId = {{ $stock->id }};
    const qtyTotal = parseFloat({{ $stock->qty_total }});

    @if($isPackaging ?? false)
    // Ganti type kemasan -> pratinjau nomor QC sesuai huruf (nomor final dibuat saat disimpan).
    const qcNos = @json($qcNos);
    $('#qc-type').on('change', function () {
        const no = qcNos[$(this).val()] || '';
        $('#qc-no-input').val(no);
        $('.inspection-head small.text-muted').text(no);
    });
    @endif
    const convertedUomSymbol = "{{ $stock->convertedUom?->symbol ?? $stock->uom?->symbol ?? 'gr' }}";

    // Function untuk convert qty berdasarkan satuan yang dipilih
    let samplingLocked = $('#qty-sampling').prop('disabled');
    $('#btn-add-sampling').on('click', function (e) {
        e.preventDefault();
        samplingLocked = false;
        $('#qty-sampling').prop('disabled', false).val('').focus();
        $('#uom-sampling').prop('disabled', false);
        $('#sampling-locked-note').remove();
        validateQty();
    });

    function convertQty() {
        if (samplingLocked) {
            // Nilai terisi hanya tampilan sampling yang sudah tercatat; tidak dikirim sebagai sampling baru.
            $('#qty-sampling-converted').val(0);
            return { qtyInput: 0, qtyConverted: 0, selectedUom: '', factor: 1 };
        }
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

    // Hapus foto pengecekan yang sudah tersimpan (AJAX)
    $('#qc-photo-list').on('click', '.btn-delete-photo', function () {
        const btn = this;
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            const original = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
            fetch(btn.dataset.url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) { if (!response.ok) throw new Error('HTTP ' + response.status); return response.json(); })
            .then(function () { $(btn).closest('.qc-photo').remove(); })
            .catch(function () {
                Swal.fire('Gagal!', 'Terjadi kesalahan. Coba lagi.', 'error');
                btn.disabled = false;
                btn.innerHTML = original;
            });
        });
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
                    window.location.href = "{{ url()->previous() }}";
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
