@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--single {
            height: 34px;
            border: 1px solid #d2d6de;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 32px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 32px;
        }

        /* Progress Tree Styles */
        .pr-progress-tree {
            position: relative;
            padding: 10px 0;
        }

        .pr-progress-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 0;
            position: relative;
        }

        .pr-progress-step:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 19px;
            top: 40px;
            width: 2px;
            height: calc(100% - 10px);
            background: #ddd;
            z-index: 0;
        }

        .pr-progress-step.done:not(:last-child)::after {
            background: #00a65a;
        }

        .pr-progress-step.pending:not(:last-child)::after {
            background: #ddd;
        }

        .pr-progress-step.rejected:not(:last-child)::after {
            background: #dd4b39;
        }

        .pr-progress-step.warning:not(:last-child)::after {
            background: #f39c12;
        }

        .pr-step-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
            z-index: 1;
            border: 2px solid #ddd;
            background: #fff;
            color: #aaa;
        }

        .pr-progress-step.done .pr-step-icon {
            background: #00a65a;
            border-color: #00a65a;
            color: #fff;
        }

        .pr-progress-step.pending .pr-step-icon {
            background: #fff;
            border-color: #ddd;
            color: #aaa;
        }

        .pr-progress-step.rejected .pr-step-icon {
            background: #dd4b39;
            border-color: #dd4b39;
            color: #fff;
        }

        .pr-progress-step.warning .pr-step-icon {
            background: #f39c12;
            border-color: #f39c12;
            color: #fff;
        }

        .pr-step-content {
            margin-left: 14px;
            padding-bottom: 24px;
            flex: 1;
        }

        .pr-step-content .step-title {
            font-weight: 600;
            font-size: 14px;
            margin: 0 0 2px;
        }

        .pr-step-content .step-subtitle {
            font-size: 12px;
            color: #555;
            margin: 0 0 2px;
        }

        .pr-step-content .step-detail {
            font-size: 11px;
            color: #888;
            margin: 0;
        }

        .pr-step-batches {
            margin-top: 6px;
        }

        .pr-step-batches .batch-item {
            display: inline-block;
            background: #f4f4f4;
            border: 1px solid #ddd;
            border-radius: 3px;
            padding: 2px 8px;
            font-size: 11px;
            margin: 2px 2px 0 0;
        }

        .batch-item.Release {
            background: #dff0d8;
            border-color: #3c763d;
            color: #3c763d;
        }

        .batch-item.Check-QC {
            background: #d9edf7;
            border-color: #31708f;
            color: #31708f;
        }

        .batch-item.Tolak {
            background: #f2dede;
            border-color: #a94442;
            color: #a94442;
        }

        .batch-item.Karantina {
            background: #fcf8e3;
            border-color: #8a6d3b;
            color: #8a6d3b;
        }
    </style>
@endpush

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

            {{-- Tombol Aksi --}}
            <div style="margin-bottom:10px;display:flex;justify-content:flex-end;gap:6px;flex-wrap:wrap;">
                <form action="{{ route('ppic.material-check.refresh-stock', $check->id) }}" method="POST"
                    style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-sm"
                        onclick="return confirm('Refresh data stok terkini?')">
                        <i class="fa fa-refresh"></i> Refresh Stok
                    </button>
                </form>
                <button type="button" class="btn btn-default btn-sm" data-toggle="modal"
                    data-target="#modal-revisi-formulasi">
                    <i class="fa fa-exchange"></i> Ajukan Revisi Formulasi
                </button>
                <a href="{{ route('ppic.material-check.index') }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>

            {{-- Header Sesi --}}
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ $page }}</h3>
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
                            <td>{{ fmtNum($check->qty_produksi) }} unit</td>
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

            {{-- Tabel Detail Bahan Baku --}}
            <div class="panel panel-default">
                <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Bahan Baku</h3>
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
                                    <th>Bahan Baku</th>
                                    <th>Supplier</th>
                                    <th>Persentase</th>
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
                                        $im = $detail->ingredientMaster;
                                        $namaIM = $im ? $im->name : '-';
                                        $sup =
                                            $detail->supplier ??
                                            ($im && $im->technicalIngredients->first()
                                                ? $im->technicalIngredients->first()->supplier
                                                : null);
                                        $supName = $sup ? $sup->full_name : '-';
                                        $isChanged = $detail->original_ingredient_master_id !== null;
                                        $rndStatus = $detail->rnd_approval_status;
                                        $bisaAlokasi =
                                            $detail->status_ketersediaan === 'CUKUP' &&
                                            (!$isChanged || $rndStatus === 'approved');
                                        $uomSymbol = $check->uom ? $check->uom->symbol : '';
                                        // Bisa diajukan: KURANG dan belum ada PR
                                        $bisaAjukan = $detail->status_ketersediaan === 'KURANG' && !$detail->pr_item_id;
                                    @endphp
                                    <tr class="{{ $bisaAjukan ? 'row-bisa-ajukan' : '' }}"
                                        data-detail-id="{{ $detail->id }}">
                                        <td>
                                            @if ($bisaAjukan)
                                                <input type="checkbox" class="check-detail" value="{{ $detail->id }}"
                                                    data-nama="{{ $namaIM }}"
                                                    data-qty="{{ rtrim(rtrim(number_format($detail->selisih_kekurangan, 3, '.', ''), '0'), '.') }}"
                                                    data-supplier="{{ $detail->supplier_id ?? '' }}"
                                                    data-required-date="{{ now()->addDays(7)->format('Y-m-d') }}">
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <strong>{{ $namaIM }}</strong>
                                            @if ($isChanged)
                                                @if ($rndStatus === 'pending')
                                                    <br><span class="label label-warning" style="font-size:10px;"><i
                                                            class="fa fa-clock-o"></i> Menunggu Trial R&D</span>
                                                    <br><small class="text-muted" style="font-size:10px;">Buat sesi cek
                                                        baru setelah R&D release formula baru</small>
                                                @elseif($rndStatus === 'approved')
                                                    <br><span class="label label-success" style="font-size:10px;"><i
                                                            class="fa fa-check"></i> Disetujui R&D</span>
                                                @elseif($rndStatus === 'rejected')
                                                    <br><span class="label label-danger" style="font-size:10px;"><i
                                                            class="fa fa-times"></i> Ditolak R&D</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td>{{ $supName }}</td>
                                        <td>{{ fmtNum($detail->percentage) }}%</td>
                                        <td>
                                            {{ fmtNum($detail->qty_kebutuhan) }}
                                            @if ($uomSymbol)<small
                                                    class="text-muted">{{ $uomSymbol }}</small>@endif
                                        </td>
                                        <td>
                                            @php $sisaStok = $sisaStokByDetail[$detail->id] ?? 0; @endphp
                                            @if ($detail->stock_reserve_id)
                                                {{-- Sudah dialokasi: tampilkan sisa stok dengan info reserve --}}
                                                <span class="{{ $sisaStok > 0 ? 'text-success' : 'text-muted' }}">
                                                    {{ fmtNum($sisaStok) }}
                                                    @if ($uomSymbol)
                                                        <small class="text-muted">{{ $uomSymbol }}</small>@endif
                                                </span>
                                                <br><small class="text-info" style="font-size:10px;">
                                                    <i class="fa fa-lock"></i>
                                                    {{ fmtNum($detail->qty_kebutuhan - $detail->selisih_kekurangan) }}
                                                    {{ $uomSymbol }} dialokasi
                                           </small>
                                     @else
                                         <span class="{{ $sisaStok > 0 ? 'text-success' : 'text-muted' }}">
                                             {{ fmtNum($sisaStok) }}
                                             @if($uomSymbol)<small class="text-muted">{{ $uomSymbol }}</small>@endif
                                         </span>
                                     @endif
                                </td>
                                <td>
                                    @if($detail->status_ketersediaan === 'CUKUP')
                                        <span class="label label-success">CUKUP</span>
                                    @else
                                        <span class="label label-danger">KURANG</span>
                                    @endif
                                        </td>
                                        <td>
                                            @if ($detail->status_ketersediaan === 'KURANG')
                                                <span class="text-danger">
                                                    {{ fmtNum($detail->selisih_kekurangan) }}
                                                    @if ($uomSymbol)
                                                        <small>{{ $uomSymbol }}</small>@endif
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <button type="button" class="btn btn-default btn-xs" data-toggle="modal"
                                                data-target="#modal-ubah-{{ $detail->id }}" title="Ubah Supplier">
                                                <i class="fa fa-truck"></i> Supplier
                                            </button>

                                            @if ($bisaAlokasi)
                                                @if ($detail->stock_reserve_id)
                                                    <span class="label label-info" style="margin-left:2px;">
                                                        <i class="fa fa-check"></i> Sudah Dialokasi
                                                    </span>
                                                    @if (isset($batchInfoByDetail[$detail->id]) && $batchInfoByDetail[$detail->id])
                                                        <br><small class="text-primary"
                                                            style="font-size:10px;margin-left:2px;">
                                                            <i class="fa fa-cubes"></i>
                                                            {{ $batchInfoByDetail[$detail->id] }}
                                                        </small>
                                                    @endif
                                                    <button type="button" class="btn btn-danger btn-xs btn-batal-alokasi"
                                                        style="margin-left:2px;" title="Batalkan Alokasi"
                                                        data-detail-id="{{ $detail->id }}"
                                                        data-check-id="{{ $check->id }}"
                                                        data-url="{{ route('ppic.material-check.cancel-booking', $check->id) }}">
                                                        <i class="fa fa-times"></i>
                                                    </button>
                                                @else
                                                    <button type="button" class="btn btn-success btn-xs"
                                                        data-toggle="modal"
                                                        data-target="#modal-alokasi-{{ $detail->id }}"
                                                        style="margin-left:2px;">
                                                        <i class="fa fa-bookmark"></i> Alokasi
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
                                                        data-nama="{{ $namaIM }}">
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
                                            @elseif($isChanged && $rndStatus === 'pending')
                                                <span class="text-muted" style="font-size:11px;"><i
                                                        class="fa fa-clock-o"></i> Menunggu R&D</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">Tidak ada data bahan baku.</td>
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
            $im2 = $detail->ingredientMaster;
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
                                <select name="supplier_id" id="sup-select-{{ $detail->id }}" class="form-control"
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
        @if (!$detail->original_ingredient_master_id || $detail->rnd_approval_status === 'rejected')
            <div class="modal fade" id="modal-revisi-{{ $detail->id }}" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><i class="fa fa-exchange"></i> Ajukan Revisi Formulasi</h4>
                        </div>
                        <form action="{{ route('ppic.formula-revision.store') }}" method="POST"
                            id="form-revisi-{{ $detail->id }}">
                            @csrf
                            <input type="hidden" name="check_id" value="{{ $check->id }}">
                            <div class="modal-body">
                                <div class="alert alert-warning" style="font-size:12px;">
                                    <i class="fa fa-info-circle"></i>
                                    Tambahkan semua perubahan yang dibutuhkan dalam <strong>1 pengajuan</strong>.
                                    R&D akan membuat trial baru berdasarkan semua perubahan ini sekaligus.
                                </div>

                                <div class="form-group">
                                    <label>Alasan Umum Revisi <span class="text-danger">*</span></label>
                                    <textarea name="alasan" class="form-control" rows="2" required
                                        placeholder="Jelaskan alasan revisi formulasi secara umum..."></textarea>
                                </div>

                                <hr>
                                <h5><i class="fa fa-list"></i> Daftar Perubahan</h5>

                                <div id="revision-items-{{ $detail->id }}">
                                    {{-- Item pertama: penggantian bahan baku saat ini --}}
                                    <div class="revision-item panel panel-default"
                                        style="padding:10px;margin-bottom:8px;">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>Tipe</label>
                                                <select name="items[0][type]" class="form-control item-type" required>
                                                    <option value="replace" selected>Ganti Bahan Baku</option>
                                                    <option value="add">Tambah Bahan Baku</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 col-old" style="">
                                                <label>Bahan Baku Lama</label>
                                                <input type="text" class="form-control" value="{{ $namaIM2 }}"
                                                    disabled>
                                                <input type="hidden" name="items[0][old_ingredient_master_id]"
                                                    value="{{ $detail->ingredient_master_id }}">
                                                <input type="hidden" name="items[0][check_detail_id]"
                                                    value="{{ $detail->id }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label>Bahan Baku Baru <span class="text-danger">*</span></label>
                                                <select name="items[0][new_ingredient_master_id]" class="form-control"
                                                    required>
                                                    <option value="">-- Pilih --</option>
                                                    @foreach ($ingredientMasters as $im)
                                                        @if ($im->id != $detail->ingredient_master_id)
                                                            <option value="{{ $im->id }}">{{ $im->name }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-1" style="padding-top:24px;">
                                                <button type="button" class="btn btn-danger btn-xs btn-remove-item"
                                                    disabled title="Item pertama tidak bisa dihapus">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <button type="button" class="btn btn-info btn-sm btn-add-item"
                                    data-target="revision-items-{{ $detail->id }}" data-detail="{{ $detail->id }}">
                                    <i class="fa fa-plus"></i> Tambah Perubahan Lain
                                </button>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-warning"><i class="fa fa-paper-plane"></i> Kirim ke
                                    R&D</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal Alokasi (CUKUP) --}}
        @if ($detail->status_ketersediaan === 'CUKUP' && !$detail->stock_reserve_id)
            <div class="modal fade" id="modal-alokasi-{{ $detail->id }}" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><i class="fa fa-bookmark"></i> Alokasi: {{ $namaIM2 }}</h4>
                        </div>
                        <form action="{{ route('ppic.material-check.booking-multi', $check->id) }}" method="POST"
                            class="form-alokasi" data-detail-id="{{ $detail->id }}"
                            data-qty-kebutuhan="{{ rtrim(rtrim(number_format($detail->qty_kebutuhan, 3, '.', ''), '0'), '.') }}"
                            data-uom="{{ $check->uom ? $check->uom->symbol : '' }}">
                            @csrf
                            <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                            <div class="modal-body">
                                {{-- Info kebutuhan --}}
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

                                {{-- Daftar batch rows --}}
                                <div id="batch-rows-{{ $detail->id }}">
                                    {{-- Row pertama --}}
                                    <div class="batch-row"
                                        style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">
                                        <div class="row">
                                            <div class="col-md-7">
                                                <div class="form-group" style="margin-bottom:6px;">
                                                    <label style="font-size:12px;">Batch <span
                                                            class="text-danger">*</span></label>
                                                    <select name="batches[0][stock_id]"
                                                        class="form-control batch-select-ajax"
                                                        data-detail-id="{{ $detail->id }}"
                                                        data-ingredient-id="{{ $detail->ingredient_master_id }}"
                                                        data-selected-stock-id="{{ $detail->stockReserve?->stock_id ?? '' }}"
                                                        data-row-idx="0" required>
                                                        <option value="">-- Pilih Batch --</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group" style="margin-bottom:6px;">
                                                    <label style="font-size:12px;">Qty <span
                                                            class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <input type="number" name="batches[0][qty]"
                                                            class="form-control batch-qty"
                                                            data-detail-id="{{ $detail->id }}" step="0.001"
                                                            min="0.001" required placeholder="0"
                                                            value="{{ rtrim(rtrim(number_format($detail->qty_kebutuhan, 3, '.', ''), '0'), '.') }}">
                                                        <span
                                                            class="input-group-addon">{{ $check->uom ? $check->uom->symbol : '' }}</span>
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

                                {{-- Tombol tambah batch --}}
                                <button type="button" class="btn btn-info btn-xs btn-add-batch-row"
                                    data-detail-id="{{ $detail->id }}"
                                    data-ingredient-id="{{ $detail->ingredient_master_id }}">
                                    <i class="fa fa-plus"></i> Tambah Batch Lain
                                </button>

                                {{-- Status realtime --}}
                                <div id="alokasi-status-{{ $detail->id }}" style="margin-top:8px;display:none;"></div>

                                <hr style="margin:12px 0;">

                                {{-- Satuan --}}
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
                                    <i class="fa fa-bookmark"></i> Konfirmasi Alokasi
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
                            <h4 class="modal-title"><i class="fa fa-shopping-cart"></i> Ajukan Pengadaan:
                                {{ $namaIM2 }}</h4>
                        </div>
                        <form action="{{ route('ppic.material-check.create-purchase-request', $check->id) }}"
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
                                            <i class="fa fa-info-circle"></i> Pilih supplier jika sudah tahu supplier yang
                                            diinginkan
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

        {{-- Modal R&D tidak diperlukan — R&D konfirmasi via modul formulasi (buat trial baru) --}}

    @endforeach

    {{-- ===== MODAL BULK AJUKAN (level halaman) ===== --}}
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
                        Semua item di bawah akan diajukan sebagai <strong>1 Purchase Request</strong> dengan tanggal
                        dibutuhkan yang sama.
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
                                <th>Bahan Baku</th>
                                <th>Qty Kekurangan</th>
                                <th>Supplier</th>
                            </tr>
                        </thead>
                        <tbody id="bulk-items-tbody">
                            {{-- Diisi via JavaScript --}}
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

    {{-- ===== MODAL REVISI FORMULASI (level halaman, 1 per sesi) ===== --}}
    <div class="modal fade" id="modal-revisi-formulasi" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-exchange"></i> Ajukan Revisi Formulasi
                        <small class="text-muted">— {{ $check->formula->formula_no ?? '-' }}</small>
                    </h4>
                </div>
                <form action="{{ route('ppic.formula-revision.store') }}" method="POST" id="form-revisi-global">
                    @csrf
                    <input type="hidden" name="check_id" value="{{ $check->id }}">
                    <div class="modal-body">
                        <div class="alert alert-warning" style="font-size:12px;">
                            <i class="fa fa-info-circle"></i>
                            Tambahkan semua perubahan dalam <strong>1 pengajuan</strong>.
                            R&D akan membuat trial baru berdasarkan semua perubahan ini sekaligus.
                        </div>

                        <div class="form-group">
                            <label>Alasan Umum Revisi <span class="text-danger">*</span></label>
                            <textarea name="alasan" class="form-control" rows="2" required
                                placeholder="Jelaskan alasan revisi formulasi..."></textarea>
                        </div>

                        <hr>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <h5 style="margin:0;"><i class="fa fa-list"></i> Daftar Perubahan</h5>
                            <button type="button" class="btn btn-info btn-sm" id="btn-add-global-item">
                                <i class="fa fa-plus"></i> Tambah Perubahan
                            </button>
                        </div>

                        <div id="global-revision-items">
                            {{-- Item pertama --}}
                            <div class="revision-item panel panel-default" style="padding:10px;margin-bottom:8px;">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label>Tipe <span class="text-danger">*</span></label>
                                        <select name="items[0][type]" class="form-control global-item-type" required>
                                            <option value="replace">Ganti Bahan Baku</option>
                                            <option value="add">Tambah Bahan Baku</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 col-old-wrap">
                                        <label>Bahan Baku Lama</label>
                                        <select name="items[0][old_ingredient_master_id]" class="form-control">
                                            <option value="">-- Pilih dari formulasi --</option>
                                            @foreach ($check->details as $d)
                                                <option value="{{ $d->ingredient_master_id }}">
                                                    {{ $d->ingredientMaster ? $d->ingredientMaster->name : '-' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label>Bahan Baku Baru <span class="text-danger">*</span></label>
                                        <select name="items[0][new_ingredient_master_id]" class="form-control" required>
                                            <option value="">-- Pilih --</option>
                                            @foreach ($ingredientMasters as $im)
                                                <option value="{{ $im->id }}">{{ $im->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-1" style="padding-top:24px;">
                                        <button type="button" class="btn btn-danger btn-xs btn-remove-global-item"
                                            disabled>
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-paper-plane"></i> Kirim ke R&D
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== MODAL PR PROGRESS TREE ===== --}}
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
        // Template ingredient options untuk JS
        var ingredientOptions = '<option value="">-- Pilih --</option>' +
            @foreach ($ingredientMasters as $im)
                '<option value="{{ $im->id }}">{{ addslashes($im->name) }}</option>' +
            @endforeach
        '';

        $(document).ready(function() {
            // ===== MULTI-BATCH ALOKASI =====

            // Hitung total alokasi dan update status realtime
            function updateTotalAlokasi(detailId) {
                var total = 0;
                $('#batch-rows-' + detailId + ' .batch-qty').each(function() {
                    total += parseFloat($(this).val()) || 0;
                });
                total = parseFloat(total.toFixed(3));

                var form = $('[data-detail-id="' + detailId + '"].form-alokasi');
                var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                var uom = form.data('uom') || '';
                var sisa = parseFloat((kebutuhan - total).toFixed(3));

                // Update total display
                $('#total-alokasi-' + detailId).text(parseFloat(total.toFixed(3)).toString());

                // Update status realtime
                var $status = $('#alokasi-status-' + detailId);
                if (total === 0) {
                    $status.html('').hide();
                } else if (sisa > 0) {
                    $status.html(
                        '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' +
                        'Masih kurang <strong>' + parseFloat(sisa.toFixed(3)) + ' ' + uom +
                        '</strong> — tambah batch lain</span>'
                    ).show();
                } else if (sisa < 0) {
                    $status.html(
                        '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> ' +
                        'Kelebihan <strong>' + parseFloat(Math.abs(sisa).toFixed(3)) + ' ' + uom +
                        '</strong></span>'
                    ).show();
                } else {
                    $status.html(
                        '<span class="text-success"><i class="fa fa-check-circle"></i> ' +
                        'Tepat sesuai kebutuhan <strong>' + kebutuhan + ' ' + uom + '</strong></span>'
                    ).show();
                }
            }

            // Hitung sisa kebutuhan yang belum dialokasi
            function getSisaKebutuhan(detailId) {
                var form = $('[data-detail-id="' + detailId + '"].form-alokasi');
                var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                var total = 0;
                $('#batch-rows-' + detailId + ' .batch-qty').each(function() {
                    total += parseFloat($(this).val()) || 0;
                });
                return Math.max(0, parseFloat((kebutuhan - total).toFixed(3)));
            }

            // Update nama field batches[idx] saat row ditambah/dihapus
            function reindexBatchRows(detailId) {
                $('#batch-rows-' + detailId + ' .batch-row').each(function(i) {
                    $(this).find('[name^="batches["]').each(function() {
                        var name = $(this).attr('name');
                        var newName = name.replace(/batches\[\d+\]/, 'batches[' + i + ']');
                        $(this).attr('name', newName);
                    });
                    $(this).find('.batch-select-ajax').attr('data-row-idx', i);
                    var isOnly = $('#batch-rows-' + detailId + ' .batch-row').length === 1;
                    $(this).find('.btn-remove-batch-row').prop('disabled', isOnly);
                });
            }

            // Update hint sisa stok per batch row
            function updateBatchHint($row, qtyAvail, qtyInput, uom) {
                var $hint = $row.find('.batch-qty-hint');
                if ($hint.length === 0) {
                    $row.find('.batch-qty').closest('.form-group').append(
                        '<small class="batch-qty-hint" style="font-size:11px;"></small>'
                    );
                    $hint = $row.find('.batch-qty-hint');
                }
                if (!qtyAvail) {
                    $hint.html('');
                    return;
                }
                var sisa = parseFloat((qtyAvail - qtyInput).toFixed(3));
                if (sisa < 0) {
                    $hint.html(
                        '<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' +
                        'Melebihi stok batch! Sisa stok: <strong>0 ' + uom + '</strong></span>'
                    );
                } else {
                    $hint.html(
                        '<span class="text-muted"><i class="fa fa-cubes"></i> ' +
                        'Sisa stok: <strong>' + parseFloat(sisa.toFixed(3)) + ' ' + uom + '</strong></span>'
                    );
                }
            }

            // Update hint saat qty input berubah
            $(document).on('input change', '.batch-qty', function() {
                var $row = $(this).closest('.batch-row');
                var detailId = $(this).data('detail-id');
                var qtyAvail = parseFloat($row.attr('data-qty-available')) || 0;
                var qtyInput = parseFloat($(this).val()) || 0;
                var form = $(this).closest('.form-alokasi');
                var uom = form.data('uom') || '';

                if (qtyAvail > 0) {
                    updateBatchHint($row, qtyAvail, qtyInput, uom);
                }
                updateTotalAlokasi(detailId);
            });

            // Tambah batch row baru
            $(document).on('click', '.btn-add-batch-row', function() {
                var detailId = $(this).data('detail-id');
                var ingredientId = $(this).data('ingredient-id');
                var rowCount = $('#batch-rows-' + detailId + ' .batch-row').length;
                var newIdx = rowCount;
                var uomSymbol = $(this).closest('form').data('uom') || '';

                // Hitung sisa kebutuhan untuk auto-fill qty
                var sisaQty = getSisaKebutuhan(detailId);

                var html =
                    '<div class="batch-row" style="border:1px solid #ddd;border-radius:4px;padding:10px;margin-bottom:8px;">' +
                    '<div class="row">' +
                    '<div class="col-md-7"><div class="form-group" style="margin-bottom:6px;">' +
                    '<label style="font-size:12px;">Batch <span class="text-danger">*</span></label>' +
                    '<select name="batches[' + newIdx +
                    '][stock_id]" class="form-control batch-select-ajax"' +
                    ' data-detail-id="' + detailId + '" data-ingredient-id="' + ingredientId +
                    '" data-row-idx="' + newIdx + '" required>' +
                    '<option value="">-- Pilih Batch --</option></select></div></div>' +
                    '<div class="col-md-4"><div class="form-group" style="margin-bottom:6px;">' +
                    '<label style="font-size:12px;">Qty <span class="text-danger">*</span></label>' +
                    '<div class="input-group">' +
                    '<input type="number" name="batches[' + newIdx +
                    '][qty]" class="form-control batch-qty"' +
                    ' data-detail-id="' + detailId + '" step="0.001" min="0.001" required placeholder="0"' +
                    ' value="' + (sisaQty > 0 ? sisaQty : '') + '">' +
                    '<span class="input-group-addon">' + uomSymbol + '</span></div>' +
                    '<small class="text-info batch-qty-hint" style="font-size:11px;">' +
                    (sisaQty > 0 ? '<i class="fa fa-info-circle"></i> Sisa kebutuhan: ' + sisaQty + ' ' +
                        uomSymbol : '') +
                    '</small></div></div>' +
                    '<div class="col-md-1" style="padding-top:22px;">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-batch-row" title="Hapus baris">' +
                    '<i class="fa fa-times"></i></button></div></div></div>';

                $('#batch-rows-' + detailId).append(html);

                // Init Select2 untuk row baru
                var newSelect = $('#batch-rows-' + detailId + ' .batch-row:last .batch-select-ajax');
                initBatchSelect2(newSelect, ingredientId, detailId);

                // Enable semua tombol hapus
                $('#batch-rows-' + detailId + ' .btn-remove-batch-row').prop('disabled', false);

                // Update total
                updateTotalAlokasi(detailId);
            });

            // Hapus batch row
            $(document).on('click', '.btn-remove-batch-row', function() {
                var $row = $(this).closest('.batch-row');
                var detailId = $row.find('.batch-select-ajax').data('detail-id');
                $row.remove();
                reindexBatchRows(detailId);
                updateTotalAlokasi(detailId);
                // Disable tombol hapus jika hanya 1 row
                if ($('#batch-rows-' + detailId + ' .batch-row').length === 1) {
                    $('#batch-rows-' + detailId + ' .btn-remove-batch-row').prop('disabled', true);
                }
            });

            // Update total saat qty berubah
            $(document).on('input change', '.batch-qty', function() {
                var detailId = $(this).data('detail-id');
                updateTotalAlokasi(detailId);
            });

            // Fungsi init Select2 untuk batch select
            function initBatchSelect2($select, ingredientId, detailId, selectedStockId) {
                if ($select.data('select2')) $select.select2('destroy');
                $select.select2({
                    ajax: {
                        url: '{{ route('ppic.material-check.get-batches') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                ingredient_master_id: ingredientId,
                                search: params.term,
                                page: params.page || 1,
                                selected_stock_id: params.term ? '' : (selectedStockId || '')
                            };
                        },
                        processResults: function(data, params) {
                            params.page = params.page || 1;
                            return {
                                results: data.results,
                                pagination: {
                                    more: data.pagination.more
                                }
                            };
                        },
                        cache: true
                    },
                    placeholder: '-- Pilih Batch --',
                    allowClear: true,
                    minimumInputLength: 0,
                    templateResult: function(data) {
                        if (data.loading) return data.text;
                        if (data.is_empty) {
                            return $('<span style="color:#a94442;"><i class="fa fa-ban"></i> ' + data
                                .text + '</span>');
                        }
                        return $('<span>' + data.text + '</span>');
                    },
                    language: {
                        searching: function() {
                            return 'Mencari...';
                        },
                        noResults: function() {
                            return 'Tidak ada hasil';
                        },
                        loadingMore: function() {
                            return 'Memuat lebih banyak...';
                        }
                    }
                }).on('select2:selecting', function(e) {
                    // Blokir pemilihan batch yang stoknya habis
                    if (e.params.args.data.is_empty) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Stok Habis',
                            text: 'Batch ' + e.params.args.data.batch_number +
                                ' sudah tidak memiliki stok tersedia.',
                            confirmButtonColor: '#f39c12'
                        });
                    }
                }).on('select2:select', function(e) {
                    // Auto-fill qty dengan qty_available dari batch yang dipilih
                    var data = e.params.data;
                    var qtyAvail = parseFloat(data.qty_available) || 0;
                    var $row = $(this).closest('.batch-row');
                    var $qtyInput = $row.find('.batch-qty');
                    var form = $(this).closest('.form-alokasi');
                    var kebutuhan = parseFloat(form.data('qty-kebutuhan')) || 0;
                    var uom = form.data('uom') || '';

                    // Simpan qty_available di data attribute row untuk dipakai saat qty berubah
                    $row.attr('data-qty-available', qtyAvail);

                    // Hitung sisa kebutuhan sebelum row ini diisi
                    var totalLain = 0;
                    form.find('.batch-qty').not($qtyInput).each(function() {
                        totalLain += parseFloat($(this).val()) || 0;
                    });
                    var sisaKebutuhan = Math.max(0, parseFloat((kebutuhan - totalLain).toFixed(3)));

                    // Auto-fill: min(qty_available, sisa_kebutuhan)
                    var autoQty = Math.min(qtyAvail, sisaKebutuhan);
                    autoQty = parseFloat(autoQty.toFixed(3));
                    $qtyInput.val(autoQty > 0 ? autoQty : '');

                    // Update hint sisa stok
                    updateBatchHint($row, qtyAvail, autoQty, uom);
                    updateTotalAlokasi(detailId);
                }).on('select2:clear', function() {
                    var $row = $(this).closest('.batch-row');
                    $row.removeAttr('data-qty-available');
                    $row.find('.batch-qty').val('');
                    $row.find('.batch-qty-hint').html('');
                    updateTotalAlokasi(detailId);
                });
            }

            // Initialize Select2 untuk batch select dengan AJAX
            $('.batch-select-ajax').each(function() {
                var $select = $(this);
                var ingredientId = $select.data('ingredient-id');
                var detailId = $select.data('detail-id');
                var selectedStockId = $select.data('selected-stock-id') || '';
                initBatchSelect2($select, ingredientId, detailId, selectedStockId);
            });

            // Event handler untuk perubahan batch - tidak perlu fetch UOM lagi
            // Satuan sudah fixed dari check->uom (satuan produksi terkecil)

            // Saat modal Ubah Supplier dibuka, load supplier berdasarkan bahan baku saat ini
            $('[id^="modal-ubah-"]').on('show.bs.modal', function() {
                var detailId = $(this).attr('id').replace('modal-ubah-', '');
                var supSelect = $('#sup-select-' + detailId);
                var masterId = supSelect.closest('form').find('input[name="ingredient_master_id"]').val();
                var currentSup = supSelect.data('current-supplier');
                if (masterId) loadSuppliers(masterId, supSelect, currentSup);
            });

            // AJAX Submit untuk form Ajukan PR
            $(document).on('submit', '.form-ajukan-pr', function(e) {
                e.preventDefault();

                var form = $(this);
                var submitBtn = form.find('.btn-submit-pr');
                var originalBtnHtml = submitBtn.html();
                var formData = form.serialize();
                var actionUrl = form.attr('action');

                // Disable button dan tampilkan loading
                submitBtn.prop('disabled', true)
                    .html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

                // Disable semua input
                form.find('input, select, textarea, button').prop('disabled', true);

                $.ajax({
                    url: actionUrl,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            // Tutup modal
                            form.closest('.modal').modal('hide');

                            // Tampilkan SweetAlert success
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#3c8dbc'
                            }).then(function() {
                                // Reload halaman atau redirect
                                if (response.redirect) {
                                    window.location.href = response.redirect;
                                } else {
                                    window.location.reload();
                                }
                            });
                        } else {
                            // Enable kembali form
                            form.find('input, select, textarea, button').prop('disabled',
                            false);
                            submitBtn.html(originalBtnHtml);

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message ||
                                    'Terjadi kesalahan saat memproses permintaan.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    },
                    error: function(xhr) {
                        // Enable kembali form
                        form.find('input, select, textarea, button').prop('disabled', false);
                        submitBtn.html(originalBtnHtml);

                        var errorMessage = 'Terjadi kesalahan saat memproses permintaan.';

                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            } else if (xhr.responseJSON.errors) {
                                // Validation errors
                                var errors = xhr.responseJSON.errors;
                                errorMessage = '<ul style="text-align:left;">';
                                $.each(errors, function(key, value) {
                                    errorMessage += '<li>' + value[0] + '</li>';
                                });
                                errorMessage += '</ul>';
                            }
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: errorMessage,
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            });

            // Reset form saat modal ditutup
            $('[id^="modal-ajukan-"]').on('hidden.bs.modal', function() {
                var form = $(this).find('.form-ajukan-pr');
                form.find('input, select, textarea, button').prop('disabled', false);
                form.find('.btn-submit-pr').html(
                '<i class="fa fa-shopping-cart"></i> Ajukan ke Purchasing');
            });

            // ===== AJAX SUBMIT FORM ALOKASI =====
            $(document).on('submit', '.form-alokasi', function(e) {
                e.preventDefault();

                var form = $(this);
                var submitBtn = form.find('.btn-submit-alokasi');
                var origHtml = submitBtn.html();
                var actionUrl = form.attr('action');
                var detailId = form.data('detail-id');

                // Validasi stock_id dipilih
                var allValid = true;
                form.find('.batch-select-ajax').each(function() {
                    if (!$(this).val()) {
                        allValid = false;
                        return false;
                    }
                });

                if (!allValid) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih stok bahan baku untuk semua baris.',
                        confirmButtonColor: '#f39c12'
                    });
                    return;
                }

                // Serialize DULU sebelum disable (disabled fields tidak ikut serialize)
                var formData = form.serialize();

                // Disable & loading
                submitBtn.prop('disabled', true)
                    .html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
                form.find('input, select, textarea, button').prop('disabled', true);

                $.ajax({
                    url: actionUrl,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            form.closest('.modal').modal('hide');

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#00a65a'
                            }).then(function() {
                                window.location.reload();
                            });
                        } else {
                            form.find('input, select, textarea, button').prop('disabled',
                            false);
                            submitBtn.html(origHtml);

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message || 'Terjadi kesalahan.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    },
                    error: function(xhr) {
                        form.find('input, select, textarea, button').prop('disabled', false);
                        submitBtn.html(origHtml);

                        var msg = 'Terjadi kesalahan saat memproses alokasi.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            } else if (xhr.responseJSON.errors) {
                                msg = '<ul style="text-align:left;margin:0;">';
                                $.each(xhr.responseJSON.errors, function(k, v) {
                                    msg += '<li>' + v[0] + '</li>';
                                });
                                msg += '</ul>';
                            }
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: msg,
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            });

            // Reset form alokasi saat modal ditutup
            $('[id^="modal-alokasi-"]').on('hidden.bs.modal', function() {
                var detailId = $(this).attr('id').replace('modal-alokasi-', '');
                var form = $(this).find('.form-alokasi');
                form.find('input[type="number"], textarea').not('[readonly]').val('');
                form.find('input, select, textarea, button').prop('disabled', false);
                form.find('.btn-submit-alokasi').html('<i class="fa fa-bookmark"></i> Konfirmasi Alokasi');
                // Hapus semua row kecuali yang pertama
                var $rows = $('#batch-rows-' + detailId + ' .batch-row');
                $rows.not(':first').remove();
                // Reset row pertama
                $rows.first().find('.batch-select-ajax').val(null).trigger('change');
                $rows.first().find('.batch-qty').val('');
                $rows.first().find('.batch-qty-hint').html('');
                $rows.first().find('.btn-remove-batch-row').prop('disabled', true);
                $('#total-alokasi-' + detailId).text('0');
                $('#alokasi-status-' + detailId).html('').hide();
            });

            // ===== PR PROGRESS TREE =====
            $(document).on('click', '.btn-pr-progress', function() {
                var prItemId = $(this).data('pr-item-id');
                var nama = $(this).data('nama');

                $('#pr-progress-item-name').text('— ' + nama);
                $('#pr-progress-body').html(
                    '<div class="text-center" style="padding:30px;">' +
                    '<i class="fa fa-spinner fa-spin fa-2x text-muted"></i>' +
                    '<p class="text-muted" style="margin-top:10px;">Memuat data...</p>' +
                    '</div>'
                );
                $('#modal-pr-progress').modal('show');

                $.ajax({
                    url: '{{ route('ppic.material-check.get-pr-progress') }}',
                    type: 'GET',
                    data: {
                        pr_item_id: prItemId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (!response.success) {
                            $('#pr-progress-body').html(
                                '<div class="alert alert-danger">Gagal memuat data.</div>');
                            return;
                        }

                        var html = '<div class="pr-progress-tree">';

                        $.each(response.steps, function(i, step) {
                            var statusClass = step.status || 'pending';
                            html += '<div class="pr-progress-step ' + statusClass +
                            '">';
                            html += '<div class="pr-step-icon"><i class="fa ' + step
                                .icon + '"></i></div>';
                            html += '<div class="pr-step-content">';
                            html += '<p class="step-title">' + step.title + '</p>';
                            html += '<p class="step-subtitle">' + step.subtitle +
                            '</p>';
                            html += '<p class="step-detail">' + step.detail + '</p>';

                            // Tampilkan batch list jika ada
                            if (step.batches && step.batches.length > 0) {
                                html += '<div class="pr-step-batches">';
                                $.each(step.batches, function(j, batch) {
                                    var cls = batch.status.replace(' ', '-');
                                    html += '<span class="batch-item ' + cls +
                                        '">';
                                    html += '<strong>' + batch.batch +
                                        '</strong> — ' + batch.qty;
                                    if (batch.expiry !== '-') html +=
                                        ' &nbsp;·&nbsp; Kadaluarsa: ' + batch
                                        .expiry;
                                    html +=
                                        ' &nbsp;<span style="font-size:10px;font-weight:600;">' +
                                        (batch.label || batch.status) +
                                        '</span>';
                                    html += '</span>';
                                });
                                html += '</div>';
                            }

                            html += '</div></div>';
                        });

                        html += '</div>';
                        $('#pr-progress-body').html(html);
                    },
                    error: function() {
                        $('#pr-progress-body').html(
                            '<div class="alert alert-danger">Gagal memuat data progress.</div>'
                            );
                    }
                });
            });

            // ===== BATAL ALOKASI =====
            $(document).on('click', '.btn-batal-alokasi', function() {
                var btn = $(this);
                var detailId = btn.data('detail-id');
                var url = btn.data('url');

                Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan Alokasi?',
                    html: 'Stok yang sudah dialokasikan akan <strong>dikembalikan</strong> ke gudang.',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa fa-times"></i> Ya, Batalkan',
                    cancelButtonText: 'Tidak',
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    // Loading state
                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            detail_id: detailId
                        },
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    html: response.message,
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#00a65a'
                                }).then(function() {
                                    window.location.href = response.redirect ||
                                        window.location.href;
                                });
                            } else {
                                btn.prop('disabled', false).html(
                                    '<i class="fa fa-times"></i>');
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message,
                                    confirmButtonColor: '#d33'
                                });
                            }
                        },
                        error: function(xhr) {
                            btn.prop('disabled', false).html(
                                '<i class="fa fa-times"></i>');
                            var msg = 'Terjadi kesalahan saat membatalkan alokasi.';
                            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr
                                .responseJSON.message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: msg,
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                });
            });

            // ===== CHECKBOX & BULK AJUKAN =====

            // Check All
            $('#check-all').on('change', function() {
                var checked = $(this).is(':checked');
                $('.check-detail').prop('checked', checked);
                updateBulkBar();
            });

            // Individual checkbox
            $(document).on('change', '.check-detail', function() {
                var total = $('.check-detail').length;
                var totalChecked = $('.check-detail:checked').length;
                $('#check-all').prop('indeterminate', totalChecked > 0 && totalChecked < total);
                $('#check-all').prop('checked', totalChecked === total && total > 0);
                updateBulkBar();
            });

            function updateBulkBar() {
                var count = $('.check-detail:checked').length;
                $('#selected-count').text(count);
                if (count > 0) {
                    $('#bulk-action-bar').show();
                } else {
                    $('#bulk-action-bar').hide();
                }
            }

            // Klik tombol Ajukan Semua Terpilih
            $('#btn-bulk-ajukan').on('click', function() {
                var checked = $('.check-detail:checked');
                if (checked.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih minimal 1 item untuk diajukan.'
                    });
                    return;
                }

                // Build preview table
                var tbody = $('#bulk-items-tbody');
                tbody.empty();
                checked.each(function(i) {
                    var nama = $(this).data('nama');
                    var qty = $(this).data('qty');
                    var uom = '{{ $check->uom ? $check->uom->symbol : '' }}';
                    tbody.append(
                        '<tr>' +
                        '<td>' + (i + 1) + '</td>' +
                        '<td><strong>' + nama + '</strong></td>' +
                        '<td>' + qty + ' <small class="text-muted">' + uom + '</small></td>' +
                        '<td><small class="text-muted">Auto dari data bahan baku</small></td>' +
                        '</tr>'
                    );
                });

                $('#bulk-modal-subtitle').text('— ' + checked.length + ' item');
                $('#modal-bulk-ajukan').modal('show');
            });

            // Submit Bulk PR
            $('#btn-submit-bulk-pr').on('click', function() {
                var requiredDate = $('#bulk-required-date').val();
                var note = $('#bulk-note').val();
                var detailIds = [];

                $('.check-detail:checked').each(function() {
                    detailIds.push($(this).val());
                });

                if (!requiredDate) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Tanggal dibutuhkan harus diisi.'
                    });
                    return;
                }

                if (detailIds.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Tidak ada item yang dipilih.'
                    });
                    return;
                }

                var btn = $(this);
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

                $.ajax({
                    url: '{{ route('ppic.material-check.bulk-purchase-request', $check->id) }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        detail_ids: detailIds,
                        required_date: requiredDate,
                        note: note
                    },
                    dataType: 'json',
                    success: function(response) {
                        $('#modal-bulk-ajukan').modal('hide');

                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                html: response.message,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#3c8dbc'
                            }).then(function() {
                                window.location.href = response.redirect;
                            });
                        } else {
                            btn.prop('disabled', false).html(
                                '<i class="fa fa-shopping-cart"></i> Ajukan Semua ke Purchasing'
                                );
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html(
                            '<i class="fa fa-shopping-cart"></i> Ajukan Semua ke Purchasing'
                            );
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                            else if (xhr.responseJSON.errors) {
                                msg = '<ul style="text-align:left;">';
                                $.each(xhr.responseJSON.errors, function(k, v) {
                                    msg += '<li>' + v[0] + '</li>';
                                });
                                msg += '</ul>';
                            }
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: msg
                        });
                    }
                });
            });

            // Reset modal bulk saat ditutup
            $('#modal-bulk-ajukan').on('hidden.bs.modal', function() {
                $('#btn-submit-bulk-pr').prop('disabled', false)
                    .html('<i class="fa fa-shopping-cart"></i> Ajukan Semua ke Purchasing');
            });

            // Saat modal Ubah Supplier dibuka, load supplier berdasarkan bahan baku saat ini (duplicate removed)
            $('[id^="modal-ubah-"]').on('show.bs.modal', function() {
                var detailId = $(this).attr('id').replace('modal-ubah-', '');
                var supSelect = $('#sup-select-' + detailId);
                var masterId = supSelect.closest('form').find('input[name="ingredient_master_id"]').val();
                var currentSup = supSelect.data('current-supplier');
                if (masterId) loadSuppliers(masterId, supSelect, currentSup);
            });

            function loadSuppliers(masterId, $supSelect, selectedId) {
                if (!masterId) {
                    $supSelect.html('<option value="">-- Tidak ada data --</option>');
                    return;
                }
                $supSelect.html('<option value="">Memuat...</option>').prop('disabled', true);
                $.get('{{ route('ppic.material-check.get-suppliers', $check->id) }}', {
                        ingredient_master_id: masterId
                    })
                    .done(function(data) {
                        var opts = '<option value="">-- Pilih Supplier (opsional) --</option>';
                        $.each(data, function(i, s) {
                            var sel = (selectedId && s.id == selectedId) ? 'selected' : '';
                            opts += '<option value="' + s.id + '" ' + sel + '>' + s.name + '</option>';
                        });
                        $supSelect.html(opts).prop('disabled', false);
                    })
                    .fail(function() {
                        $supSelect.html('<option value="">Gagal memuat</option>').prop('disabled', false);
                    });
            }

            // Tambah item di modal revisi global
            var globalIdx = 1;
            var existingIngredients = '<option value="">-- Pilih dari formulasi --</option>' +
                @foreach ($check->details as $d)
                    '<option value="{{ $d->ingredient_master_id }}">{{ addslashes($d->ingredientMaster ? $d->ingredientMaster->name : '-') }}</option>' +
                @endforeach
            '';

            $('#btn-add-global-item').on('click', function() {
                var idx = globalIdx++;
                var html =
                    '<div class="revision-item panel panel-default" style="padding:10px;margin-bottom:8px;">' +
                    '<div class="row">' +
                    '<div class="col-md-3"><label>Tipe <span class="text-danger">*</span></label>' +
                    '<select name="items[' + idx +
                    '][type]" class="form-control global-item-type" required>' +
                    '<option value="replace">Ganti Bahan Baku</option>' +
                    '<option value="add">Tambah Bahan Baku</option>' +
                    '</select></div>' +
                    '<div class="col-md-4 col-old-wrap"><label>Bahan Baku Lama</label>' +
                    '<select name="items[' + idx + '][old_ingredient_master_id]" class="form-control">' +
                    existingIngredients + '</select></div>' +
                    '<div class="col-md-4"><label>Bahan Baku Baru <span class="text-danger">*</span></label>' +
                    '<select name="items[' + idx +
                    '][new_ingredient_master_id]" class="form-control" required>' +
                    ingredientOptions + '</select></div>' +
                    '<div class="col-md-1" style="padding-top:24px;">' +
                    '<button type="button" class="btn btn-danger btn-xs btn-remove-global-item"><i class="fa fa-times"></i></button>' +
                    '</div></div></div>';
                $('#global-revision-items').append(html);
            });

            // Hapus item global
            $(document).on('click', '.btn-remove-global-item', function() {
                $(this).closest('.revision-item').remove();
            });

            // Toggle kolom "Bahan Baku Lama" untuk tipe Tambah
            $(document).on('change', '.global-item-type', function() {
                var $row = $(this).closest('.revision-item');
                if ($(this).val() === 'add') {
                    $row.find('.col-old-wrap').hide();
                    $row.find('[name*="old_ingredient_master_id"]').val('');
                } else {
                    $row.find('.col-old-wrap').show();
                }
            });
        });
    </script>
@endpush
