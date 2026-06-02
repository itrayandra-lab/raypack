@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                {{-- Info PO --}}
                <div class="alert alert-{{ $po->status === 'Return' ? 'warning' : 'info' }}" style="margin-bottom:16px">
                    <strong>Pesanan Pembelian:</strong> {{ $po->po_number }} &nbsp;|&nbsp;
                    <strong>Supplier:</strong> {{ $po->supplier?->full_name ?? '-' }} &nbsp;|&nbsp;
                    <strong>Tanggal PO:</strong> {{ $po->po_date->format('d/m/Y') }}
                    @if($po->status === 'Return')
                    &nbsp;|&nbsp; <span class="label label-warning"><i class="fa fa-undo"></i> Penerimaan Barang Pengganti dari Retur</span>
                    @endif
                </div>

                <form action="{{ route('warehouse.penerimaan-po.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="procurement_order_id" value="{{ $po->id }}">

                    {{-- Info Umum Penerimaan --}}
                    <div class="row" style="margin-bottom:20px">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Lokasi Gudang <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control" required>
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach($warehouses as $wh)
                                        @php
                                            $label = $wh->wh_name;
                                            if (stripos($wh->wh_name, 'Bahan Baku') !== false) {
                                                $label .= ' (Bahan Baku)';
                                            } elseif (stripos($wh->wh_name, 'Kemasan') !== false) {
                                                $label .= ' (Bahan Pengemas)';
                                            }
                                        @endphp
                                        <option value="{{ $wh->id }}" 
                                            {{ old('warehouse_id', $defaultWarehouseId ?? $po->warehouse_id) == $wh->id ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Default: Sesuai jenis item</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Terima <span class="text-danger">*</span></label>
                                <input type="date" name="date_in" class="form-control" 
                                    value="{{ old('date_in', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Referensi PO</label>
                                <input type="text" class="form-control" value="{{ $po->po_number }}" readonly style="background:#f5f5f5">
                            </div>
                        </div>
                    </div>

                    <hr>

                    <h4 style="margin-bottom:16px"><i class="fa fa-list"></i> Item Barang yang Diterima</h4>

                    @foreach($po->items as $idx => $item)
                    @php 
                        $isIngredient = $item->item_type === 'INGREDIENT';
                        $isPackaging = $item->item_type === 'PACKAGING';
                    @endphp
                    
                    @if(($isIngredient || $isPackaging) && $item->qty_sisa > 0)
                    <div class="panel panel-default" style="margin-bottom:16px">
                        <div class="panel-heading" style="background:#f5f5f5; padding:10px 15px">
                            <strong style="font-size:14px">#{{ $loop->iteration }}. {{ $item->item_name }}</strong>
                            <span class="pull-right text-muted" style="font-size:12px">
                                Sisa: <strong class="text-primary">{{ rtrim(rtrim(number_format($item->qty_sisa, 3), '0'), '.') }} {{ $item->uom?->symbol }}</strong>
                            </span>
                        </div>
                        <div class="panel-body" style="padding:15px">
                            <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->id }}">
                            <input type="hidden" name="items[{{ $idx }}][item_type]" value="{{ $item->item_type }}">
                            <input type="hidden" name="items[{{ $idx }}][item_id]" value="{{ $item->item_id }}">
                            <input type="hidden" name="items[{{ $idx }}][item_name]" value="{{ $item->item_name }}">
                            <input type="hidden" name="items[{{ $idx }}][uom_id]" value="{{ $item->uom_id }}">
                            <input type="hidden" name="items[{{ $idx }}][uom_symbol]" value="{{ $item->uom?->symbol }}">

                            <div class="row">
                                {{-- KOLOM KIRI --}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kategori Item <span class="text-danger">*</span></label>
                                        <select name="items[{{ $idx }}][item_category]" class="form-control" required>
                                            <option value="">-- Pilih Kategori --</option>
                                            @if($isIngredient)
                                                @foreach($ingredientCategories as $cat)
                                                    <option value="{{ $cat }}" {{ old("items.{$idx}.item_category") == $cat ? 'selected' : '' }}>
                                                        {{ $cat }}
                                                    </option>
                                                @endforeach
                                            @elseif($isPackaging)
                                                @foreach($packagingCategories as $cat)
                                                    <option value="{{ $cat }}" {{ old("items.{$idx}.item_category") == $cat ? 'selected' : '' }}>
                                                        {{ $cat }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>

                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label>Qty per Kemasan <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="number" name="items[{{ $idx }}][qty_per_kemasan]"
                                                        class="form-control qty-per-kemasan"
                                                        data-idx="{{ $idx }}"
                                                        value="{{ old("items.{$idx}.qty_per_kemasan") }}"
                                                        min="0.001" step="0.001" required
                                                        placeholder="25">
                                                    <span class="input-group-addon">{{ $item->uom?->symbol }}</span>
                                                </div>
                                                <small class="text-muted">Isi berapa {{ $item->uom?->symbol }} per drum/karung</small>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label>Jumlah Kemasan <span class="text-danger">*</span></label>
                                                <input type="number" name="items[{{ $idx }}][jumlah_kemasan]"
                                                    class="form-control jumlah-kemasan"
                                                    data-idx="{{ $idx }}"
                                                    value="{{ old("items.{$idx}.jumlah_kemasan", 1) }}"
                                                    min="1" required
                                                    placeholder="4">
                                                <small class="text-muted">Isi berapa drum/karung yang diterima</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Upload COA</label>
                                        <input type="file" name="items[{{ $idx }}][coa_file]"
                                            class="form-control"
                                            accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF/Image max 10MB (opsional)</small>
                                    </div>
                                </div>

                                {{-- KOLOM KANAN --}}
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanggal Kedaluwarsa</label>
                                        <input type="date" name="items[{{ $idx }}][expired_date]"
                                            class="form-control"
                                            value="{{ old("items.{$idx}.expired_date") }}">
                                    </div>

                                    <div class="form-group">
                                        <label>Total Qty Terima</label>
                                        <div class="input-group">
                                            <input type="number" name="items[{{ $idx }}][qty_total]"
                                                class="form-control qty-total"
                                                id="qty-total-{{ $idx }}"
                                                readonly
                                                style="background:#f5f5f5; font-weight:bold; font-size:15px">
                                            <span class="input-group-addon">{{ $item->uom?->symbol }}</span>
                                        </div>
                                        <small class="text-muted">
                                            Max: <strong class="text-primary">{{ rtrim(rtrim(number_format($item->qty_sisa, 3), '0'), '.') }} {{ $item->uom?->symbol }}</strong>
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <textarea name="items[{{ $idx }}][notes]"
                                            class="form-control"
                                            rows="3"
                                            placeholder="Catatan tambahan (opsional)">{{ old("items.{$idx}.notes") }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <input type="hidden" name="items[{{ $idx }}][procurement_order_item_id]" value="{{ $item->id }}">
                    <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $item->item_name }}">
                    <input type="hidden" name="items[{{ $idx }}][unit_id]" value="{{ $item->uom_id }}">
                    <input type="hidden" name="items[{{ $idx }}][qty]" value="0">
                    <input type="hidden" name="items[{{ $idx }}][netto]" value="">
                    @endif
                    @endforeach

                    <div style="margin-top:16px">
                        <a href="{{ route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                        {{-- <button type="submit" class="btn btn-primary" id="btnSubmit"> --}}
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Penerimaan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    // Kalkulasi total qty saat qty per kemasan atau jumlah kemasan berubah
    function calculateTotal(idx) {
        const qtyPerKemasan = parseFloat($('.qty-per-kemasan[data-idx="' + idx + '"]').val()) || 0;
        const jumlahKemasan = parseInt($('.jumlah-kemasan[data-idx="' + idx + '"]').val()) || 0;
        const total = qtyPerKemasan * jumlahKemasan;
        
        $('#qty-total-' + idx).val(total.toFixed(3));
    }

    // Event listener untuk semua input qty per kemasan dan jumlah kemasan
    $('.qty-per-kemasan, .jumlah-kemasan').on('input change', function() {
        const idx = $(this).data('idx');
        calculateTotal(idx);
    });

    // Kalkulasi awal untuk semua item
    $('.qty-per-kemasan').each(function() {
        const idx = $(this).data('idx');
        calculateTotal(idx);
    });

    // AJAX Form Submit dengan konfirmasi jika ada field kosong
    $('form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $btnSubmit = $('#btnSubmit');
        
        // Cek field yang kosong
        let missingFields = [];
        
        // Cek setiap item yang aktif (hanya yang ditampilkan di panel)
        $('.panel-default').each(function() {
            const $panel = $(this);
            const itemName = $panel.find('.panel-heading strong').text().replace(/^#\d+\.\s*/, '');
            
            // Ambil index dari input procurement_order_item_id
            const itemIdInput = $panel.find('input[name*="[procurement_order_item_id]"]');
            if (itemIdInput.length === 0) return; // Skip jika bukan panel item
            
            const itemIndex = itemIdInput.attr('name').match(/\[(\d+)\]/)[1];
            
            // Cek kategori item
            const category = $panel.find('select[name="items[' + itemIndex + '][item_category]"]').val();
            if (!category) {
                missingFields.push('Kategori Item untuk "' + itemName + '"');
            }
            
            // Cek tanggal kedaluwarsa
            const expiredDate = $panel.find('input[name="items[' + itemIndex + '][expired_date]"]').val();
            if (!expiredDate) {
                missingFields.push('Tanggal Kedaluwarsa untuk "' + itemName + '"');
            }
            
            // Cek COA file
            const coaFile = $panel.find('input[name="items[' + itemIndex + '][coa_file]"]')[0];
            if (!coaFile || !coaFile.files || coaFile.files.length === 0) {
                missingFields.push('Upload COA untuk "' + itemName + '"');
            }
        });
        
        // Jika ada field yang kosong, tampilkan konfirmasi
        if (missingFields.length > 0) {
            let warningHtml = '<div style="text-align:left"><p><strong>Field berikut masih kosong:</strong></p><ul style="margin:10px 0; padding-left:20px">';
            missingFields.forEach(function(field) {
                warningHtml += '<li>' + field + '</li>';
            });
            warningHtml += '</ul><p style="margin-top:15px">Apakah Anda yakin ingin melanjutkan tanpa mengisi field tersebut?</p></div>';
            
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan!',
                html: warningHtml,
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Simpan Saja',
                cancelButtonText: 'Perbaiki Dulu',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // User pilih simpan, lanjutkan submit
                    submitForm($form, $btnSubmit);
                }
                // Jika cancel, tidak melakukan apa-apa (user bisa perbaiki)
            });
        } else {
            // Semua field terisi, langsung submit
            submitForm($form, $btnSubmit);
        }
    });
    
    // Fungsi untuk submit form
    function submitForm($form, $btnSubmit) {
        const formData = new FormData($form[0]);
        
        // Disable button dan tampilkan loading
        $btnSubmit.prop('disabled', true);
        $btnSubmit.html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        
        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message || 'Penerimaan barang berhasil disimpan dan stok telah dibuat.',
                    showConfirmButton: false,
                    timer: 2000
                }).then(() => {
                    window.location.href = response.redirect || '{{ route("warehouse.gudang-bb.pembelian") }}';
                });
            },
            error: function(xhr) {
                // Re-enable button
                $btnSubmit.prop('disabled', false);
                $btnSubmit.html('<i class="fa fa-save"></i> Simpan Penerimaan');
                
                let errorMessage = 'Terjadi kesalahan saat menyimpan data.';
                
                if (xhr.status === 422) {
                    // Validation errors
                    const errors = xhr.responseJSON.errors;
                    if (errors) {
                        errorMessage = '<ul style="text-align:left; margin:0; padding-left:20px">';
                        $.each(errors, function(key, value) {
                            errorMessage += '<li>' + value[0] + '</li>';
                        });
                        errorMessage += '</ul>';
                    }
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    html: errorMessage,
                    confirmButtonText: 'OK'
                });
            }
        });
    }
});
</script>
@endpush
