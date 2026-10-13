@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-group" id="accordion" role="tablist" aria-multiselectable="true">
                    <div class="panel panel-default">
                        <div class="panel-heading" role="tab" id="headingInfo">
                            <h4 class="panel-title">
                                <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapseInfo" aria-expanded="false" aria-controls="collapseInfo" class="collapsed">
                                    <i class="fa fa-info-circle"></i> Informasi Formula & Penamaan BPOM
                                    <i class="fa fa-angle-down pull-right"></i>
                                </a>
                            </h4>
                        </div>
                        <div id="collapseInfo" class="panel-collapse collapse" role="tabpanel" aria-labelledby="headingInfo">
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <h4 class="text-primary" style="margin-top: 0;">Informasi Formula</h4>
                                                <table class="table table-borderless table-condensed">
                                                    <tr>
                                                        <td width="20%"><strong>No. Formula</strong></td>
                                                        <td width="5%">:</td>
                                                        <td><strong class="text-primary">{{ $formula->formula_no }}</strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Nama RND</strong></td>
                                                        <td>:</td>
                                                        <td>{{ $formula->product_name ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Nama PO</strong></td>
                                                        <td>:</td>
                                                        <td>
                                                            @php
                                                                $prodDisplay = '';
                                                                if ($poItem && $poItem->product) {
                                                                    $prodDisplay = strtoupper($poItem->product->brand->brand_name ?? '') . ' ' . ($poItem->product->name ?? '-');
                                                                    if ($poItem->description) {
                                                                        $prodDisplay = $poItem->description . ' - ' . $prodDisplay;
                                                                    }
                                                                } elseif ($poItem && $poItem->description) {
                                                                    $prodDisplay = $poItem->description;
                                                                }
                                                            @endphp
                                                            {{ $prodDisplay ?: '-' }}
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Nama BPOM</strong></td>
                                                        <td>:</td>
                                                        <td>
                                                            @if($bpomData)
                                                                <span class="text-success">
                                                                    <i class="fa fa-file-text-o"></i> {{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}
                                                                </span>
                                                            @else
                                                                <span class="text-danger">
                                                                    <i class="fa fa-exclamation-circle"></i> Belum ada data penamaan
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Customer</strong></td>
                                                        <td>:</td>
                                                        <td>{{ $formula->customer ? $formula->customer->full_name : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>PO Tanggal</strong></td>
                                                        <td>:</td>
                                                        <td>{{ $poItem && $poItem->purchaseOrder && $poItem->purchaseOrder->po_date ? \Carbon\Carbon::parse($poItem->purchaseOrder->po_date)->translatedFormat('d M Y') : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Dibuat Oleh</strong></td>
                                                        <td>:</td>
                                                        <td>{{ $poItem && $poItem->purchaseOrder && $poItem->purchaseOrder->creator ? $poItem->purchaseOrder->creator->name : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Brand Produk</strong></td>
                                                        <td>:</td>
                                                        <td>
                                                            @if($bpomData)
                                                                <i class="fa fa-tag text-muted"></i> {{ $bpomData['brand_name'] }}
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </table>

                                        @if($bpomData)
                                        <h4 class="text-primary" style="margin-top: 20px;">Detail Penamaan BPOM</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-sm">
                                                <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                                    <tr>
                                                        <th>PENAMAAN</th>
                                                        <th>NETTO</th>
                                                        <th>KEMASAN PRIMER</th>
                                                        <th>BENTUK</th>
                                                        <th>WARNA</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td><strong>{{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}</strong></td>
                                                        <td>{{ $bpomData['nettos'] }}</td>
                                                        <td>{{ $bpomData['packaging_primer'] }}</td>
                                                        <td>{{ $bpomData['product_form'] }}</td>
                                                        <td>{{ $bpomData['product_color'] }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h4 class="text-primary" style="margin-top: 20px;">Daftar Bahan Baku & Inciname</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover">
                                <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="8%">Fase</th>
                                        <th width="40%">Bahan Baku</th>
                                        <th width="15%">Fungsi</th>
                                        <th width="10%">%</th>
                                        <th width="10%">Inci</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ingredients as $ingredient)
                                    <tr class="{{ !$ingredient['has_inciname'] ? 'danger' : '' }}">
                                        <td class="text-center">{{ $ingredient['no'] }}</td>
                                        <td class="text-center"><span class="badge badge-info">{{ $ingredient['fase'] }}</span></td>
                                        <td>
                                            <small><strong>{{ $ingredient['ingredient_name'] }}</strong></small><br>
                                            <small class="text-muted"><i class="fa fa-building-o"></i> {{ $ingredient['supplier'] }}</small>
                                        </td>
                                        <td><small>{{ $ingredient['function'] }}</small></td>
                                        <td class="text-right">{{ rtrim(rtrim(number_format($ingredient['percentage'], 3, ',', '.'), '0'), ',') }}%</td>
                                        <td class="text-center">
                                            @if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0)
                                                <a href="#" 
                                                   class="inci-info-btn" 
                                                   data-toggle="popover" 
                                                   data-trigger="hover" 
                                                   data-placement="left"
                                                   data-html="true"
                                                   data-content='
                                                   <div>
                                                       <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 15px;">
                                                           <i class="fa fa-flask"></i> <strong style="font-size: 13px;">INCI Name Information</strong>
                                                       </div>
                                                       @foreach($ingredient['inciname_list'] as $index => $inci)
                                                       <div style="background: #f8f9fa; padding: 12px 15px; margin-bottom: 8px; border-left: 3px solid #667eea;">
                                                           <div style="margin-bottom: 8px;">
                                                               <strong style="color: #667eea; font-size: 14px; display: block;">{{ $inci['inci_name'] }}</strong>
                                                           </div>
                                                           <table style="width: 100%; font-size: 12px; color: #495057;">
                                                               <tr>
                                                                   <td style="width: 90px; padding: 2px 0; vertical-align: top;">
                                                                       <i class="fa fa-percent" style="width: 18px; color: #6c757d;"></i>
                                                                       <span style="color: #6c757d;">Breakdown:</span>
                                                                   </td>
                                                                   <td style="padding: 2px 0; vertical-align: top;">
                                                                        <strong>{{ rtrim(rtrim(number_format($inci['percentage_breakdown'], 12, '.', ''), '0'), '.') }}%</strong>
                                                                   </td>
                                                               </tr>
                                                               <tr>
                                                                   <td style="width: 90px; padding: 2px 0; vertical-align: top;">
                                                                       <i class="fa fa-cog" style="width: 18px; color: #6c757d;"></i>
                                                                       <span style="color: #6c757d;">Function:</span>
                                                                   </td>
                                                                   <td style="padding: 2px 0; vertical-align: top;">
                                                                       <strong>{{ $inci['function_name'] }}</strong>
                                                                   </td>
                                                               </tr>
                                                           </table>
                                                       </div>
                                                       @endforeach
                                                   </div>
                                                   '
                                                   style="cursor: pointer;">
                                                    <i class="fa fa-check-circle text-success" style="font-size: 16px;"></i>
                                                </a>
                                            @else
                                                <i class="fa fa-times-circle text-danger" style="font-size: 16px;"></i>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Tidak ada data bahan baku</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                        <td class="text-right"><strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 4, ',', '.'), '0'), ',') }}%</strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;margin-bottom:8px;">
                            <h4 class="text-primary" style="margin:0;">Breakdown INCINAME</h4>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <select id="select-view-mode" class="form-control input-sm" style="width:170px;font-size:12px;">
                                    <option value="rnd" {{ $type === 'rnd' ? 'selected' : '' }}>Research &amp; Development</option>
                                    <option value="registrasi" {{ $type === 'regist' ? 'selected' : '' }}>Registrasi</option>
                                </select>
                                <a id="btn-print-report"
                                   href="{{ route('registration.formulation-inciname.print', $formula->id) }}?type={{ $type }}"
                                   class="btn btn-success btn-sm" target="_blank">
                                    <i class="fa fa-print"></i> Print Report
                                </a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover">
                                <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                    <tr>
                                        <th width="8%">No</th>
                                        <th width="30%">Bahan Baku</th>
                                        <th width="30%">Inciname</th>
                                        <th width="20%">Fungsi</th>
                                        <th width="12%">Konversi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $no = 1; @endphp
                                    @foreach($ingredients as $ingredient)
                                        @if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0)
                                            @foreach($ingredient['inciname_list'] as $index => $inci)
                                            @php $conversion = ($ingredient['percentage'] / 100) * $inci['percentage_breakdown']; @endphp
                                            <tr data-ingredient-percentage="{{ $ingredient['percentage'] }}"
                                                data-inci-name="{{ strtolower(trim($inci['inci_name'])) }}"
                                                data-ingredient-name="{{ strtolower(trim($ingredient['ingredient_name'])) }}"
                                                data-conversion="{{ $conversion }}">
                                                <td class="text-center">{{ $no++ }}</td>
                                                @if($index == 0)
                                                <td rowspan="{{ count($ingredient['inciname_list']) }}" style="vertical-align: middle;">
                                                    <small>{{ $ingredient['ingredient_name'] }}</small>
                                                    <a href="#" 
                                                       class="calculation-info-btn" 
                                                       data-toggle="popover" 
                                                       data-trigger="hover" 
                                                       data-placement="right"
                                                       data-html="true"
                                                       data-content='
                                                       <div style="min-width: 280px;">
                                                           <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 15px;">
                                                               <i class="fa fa-calculator"></i> <strong style="font-size: 13px;">Perhitungan Konversi</strong>
                                                           </div>
                                                           <div style="background: #f8f9fa; padding: 12px; border-radius: 4px; margin-bottom: 10px;">
                                                               <div style="margin-bottom: 8px;">
                                                                   <strong style="color: #667eea;">Bahan Baku:</strong><br>
                                                                   <span style="font-size: 13px;">{{ $ingredient['ingredient_name'] }}</span>
                                                               </div>
                                                               <div style="margin-bottom: 8px;">
                                                                   <strong style="color: #667eea;">% Bahan dalam Formula:</strong><br>
                                                                   <span style="font-size: 14px; font-weight: bold;">{{ rtrim(rtrim(number_format($ingredient['percentage'], 3, '.', ''), '0'), '.') }}%</span>
                                                               </div>
                                                           </div>
                                                           <div style="font-size: 12px; color: #495057; padding: 5px;">
                                                               <strong style="display: block; margin-bottom: 8px; color: #333;">Rumus untuk setiap INCI:</strong>
                                                               @foreach($ingredient['inciname_list'] as $inciItem)
                                                               @php
                                                                   $conv = ($ingredient['percentage'] / 100) * $inciItem['percentage_breakdown'];
                                                                    $convFormatted = rtrim(rtrim(number_format($conv, 12, '.', ''), '0'), '.');
                                                                   $percentBahan = rtrim(rtrim(number_format($ingredient['percentage'], 3, '.', ''), '0'), '.');
                                                                    $percentInci = rtrim(rtrim(number_format($inciItem['percentage_breakdown'], 12, '.', ''), '0'), '.');
                                                               @endphp
                                                               <div style="background: white; padding: 10px; margin-bottom: 8px; border-left: 3px solid #667eea; border-radius: 3px;">
                                                                   <div style="font-weight: bold; color: #667eea; margin-bottom: 5px;">{{ $inciItem['inci_name'] }}</div>
                                                                   <div style="font-family: monospace; background: #f0f0f0; padding: 8px; border-radius: 3px; margin-bottom: 5px;">
                                                                       ({{ $percentBahan }}% ÷ 100) × {{ $percentInci }}%
                                                                   </div>
                                                                   <div style="text-align: right; font-weight: bold; color: #28a745;">
                                                                       = {{ $convFormatted }}%
                                                                   </div>
                                                               </div>
                                                               @endforeach
                                                           </div>
                                                       </div>
                                                       '
                                                       style="cursor: pointer; margin-left: 5px;">
                                                        <i class="fa fa-info-circle text-info" style="font-size: 14px;"></i>
                                                    </a>
                                                </td>
                                                @endif
                                                <td><small>{{ $inci['inci_name'] }}</small></td>
                                                <td><small>{{ $inci['function_name'] }}</small></td>
                                                <td class="text-right conversion-cell" style="vertical-align: middle; background-color: #e8f5e9;">
                                                    <small><strong class="text-success conversion-value">
                                                        @php
                                                            $conversion = ($ingredient['percentage'] / 100) * $inci['percentage_breakdown'];
                                                            // Use higher precision (8 decimals) before trimming to avoid rounding issues
                                                             echo rtrim(rtrim(number_format($conversion, 12, '.', ''), '0'), '.');
                                                        @endphp%
                                                    </strong></small>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="4" class="text-right"><strong>TOTAL KONVERSI</strong></td>
                                        <td class="text-right">
                                            <strong id="total-conversion" class="text-success">
                                                @php
                                                    $totalConversion = 0;
                                                    foreach($ingredients as $ingredient) {
                                                        if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0) {
                                                            foreach($ingredient['inciname_list'] as $inci) {
                                                                $conversion = ($ingredient['percentage'] / 100) * $inci['percentage_breakdown'];
                                                                $totalConversion += $conversion;
                                                            }
                                                        }
                                                    }
                                                     echo rtrim(rtrim(number_format($totalConversion, 12, '.', ''), '0'), '.');
                                                @endphp%
                                            </strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 20px;">
                    <a href="{{ route('registration.formulation-inciname.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke List
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td {
    border: none !important;
    padding: 5px 8px !important;
}
.table-condensed td {
    padding: 5px 8px !important;
}
.table-hover tbody tr.danger:hover {
    background-color: #f2dede !important;
}
.table tbody tr.danger {
    background-color: #f9e6e6;
}
.panel-title a {
    display: block;
    text-decoration: none;
    color: #333;
}
.panel-title a:hover {
    text-decoration: none;
    color: #337ab7;
}
.panel-title a .fa-angle-down {
    transition: transform 0.3s;
}
.panel-title a.collapsed .fa-angle-down {
    transform: rotate(-90deg);
}
.popover {
    max-width: 350px !important;
    width: 350px !important;
    border: none;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
}
.popover-content {
    padding: 0;
    width: 350px;
}
.inci-info-btn {
    text-decoration: none;
    transition: all 0.3s;
}
.inci-info-btn:hover {
    transform: scale(1.2);
}
@media (max-width: 768px) {
    .col-md-7, .col-md-5 {
        margin-bottom: 20px;
    }
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
     $('[data-toggle="popover"]').popover({
        html: true,
        container: 'body',
        trigger: 'hover',
        template: '<div class="popover" role="tooltip"><div class="arrow"></div><div class="popover-content"></div></div>'
    });

    // ── Highlight duplikat INCI name ─────────────────────────────────────────
    var inciColors = [
        '#fff3cd','#d4edda','#d1ecf1','#f8d7da','#e2d9f3',
        '#fde8d8','#d6eaf8','#d5f5e3','#fef9e7','#f9ebea'
    ];
    var tbody = $('table').last().find('tbody');

    function highlightDuplicates($tbody) {
        var inciCount = {};
        $tbody.find('tr').each(function() {
            var name = $(this).data('inci-name');
            if (name) inciCount[name] = (inciCount[name] || 0) + 1;
        });

        var colorMap = {};
        var colorIdx = 0;
        $.each(inciCount, function(name, count) {
            if (count > 1) {
                colorMap[name] = inciColors[colorIdx % inciColors.length];
                colorIdx++;
            }
        });

        $tbody.find('tr').each(function() {
            var name = $(this).data('inci-name');
            // Reset dulu
            $(this).find('td').css('background-color', '');
            if (name && colorMap[name]) {
                $(this).find('td').each(function() {
                    if (!$(this).hasClass('conversion-cell')) {
                        $(this).css('background-color', colorMap[name]);
                    }
                });
                $(this).find('td').eq(2).css({ 'background-color': colorMap[name], 'font-weight': 'bold' });
            }
        });
    }

    // ── Flatten rowspan saat load agar sort bisa bekerja ─────────────────────
    (function flattenTable() {
        var $tbody = tbody;
        var currentBahanHtml = '';

        $tbody.find('tr').each(function() {
            var $tr = $(this);
            var $bahanTd = $tr.find('td[rowspan]');
            if ($bahanTd.length) {
                currentBahanHtml = $bahanTd.removeAttr('rowspan')[0].outerHTML;
            } else {
                var $noTd = $tr.find('td:first');
                $noTd.after($(currentBahanHtml));
            }
        });
    })();

    // ── Highlight ingredient yang sama (1 bahan > 1 inci) ────────────────────
    var ingredientBorderColors = [
        '#3498db','#e74c3c','#2ecc71','#9b59b6','#f39c12',
        '#1abc9c','#e67e22','#34495e','#c0392b','#16a085'
    ];

    function highlightSameIngredient($tbody) {
        // Reset border kiri
        $tbody.find('tr td:nth-child(2)').css('border-left', '');

        var ingCount = {};
        $tbody.find('tr').each(function() {
            var name = $(this).data('ingredient-name');
            if (name) ingCount[name] = (ingCount[name] || 0) + 1;
        });

        var ingColorMap = {};
        var idx = 0;
        $.each(ingCount, function(name, count) {
            if (count > 1) {
                ingColorMap[name] = ingredientBorderColors[idx % ingredientBorderColors.length];
                idx++;
            }
        });

        $tbody.find('tr').each(function() {
            var name = $(this).data('ingredient-name');
            // Reset
            $(this).find('td').css('border-left', '');
            $(this).find('td:nth-child(2)').css('border-left', '');

            if (name && ingColorMap[name]) {
                var color = ingColorMap[name];
                // Border kiri tebal di seluruh baris sebagai penanda grup
                $(this).find('td').first().css('border-left', '4px solid ' + color);
                $(this).find('td:nth-child(2)').css({
                    'border-left': '4px solid ' + color,
                    'background-color': 'rgba(' + hexToRgb(color) + ',0.07)'
                });
            }
        });
    }

    function hexToRgb(hex) {
        var r = parseInt(hex.slice(1,3),16);
        var g = parseInt(hex.slice(3,5),16);
        var b = parseInt(hex.slice(5,7),16);
        return r+','+g+','+b;
    }

    highlightDuplicates(tbody);
    highlightSameIngredient(tbody);

    // ── Simpan urutan asli (RnD) setelah flatten ─────────────────────────────
    var originalOrder = tbody.find('tr').get().map(function(row, i) {
        return { row: row, index: i };
    });

    function applyOrder(rows) {
        tbody.empty();
        var no = 1;
        $.each(rows, function(i, row) {
            $(row).find('td:first').text(no++);
            tbody.append(row);
        });
        highlightDuplicates(tbody);
        highlightSameIngredient(tbody);
    }

    // ── Dropdown view mode ────────────────────────────────────────────────────
    var basePrintUrl = '{{ route('registration.formulation-inciname.print', $formula->id) }}';

    function syncPrintButton(mode) {
        var typeParam = (mode === 'registrasi') ? 'regist' : 'rnd';
        $('#btn-print-report').attr('href', basePrintUrl + '?type=' + typeParam);
    }

    $('#select-view-mode').on('change', function() {
        var mode = $(this).val();
        syncPrintButton(mode);
        if (mode === 'rnd') {
            // Kembalikan ke urutan asli (urutan Daftar Bahan Baku & Inciname)
            applyOrder(originalOrder.map(function(o) { return o.row; }));
        } else {
            // Registrasi: sort konversi DESC, jika sama inci_name ASC
            var rows = tbody.find('tr').get();
            rows.sort(function(a, b) {
                var valA = parseFloat($(a).data('conversion')) || 0;
                var valB = parseFloat($(b).data('conversion')) || 0;
                if (valB !== valA) return valB - valA;
                var nameA = ($(a).data('inci-name') || '').toString();
                var nameB = ($(b).data('inci-name') || '').toString();
                return nameA.localeCompare(nameB);
            });
            applyOrder(rows);
        }
    });

});
</script>
@endpush
