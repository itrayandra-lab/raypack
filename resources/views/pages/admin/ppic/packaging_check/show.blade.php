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
                        <span style="font-size:11px;font-weight:600;color:#7a9cc6;text-transform:uppercase;letter-spacing:.5px;">Aksi</span>
                        <span style="width:1px;height:20px;background:#c5d9ed;"></span>
                        
                        <form action="{{ route('ppic.packaging-check.refresh-stock', $check->id) }}" method="POST"
                            style="display:inline;" id="form-refresh-stock">
                            @csrf
                            <button type="button" class="btn btn-warning btn-sm"
                                style="color:#000 !important;box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;" id="btn-refresh-stock"
                                onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop=''"
                                onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                                <i class="fa fa-refresh"></i> Refresh Stok
                            </button>
                        </form>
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
                            <th>Total Produksi</th>
                            <td>-</td>
                            <th>Tanggal Cek</th>
                            <td>{{ $check->created_at->format('d/m/Y H:i') }}</td>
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
            @php
                $jumlahCukup = $check->details->where('status_ketersediaan', 'CUKUP')->count();
                $jumlahKurang = $check->details->where('status_ketersediaan', 'KURANG')->count();
                $bisaProduksi = $jumlahKurang === 0;
            @endphp
            <div class="row" style="margin-bottom:16px;">
                <div class="col-md-4">
                    <div class="panel panel-success" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <h2 style="margin:0;color:#3c763d;">{{ $jumlahCukup }}</h2>
                            <p style="margin:4px 0 0;">Kemasan <strong>CUKUP</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel panel-danger" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            <h2 style="margin:0;color:#a94442;">{{ $jumlahKurang }}</h2>
                            <p style="margin:4px 0 0;">Kemasan <strong>KURANG</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel {{ $bisaProduksi ? 'panel-success' : 'panel-danger' }}" style="margin-bottom:0;">
                        <div class="panel-body text-center">
                            @if ($bisaProduksi)
                                <i class="fa fa-check-circle" style="font-size:32px;color:#3c763d;"></i>
                                <p style="margin:4px 0 0;"><strong>Produksi Dapat Dimulai</strong></p>
                            @else
                                <i class="fa fa-times-circle" style="font-size:32px;color:#a94442;"></i>
                                <p style="margin:4px 0 0;"><strong>Produksi Belum Dapat Dimulai</strong></p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel Detail Kebutuhan Kemasan --}}
            <div class="panel panel-default">
                <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Kemasan</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">

                        <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-ajukan" style="display:none;">
                            <i class="fa fa-shopping-cart"></i> Ajukan <span class="badge" id="submit-count">0</span>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-pr" style="display:none;">
                            <i class="fa fa-times"></i> Batalkan Pengajuan <span class="badge" id="cancel-count">0</span>
                        </button>
                        <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-cancel-booking" style="display:none;">
                            <i class="fa fa-undo"></i> Batalkan Booking <span class="badge" id="cancel-booking-count">0</span>
                        </button>

                        @php
                            $eligibleBulkBooking = $check->details->where('status_ketersediaan', 'CUKUP')->whereNull('stock_reserve_id')->count();
                        @endphp

                        @if ($eligibleBulkBooking > 0)
                            <button type="button" class="btn btn-success btn-sm" id="btn-bulk-booking"
                                data-count="{{ $eligibleBulkBooking }}"
                                style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                                onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                                onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                                <i class="fa fa-bookmark"></i> Booking Semuanya
                                <span class="badge" style="background:#fff;color:#00a65a;">{{ $eligibleBulkBooking }}</span>
                            </button>
                        @endif

                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:35px;">
                                        <input type="checkbox" id="check-all" title="Pilih semua">
                                    </th>
                                    <th style="width:35px;">#</th>
                                    <th>Nama Kemasan</th>
                                    <th>Tipe</th>
                                    <th>Kebutuhan</th>
                                    <th>Sisa Stok</th>
                                    <th>Status</th>
                                    <th>Kekurangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($check->details as $i => $detail)
                                    @php
                                        $pt = $detail->packagingType;
                                        $namaPT = $pt ? $pt->full_name : '-';
                                        $tipePT = $pt ? $pt->type : '-';
                                        $supName = $pt && $pt->supplier ? $pt->supplier->full_name : ($detail->supplier ? $detail->supplier->full_name : '-');
                                        $bisaAlokasi = $detail->status_ketersediaan === 'CUKUP';
                                        $bisaAjukan = $detail->status_ketersediaan === 'KURANG' && !$detail->pr_item_id;
                                    @endphp
                                    <tr class="{{ $bisaAjukan ? 'row-bisa-ajukan' : '' }}"
                                        data-detail-id="{{ $detail->id }}">
                                        <td>
                                            @if ($bisaAjukan || $detail->pr_item_id || $detail->stock_reserve_id)
                                                <input type="checkbox" class="check-detail" value="{{ $detail->id }}"
                                                    data-nama="{{ $namaPT }}"
                                                    data-qty="{{ rtrim(rtrim(number_format($detail->selisih_kekurangan, 3, '.', ''), '0'), '.') }}"
                                                    data-supplier="{{ $detail->supplier_id ?? ($pt->supplier_id ?? '') }}"
                                                    data-supplier-name="{{ $supName }}"
                                                    data-required-date="{{ now()->addDays(7)->format('Y-m-d') }}"
                                                    data-action="{{ $detail->pr_item_id ? 'cancel' : ($detail->stock_reserve_id ? 'cancel-booking' : 'submit') }}">
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $i + 1 }}</td>
                                        <td><strong>{{ $namaPT }}</strong></td>
                                        <td>{{ $tipePT }}</td>
                                        <td>
                                            {{ fmtNum($detail->qty_kebutuhan) }}
                                            <small class="text-muted">unit</small>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @php $sisaStok = $sisaStokByDetail[$detail->id] ?? 0; @endphp
                                            <span class="{{ $sisaStok > 0 ? 'text-success' : 'text-muted' }}" style="font-weight:600;">
                                                {{ fmtNum($sisaStok) }} unit
                                            </span>
                                            @if ($detail->stock_reserve_id)
                                                <span class="label label-info" style="font-size:10px;font-weight:400;margin-left:4px;">
                                                    <i class="fa fa-lock"></i>
                                                    {{ fmtNum($detail->qty_kebutuhan - $detail->selisih_kekurangan) }} unit dialokasi
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($detail->status_ketersediaan === 'CUKUP')
                                                <span class="label label-success">CUKUP</span>
                                            @else
                                                <span class="label label-danger">KURANG</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($detail->status_ketersediaan === 'KURANG')
                                                <span class="text-danger">
                                                    {{ fmtNum($detail->selisih_kekurangan) }}
                                                    <small>unit</small>
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @php
                                                $reserveStatus = $detail->stockReserve?->status;
                                                $reserveConsumed = $reserveStatus && !in_array($reserveStatus, ['Pending', 'Cancelled']);
                                            @endphp
                                            @if ($bisaAlokasi)
                                                @if ($detail->stock_reserve_id && $reserveStatus !== 'Cancelled')
                                                    @if ($reserveConsumed)
                                                        <span class="label label-success" style="margin-left:2px;">
                                                            <i class="fa fa-check-circle"></i> Sudah Diturunkan
                                                        </span>
                                                    @else
                                                        <span class="label label-info" style="margin-left:2px;">
                                                            <i class="fa fa-check"></i> Sudah Dibooking
                                                        </span>
                                                    @endif
                                                    @if (isset($batchInfoByDetail[$detail->id]) && $batchInfoByDetail[$detail->id])
                                                        <br><small class="text-primary"
                                                            style="font-size:10px;margin-left:2px;">
                                                            <i class="fa fa-cubes"></i>
                                                            {{ $batchInfoByDetail[$detail->id] }}
                                                        </small>
                                                    @endif
                                                    @if ($reserveStatus === 'Pending')
                                                        <button type="button" class="btn btn-danger btn-xs btn-batal-alokasi"
                                                            style="margin-left:2px;" title="Batalkan Booking"
                                                            data-detail-id="{{ $detail->id }}"
                                                            data-check-id="{{ $check->id }}"
                                                            data-url="{{ route('ppic.packaging-check.cancel-booking', $check->id) }}">
                                                            <i class="fa fa-times"></i>
                                                        </button>
                                                    @endif
                                                @else
                                                    <button type="button" class="btn btn-success btn-xs"
                                                        data-toggle="modal"
                                                        data-target="#modal-alokasi-{{ $detail->id }}"
                                                        style="margin-left:2px;">
                                                        <i class="fa fa-bookmark"></i> Booking Sekarang
                                                    </button>
                                                @endif
                                            @elseif($detail->status_ketersediaan === 'KURANG')
                                                @if ($detail->pr_item_id)
                                                    <span class="label label-warning" style="margin-left:2px;">
                                                        <i class="fa fa-check"></i> Sudah Diajukan
                                                    </span>
                                                    <button type="button" class="btn btn-info btn-xs btn-pr-progress"
                                                        style="margin-left:2px;" title="Lihat Progress PR"
                                                        data-pr-item-id="{{ $detail->pr_item_id }}"
                                                        data-nama="{{ $namaPT }}">
                                                        <i class="fa fa-history"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-xs btn-batal-ajukan"
                                                        style="margin-left:2px;" title="Batalkan Pengajuan"
                                                        data-detail-id="{{ $detail->id }}"
                                                        data-check-id="{{ $check->id }}"
                                                        data-nama="{{ $namaPT }}">
                                                        <i class="fa fa-times"></i>
                                                    </button>
                                                @else
                                                    <button type="button" class="btn btn-warning btn-xs"
                                                        data-toggle="modal"
                                                        data-target="#modal-ajukan-{{ $detail->id }}"
                                                        style="margin-left:2px;">
                                                        <i class="fa fa-shopping-cart"></i> Ajukan
                                                    </button>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">Tidak ada data kemasan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- ===== MODALS ===== --}}
    @foreach ($check->details as $detail)
        @php
            $pt2 = $detail->packagingType;
            $namaPT2 = $pt2 ? $pt2->full_name : '-';
        @endphp

        {{-- Modal Alokasi (CUKUP) --}}
        @if ($detail->status_ketersediaan === 'CUKUP' && !$detail->stock_reserve_id)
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
                                <small class="text-muted"><i class="fa fa-info-circle"></i> Satuan produksi:
                                    <strong>unit</strong></small>

                                <div class="form-group" style="margin-top:10px;">
                                    <label>Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Keterangan (opsional)">Booking dari PPIC untuk {{ $prodDisplay }}</textarea>
                                </div>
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
        @endif

        {{-- Modal Ajukan (KURANG) --}}
        @if ($detail->status_ketersediaan === 'KURANG' && !$detail->pr_item_id)
            <div class="modal fade" id="modal-ajukan-{{ $detail->id }}" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian: {{ $namaPT2 }}</h4>
                        </div>
                        <form action="{{ route('ppic.packaging-check.create-purchase-request', $check->id) }}"
                            method="POST" class="form-ajukan-pr" data-detail-id="{{ $detail->id }}">
                            @csrf
                            <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                            <div class="modal-body">
                                <div class="alert alert-warning">
                                    <strong>Kekurangan:</strong> {{ fmtNum($detail->selisih_kekurangan) }}
                                    unit
                                </div>
                                <div class="form-group">
                                    <label>Qty Pengajuan <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" class="form-control" required step="0.001"
                                        min="0.001"
                                        value="{{ rtrim(rtrim(number_format($detail->selisih_kekurangan, 3, '.', ''), '0'), '.') }}">
                                </div>
                                <div class="form-group">
                                    <label>Supplier</label>
                                    <select name="supplier_id" class="form-control">
                                        <option value="">-- Pilih Supplier (Opsional) --</option>
                                        @if (isset($suppliersByDetail[$detail->id]))
                                            @foreach ($suppliersByDetail[$detail->id] as $supplier)
                                                <option value="{{ $supplier->id }}"
                                                    {{ $detail->supplier_id == $supplier->id ? 'selected' : '' }}>
                                                    {{ $supplier->full_name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted">
                                        @if ($detail->supplier_id)
                                            <i class="fa fa-info-circle"></i> Supplier saat ini:
                                            <strong>{{ $detail->supplier ? $detail->supplier->full_name : '-' }}</strong>
                                        @else
                                            <i class="fa fa-info-circle"></i> Pilih supplier jika sudah tahu supplier yang diinginkan
                                        @endif
                                    </small>
                                </div>
                                <div class="form-group">
                                    <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                                    <input type="date" name="required_date" class="form-control" required
                                        value="{{ now()->addDays(7)->format('Y-m-d') }}">
                                </div>
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <textarea name="note" class="form-control" rows="2">Pengajuan dari PPIC untuk {{ $check->poItem && $check->poItem->product ? ($check->poItem->product->brand->brand_name ?? '') . ' ' . $check->poItem->product->name : $check->purchaseOrder->po_number }}</textarea>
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
        @endif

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
@endpush
