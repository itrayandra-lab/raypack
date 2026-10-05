@extends('layouts.admin.app')
@section('title', $page . ' - ' . $ingredient->ingredient_name)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-sitemap"></i> Bahan Antara</h4>
            <p>Halaman ini untuk mengelola <strong>breakdown komponen</strong> dari sebuah bahan baku. Contoh: pasta pigmen tersusun dari pigmen 50% + base pasta 50%. Total persentase harus tepat <strong>100%</strong>.</p>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-flask"></i> {{ $ingredient->ingredient_name }}</h3>
            </div>
            <div class="panel-body" style="padding: 25px;">
                <table class="table table-borderless" style="margin-bottom:20px;">
                    <tr>
                        <td width="18%"><strong>Kode Bahan:</strong></td>
                        <td width="32%"><span class="badge badge-primary">{{ $ingredient->ingredient_code }}</span></td>
                        <td width="18%"><strong>Supplier Utama:</strong></td>
                        <td>{{ optional($ingredient->supplier)->full_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Master Bahan:</strong></td>
                        <td>{{ $ingredient->ingredientMaster?->name ?? '-' }}</td>
                        <td><strong>Status:</strong></td>
                        <td>{{ $ingredient->status ?: '-' }}</td>
                    </tr>
                </table>

                <form id="form-breakdown">
                    @csrf

                    <div class="form-group">
                        <label class="toggle-switch" style="background:#fff;padding-right:18px;">
                            <input type="checkbox" id="has_breakdown" value="1" {{ $ingredient->breakdowns->isNotEmpty() ? 'checked' : '' }}>
                            <span class="toggle-track"></span>
                            <span class="toggle-label"><strong style="color:#6f42c1;"><i class="fa fa-flask"></i> Aktif sebagai Bahan Antara</strong> <small class="text-muted">(bahan ini tersusun dari komponen lain)</small></span>
                        </label>
                    </div>

                    <div id="breakdown-wrapper" style="display:none;">
                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr>
                                    <th width="5%" class="text-center">No</th>
                                    <th width="45%">Bahan Baku Komponen</th>
                                    <th width="15%">%</th>
                                    <th width="27%">Supplier</th>
                                    <th width="8%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="breakdown-body"></tbody>
                        </table>
                        <div style="margin-bottom:10px;">
                            Total: <strong id="breakdown-total" class="text-primary">0</strong>% <small class="text-muted">(harus 100%)</small>
                        </div>
                        <button type="button" class="btn btn-default btn-sm" id="btn-add-breakdown" style="margin-bottom:15px;">
                            <i class="fa fa-plus"></i> Tambah Komponen
                        </button>
                    </div>

                <hr>
                <a href="{{ route('ingredients-technical.index') }}" class="btn btn-default btn-lg">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                    <i class="fa fa-save"></i> Simpan Breakdown
                </button>
            </form>
        </div>
    </div>

    <div class="col-md-12" style="margin-top:20px;">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-cubes"></i> Stok Bahan Antara Ini</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-4">
                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr>
                                    <th>Keterangan</th>
                                    <th class="text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Stok Tersedia (Release)</td>
                                    <td class="text-right">
                                        @if($parentStockInfo['total_available'] > 0)
                                            <span class="text-success"><strong>{{ number_format($parentStockInfo['total_available'], 0, ',', '.') }}</strong></span>
                                        @else
                                            <span class="text-danger">0</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td>Stok Total</td>
                                    <td class="text-right">{{ number_format($parentStockInfo['total_qty'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-8" style="text-align:right;">
                        @php
                            $addStockUrl = route('warehouse.gudang-bb.create') . '?' . http_build_query([
                                'ingredient_master_id' => $ingredient->ingredient_master_id,
                                'supplier_id' => $ingredient->supplier_id,
                                'item_id' => $ingredient->id,
                                'redirect_back' => route('ingredients-technical.breakdown', $ingredient->id),
                            ]);
                        @endphp
                        <a href="{{ $addStockUrl }}" class="btn btn-success btn-sm" style="margin-top:30px;">
                            <i class="fa fa-plus-circle"></i> Tambahkan Stok ke Gudang
                        </a>
                    </div>
                </div>

                @if($parentStockBatches->count() > 0)
                <div style="margin-top:10px;">
                    <table id="stock-batches-table" class="table table-bordered table-striped table-condensed" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Batch Number</th>
                                <th>Gudang</th>
                                <th class="text-right">Qty Total</th>
                                <th class="text-right">Qty Tersedia</th>
                                <th class="text-right">Qty Reserved</th>
                                <th>Status QC</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($parentStockBatches as $i => $batch)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td><strong>{{ $batch->batch_number }}</strong></td>
                                <td>{{ $batch->warehouse?->wh_name ?? '-' }}</td>
                                <td class="text-right">{{ number_format($batch->qty_total, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    @if($batch->qty_available > 0)
                                        <span class="text-success"><strong>{{ number_format($batch->qty_available, 0, ',', '.') }}</strong></span>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($batch->qty_reserved, 0, ',', '.') }}</td>
                                <td>
                                    @if($batch->status_qc === 'Release')
                                        <span class="label label-success">Release</span>
                                    @elseif($batch->status_qc === 'Check QC')
                                        <span class="label label-warning">Check QC</span>
                                    @else
                                        <span class="label label-default">{{ $batch->status_qc }}</span>
                                    @endif
                                </td>
                                <td>{{ $batch->date_in ? \Carbon\Carbon::parse($batch->date_in)->format('d/m/Y') : '-' }}</td>
                                <td>{{ $batch->expiry_date ? \Carbon\Carbon::parse($batch->expiry_date)->format('d/m/Y') : '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-muted" style="margin-top:10px;">
                    <i class="fa fa-info-circle"></i>
                    Belum ada stok batch. Bahan antara ini <strong>opsional</strong> punya stok. Jika produksi meracik sendiri (campur air RO + MERAH MUDA langsung), stok tidak perlu diisi.
                </p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    height: 34px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}
#breakdown-total.text-danger { color: #d9534f !important; }

.toggle-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
    font-size: 13px;
    color: #555;
    background: #f0f0f0;
    border: 1px solid #d2d6de;
    border-radius: 20px;
    padding: 7px 16px 7px 9px;
    transition: all .2s;
}
.toggle-switch:hover {
    border-color: #6f42c1;
    background: #f6f1fc;
}
.toggle-switch input { display: none; }
.toggle-track {
    width: 36px; height: 20px;
    background: #ccc;
    border-radius: 20px;
    position: relative;
    transition: background .25s;
    flex-shrink: 0;
}
.toggle-track::after {
    content: '';
    position: absolute;
    top: 2px; left: 2px;
    width: 16px; height: 16px;
    background: #fff;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
    transition: transform .25s;
}
.toggle-switch input:checked + .toggle-track {
    background: #6f42c1;
}
.toggle-switch input:checked + .toggle-track::after {
    transform: translateX(16px);
}
</style>

<script>
$(document).ready(function() {
    var breakdownIdx = 0;
    var searchUrl = '{{ route("ingredients-technical.api.search") }}';
    var saveUrl = '{{ route("ingredients-technical.breakdown.store", $ingredient->id) }}';
    var excludeId = {{ $ingredient->id }};
    var existingRows = @json($existingRows);

    function updateBreakdownTotal() {
        var total = 0;
        $('.breakdown-percentage').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        $('#breakdown-total').text(Math.round(total * 1000) / 1000);
        $('#breakdown-total').toggleClass('text-danger', Math.abs(total - 100) > 0.001);
        $('#breakdown-total').toggleClass('text-primary', Math.abs(total - 100) <= 0.001);
    }

    function addBreakdownRow(data) {
        data = data || {};
        var idx = breakdownIdx++;
        var no = $('#breakdown-body tr').length + 1;
        var $tr = $('<tr>');
        $tr.html(
            '<td class="row-no text-center">' + no + '</td>' +
            '<td><select name="breakdown[' + idx + '][child_ingredient_id]" class="form-control breakdown-ingredient"></select></td>' +
            '<td><input type="number" step="any" min="0" max="100" name="breakdown[' + idx + '][percentage]" class="form-control breakdown-percentage" value="' + (data.percentage != null ? data.percentage : '') + '" placeholder="50"></td>' +
            '<td><span class="breakdown-supplier text-muted">' + (data.supplier_name || '-') + '</span></td>' +
            '<td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-remove-breakdown"><i class="fa fa-trash"></i></button></td>'
        );
        $('#breakdown-body').append($tr);

        var $sel = $tr.find('.breakdown-ingredient');
        $sel.select2({
            placeholder: 'Cari bahan baku...',
            allowClear: true,
            width: '100%',
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term || '', exclude: excludeId };
                },
                processResults: function(res) { return { results: res.results }; },
                cache: true
            }
        });

        if (data.id) {
            var opt = new Option(data.text || ('#' + data.id), data.id, true, true);
            $sel.append(opt).trigger('change');
            $tr.find('.breakdown-supplier').text(data.supplier_name || '-');
        }

        $sel.on('select2:select', function(e) {
            var d = e.params.data || {};
            $tr.find('.breakdown-supplier').text(d.supplier_name || '-');
        });
        $sel.on('select2:clear', function() {
            $tr.find('.breakdown-supplier').text('-');
        });

        $tr.find('.breakdown-percentage').on('input', updateBreakdownTotal);
        $tr.find('.btn-remove-breakdown').on('click', function() {
            $tr.remove();
            renumberRows();
            updateBreakdownTotal();
        });

        updateBreakdownTotal();
    }

    function renumberRows() {
        $('#breakdown-body tr').each(function(i) {
            $(this).find('.row-no').text(i + 1);
        });
    }

    function validateBeforeSave() {
        if (!$('#has_breakdown').prop('checked')) return true;

        var total = 0, filled = 0, missing = false;
        $('#breakdown-body tr').each(function() {
            var child = $(this).find('.breakdown-ingredient').val();
            var pct = parseFloat($(this).find('.breakdown-percentage').val());
            if (child) {
                filled++;
                if (isNaN(pct) || pct <= 0) missing = true;
                else total += pct;
            }
        });

        if (filled === 0 || missing || Math.abs(total - 100) > 0.001) {
            Swal.fire({
                icon: 'error',
                title: 'Breakdown Belum Lengkap',
                text: 'Isi komponen + persentase, dan pastikan total persentase tepat 100%.'
            });
            return false;
        }
        return true;
    }

    $('#has_breakdown').on('change', function() {
        var show = $(this).prop('checked');
        $('#breakdown-wrapper').toggle(show);
        if (show && $('#breakdown-body tr').length === 0 && existingRows.length === 0) {
            addBreakdownRow();
        }
    });
    $('#btn-add-breakdown').on('click', function() { addBreakdownRow(); });

    if ($('#has_breakdown').prop('checked') && existingRows.length > 0) {
        $('#breakdown-wrapper').show();
        $.each(existingRows, function(i, row) { addBreakdownRow(row); });
    } else if ($('#has_breakdown').prop('checked')) {
        $('#breakdown-wrapper').show();
        addBreakdownRow();
    }
    updateBreakdownTotal();

    $('#form-breakdown').on('submit', function(e) {
        e.preventDefault();
        if (!validateBeforeSave()) return false;

        var btn = $('#submit-btn');
        var originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        var payload = {
            _token: '{{ csrf_token() }}',
            has_breakdown: $('#has_breakdown').prop('checked') ? 1 : 0,
            breakdown: []
        };
        $('#breakdown-body tr').each(function() {
            var child = $(this).find('.breakdown-ingredient').val();
            var pct = $(this).find('.breakdown-percentage').val();
            if (child) {
                payload.breakdown.push({
                    child_ingredient_id: child,
                    percentage: pct || 0
                });
            }
        });

        $.ajax({
            url: saveUrl,
            method: 'POST',
            data: payload,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(res) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                btn.prop('disabled', false).html(originalHtml);
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalHtml);
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: xhr.responseJSON?.message || 'Terjadi kesalahan.'
                });
            }
        });
    });

    // Stock batches DataTable
    if ($('#stock-batches-table').length) {
        $('#stock-batches-table').DataTable({
            responsive: true,
            pageLength: 10,
            lengthChange: false,
            searching: false,
            info: true,
            language: {
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ batch",
                infoEmpty: "Tidak ada data",
                infoFiltered: "(difilter dari _MAX_ total batch)"
            }
        });
    }
});
</script>
@endpush
