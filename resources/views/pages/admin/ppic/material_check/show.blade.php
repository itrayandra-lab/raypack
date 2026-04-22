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
        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('warning') }}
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
            $jumlahCukup  = $check->details->where('status_ketersediaan', 'CUKUP')->count();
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
                                <th style="width:35px;">#</th>
                                <th>Bahan Baku</th>
                                <th>Supplier</th>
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
                                $im        = $detail->ingredientMaster;
                                $namaIM    = $im ? $im->name : '-';
                                // Supplier: dari kolom supplier_id jika ada, fallback ke technical
                                $sup       = $detail->supplier
                                    ?? ($im && $im->technicalIngredients->first() ? $im->technicalIngredients->first()->supplier : null);
                                $supName   = $sup ? $sup->full_name : '-';
                                $isChanged = $detail->original_ingredient_master_id !== null;
                                $rndStatus = $detail->rnd_approval_status;
                                // Bisa dialokasi jika CUKUP dan (tidak ada perubahan bahan baku ATAU sudah disetujui R&D)
                                $bisaAlokasi = $detail->status_ketersediaan === 'CUKUP'
                                    && (!$isChanged || $rndStatus === 'approved');
                            @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $namaIM }}</strong>
                                    @if($isChanged)
                                        @if($rndStatus === 'pending')
                                            <br><span class="label label-warning" style="font-size:10px;"><i class="fa fa-clock-o"></i> Menunggu Trial R&D</span>
                                            <br><small class="text-muted" style="font-size:10px;">Buat sesi cek baru setelah R&D release formula baru</small>
                                        @elseif($rndStatus === 'approved')
                                            <br><span class="label label-success" style="font-size:10px;"><i class="fa fa-check"></i> Disetujui R&D</span>
                                        @elseif($rndStatus === 'rejected')
                                            <br><span class="label label-danger" style="font-size:10px;"><i class="fa fa-times"></i> Ditolak R&D</span>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ $supName }}</td>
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
                                <td style="white-space:nowrap;">
                                    {{-- Tombol Ubah Supplier --}}
                                    <button type="button" class="btn btn-default btn-xs"
                                        data-toggle="modal" data-target="#modal-ubah-{{ $detail->id }}"
                                        title="Ubah Supplier">
                                        <i class="fa fa-truck"></i> Supplier
                                    </button>

                                    {{-- Tombol Ajukan Revisi Bahan Baku --}}
                                    @if(!$isChanged || $rndStatus === 'rejected')
                                    <button type="button" class="btn btn-default btn-xs"
                                        data-toggle="modal" data-target="#modal-revisi-{{ $detail->id }}"
                                        title="Ajukan Revisi Bahan Baku ke R&D"
                                        style="margin-left:2px;">
                                        <i class="fa fa-exchange"></i> Revisi
                                    </button>
                                    @endif

                                    @if($bisaAlokasi)
                                        @if($detail->stock_reserve_id)
                                            <span class="label label-info" style="margin-left:2px;">
                                                <i class="fa fa-check"></i> Sudah Dialokasi
                                            </span>
                                            <form action="{{ route('ppic.material-check.cancel-booking', $check->id) }}"
                                                  method="POST" style="display:inline;"
                                                  onsubmit="return confirm('Batalkan alokasi bahan baku ini?')">
                                                @csrf
                                                <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                                                <button type="submit" class="btn btn-danger btn-xs" style="margin-left:2px;" title="Batalkan Alokasi">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-success btn-xs"
                                                data-toggle="modal" data-target="#modal-alokasi-{{ $detail->id }}"
                                                style="margin-left:2px;">
                                                <i class="fa fa-bookmark"></i> Alokasi
                                            </button>
                                        @endif
                                    @elseif($detail->status_ketersediaan === 'KURANG')
                                        @if($detail->pr_item_id)
                                            <span class="label label-warning" style="margin-left:2px;">
                                                <i class="fa fa-check"></i> Sudah Diajukan
                                            </span>
                                        @else
                                            <button type="button" class="btn btn-warning btn-xs"
                                                data-toggle="modal" data-target="#modal-ajukan-{{ $detail->id }}"
                                                style="margin-left:2px;">
                                                <i class="fa fa-shopping-cart"></i> Ajukan
                                            </button>
                                        @endif
                                    @elseif($isChanged && $rndStatus === 'pending')
                                        {{-- Menunggu R&D buat trial baru --}}
                                        <span class="text-muted" style="font-size:11px;"><i class="fa fa-clock-o"></i> Menunggu R&D</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Tidak ada data bahan baku.</td>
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
@foreach($check->details as $detail)
@php
    $im2     = $detail->ingredientMaster;
    $namaIM2 = $im2 ? $im2->name : '-';
@endphp

{{-- Modal Ubah Supplier --}}
<div class="modal fade" id="modal-ubah-{{ $detail->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-truck"></i> Ubah Supplier: {{ $namaIM2 }}</h4>
            </div>
            <form action="{{ route('ppic.material-check.update-ingredient', $check->id) }}" method="POST">
                @csrf
                <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                <input type="hidden" name="ingredient_master_id" value="{{ $detail->ingredient_master_id }}">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Supplier</label>
                        <select name="supplier_id" id="sup-select-{{ $detail->id }}"
                            class="form-control"
                            data-current-supplier="{{ $detail->supplier_id ?? ($detail->ingredientMaster && $detail->ingredientMaster->technicalIngredients->first() ? $detail->ingredientMaster->technicalIngredients->first()->supplier_id : '') }}">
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

{{-- Modal Ajukan Revisi Bahan Baku --}}
@if(!$detail->original_ingredient_master_id || $detail->rnd_approval_status === 'rejected')
<div class="modal fade" id="modal-revisi-{{ $detail->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-exchange"></i> Ajukan Revisi Bahan Baku: {{ $namaIM2 }}</h4>
            </div>
            <form action="{{ route('ppic.formula-revision.store') }}" method="POST">
                @csrf
                <input type="hidden" name="check_id" value="{{ $check->id }}">
                <input type="hidden" name="check_detail_id" value="{{ $detail->id }}">
                <div class="modal-body">
                    <div class="alert alert-warning" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Pengajuan ini akan dikirim ke R&D. R&D akan membuat trial baru dengan bahan baku pengganti.
                        Setelah formulasi baru di-release, buat sesi cek kebutuhan baru.
                    </div>
                    <div class="form-group">
                        <label>Bahan Baku Saat Ini</label>
                        <input type="text" class="form-control" value="{{ $namaIM2 }}" disabled>
                    </div>
                    <div class="form-group">
                        <label>Bahan Baku Pengganti <span class="text-danger">*</span></label>
                        <select name="new_ingredient_master_id" class="form-control" required>
                            <option value="">-- Pilih Bahan Baku Pengganti --</option>
                            @foreach($ingredientMasters as $im)
                                @if($im->id != $detail->ingredient_master_id)
                                    <option value="{{ $im->id }}">{{ $im->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Alasan Penggantian <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control" rows="3" required
                            placeholder="Jelaskan alasan penggantian bahan baku..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="fa fa-paper-plane"></i> Kirim ke R&D</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal Alokasi (CUKUP) --}}
@if($detail->status_ketersediaan === 'CUKUP' && !$detail->stock_reserve_id)
<div class="modal fade" id="modal-alokasi-{{ $detail->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-bookmark"></i> Alokasi: {{ $namaIM2 }}</h4>
            </div>
            <form action="{{ route('ppic.material-check.booking', $check->id) }}" method="POST">
                @csrf
                <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Qty Alokasi <span class="text-danger">*</span></label>
                        <input type="number" name="qty" class="form-control" required step="0.001" min="0.001"
                            value="{{ rtrim(rtrim(number_format($detail->qty_kebutuhan, 3, '.', ''), '0'), '.') }}">
                        <small class="text-muted">Kebutuhan: {{ fmtNum($detail->qty_kebutuhan) }} | Tersedia: {{ fmtNum($detail->qty_tersedia) }}</small>
                    </div>
                    <div class="form-group">
                        <label>Pilih Batch <span class="text-danger">*</span></label>
                        <select name="stock_id" class="form-control" required>
                            <option value="">-- Pilih Batch --</option>
                            @if(isset($batches[$detail->id]))
                                @foreach($batches[$detail->id] as $stk)
                                <option value="{{ $stk->id }}">
                                    {{ $stk->batch_number }}
                                    — Tersedia: {{ fmtNum($stk->qty_available) }}
                                    @if($stk->expiry_date) — Exp: {{ $stk->expiry_date->format('d/m/Y') }} @endif
                                    @if($stk->supplier) — {{ $stk->supplier->full_name }} @endif
                                </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Keterangan (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-bookmark"></i> Konfirmasi Alokasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal Ajukan (KURANG) --}}
@if($detail->status_ketersediaan === 'KURANG' && !$detail->pr_item_id)
<div class="modal fade" id="modal-ajukan-{{ $detail->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pengadaan: {{ $namaIM2 }}</h4>
            </div>
            <form action="{{ route('ppic.material-check.create-purchase-request', $check->id) }}" method="POST">
                @csrf
                <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <strong>Kekurangan:</strong> {{ fmtNum($detail->selisih_kekurangan) }} {{ $check->uom ? $check->uom->symbol : '' }}
                    </div>
                    <div class="form-group">
                        <label>Qty Pengajuan <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" required step="0.001" min="0.001"
                            value="{{ rtrim(rtrim(number_format($detail->selisih_kekurangan, 3, '.', ''), '0'), '.') }}">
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
                    <button type="submit" class="btn btn-warning"><i class="fa fa-shopping-cart"></i> Ajukan ke Purchasing</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal R&D tidak diperlukan — R&D konfirmasi via modul formulasi (buat trial baru) --}}

@endforeach

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    // Saat modal Ubah Supplier dibuka, load supplier berdasarkan bahan baku saat ini
    $('[id^="modal-ubah-"]').on('show.bs.modal', function () {
        var detailId   = $(this).attr('id').replace('modal-ubah-', '');
        var supSelect  = $('#sup-select-' + detailId);
        var masterId   = supSelect.closest('form').find('input[name="ingredient_master_id"]').val();
        var currentSup = supSelect.data('current-supplier');
        if (masterId) loadSuppliers(masterId, supSelect, currentSup);
    });

    function loadSuppliers(masterId, $supSelect, selectedId) {
        if (!masterId) {
            $supSelect.html('<option value="">-- Tidak ada data --</option>');
            return;
        }
        $supSelect.html('<option value="">Memuat...</option>').prop('disabled', true);
        $.get('{{ route("ppic.material-check.get-suppliers", $check->id) }}', { ingredient_master_id: masterId })
            .done(function (data) {
                var opts = '<option value="">-- Pilih Supplier (opsional) --</option>';
                $.each(data, function (i, s) {
                    var sel = (selectedId && s.id == selectedId) ? 'selected' : '';
                    opts += '<option value="' + s.id + '" ' + sel + '>' + s.name + '</option>';
                });
                $supSelect.html(opts).prop('disabled', false);
            })
            .fail(function () {
                $supSelect.html('<option value="">Gagal memuat</option>').prop('disabled', false);
            });
    }
});
</script>
@endpush
