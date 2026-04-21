@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('error') }}
            </div>
        @endif

        {{-- Header Sesi --}}
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title">{{ $page }}</h3>
                <div>
                    <form action="{{ route('ppic.material-check.refresh-stock', $check->id) }}" method="POST" style="display:inline;">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-xs" onclick="return confirm('Refresh data stok terkini?')">
                            <i class="fa fa-refresh"></i> Refresh Stok
                        </button>
                    </form>
                    <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default btn-xs" style="margin-left:4px;">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">
                @php
                    $brandN  = $check->poItem->product && $check->poItem->product->brand ? $check->poItem->product->brand->brand_name : null;
                    $prodN   = $check->poItem->product ? $check->poItem->product->name : '-';
                    $prodDisplay = $brandN ? $brandN . ' ' . $prodN : $prodN;

                    function fmtNum($val) {
                        $val = (float) $val;
                        if ($val == floor($val)) return number_format($val, 0, ',', '.');
                        return rtrim(number_format($val, 3, ',', '.'), '0');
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
                        <td>{{ fmtNum($check->qty_produksi) }} unit</td>
                        <th>Overhead</th>
                        <td>
                            @if($check->overhead_type === 'None' || $check->overhead_value == 0)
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
                        <td><strong class="text-primary">{{ fmtNum($check->total_produksi) }}</strong> {{ $check->uom ? $check->uom->symbol : '' }}</td>
                        <th>Tanggal Cek</th>
                        <td>{{ $check->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    @if($check->notes)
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
                        <p style="margin:4px 0 0;">Bahan Baku <strong>CUKUP</strong></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel panel-danger" style="margin-bottom:0;">
                    <div class="panel-body text-center">
                        <h2 style="margin:0;color:#a94442;">{{ $jumlahKurang }}</h2>
                        <p style="margin:4px 0 0;">Bahan Baku <strong>KURANG</strong></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel {{ $bisaProduksi ? 'panel-success' : 'panel-danger' }}" style="margin-bottom:0;">
                    <div class="panel-body text-center">
                        @if($bisaProduksi)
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

        {{-- Tabel Detail Bahan Baku --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Bahan Baku</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:40px;">#</th>
                                <th>Supplier Bahan Baku</th>
                                <th>Persentase</th>
                                <th>Kebutuhan</th>
                                <th>Stok Tersedia</th>
                                <th>Status</th>
                                <th>Kekurangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($check->details as $i => $detail)
                            @php
                                $im       = $detail->ingredientMaster;
                                $namaIM   = $im ? $im->name : '-';
                                $techFirst = $im ? $im->technicalIngredients->first() : null;
                                $supplier = $techFirst ? $techFirst->supplier : null;
                                $supplierName = $supplier ? $supplier->full_name : '-';
                            @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $namaIM }}</strong>
                                    @if($supplierName !== '-')
                                        <br><small class="text-muted">{{ $supplierName }}</small>
                                    @endif
                                </td>
                                <td>{{ fmtNum($detail->percentage) }}%</td>
                                <td>{{ fmtNum($detail->qty_kebutuhan) }}</td>
                                <td>{{ fmtNum($detail->qty_tersedia) }}</td>
                                <td>
                                    @if($detail->status_ketersediaan === 'CUKUP')
                                        <span class="label label-success">CUKUP</span>
                                    @else
                                        <span class="label label-danger">KURANG</span>
                                    @endif
                                </td>
                                <td>
                                    @if($detail->status_ketersediaan === 'KURANG')
                                        <span class="text-danger">{{ fmtNum($detail->selisih_kekurangan) }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($detail->status_ketersediaan === 'CUKUP')
                                        @if($detail->stock_reserve_id)
                                            <span class="label label-info">SUDAH DIBOOKING</span>
                                            <form action="{{ route('ppic.material-check.cancel-booking', $check->id) }}"
                                                  method="POST" style="display:inline;"
                                                  onsubmit="return confirm('Batalkan booking bahan baku ini?')">
                                                @csrf
                                                <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                                                <button type="submit" class="btn btn-danger btn-xs" style="margin-left:4px;">
                                                    <i class="fa fa-times"></i> Batalkan
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-success btn-xs"
                                                data-toggle="modal"
                                                data-target="#modal-booking-{{ $detail->id }}">
                                                <i class="fa fa-bookmark"></i> Booking
                                            </button>
                                        @endif
                                    @else
                                        @if($detail->pr_item_id)
                                            <span class="label label-warning">
                                                <i class="fa fa-check"></i> Sudah Diajukan
                                            </span>
                                        @else
                                            <button type="button" class="btn btn-warning btn-xs"
                                                data-toggle="modal"
                                                data-target="#modal-request-{{ $detail->id }}">
                                                <i class="fa fa-shopping-cart"></i> Request
                                            </button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data bahan baku.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- Booking Modals --}}
@foreach($check->details as $detail)
    @if($detail->status_ketersediaan === 'CUKUP' && !$detail->stock_reserve_id)
    <div class="modal fade" id="modal-booking-{{ $detail->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-bookmark"></i>
                        Booking: {{ $detail->ingredientMaster ? $detail->ingredientMaster->ingredient_name : '-' }}
                    </h4>
                </div>
                <form action="{{ route('ppic.material-check.booking', $check->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                    <div class="modal-body">

                        <div class="form-group">
                            <label>Qty Booking <span class="text-danger">*</span></label>
                            <input type="number" name="qty" class="form-control" required
                                step="0.001" min="0.001"
                                value="{{ number_format($detail->qty_kebutuhan, 3, '.', '') }}">
                            <small class="text-muted">Kebutuhan: {{ number_format($detail->qty_kebutuhan, 3) }} | Tersedia: {{ number_format($detail->qty_tersedia, 3) }}</small>
                        </div>

                        <div class="form-group">
                            <label>Pilih Batch <span class="text-danger">*</span></label>
                            <select name="stock_id" class="form-control" required>
                                <option value="">-- Pilih Batch --</option>
                                @if(isset($availableStocks[$detail->id]))
                                    @foreach($availableStocks[$detail->id] as $stock)
                                    <option value="{{ $stock->id }}">
                                        {{ $stock->batch_code ?? 'Batch #'.$stock->id }}
                                        — Tersedia: {{ number_format($stock->qty_available, 3) }}
                                        @if($stock->expiry_date)
                                            — Exp: {{ \Carbon\Carbon::parse($stock->expiry_date)->format('d/m/Y') }}
                                        @endif
                                        @if($stock->supplier)
                                            — {{ $stock->supplier->full_name }}
                                        @endif
                                    </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2"
                                placeholder="Keterangan booking (opsional)"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            <i class="fa fa-times"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-bookmark"></i> Konfirmasi Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach

@endsection

{{-- Request Purchase Modals (untuk bahan KURANG) --}}
@foreach($check->details as $detail)
    @if($detail->status_ketersediaan === 'KURANG')
    <div class="modal fade" id="modal-request-{{ $detail->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-shopping-cart"></i>
                        Request Bahan Baku: {{ $detail->ingredientMaster ? $detail->ingredientMaster->name : '-' }}
                    </h4>
                </div>
                <form action="{{ route('ppic.material-check.create-purchase-request', $check->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                    <div class="modal-body">

                        <div class="alert alert-info">
                            <strong>Kekurangan:</strong> {{ fmtNum($detail->selisih_kekurangan) }}
                            {{ $check->uom ? $check->uom->symbol : '' }}
                        </div>

                        <div class="form-group">
                            <label>Qty Request <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" class="form-control" required
                                step="0.001" min="0.001"
                                value="{{ rtrim(rtrim(number_format($detail->selisih_kekurangan, 3, '.', ''), '0'), '.') }}">
                            <small class="text-muted">Kekurangan: {{ fmtNum($detail->selisih_kekurangan) }}</small>
                        </div>

                        <div class="form-group">
                            <label>Tanggal Dibutuhkan <span class="text-danger">*</span></label>
                            <input type="date" name="required_date" class="form-control" required
                                value="{{ now()->addDays(7)->format('Y-m-d') }}">
                        </div>

                        <div class="form-group">
                            <label>Catatan</label>
                            <textarea name="note" class="form-control" rows="2"
                                placeholder="Catatan untuk purchasing (opsional)">Request dari PPIC untuk PO {{ $check->purchaseOrder->po_number }}</textarea>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            <i class="fa fa-times"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-shopping-cart"></i> Kirim Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach
