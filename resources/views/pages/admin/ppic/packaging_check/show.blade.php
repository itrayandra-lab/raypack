@extends('layouts.admin.app')
@section('title', $page)

@section('content')
    @include('pages.admin.ppic.packaging_check.partials._styles')
    
    <div class="row">
        <div class="col-md-12">

            @if (session('success'))
                <script>Swal.fire('Berhasil', '{{ session('success') }}', 'success');</script>
            @endif
            @if (session('warning'))
                <script>Swal.fire('Perhatian', '{{ session('warning') }}', 'warning');</script>
            @endif
            @if (session('error'))
                <script>Swal.fire('Error', '{{ session('error') }}', 'error');</script>
            @endif

            @php
                $capturePo = $check->purchaseOrder?->po_number ?? '-';
                $captureProduk = $prodDisplay ?? (($check->poItem->product
                    ? (($check->poItem->product->brand ? $check->poItem->product->brand->brand_name . ' ' : '') . $check->poItem->product->name)
                    : '-'));
                $captureNettoVal = (float) ($check->poItem->netto ?? 0);
                $captureNetto = $captureNettoVal == floor($captureNettoVal)
                    ? number_format($captureNettoVal, 0, ',', '.')
                    : rtrim(number_format($captureNettoVal, 3, ',', '.'), '0');
                $captureQtyVal = (float) $check->qty_produksi;
                $captureQty = $captureQtyVal == floor($captureQtyVal)
                    ? number_format($captureQtyVal, 0, ',', '.')
                    : rtrim(number_format($captureQtyVal, 3, ',', '.'), '0');
                $captureFormula = $check->poItem->formula ? $check->poItem->formula->formula_no : '-';

                $printParts = ['po_item_id=' . $check->po_item_id, 'qty_produksi=' . $check->qty_produksi];
                foreach ($check->details as $_detail) {
                    $printParts[] = 'packaging_ids[]=' . $_detail->packaging_type_id;
                }
                foreach ($check->details as $_detail) {
                    $printParts[] = 'qty_kebutuhan[' . $_detail->packaging_type_id . ']=' . $_detail->qty_kebutuhan;
                }
                $capturePrintUrl = route('ppic.packaging-check.calculator-print') . '?' . implode('&', $printParts);
            @endphp

            {{-- Header Sesi --}}
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div style="padding:8px 12px;background:#eef4fb;border-bottom:2px solid #c5d9ed;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                    <a href="{{ route('ppic.packaging-check.history') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button type="button" class="btn btn-success btn-sm" id="btn-capture"
                            data-produk="{{ $captureProduk }}"
                            data-netto="{{ $captureNetto }}"
                            data-formula="{{ $captureFormula }}"
                            data-qty="{{ $captureQty }}"
                            data-ponumber="{{ $capturePo }}">
                            <i class="fa fa-camera"></i> Capture
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-calc-print">
                            <i class="fa fa-print"></i> Print PDF
                        </button>
                        <span style="width:1px;height:20px;background:#c5d9ed;margin-left:4px;"></span>
                        <span style="font-size:11px;font-weight:600;color:#7a9cc6;text-transform:uppercase;letter-spacing:.5px;">Aksi</span>
                        <span style="width:1px;height:20px;background:#c5d9ed;"></span>
                        
                        <span style="width:1px;height:20px;background:#c5d9ed;margin-left:4px;"></span>
                        @php
                            $_bookingCount = $check->details->filter(function ($d) {
                                return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                            })->count();
                            $_hasConsumed = $check->details->filter(function ($d) {
                                return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                            })->contains(function($d) {
                                return $d->stockReserve && $d->stockReserve->status === 'Consumed';
                            });
                        @endphp
                        <button type="button" class="btn btn-warning btn-sm btn-edit-check-show"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            data-edit-url="{{ route('ppic.packaging-check.edit', $check->id) }}"
                            data-has-booking="{{ $_bookingCount > 0 ? '1' : '0' }}"
                            data-has-consumed="{{ $_hasConsumed ? '1' : '0' }}"
                            data-booking-count="{{ $_bookingCount }}"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-edit"></i> Edit
                        </button>
                        <button type="button" class="btn btn-danger btn-sm btn-delete-check-show"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            data-delete-url="{{ route('ppic.packaging-check.destroy', $check->id) }}"
                            data-has-booking="{{ $_bookingCount > 0 ? '1' : '0' }}"
                            data-has-consumed="{{ $_hasConsumed ? '1' : '0' }}"
                            data-booking-count="{{ $_bookingCount }}"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <form id="form-delete-show" method="POST" style="display:none;">
                        @csrf
                        @method('DELETE')
                    </form>
                    @php
                        $brandN =
                            $check->poItem->product && $check->poItem->product->brand
                                ? $check->poItem->product->brand->brand_name
                                : null;
                        $prodN = $check->poItem->product ? $check->poItem->product->name : '-';
                        $prodDisplay = $brandN ? $brandN . ' ' . $prodN : $prodN;

                        if (!function_exists('fmtNum')) {
                            function fmtNum($val)
                            {
                                $val = (float) $val;
                                if ($val == floor($val)) {
                                    return number_format($val, 0, ',', '.');
                                }
                                return rtrim(number_format($val, 3, ',', '.'), '0');
                            }
                        }
                    @endphp
                    <table class="table table-bordered">
                        <tr>
                            <th width="20%">Nomor PO</th>
                            <td>{{ $check->purchaseOrder->po_number }}</td>
                            <th width="20%">Nama Produk</th>
                            <td>{{ $prodDisplay }}</td>
                        </tr>
                        <tr>
                            <th>Qty Produksi</th>
                            <td>{{ fmtNum($check->qty_produksi) }} {{ $check->uom ? $check->uom->symbol : 'pcs' }}</td>
                            <th>Overhead</th>
                            <td>
                                @if ($check->overhead_type === 'None' || $check->overhead_value == 0)
                                    <span class="text-muted">Tidak ada overhead</span>
                                @elseif($check->overhead_type === 'Persentase')
                                    {{ fmtNum($check->overhead_value) }}%
                                @else
                                    {{ fmtNum($check->overhead_value) }} unit
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Tanggal Cek</th>
                            <td>{{ $check->created_at->format('d/m/Y H:i') }}</td>
                            <td colspan="2"></td>
                        </tr>
                        <tr>
                            <th style="vertical-align:top;">Catatan</th>
                            <td colspan="3">
                                <textarea id="notes-textarea" class="form-control" rows="3" style="resize:vertical;">{{ $check->notes }}</textarea>
                                <small id="notes-saved" class="text-muted" style="display:none;">Tersimpan</small>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Ringkasan --}}
            {{-- Ringkasan — diisi realtime via AJAX --}}
            <div class="row" id="ringkasan-row" style="margin-bottom:16px;display:none;">
                <div class="col-md-4">
                    <div class="panel panel-success" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <h2 style="margin:0;color:#3c763d;" id="jumlah-cukup">0</h2>
                            <p style="margin:4px 0 0;">Kemasan <strong>CUKUP</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel panel-danger" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <h2 style="margin:0;color:#a94442;" id="jumlah-kurang">0</h2>
                            <p style="margin:4px 0 0;">Kemasan <strong>KURANG</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel panel-success" id="panel-produksi" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <i id="icon-produksi" class="fa fa-check-circle" style="font-size:32px;color:#3c763d;"></i>
                            <p style="margin:4px 0 0;" id="text-produksi"><strong>Produksi Dapat Dimulai</strong></p>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Tabel Detail Kebutuhan Kemasan --}}
            <div class="panel panel-default">
                <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Kemasan</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-ajukan">
                            <i class="fa fa-shopping-cart"></i> Ajukan Pembelian <span class="badge" id="submit-count" style="background:#fff;color:#f39c12;">0</span>
                        </button>
                        <button type="button" class="btn btn-success btn-sm" id="btn-bulk-booking">
                            <i class="fa fa-bookmark"></i> Ajukan Booking <span class="badge" id="bulk-booking-count" style="background:#fff;color:#00a65a;">0</span>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-pr">
                            <i class="fa fa-times"></i> Batalkan Pengajuan <span class="badge" id="cancel-count" style="background:#fff;color:#dd4b39;">0</span>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-booking">
                            <i class="fa fa-unlock"></i> Batalkan Booking <span class="badge" id="cancel-booking-count" style="background:#fff;color:#dd4b39;">0</span>
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="tbl-detail-kemasan">
                            <thead>
                                <tr style="background:#f5f5f5;">
                                    <th style="width:35px;">#</th>
                                    <th><i class="fa fa-cube"></i> Nama Kemasan</th>
                                    <th><i class="fa fa-tag"></i> Tipe</th>
                                    <th><i class="fa fa-calculator"></i> Kebutuhan</th>
                                    <th class="col-stok"><i class="fa fa-cubes"></i> Sisa Stok</th>
                                    <th class="col-status"><i class="fa fa-info-circle"></i> Status</th>
                                    <th class="col-kekurangan"><i class="fa fa-exclamation-triangle"></i> Kekurangan</th>
                                    <th class="col-aksi"><i class="fa fa-gears"></i> Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="preview-tbody">
                                @forelse($check->details as $i => $detail)
                                    @php
                                        $pt      = $detail->packagingType;
                                        $namaPT  = $pt ? $pt->full_name : '-';
                                        $tipePT  = $pt ? $pt->type : '-';
                                        $supName = $pt && $pt->supplier ? $pt->supplier->full_name : ($detail->supplier ? $detail->supplier->full_name : '-');
                                    @endphp
                                    <tr data-detail-id="{{ $detail->id }}"
                                        data-packaging-type-id="{{ $detail->packaging_type_id }}"
                                        data-qty-kebutuhan="{{ (float) $detail->qty_kebutuhan }}"
                                        data-supplier-id="{{ $detail->supplier_id ?? ($pt?->supplier_id ?? '') }}"
                                        data-supplier-name="{{ $supName }}">
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <strong>{{ $namaPT }}</strong>
                                            @if($supName && $supName !== '-')
                                                <br><small class="text-muted"><i class="fa fa-building"></i> {{ $supName }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $tipePT }}</td>
                                        <td>{{ fmtNum($detail->qty_kebutuhan) }} <small class="text-muted">unit</small></td>
                                        <td class="col-stok"><i class="fa fa-spinner fa-pulse text-muted"></i></td>
                                        <td class="col-status"><i class="fa fa-spinner fa-pulse text-muted"></i></td>
                                        <td class="col-kekurangan"><i class="fa fa-spinner fa-pulse text-muted"></i></td>
                                        <td class="col-aksi"><i class="fa fa-spinner fa-pulse text-muted"></i></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted">Tidak ada data kemasan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODALS BOOKING & AJUKAN — dirender untuk semua detail, dipanggil via JS --}}
    {{-- Modal Booking (satu modal universal, diisi via JS) --}}
    <div class="modal fade" id="modal-booking" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-bookmark"></i> Booking: <span id="booking-nama-title"></span></h4>
                </div>
                <form id="form-booking" action="{{ route('ppic.packaging-check.booking-multi', $check->id) }}" method="POST" data-uom="unit">
                    @csrf
                    <input type="hidden" name="detail_id" id="booking-detail-id">
                    <div class="modal-body">
                        <div class="alert alert-info" style="font-size:12px;margin-bottom:12px;">
                            <i class="fa fa-info-circle"></i>
                            Kebutuhan: <strong id="booking-kebutuhan-info">-</strong> unit
                            &nbsp;|&nbsp; Sisa Stok: <strong id="booking-sisa-stok-info">-</strong> unit
                            &nbsp;|&nbsp; Total dialokasi: <strong id="booking-total-alokasi">0</strong> unit
                        </div>
                        <div id="booking-batch-rows"></div>
                        <button type="button" class="btn btn-info btn-xs" id="btn-add-batch-row">
                            <i class="fa fa-plus"></i> Tambah Batch Lain
                        </button>
                        <div id="booking-status" style="margin-top:8px;display:none;"></div>
                        <hr style="margin:12px 0;">
                        <div class="form-group" style="margin-top:10px;">
                            <label>Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2">Booking dari PPIC untuk {{ $prodDisplay }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-bookmark"></i> Konfirmasi Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Ajukan PR (satu modal universal) --}}
    <div class="modal fade" id="modal-ajukan" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian: <span id="ajukan-nama-title"></span></h4>
                </div>
                <form id="form-ajukan" action="{{ route('ppic.packaging-check.create-purchase-request', $check->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="detail_id" id="ajukan-detail-id">
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <strong>Kekurangan:</strong> <span id="ajukan-kekurangan-info">-</span> unit
                        </div>
                        <div class="form-group">
                            <label>Qty Pengajuan <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="ajukan-qty" class="form-control" required step="0.001" min="0.001">
                        </div>
                        <div class="form-group">
                            <label>Supplier</label>
                            <select name="supplier_id" id="ajukan-supplier" class="form-control">
                                <option value="">-- Pilih Supplier (Opsional) --</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                            <input type="date" name="required_date" class="form-control" required value="{{ now()->addDays(7)->format('Y-m-d') }}">
                        </div>
                        <div class="form-group">
                            <label>Catatan</label>
                            <textarea name="note" class="form-control" rows="2">Pengajuan dari PPIC untuk {{ $prodDisplay }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-submit-pr">
                            <i class="fa fa-shopping-cart"></i> Ajukan Pembelian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
            @foreach($check->details as $detail)
            @php $namaPT2 = $detail->packagingType ? $detail->packagingType->full_name : '-'; @endphp
            <div class="modal fade" id="modal-alokasi-{{ $detail->id }}" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><i class="fa fa-bookmark"></i> Booking: {{ $namaPT2 }}</h4>
                        </div>
                        <form action="{{ route('ppic.packaging-check.booking-multi', $check->id) }}" method="POST"
                            class="form-alokasi" data-detail-id="{{ $detail->id }}"
                            data-qty-kebutuhan="{{ rtrim(rtrim(number_format($detail->qty_kebutuhan, 3, '.', ''), '0'), '.') }}"
                            data-uom="unit">
                            @csrf
                            <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                            <div class="modal-body">
                                <div class="alert alert-info" style="font-size:12px;margin-bottom:12px;">
                                    <i class="fa fa-info-circle"></i>
                                    Kebutuhan: <strong>{{ fmtNum($detail->qty_kebutuhan) }}
                                        unit</strong>
                                    &nbsp;|&nbsp; Sisa Stok: <strong
                                        id="sisa-stok-modal-{{ $detail->id }}">{{ isset($sisaStokByDetail[$detail->id]) ? fmtNum($sisaStokByDetail[$detail->id]) : '-' }}
                                        unit</strong>
                                    &nbsp;|&nbsp; Total dialokasi: <strong
                                        id="total-alokasi-{{ $detail->id }}">0</strong>
                                    unit
                                </div>

                                <div id="batch-rows-{{ $detail->id }}">
                                    <div class="batch-row"
                                        style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">
                                        <div class="row">
                                            <div class="col-md-7">
                                                <div class="form-group" style="margin-bottom:6px;">
                                                    <label style="font-size:12px;">Batch <span class="text-danger">*</span></label>
                                                    <select name="batches[0][stock_id]"
                                                        class="form-control batch-select-ajax"
                                                        data-detail-id="{{ $detail->id }}"
                                                        data-packaging-type-id="{{ $detail->packaging_type_id }}"
                                                        data-selected-stock-id="{{ $detail->stockReserve?->stock_id ?? '' }}"
                                                        data-row-idx="0" required>
                                                        <option value="">-- Pilih Batch --</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group" style="margin-bottom:6px;">
                                                    <label style="font-size:12px;">Qty <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <input type="number" name="batches[0][qty]"
                                                            class="form-control batch-qty"
                                                            data-detail-id="{{ $detail->id }}" step="0.001"
                                                            min="0.001" required placeholder="0"
                                                            value="{{ rtrim(rtrim(number_format($detail->qty_kebutuhan, 3, '.', ''), '0'), '.') }}">
                                                        <span class="input-group-addon">unit</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-1" style="padding-top:22px;">
                                                <button type="button" class="btn btn-danger btn-xs btn-remove-batch-row"
                                                    disabled title="Hapus baris">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <button type="button" class="btn btn-info btn-xs btn-add-batch-row"
                                    data-detail-id="{{ $detail->id }}"
                                    data-packaging-type-id="{{ $detail->packaging_type_id }}">
                                    <i class="fa fa-plus"></i> Tambah Batch Lain
                                </button>

                                <div id="alokasi-status-{{ $detail->id }}" style="margin-top:8px;display:none;"></div>

                                <hr style="margin:12px 0;">

                                <input type="hidden" name="uom_id" value="{{ $check->uom_id }}">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success btn-submit-alokasi">
                                    <i class="fa fa-bookmark"></i> Konfirmasi Booking
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
    {{-- ===== MODAL BULK AJUKAN ===== --}}
    <div class="modal fade" id="modal-bulk-ajukan" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-shopping-cart"></i> Ajukan Pembelian Massal
                        <small class="text-muted" id="bulk-modal-subtitle"></small>
                    </h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Semua item di bawah akan diajukan sebagai <strong>1 Purchase Request</strong> dengan tanggal dibutuhkan yang sama.
                    </div>
                    <div class="form-group">
                        <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                        <input type="date" id="bulk-required-date" class="form-control"
                            value="{{ now()->addDays(7)->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea id="bulk-note" class="form-control" rows="2">Pengajuan massal dari PPIC untuk Brand {{ $check->poItem && $check->poItem->product ? ($check->poItem->product->brand->brand_name ?? '') : '' }} Produk {{ $check->poItem && $check->poItem->product ? $check->poItem->product->name : $check->purchaseOrder->po_number }}</textarea>
                    </div>
                    <hr>
                    <h5><i class="fa fa-list"></i> Item yang Akan Diajukan:</h5>
                    <table class="table table-bordered table-condensed" id="bulk-items-preview">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Kemasan</th>
                                <th>Qty Kekurangan</th>
                                <th>Supplier</th>
                            </tr>
                        </thead>
                        <tbody id="bulk-items-tbody">
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning" id="btn-submit-bulk-pr">
                        <i class="fa fa-shopping-cart"></i> Ajukan Pembelian Semua
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL BULK BOOKING (level halaman) ===== --}}
    <div class="modal fade" id="modal-bulk-booking" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-bookmark"></i> Booking Semua Kemasan
                        <small class="text-muted" id="bulk-booking-subtitle"></small>
                    </h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Sistem akan otomatis memilih batch terbaik (FEFO) untuk setiap kemasan.
                        Periksa dan konfirmasi untuk melakukan booking massal.
                    </div>
                    <div class="form-group">
                        <label>Keterangan (opsional)</label>
                        <textarea id="bulk-booking-keterangan" class="form-control" rows="2" placeholder="Keterangan untuk semua booking...">Booking massal dari PPIC untuk {{ $prodDisplay }}</textarea>
                    </div>
                    <hr>
                    <h5><i class="fa fa-list"></i> Kemasan yang Akan Dibooking:</h5>
                    <div id="bulk-booking-loading" class="text-center" style="padding:30px;display:none;">
                        <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                        <p class="text-muted" style="margin-top:10px;">Mencari batch terbaik...</p>
                    </div>
                    <div id="bulk-booking-items">
                        <table class="table table-bordered table-condensed" id="bulk-booking-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kemasan</th>
                                    <th>Kebutuhan</th>
                                    <th>Batch Terpilih</th>
                                    <th>Qty Diambil</th>
                                    <th>Sisa Stok</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="bulk-booking-tbody">
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-success" id="btn-submit-bulk-booking" disabled>
                        <i class="fa fa-bookmark"></i> Konfirmasi Booking Semua
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL PR PROGRESS ===== --}}
    <div class="modal fade" id="modal-pr-progress" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-history"></i> Progress Pengadaan
                        <small class="text-muted" id="pr-progress-item-name"></small>
                    </h4>
                </div>
                <div class="modal-body" id="pr-progress-body">
                    <div class="text-center" style="padding:30px;">
                        <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                        <p class="text-muted" style="margin-top:10px;">Memuat data...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL CAPTURE RESULT ===== --}}
    <div class="modal fade" id="modal-capture" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-camera"></i> Hasil Capture Kalkulator</h4>
                </div>
                <div class="modal-body text-center" style="max-height:70vh;overflow-y:auto;">
                    <div id="capture-loading" class="text-center" style="padding:40px;">
                        <i class="fa fa-spinner fa-spin fa-2x"></i>
                        <p>Memproses...</p>
                    </div>
                    <div id="capture-result" style="display:none;">
                        <img id="capture-image" src="" alt="Capture Result" style="max-width:100%;border:1px solid #ddd;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.1);">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" id="btn-capture-download">
                        <i class="fa fa-download"></i> Download
                    </button>
                    <button type="button" class="btn btn-info" id="btn-capture-copy">
                        <i class="fa fa-copy"></i> Copy Image
                    </button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    $(document).on('click', '.btn-edit-check-show', function() {
        var hasBooking = $(this).data('has-booking');
        var hasConsumed = $(this).data('has-consumed');
        var editUrl = $(this).data('edit-url');
        var bookingCount = $(this).data('booking-count');

        if (hasConsumed == 1) {
            Swal.fire({
                icon: 'warning',
                title: 'Tidak Dapat Mengedit',
                text: bookingCount + ' kemasan sudah diturunkan. Tidak dapat mengedit sesi yang sudah diturunkan.',
                confirmButtonText: 'Tutup'
            });
        } else if (hasBooking == 1) {
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Edit',
                text: bookingCount + ' kemasan sudah dibooking. Edit akan tetap dilanjutkan, booking tidak terpengaruh.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Edit',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) window.location.href = editUrl;
            });
        } else {
            window.location.href = editUrl;
        }
    });

    $(document).on('click', '.btn-delete-check-show', function() {
        var hasBooking = $(this).data('has-booking');
        var deleteUrl = $(this).data('delete-url');
        var bookingCount = $(this).data('booking-count');

        if (hasBooking == 1) {
            Swal.fire({
                icon: 'warning',
                title: 'Tidak Dapat Menghapus',
                text: bookingCount + ' kemasan sudah dibooking. Batalkan booking terlebih dahulu.',
                confirmButtonText: 'Tutup'
            });
        } else {
            Swal.fire({
                icon: 'question',
                title: 'Hapus sesi ini?',
                text: 'Data pengecekan dan semua detailnya akan dihapus permanen.',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonText: 'Batal',
                confirmButtonText: 'Ya, Hapus'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var $form = $('#form-delete-show');
                    $form.attr('action', deleteUrl);
                    $form.submit();
                }
            });
        }
    });

    $(document).on('click', '.btn-batal-ajukan', function() {
        var $btn = $(this);
        var detailId = $btn.data('detail-id');
        var nama = $btn.data('nama');
        var url = '{{ route("ppic.packaging-check.cancel-purchase-request", $check->id) }}';

        Swal.fire({
            icon: 'question',
            title: 'Batalkan Pengajuan?',
            html: 'Batalkan pengajuan pembelian untuk <strong>' + nama + '</strong>?<br><small class="text-muted">Data PR item akan dihapus.</small>',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonText: 'Tidak',
            confirmButtonText: 'Ya, Batalkan'
        }).then(function(result) {
            if (result.isConfirmed) {
                var $origHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        detail_id: detailId
                    },
                    success: function() {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Pengajuan pembelian berhasil dibatalkan.',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(function() {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).html($origHtml);
                        var msg = 'Gagal membatalkan pengajuan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    var notesTimer;
    $('#notes-textarea').on('input', function() {
        clearTimeout(notesTimer);
        var $this = $(this);
        notesTimer = setTimeout(function() {
            $.ajax({
                url: '{{ route("ppic.packaging-check.update-notes", $check->id) }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    notes: $this.val()
                },
                success: function() {
                    $('#notes-saved').fadeIn().delay(2000).fadeOut();
                }
            });
        }, 800);
    });
});
</script>
@include('pages.admin.ppic.packaging_check.partials._scripts')
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
$(document).ready(function() {
    var capturedCanvas = null;

    $('#btn-capture').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Capturing...');
        $('#capture-image').attr('src', '');
        $('#modal-capture').modal('show');
        $('#capture-loading').show();
        $('#capture-result').hide();

        setTimeout(function() {
            var productName = btn.data('produk') || '-';
            var nettoText = btn.data('netto') || '0';
            var formulaNo = btn.data('formula') || '-';
            var qtyText = btn.data('qty') || '0';
            var poNumber = btn.data('ponumber') || '-';

            var calcTable = $('#tbl-detail-kemasan').clone(true, true);
            calcTable.find('.btn, button').remove();
            calcTable.find('th.col-aksi').remove();
            calcTable.find('td.col-aksi').remove();
            calcTable.find('input').each(function() {
                var val = $(this).val() || '0';
                $(this).replaceWith('<span style="font-weight:600;">' + val + '</span>');
            });

            var temp = $('<div>').css({
                'width': '800px',
                'padding': '20px',
                'background': '#fff',
                'font-family': 'Arial, sans-serif',
                'font-size': '12px',
                'color': '#333',
                'position': 'absolute',
                'left': '-9999px',
                'top': '0'
            }).appendTo('body');

            temp.append('<h2 style="margin:0 0 4px 0;font-size:16px;">Kalkulator Kebutuhan Kemasan</h2>');
            temp.append('<div style="font-size:11px;color:#666;margin-bottom:12px;border-bottom:2px solid #333;padding-bottom:8px;">Formula: ' + formulaNo + '</div>');

            var infoHtml =
                '<table style="width:100%;border-collapse:collapse;margin-bottom:12px;font-size:12px;">' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;width:120px;">Nomor PO</td><td style="padding:4px 8px;border:1px solid #ddd;">' + poNumber + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Nama Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + productName + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Qty Produksi</td><td style="padding:4px 8px;border:1px solid #ddd;">' + qtyText + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Netto Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' + nettoText + '</td></tr>' +
                '</table>';
            temp.append(infoHtml);
            temp.append(calcTable);

            html2canvas(temp[0], {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false
            }).then(function(canvas) {
                capturedCanvas = canvas;
                $('#capture-image').attr('src', canvas.toDataURL('image/png'));
                $('#capture-loading').hide();
                $('#capture-result').show();
            }).catch(function(err) {
                $('#modal-capture').modal('hide');
                alert('Gagal mengambil screenshot: ' + err.message);
            }).finally(function() {
                temp.remove();
                btn.prop('disabled', false).html('<i class="fa fa-camera"></i> Capture');
            });
        }, 100);
    });

    $('#btn-capture-download').on('click', function() {
        if (!capturedCanvas) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Download...');

        setTimeout(function() {
            var link = document.createElement('a');
            link.download = 'Kalkulator_Kebutuhan_Kemasan_' + new Date().toISOString().slice(0, 10) + '.png';
            link.href = capturedCanvas.toDataURL('image/png');
            link.click();
            btn.prop('disabled', false).html('<i class="fa fa-download"></i> Download');
        }, 100);
    });

    $('#btn-capture-copy').on('click', function() {
        if (!capturedCanvas) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Copy...');

        setTimeout(function() {
            capturedCanvas.toBlob(function(blob) {
                try {
                    navigator.clipboard.write([
                        new ClipboardItem({ 'image/png': blob })
                    ]).then(function() {
                        btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                        alert('Gambar berhasil disalin ke clipboard.');
                    }).catch(function() {
                        btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                        alert('Gagal menyalin gambar. Coba gunakan tombol Download.');
                    });
                } catch (e) {
                    btn.prop('disabled', false).html('<i class="fa fa-copy"></i> Copy Image');
                    alert('Browser tidak mendukung copy image. Gunakan tombol Download.');
                }
            });
        }, 100);
    });

    $('#btn-calc-print').on('click', function() {
        window.open('{!! $capturePrintUrl !!}', '_blank');
    });
});
</script>
@endpush
