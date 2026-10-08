@extends('layouts.admin.app')
@section('title', $page)
@php
    $prod = $item->production;
    $check = $check ?? $prod?->check ?? $prod?->poItems?->first()?->check;
    $poItem = $check?->poItem;
    $uom = $check?->uom?->symbol ?? $prod?->uom?->symbol ?? 'gr';
    $prodDate = $prod?->production_date ?? $item->production_date;
    $fmt = function($v) {
        return \App\Helpers\QuantityFormatter::formatGoogleSheet($v);
    };
    $statusTexts = ['pending' => 'Pending', 'planned' => 'Direncanakan', 'in_progress' => 'Diproses', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
    $statusLabels = ['pending' => 'label-default', 'planned' => 'label-info', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'rejected' => 'label-danger'];
    $statusIcons = ['pending' => 'fa-hourglass-half', 'planned' => 'fa-calendar-check-o', 'in_progress' => 'fa-cogs', 'completed' => 'fa-check-circle', 'rejected' => 'fa-times-circle'];
    $productName = ($poItem && $poItem->product)
        ? (($poItem->product->brand->brand_name ?? '') . ' ' . $poItem->product->name)
        : (($prod?->product ? ($prod->product->brand->brand_name ?? '') . ' ' . $prod->product->name : '-'));
    $formulaNo = $check?->formula?->formula_no ?? $prod?->formula?->formula_no ?? '-';
    $poNumber = $check?->purchaseOrder?->po_number ?? $prod?->purchaseOrder?->po_number ?? '-';
    $customerName = $check?->purchaseOrder?->customer?->full_name ?? $prod?->purchaseOrder?->customer?->full_name ?? '-';
    $qtyGr = in_array($uom, ['kg', 'L']) ? $item->qty : $item->qty * 1000;
    $machineName = $item->machine?->machine_name ?? $prod?->machine?->machine_name ?? '-';
    $statusLabel = $statusLabels[$item->status] ?? 'label-default';
    $statusText = $statusTexts[$item->status] ?? $item->status;
    $statusIcon = $statusIcons[$item->status] ?? 'fa-question-circle';
    $poItemsList = $prod->poItems->load('check', 'purchaseOrder.customer');
    $isMerged = $poItemsList->count() > 1;
@endphp
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-cube"></i> {{ $page }}
                    @if(($prod?->category?->value ?? 'finished_goods') === 'sample')
                        <span style="background:#f39c12;color:#fff;padding:3px 10px;border-radius:3px;font-size:11px;font-weight:bold;margin-left:8px;">SAMPLE</span>
                    @endif
                </h3>
            </div>
            <div class="panel-body">

                {{-- Header info singkat --}}
                <div class="row" style="margin-bottom:14px;">
                    <div class="col-md-4 col-sm-4">
                        <div style="padding:10px 12px;background:#f5f8fb;border-left:4px solid #3c8dbc;border-radius:4px;">
                            <small class="text-muted"><i class="fa fa-barcode"></i> No. Batch</small>
                            <div style="font-size:20px;font-weight:bold;color:#2c3e50;">{{ $item->batch_no }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-4">
                        <div style="padding:10px 12px;background:#f5f8fb;border-left:4px solid #27ae60;border-radius:4px;">
                            <small class="text-muted"><i class="fa fa-tag"></i> Produk</small>
                            <div style="font-size:14px;font-weight:bold;color:#2c3e50;">{{ $productName }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-4">
                        <div style="padding:10px 12px;background:#f5f8fb;border-left:4px solid #f39c12;border-radius:4px;">
                            <small class="text-muted"><i class="fa fa-wrench"></i> Mesin</small>
                            <div style="font-size:14px;font-weight:bold;color:#2c3e50;">{{ $machineName }}</div>
                        </div>
                    </div>
                </div>

                {{-- Stat boxes --}}
                <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                    <div class="small-box text-center" style="flex:1 1 170px;background:#eaf4fb;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:24px;font-weight:bold;color:#2980b9;"><i class="fa fa-industry" style="font-size:18px;"></i> {{ $fmt($prod?->qty_production ?? 0) }}</div>
                        <div style="font-size:11px;color:#666;">Qty Produksi (unit)</div>
                    </div>
                    <div class="small-box text-center" style="flex:1 1 170px;background:#fdeef0;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:24px;font-weight:bold;color:#c0392b;">
                            @if($check && $check->overhead_type !== 'None')
                                {{ $check->overhead_type === 'Persentase' ? $fmt($check->overhead_value) . ' %' : $fmt($check->overhead_value) . ' ' . $uom }}
                            @else
                                -
                            @endif
                        </div>
                        <div style="font-size:11px;color:#666;">Overhead
                            @if(isset($poItemsList) && $poItemsList->count() > 1)
                                <span class="label label-info" style="font-size:9px;"><i class="fa fa-link"></i> {{ $poItemsList->count() }} PO</span>
                            @endif
                        </div>
                    </div>
                    <div class="small-box text-center" style="flex:1 1 170px;background:#eafaf1;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:20px;font-weight:bold;color:#27ae60;white-space:nowrap;"><i class="fa fa-balance-scale" style="font-size:16px;"></i> {{ $fmt($prod?->total_production ?? 0) }} gr <span style="font-weight:normal;color:#bbb;">/</span> {{ $fmt($item->qty) }} kg</div>
                        <div style="font-size:11px;color:#666;">Total Produksi / Qty Batch</div>
                    </div>
                    <div class="small-box text-center" style="flex:1 1 170px;background:#fef9e7;border-radius:6px;padding:14px 10px;margin:0;">
                        <div style="font-size:24px;font-weight:bold;color:#f39c12;"><i class="fa fa-cubes" style="font-size:18px;"></i> {{ $fmt($prod?->total_lot ?? 0) }}</div>
                        <div style="font-size:11px;color:#666;">Total Lot</div>
                    </div>
                </div>

                {{-- Detail 2 kolom --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-info">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-industry"></i> Info Produksi &amp; Produk</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-hover" style="margin-bottom:0;">
                                    <tbody>
                                        <tr>
                                            <td style="width:40%;padding-left:16px;"><i class="fa fa-file-text-o text-primary" style="width:22px;"></i> No. Produksi</td>
                                            <td><strong>{{ $prod?->production_no ?? '-' }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-shopping-cart text-primary" style="width:22px;"></i> No. PO</td>
                                            <td>
                                                @php
                                                    $allPoNumbers = $poItemsList->map(fn($p) => $p->purchaseOrder?->po_number ?? '-')->filter()->unique()->values();
                                                @endphp
                                                @if($allPoNumbers->count() > 1)
                                                    @foreach($allPoNumbers as $pn)
                                                        <strong>{{ $pn }}</strong><br>
                                                    @endforeach
                                                    <span class="label label-info" style="font-size:9px;"><i class="fa fa-link"></i> Merge {{ $allPoNumbers->count() }} PO</span>
                                                @else
                                                    <strong>{{ $poNumber }}</strong>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-building-o text-primary" style="width:22px;"></i> Customer</td>
                                            <td>{{ $customerName }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-flask text-primary" style="width:22px;"></i> No. Formula</td>
                                            <td>{{ $formulaNo }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-cube text-primary" style="width:22px;"></i> Netto</td>
                                            <td>{{ $fmt($prod?->netto ?? 0) }} {{ $uom }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-list-ol text-primary" style="width:22px;"></i> Qty PO</td>
                                            <td>{{ $fmt($prod?->qty_po ?? 0) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-cubes"></i> Info Batch</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-hover" style="margin-bottom:0;">
                                    <tbody>
                                        <tr>
                                            <td style="width:40%;padding-left:16px;"><i class="fa fa-barcode text-success" style="width:22px;"></i> No. Batch</td>
                                            <td><strong>{{ $item->batch_no }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-weight text-success" style="width:22px;"></i> Qty (kg)</td>
                                            <td>{{ $fmt($item->qty) }} kg</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-balance-scale text-success" style="width:22px;"></i> Qty ({{ $uom }})</td>
                                            <td>{{ $fmt($qtyGr) }} {{ $uom }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-calendar text-success" style="width:22px;"></i> Tanggal Produksi</td>
                                            <td>{{ $item->production_date ? date('d/m/Y', strtotime($item->production_date)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-clock-o text-success" style="width:22px;"></i> Expired Date</td>
                                            <td>{{ $item->expired_date ? date('d/m/Y', strtotime($item->expired_date)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-cog text-success" style="width:22px;"></i> Status</td>
                                            <td>
                                                <span class="label {{ $statusLabel }}">
                                                    <i class="fa {{ $statusIcon }}"></i> {{ $statusText }}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Informasi lainnya --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-warning">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-info-circle"></i> Informasi Lainnya</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <table class="table table-hover" style="margin-bottom:0;">
                                    <tbody>
                                        <tr>
                                            <td style="width:40%;padding-left:16px;"><i class="fa fa-calendar text-warning" style="width:22px;"></i> Tanggal Produksi</td>
                                            <td>{{ $prodDate ? date('d/m/Y', strtotime($prodDate)) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-percent text-warning" style="width:22px;"></i> Overhead</td>
                                            <td>
                                                @if($check && $check->overhead_type !== 'None')
                                                    {{ $check->overhead_type === 'Persentase' ? $fmt($check->overhead_value) . ' %' : $fmt($check->overhead_value) . ' ' . $uom }}
                                                @else
                                                    -
                                                @endif
                                                @if($isMerged)
                                                    <span class="label label-info" style="font-size:9px;"><i class="fa fa-link"></i> {{ $poItemsList->count() }} PO digabung</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding-left:16px;"><i class="fa fa-user text-warning" style="width:22px;"></i> Dibuat Oleh</td>
                                            <td>{{ $prod?->creator?->name ?? '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-sticky-note-o"></i> Catatan</h4>
                            </div>
                            <div class="panel-body">
                                @if($prod?->notes)
                                    <p style="margin:0;">{{ $prod->notes }}</p>
                                @else
                                    <p style="margin:0;color:#999;"><i class="fa fa-minus-circle"></i> Tidak ada catatan</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kop Batch Records --}}
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default" style="border-left: 4px solid #8e44ad;">
                            <div class="panel-heading" style="background:#f3e5f5; padding: 8px 15px;">
                                <h4 class="panel-title"><i class="fa fa-file-text-o text-purple"></i> Dokumen Kop Batch Record</h4>
                            </div>
                            <div class="panel-body" style="padding: 0;">
                                @if($item->kopBatchRecords)
                                    <table class="table table-hover" style="margin-bottom:0;">
                                        <thead>
                                            <tr style="background:#f8f9fa;">
                                                <th style="width:25%;">Type Dokumen</th>
                                                <th style="width:35%;">Nomor Dokumen</th>
                                                <th style="width:20%;">Mengganti</th>
                                                <th style="width:20%;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $kopDocs = [
                                                    'Catatan Penimbangan Batch' => $item->kopBatchRecords->batchWeighingRecord,
                                                    'Catatan Pengolahan Batch' => $item->kopBatchRecords->rawMaterial,
                                                    'Catatan Pengemasan Batch' => $item->kopBatchRecords->packaging,
                                                    'Daftar Pemeriksaan Kesiapan Sarana' => $item->kopBatchRecords->facilityReadinessChecklist,
                                                    'Catatan Inspeksi Jalur Pengemasan' => $item->kopBatchRecords->packagingLineInspection,
                                                    'Catatan Pengkajian Batch' => $item->kopBatchRecords->batchReviewRecord,
                                                ];
                                            @endphp
                                            @foreach($kopDocs as $label => $doc)
                                                @if($doc)
                                                    <tr>
                                                        <td><strong>{{ $label }}</strong></td>
                                                        <td>{{ $doc->number ?? '-' }}</td>
                                                        <td>
                                                            @if($doc->replaces)
                                                                <span class="label label-info">{{ $doc->replaces->number }}</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($doc->is_active)
                                                                <span class="label label-success">Aktif</span>
                                                            @else
                                                                <span class="label label-default">Non-Aktif</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @else
                                                    <tr>
                                                        <td><strong>{{ $label }}</strong></td>
                                                        <td class="text-muted">— Belum ditautkan —</td>
                                                        <td></td>
                                                        <td></td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <div style="padding: 20px; text-align: center; color: #999;">
                                        <i class="fa fa-link-break" style="font-size:24px;margin-bottom:8px;"></i><br>
                                        Belum ada data Kop Batch Record yang tertaut untuk batch ini.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Rincian PO Merge --}}
                @if($isMerged)
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-info">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-link"></i> Rincian PO Merge ({{ $poItemsList->count() }} PO digabung)</h4>
                            </div>
                            <div class="panel-body" style="padding:0;">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover" style="margin-bottom:0;">
                                        <thead>
                                            <tr style="background:#d9edf7;">
                                                <th style="width:5%;text-center;">No</th>
                                                <th style="width:20%;">No. PO</th>
                                                <th style="width:20%;">Customer</th>
                                                <th style="width:10%;" class="text-right">Qty PO (unit)</th>
                                                <th style="width:10%;" class="text-right">Overhead</th>
                                                <th style="width:12%;" class="text-right">Total Produksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $baseQty = 0;
                                                $overheadVal = 0;
                                                $overheadType = 'None';
                                            @endphp
                                            @foreach($poItemsList as $idx => $poi)
                                            @php
                                                $poCheck = $poi->check;
                                                $poCustomer = $poi->purchaseOrder?->customer?->full_name ?? '-';
                                                $poNumber = $poi->purchaseOrder?->po_number ?? '-';
                                                $poQty = $poi->qty ?? 0;
                                                $poTotalProdGr = $poCheck?->total_produksi ?? 0;
                                                $poOverheadType = $poCheck?->overhead_type ?? 'None';
                                                $poOverheadVal = $poCheck?->overhead_value ?? 0;
                                                $overheadType = $poOverheadType;
                                                $overheadVal = $poOverheadVal;
                                                $baseQty += $poQty;
                                            @endphp
                                            <tr>
                                                <td class="text-center">{{ $idx + 1 }}</td>
                                                <td><strong>{{ $poNumber }}</strong></td>
                                                <td>{{ $poCustomer }}</td>
                                                <td class="text-right">{{ fmt_qty($poQty) }}</td>
                                                <td class="text-right">
                                                    @if($poOverheadType === 'Persentase')
                                                        {{ fmt_qty($poOverheadVal) }}%
                                                    @elseif($poOverheadType === 'Nominal')
                                                        {{ fmt_qty($poOverheadVal) }} {{ $uom }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="text-right"><strong>{{ fmt_qty($poTotalProdGr) }} gr</strong></td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr style="background:#e8f8f5;font-weight:bold;">
                                                <td colspan="3" class="text-right"><strong>Total Gabungan</strong></td>
                                                <td class="text-right">{{ fmt_qty($baseQty) }}</td>
                                                <td class="text-right">
                                                    @if($overheadType === 'Persentase')
                                                        {{ fmt_qty($overheadVal) }}%
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="text-right" style="color:#27ae60;"><strong>{{ fmt_qty($prod->total_production) }} gr</strong></td>
                                            </tr>
                                            @if($overheadType === 'Persentase')
                                            <tr style="background:#fef9e7;">
                                                <td colspan="3"></td>
                                                <td colspan="3" style="font-size:11px;color:#888;">
                                                    @php
                                                        $nettoPerUnit = $overheadVal > 0
                                                            ? ($prod->total_production / (1 + $overheadVal / 100)) / max($baseQty, 1)
                                                            : ($prod->total_production / max($baseQty, 1));
                                                    @endphp
                                                    <i class="fa fa-info-circle"></i>
                                                    Base: {{ fmt_qty($baseQty) }} unit &times; {{ fmt_qty($nettoPerUnit) }} gr/unit = {{ fmt_qty($baseQty * $nettoPerUnit) }} gr
                                                    &nbsp;+&nbsp; Overhead {{ fmt_qty($overheadVal) }}% = <strong>{{ fmt_qty($prod->total_production) }} gr</strong>
                                                    &nbsp;&nbsp;<span class="label label-info" style="font-size:9px;"><i class="fa fa-link"></i> Merge {{ $poItemsList->count() }} PO</span>
                                                </td>
                                            </tr>
                                            @endif
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Bahan Baku --}}
                @if($formulaDetails->isNotEmpty())
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-primary">
                            <div class="panel-heading">
                                <h4 class="panel-title"><i class="fa fa-flask"></i> Bahan Baku</h4>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover" style="margin-bottom:0;">
                                        <thead>
                                            <tr style="background:#e8e8e8;">
                                                <th style="width:1%;white-space:nowrap;">No</th>
                                                <th>Nama Bahan</th>
                                                <th style="width:12%;">No. Batch BB</th>
                                                <th style="width:10%;">Qty Booking</th>
                                                <th style="width:18%;">Qty Keluar Yang Ditimbang</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $no = 0; @endphp
                                            @foreach($formulaDetails as $d)
                                            @php
                                                $no++;
                                                $batchRows = $detailBatchRows[$d->id] ?? [];
                                                $totalSubRows = max(1, count($batchRows));
                                                $sup = $d->supplier;
                                                $supplierName = '-';
                                                if ($sup) {
                                                    $name = trim(($sup->prefix ?? '') . ' ' . ($sup->supplier_name ?? ''));
                                                    $supplierName = $name ?: '-';
                                                }
                                            @endphp
                                            @for($r = 0; $r < $totalSubRows; $r++)
                                            @php
                                                $br = $batchRows[$r] ?? [];
                                                $batchNo = $br['batch_no'] ?? '-';
                                                $qty = $br['qty'] ?? 0;
                                                $qtyAvail = $br['qty_available'] ?? 0;
                                                $origAvail = $br['orig_available'] ?? 0;
                                                $origUomSymbol = $br['orig_uom_symbol'] ?? 'gr';
                                                $reserveId = $br['reserve_id'] ?? null;
                                                $is_unlimited = $br['is_unlimited'] ?? false;
                                                $no_booking = $br['no_booking'] ?? false;
                                                $kebutuhan = $br['kebutuhan'] ?? 0;
                                                $weighedQty = (float)($br['weighed_qty'] ?? 0);
                                                $consumedQty = $br['_consumed_qty'] ?? ($reserveId && isset($consumedQtyMap[$reserveId]) ? $consumedQtyMap[$reserveId] : null);
                                                $isWeighed = $weighedQty > 0;
                                                $defaultQty = $isWeighed ? $weighedQty : $qty;
                                                if ($consumedQty !== null) {
                                                    $defaultQty = $consumedQty;
                                                }
                                                $selisih = \App\Helpers\QuantityFormatter::roundToTwoDecimals($defaultQty) - \App\Helpers\QuantityFormatter::roundToTwoDecimals($qty);
                                            @endphp
                                            @if($no_booking)
                                            <tr class="text-muted" style="background:#f9f9f9;">
                                                <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;">{{ $no }}</td>
                                                <td><strong>{{ $d->ingredientMaster ? $d->ingredientMaster->name : '-' }}</strong><br><i class="fa fa-building"></i> {{ $supplierName }}</td>
                                                <td>-</td>
                                                <td class="text-right">{{ fmt_qty($kebutuhan) }} gr</td>
                                                <td><span class="label label-default"><i class="fa fa-clock-o"></i> Belum Dibooking</span></td>
                                            </tr>
                                            @else
                                            <tr>
                                                <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;">{{ $r === 0 ? $no : '' }}</td>
                                                @if($r === 0)<td rowspan="{{ $totalSubRows }}"><strong>{{ $d->ingredientMaster ? $d->ingredientMaster->name : '-' }}</strong><br><i class="fa fa-building"></i> {{ $supplierName }}</td>@endif
                                                <td>{{ $batchNo }}</td>
                                                <td class="text-right">{{ fmt_qty($qty) }} gr</td>
                                                <td>
                                                    @if($isWeighed || $consumedQty !== null)
                                                        <strong style="color:#d73925;">{{ fmt_qty($defaultQty) }} gr</strong>
                                                        @if($isWeighed)
                                                        <span class="weighed-label"><i class="fa fa-balance-scale"></i> Sudah Ditimbang: {{ fmt_qty($weighedQty) }} gr</span>
                                                        @endif
                                                        <span class="selisih-{{ $selisih < 0 ? 'neg' : ($selisih > 0 ? 'pos' : 'zero') }}"><i class="fa fa-minus-circle"></i> Selisih: {{ fmt_qty($selisih) }} gr</span>
                                                        @if($consumedQty !== null)
                                                        <span class="consumed-label">Diturunkan: {{ fmt_qty($consumedQty) }} gr</span>
                                                        @else
                                                        <span class="consumed-pending"><i class="fa fa-hourglass-half"></i> Diturunkan: Belum diturunkan gudang</span>
                                                        @endif
                                                    @else
                                                        <span class="label label-warning"><i class="fa fa-clock-o"></i> Belum Ditimbang</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endif
                                            @endfor
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <div style="margin-top:12px;">
                    <a href="{{ route('ppic.produksi.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.weighed-label {
    font-size: 10px;
    color: #337ab7;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.selisih-neg {
    font-size: 10px;
    color: #d73925;
    font-weight: 600;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.selisih-pos {
    font-size: 10px;
    color: #28a745;
    font-weight: 600;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.selisih-zero {
    font-size: 10px;
    color: #888;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.consumed-label {
    font-size: 10px;
    color: #28a745;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.consumed-pending {
    font-size: 10px;
    color: #888;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
</style>
@endpush
