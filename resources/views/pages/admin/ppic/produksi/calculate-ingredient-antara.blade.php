@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-calculator"></i> {{ $page }}</h3>
            </div>
            <div style="padding:8px 12px;background:#eef4fb;border-bottom:2px solid #c5d9ed;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                @if(request('product') || request('po'))
                <div style="font-size:12px;color:#555;">
                    @if(request('product')) <strong>Produk:</strong> {{ request('product') }} @endif
                    @if(request('po')) &mdash; <strong>PO:</strong> {{ request('po') }} @endif
                </div>
                @endif
            </div>
            <div class="panel-body">
                <input type="hidden" id="hidden-product" value="{{ request('product', '') }}">
                <input type="hidden" id="hidden-po" value="{{ request('po', '') }}">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Pilih Bahan (dengan Breakdown) <span class="text-danger">*</span></label>
                            <select id="select-ingredient" class="form-control select2" style="width:100%;">
                                <option value="">-- Pilih Bahan --</option>
                                @foreach($ingredients as $ing)
                                    <option value="{{ $ing->id }}">
                                        {{ $ing->ingredient_name }}
                                        ({{ optional($ing->ingredientMaster)->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Jumlah Total (gr) <span class="text-danger">*</span></label>
                            <input type="number" id="input-qty" class="form-control" step="0.01" min="0.01"
                                placeholder="Contoh: 122.07" value="{{ request('qty', '') }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-calculate" class="btn btn-primary btn-block">
                                <i class="fa fa-calculator"></i> Hitung
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                <i class="fa fa-refresh"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="result-section" style="display:none;">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading"
                    style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="panel-title"><i class="fa fa-list"></i> Hasil Breakdown</h3>
                    <a href="#" id="btn-print" target="_blank" class="btn btn-default btn-sm">
                        <i class="fa fa-print"></i> Print PDF
                    </a>
                </div>
                <div class="panel-body">
                    <div id="parent-info" class="alert alert-info" style="display:none;margin-bottom:15px;"></div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="result-table" style="margin-bottom:0;">
                            <thead>
                                <tr style="background:#f5f5f5;">
                                    <th style="width:5%;">No</th>
                                    <th style="width:25%;">Nama Bahan</th>
                                    <th style="width:18%;">Supplier</th>
                                    <th style="width:8%;" class="text-center">%</th>
                                    <th style="width:14%;" class="text-right">Kebutuhan (gr)</th>
                                    <th style="width:14%;" class="text-right">Stok Gudang</th>
                                    <th style="width:8%;" class="text-center">Status</th>
                                    <th style="width:10%;" class="text-right">Kekurangan</th>
                                </tr>
                            </thead>
                            <tbody id="result-tbody">
                            </tbody>
                            <tfoot id="result-tfoot" style="display:none;">
                                <tr style="font-weight:bold;background:#f5f5f5;">
                                    <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                    <td id="total-kebutuhan" class="text-right">0</td>
                                    <td id="total-stok" class="text-right">0</td>
                                    <td></td>
                                    <td id="total-kekurangan" class="text-right">0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#select-ingredient').select2({
            placeholder: '-- Pilih Bahan --',
            allowClear: true
        });

        // Auto-fill from URL params
        var urlIg = '{{ request("ig", "") }}';
        var urlQty = '{{ request("qty", "") }}';
        if (urlIg) {
            $('#select-ingredient').val(urlIg).trigger('change');
        }
        if (urlIg && urlQty) {
            setTimeout(function() {
                $('#btn-calculate').click();
            }, 500);
        }

        $('#btn-calculate').on('click', function() {
            var ingId = $('#select-ingredient').val();
            var qty = parseFloat($('#input-qty').val());

            if (!ingId) {
                Swal.fire('Peringatan', 'Pilih bahan terlebih dahulu', 'warning');
                return;
            }
            if (!qty || qty <= 0) {
                Swal.fire('Peringatan', 'Masukkan jumlah total yang valid', 'warning');
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Menghitung...');

            $.get('{{ route("ppic.produksi.api.calculate-ingredient-antara") }}', {
                ingredient_technical_id: ingId,
                qty_total: qty
            }, function(res) {
                if (!res.success) return;

                $('#parent-info').html(
                    '<strong>' + res.parent.name + '</strong> (' + res.parent.master_name + ')' +
                    ' &mdash; Supplier: ' + res.parent.supplier +
                    ' &mdash; <strong>Total: ' + res.qty_total_formatted + ' gr</strong>'
                ).show();

                var $tbody = $('#result-tbody');
                $tbody.empty();
                var totalKebutuhan = 0;
                var totalStok = 0;
                var totalKekurangan = 0;

                $.each(res.children, function(i, c) {
                    var statusClass = c.status === 'CUKUP' ? 'success' : 'danger';
                    var stokDisplay = c.is_unlimited ?
                        '<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>' :
                        c.stock_formatted + ' gr';
                    var kekuranganDisplay = c.selisih > 0 ?
                        '<span class="text-danger">' + c.selisih_formatted + ' gr</span>' :
                        '<span class="text-muted">-</span>';

                    totalKebutuhan += c.qty_needed;
                    totalStok += (c.stock || 0);
                    totalKekurangan += c.selisih;

                    $tbody.append(
                        '<tr>' +
                            '<td class="text-center">' + (i + 1) + '</td>' +
                            '<td><strong>' + c.child_name + '</strong></td>' +
                            '<td>' + c.child_supplier + '</td>' +
                            '<td class="text-center"><strong>' + c.percentage + '%</strong></td>' +
                            '<td class="text-right">' + c.qty_needed_formatted + '</td>' +
                            '<td class="text-right">' + stokDisplay + '</td>' +
                            '<td class="text-center"><span class="label label-' + statusClass + '">' + c.status + '</span></td>' +
                            '<td class="text-right">' + kekuranganDisplay + '</td>' +
                        '</tr>'
                    );
                });

                $('#total-kebutuhan').text(numberFormat(totalKebutuhan) + ' gr');
                $('#total-stok').text(numberFormat(totalStok) + ' gr');
                $('#total-kekurangan').html(totalKekurangan > 0 ?
                    '<span class="text-danger">' + numberFormat(totalKekurangan) + ' gr</span>' :
                    '<span class="text-muted">-</span>');
                $('#result-tfoot').show();
                $('#result-section').show();

                var product = $('#hidden-product').val();
                var po = $('#hidden-po').val();
                var printUrl = '{{ route("ppic.produksi.print-ingredient-antara") }}' +
                    '?ingredient_technical_id=' + ingId +
                    '&qty_total=' + qty;
                if (product) printUrl += '&product=' + encodeURIComponent(product);
                if (po) printUrl += '&po=' + encodeURIComponent(po);
                $('#btn-print').attr('href', printUrl);
            }).fail(function(xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire('Error', msg, 'error');
            }).always(function() {
                $btn.prop('disabled', false).html('<i class="fa fa-calculator"></i> Hitung');
            });
        });

        $('#btn-reset').on('click', function() {
            $('#select-ingredient').val(null).trigger('change');
            $('#input-qty').val('');
            $('#result-section').hide();
            $('#result-tbody').empty();
            $('#result-tfoot').hide();
            $('#parent-info').hide();
        });

        $('#input-qty').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#btn-calculate').click();
            }
        });

        function numberFormat(val) {
            val = parseFloat(val) || 0;
            var rounded = Math.round(val * 100) / 100;
            if (Math.abs(val - rounded) < 0.00001) {
                val = rounded;
            } else {
                val = Math.ceil(val * 100) / 100;
            }
            if (val % 1 === 0) {
                return val.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
            }
            var str = val.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            var parts = str.split(',');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return parts.join(',');
        }
    });
</script>
@endpush
