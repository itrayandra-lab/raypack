@extends('layouts.admin.app')
@section('title', $page)

@include('pages.admin.ppic.packaging_check.partials._styles')

@section('content')
    <div class="row">
        <div class="col-md-12">

            @if (session('success'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('warning') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('error') }}
                </div>
            @endif

            {{-- Header Sesi --}}
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
                </div>
                <div style="padding:8px 12px;background:#f9f9f9;border-bottom:1px solid #ddd;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                    <a href="{{ route('ppic.packaging-check.history') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <div style="display:flex;gap:5px;">
                        <form action="{{ route('ppic.packaging-check.refresh-stock', $check->id) }}" method="POST"
                            style="display:inline;" id="form-refresh-stock">
                            @csrf
                            <button type="button" class="btn btn-warning btn-sm"
                                style="color:#000 !important;" id="btn-refresh-stock">
                                <i class="fa fa-refresh"></i> Refresh Stok
                            </button>
                        </form>
                    </div>
                </div>
                <div class="panel-body">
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
                                    {{ fmtNum($check->overhead_value) }} {{ $check->uom ? $check->uom->symbol : '' }}
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Total Produksi</th>
                            <td><strong class="text-primary">{{ fmtNum($check->total_produksi) }}</strong>
                                {{ $check->uom ? $check->uom->symbol : '' }}</td>
                            <th>Tanggal Cek</th>
                            <td>{{ $check->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @if ($check->notes)
                            <tr>
                                <th>Catatan</th>
                                <td colspan="3">{{ $check->notes }}</td>
                            </tr>
                        @endif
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
                    <div id="bulk-action-bar" style="display:none;">
                        <span class="text-muted" style="margin-right:8px;">
                            <span id="selected-count">0</span> item dipilih
                        </span>
                        <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-ajukan">
                            <i class="fa fa-shopping-cart"></i> Ajukan Semua Terpilih
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:35px;">
                                        <input type="checkbox" id="check-all" title="Pilih semua yang bisa diajukan">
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
                                        $namaPT = $pt ? $pt->package_name : '-';
                                        $tipePT = $pt ? $pt->type : '-';
                                        $supName = $pt && $pt->supplier ? $pt->supplier->full_name : ($detail->supplier ? $detail->supplier->full_name : '-');
                                        $bisaAlokasi = $detail->status_ketersediaan === 'CUKUP';
                                        $bisaAjukan = $detail->status_ketersediaan === 'KURANG' && !$detail->pr_item_id;
                                    @endphp
                                    <tr class="{{ $bisaAjukan ? 'row-bisa-ajukan' : '' }}"
                                        data-detail-id="{{ $detail->id }}">
                                        <td>
                                            @if ($bisaAjukan)
                                                <input type="checkbox" class="check-detail" value="{{ $detail->id }}"
                                                    data-nama="{{ $namaPT }}"
                                                    data-qty="{{ rtrim(rtrim(number_format($detail->selisih_kekurangan, 3, '.', ''), '0'), '.') }}"
                                                    data-supplier="{{ $detail->supplier_id ?? ($pt->supplier_id ?? '') }}"
                                                    data-required-date="{{ now()->addDays(7)->format('Y-m-d') }}">
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $i + 1 }}</td>
                                        <td><strong>{{ $namaPT }}</strong></td>
                                        <td>{{ $tipePT }}</td>
                                        <td>
                                            {{ fmtNum($detail->qty_kebutuhan) }}
                                            @if ($check->uom)
                                                <small class="text-muted">{{ $check->uom->symbol }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @php $sisaStok = $sisaStokByDetail[$detail->id] ?? 0; @endphp
                                            @if ($detail->stock_reserve_id)
                                                <span class="{{ $sisaStok > 0 ? 'text-success' : 'text-muted' }}">
                                                    {{ fmtNum($sisaStok) }}
                                                    @if ($check->uom)
                                                        <small class="text-muted">{{ $check->uom->symbol }}</small>
                                                    @endif
                                                </span>
                                                <br><small class="text-info" style="font-size:10px;">
                                                    <i class="fa fa-lock"></i>
                                                    {{ fmtNum($detail->qty_kebutuhan - $detail->selisih_kekurangan) }}
                                                    @if ($check->uom)
                                                        <small class="text-muted">{{ $check->uom->symbol }}</small>
                                                    @endif
                                                    dialokasi
                                                </small>
                                            @else
                                                <span class="{{ $sisaStok > 0 ? 'text-success' : 'text-muted' }}">
                                                    {{ fmtNum($sisaStok) }}
                                                    @if ($check->uom)
                                                        <small class="text-muted">{{ $check->uom->symbol }}</small>
                                                    @endif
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
                                                    @if ($check->uom)
                                                        <small>{{ $check->uom->symbol }}</small>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @php $reserveConsumed = $detail->stockReserve && $detail->stockReserve->status !== 'Pending'; @endphp
                                            @if (!$reserveConsumed)
                                                <button type="button" class="btn btn-default btn-xs" data-toggle="modal"
                                                    data-target="#modal-ubah-{{ $detail->id }}" title="Ubah Supplier">
                                                    <i class="fa fa-truck"></i> Supplier
                                                </button>
                                            @endif

                                            @if ($bisaAlokasi)
                                                @if ($detail->stock_reserve_id)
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
                                                    @if (!$reserveConsumed)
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
            $namaPT2 = $pt2 ? $pt2->package_name : '-';
        @endphp

        {{-- Modal Ubah Supplier --}}
        <div class="modal fade" id="modal-ubah-{{ $detail->id }}" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"><i class="fa fa-truck"></i> Ubah Supplier: {{ $namaPT2 }}</h4>
                    </div>
                    <form action="{{ route('ppic.packaging-check.update-supplier', $check->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                        <input type="hidden" name="packaging_type_id" value="{{ $detail->packaging_type_id }}">
                        <div class="modal-body">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="supplier_id" id="sup-select-{{ $detail->id }}" class="form-control"
                                    data-current-supplier="{{ $detail->supplier_id ?? ($pt2->supplier_id ?? '') }}">
                                    <option value="">-- Memuat... --</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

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
                            data-uom="{{ $check->uom ? $check->uom->symbol : '' }}">
                            @csrf
                            <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                            <div class="modal-body">
                                <div class="alert alert-info" style="font-size:12px;margin-bottom:12px;">
                                    <i class="fa fa-info-circle"></i>
                                    Kebutuhan: <strong>{{ fmtNum($detail->qty_kebutuhan) }}
                                        {{ $check->uom ? $check->uom->symbol : '' }}</strong>
                                    &nbsp;|&nbsp; Sisa Stok: <strong
                                        id="sisa-stok-modal-{{ $detail->id }}">{{ isset($sisaStokByDetail[$detail->id]) ? fmtNum($sisaStokByDetail[$detail->id]) : '-' }}
                                        {{ $check->uom ? $check->uom->symbol : '' }}</strong>
                                    &nbsp;|&nbsp; Total dialokasi: <strong
                                        id="total-alokasi-{{ $detail->id }}">0</strong>
                                    {{ $check->uom ? $check->uom->symbol : '' }}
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
                                                        <span class="input-group-addon">{{ $check->uom ? $check->uom->symbol : '' }}</span>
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

                                @if ($check->uom)
                                    <input type="hidden" name="uom_id" value="{{ $check->uom_id }}">
                                    <small class="text-muted"><i class="fa fa-info-circle"></i> Satuan produksi:
                                        <strong>{{ $check->uom->symbol }}</strong></small>
                                @endif

                                <div class="form-group" style="margin-top:10px;">
                                    <label>Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Keterangan (opsional)"></textarea>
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
                            <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pengadaan: {{ $namaPT2 }}</h4>
                        </div>
                        <form action="{{ route('ppic.packaging-check.create-purchase-request', $check->id) }}"
                            method="POST" class="form-ajukan-pr" data-detail-id="{{ $detail->id }}">
                            @csrf
                            <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                            <div class="modal-body">
                                <div class="alert alert-warning">
                                    <strong>Kekurangan:</strong> {{ fmtNum($detail->selisih_kekurangan) }}
                                    {{ $check->uom ? $check->uom->symbol : '' }}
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
                                    <textarea name="note" class="form-control" rows="2">Pengajuan dari PPIC untuk PO {{ $check->purchaseOrder->po_number }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-warning btn-submit-pr">
                                    <i class="fa fa-shopping-cart"></i> Ajukan ke Purchasing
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
                        <i class="fa fa-shopping-cart"></i> Ajukan Pengadaan Massal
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
                        <textarea id="bulk-note" class="form-control" rows="2">Pengajuan massal dari PPIC untuk PO {{ $check->purchaseOrder->po_number }}</textarea>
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
                        <i class="fa fa-shopping-cart"></i> Ajukan Semua ke Purchasing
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
@include('pages.admin.ppic.packaging_check.partials._scripts')
@endpush
