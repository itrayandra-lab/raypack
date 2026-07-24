@extends('layouts.admin.app')
@section('title', $page)

@include('pages.admin.ppic.material_check.partials._styles')

@section('content')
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
                    <a href="{{ route('ppic.material-check.history') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <span style="font-size:11px;font-weight:600;color:#7a9cc6;text-transform:uppercase;letter-spacing:.5px;">Aksi</span>
                        <span style="width:1px;height:20px;background:#c5d9ed;"></span>
                        <form action="{{ route('ppic.material-check.refresh-stock', $check->id) }}" method="POST"
                            style="display:inline;" id="form-refresh-stock">
                            @csrf
                            <button type="button" class="btn btn-warning btn-sm"
                                style="color:#000 !important;box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;" id="btn-refresh-stock"
                                onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                                onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                                <i class="fa fa-refresh"></i> Refresh Stok
                            </button>
                        </form>
                        <button type="button" class="btn btn-info btn-sm" data-toggle="modal"
                            data-target="#modal-revisi-formulasi"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-exchange"></i> Ajukan Revisi Formulasi
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" id="btn-sync-formula"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-refresh"></i> Sesuaikan dengan Formula
                        </button>
                        
                        <span style="width:1px;height:20px;background:#c5d9ed;margin-left:4px;"></span>
                        @php
                            $_bookingCount = $check->details->filter(function ($d) {
                                return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                            })->count();
                        @endphp
                        <button type="button" class="btn btn-default btn-sm" id="btn-lihat-riwayat"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-history"></i> Riwayat Perubahan Bahan
                        </button>
                        <button type="button" class="btn btn-warning btn-sm btn-edit-check-show"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            data-edit-url="{{ route('ppic.material-check.edit', $check->id) }}"
                            data-has-booking="{{ $_bookingCount > 0 ? '1' : '0' }}"
                            data-booking-count="{{ $_bookingCount }}"
                            onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                            onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                            <i class="fa fa-edit"></i> Edit
                        </button>
                        <button type="button" class="btn btn-danger btn-sm btn-delete-check-show"
                            style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;"
                            data-delete-url="{{ route('ppic.material-check.destroy', $check->id) }}"
                            data-has-booking="{{ $_bookingCount > 0 ? '1' : '0' }}"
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
                        $prodDisplay = $brandN ? $prodN . ' (' . $brandN . ')' : $prodN;
                        $brandDisplay = $brandN ?? '-';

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
                            <td>{{ fmtNum($check->qty_produksi) }} pcs</td>
                            <th>Netto</th>
                            <td>
                                @php
                                    $nettoVal = (float) ($check->poItem->netto ?? 0);
                                    $nettoFmt = $nettoVal == floor($nettoVal)
                                        ? number_format($nettoVal, 0, ',', '.')
                                        : rtrim(number_format($nettoVal, 3, ',', '.'), '0');
                                @endphp
                                <strong>{{ $nettoFmt }}</strong>
                                {{ $check->poItem->uom ? $check->poItem->uom->symbol : '' }}
                            </td>
                        </tr>
                        <tr>
                            <th>Total Produksi</th>
                            <td><strong class="text-primary">{{ fmtNum($check->total_produksi) }}</strong>
                                {{ $check->uom ? $check->uom->symbol : '' }}</td>
                            <th>Tanggal Cek</th>
                            <td>{{ $check->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        <tr>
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
                            <th>Formulasi</th>
                            <td>
                                <a href="{{ route('formulas.show', $check->formula_id) }}" target="_blank">
                                    <strong>{{ $check->formula->formula_no ?? '-' }}</strong>
                                </a>
                            </td>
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

            {{-- Revisi Formulasi Cards --}}
            @if ($revisions->isNotEmpty())
                <div style="margin-bottom:16px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                        <i class="fa fa-exchange" style="color:#f39c12;font-size:16px;"></i>
                        <strong style="font-size:14px;">{{ $revisions->count() }} Revisi Formulasi</strong>
                    </div>
                    @foreach ($revisions as $r)
                        <div style="border:1px solid #ddd;border-radius:6px;padding:10px 12px;margin-bottom:8px;background:#fff;border-left:4px solid {{ $r->status === 'pending' ? '#f39c12' : ($r->status === 'in_progress' ? '#3498db' : ($r->status === 'selesai' ? '#27ae60' : '#e74c3c')) }};">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:4px;">
                                <div>
                                    <span class="label label-{{ $r->status_color }}">{{ $r->status_label }}</span>
                                    <small class="text-muted" style="margin-left:6px;">
                                        <i class="fa fa-calendar"></i> {{ $r->created_at->translatedFormat('j M Y H:i') }}
                                    </small>
                                    <small class="text-muted" style="margin-left:6px;">
                                        <i class="fa fa-user"></i> {{ $r->requester->name ?? '-' }}
                                    </small>
                                </div>
                                <a href="{{ route('ppic.formula-revision.show', $r->id) }}" target="_blank" style="font-size:11px;white-space:nowrap;">
                                    <i class="fa fa-external-link"></i> Detail
                                </a>
                            </div>
                            <div style="margin-top:6px;font-size:12px;color:#555;">
                                <strong>Alasan:</strong> {{ $r->alasan }}
                            </div>
                            @if ($r->items->isNotEmpty())
                                <div style="margin-top:4px;font-size:11px;">
                                    @foreach ($r->items as $item)
                                        <span class="label label-{{ $item->type === 'replace' ? 'info' : 'primary' }}" style="margin-right:3px;">
                                            {{ $item->type === 'replace' ? 'Ganti' : 'Tambah' }}
                                        </span>
                                        @if ($item->type === 'replace')
                                            <small>{{ $item->oldIngredient->name ?? '-' }} &rarr; <strong>{{ $item->newIngredient->name ?? '-' }}</strong></small>
                                        @else
                                            <small>+ <strong>{{ $item->newIngredient->name ?? '-' }}</strong></small>
                                        @endif
                                        @if (!$loop->last)<br>@endif
                                    @endforeach
                                </div>
                            @endif
                            @if ($r->rnd_note)
                                <div style="margin-top:4px;font-size:11px;color:#888;background:#f9f9f9;padding:4px 8px;border-radius:4px;">
                                    <i class="fa fa-comment"></i> <strong>Catatan R&D:</strong> {{ $r->rnd_note }}
                                </div>
                            @endif
                            @if ($r->newFormula)
                                <div style="margin-top:4px;font-size:11px;">
                                    <span class="label label-success"><i class="fa fa-check"></i> Formula Baru:</span>
                                    <strong>{{ $r->newFormula->formula_no }}</strong>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Tabel Detail Bahan Baku --}}
            <div class="panel panel-default">
                <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="panel-title"><i class="fa fa-list"></i> Detail Kebutuhan Bahan Baku</h3>
                    <div style="display: flex; align-items: center; gap: 10px;">

                        <div id="bulk-action-bar" style="display:none;">
                            <span class="text-muted" style="margin-right:8px;">
                                <span id="selected-count">0</span> item dipilih
                            </span>
                            <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-ajukan">
                                <i class="fa fa-shopping-cart"></i> Ajukan Semua Terpilih
                            </button>
                        </div>

                        @php
                            $eligibleBulkBooking = $check->details->where('status_ketersediaan', 'CUKUP')->whereNull('stock_reserve_id')->count();
                            $eligibleBulkCancel = $check->details->filter(function ($d) {
                                return $d->stock_reserve_id && $d->stockReserve && $d->stockReserve->status === 'Pending';
                            })->count();
                        @endphp

                        @if ($eligibleBulkCancel > 0)
                            <button type="button" class="btn btn-danger btn-sm" id="btn-bulk-cancel-booking"
                                data-url="{{ route('ppic.material-check.bulk-cancel-booking', $check->id) }}"
                                style="box-shadow:0 1px 3px rgba(0,0,0,.12);transition:all .15s;margin-right:4px;"
                                onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.2)';this.style.marginTop='-1px'"
                                onmouseout="this.style.boxShadow='0 1px 3px rgba(0,0,0,.12)';this.style.marginTop='0'">
                                <i class="fa fa-times"></i> Batal Booking Semua
                                <span class="badge" style="background:#fff;color:#dd4b39;">{{ $eligibleBulkCancel }}</span>
                            </button>
                        @endif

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
                                        $isUnlimited = $im && $im->technicalIngredients->contains(function ($t) {
                                            return $t->is_unlimited;
                                        });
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
                                            @if ($isUnlimited)
                                                <span class="label label-info" style="font-size:9px;vertical-align:middle;margin-left:2px;">
                                                    <i class="fa fa-infinity"></i> Unlimited
                                                </span>
                                            @endif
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
                                        @if($isUnlimited)
                                            <span class="label label-info"><i class="fa fa-infinity"></i> UNLIMITED</span>
                                        @elseif($detail->status_ketersediaan === 'CUKUP')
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
                                            @php
                                                $reserveStatus = $detail->stockReserve?->status;
                                                $reserveConsumed = $reserveStatus && !in_array($reserveStatus, ['Pending', 'Cancelled']);
                                            @endphp
                                            @if (!$reserveConsumed)
                                                <button type="button" class="btn btn-default btn-xs" data-toggle="modal"
                                                    data-target="#modal-ubah-{{ $detail->id }}" title="Ubah Supplier">
                                                    <i class="fa fa-truck"></i> Supplier
                                                </button>
                                            @endif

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
                                                            data-url="{{ route('ppic.material-check.cancel-booking', $check->id) }}">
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
                                                        data-nama="{{ $namaIM }}">
                                                        <i class="fa fa-history"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-xs btn-batal-ajukan"
                                                        style="margin-left:2px;" title="Batalkan Pengajuan"
                                                        data-detail-id="{{ $detail->id }}"
                                                        data-nama="{{ $namaIM }}">
                                                        <i class="fa fa-times"></i> Batal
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
                                                <select name="items[0][new_ingredient_master_id]" class="form-control revision-select ingredient-ajax"
                                                    required>
                                                    <option value="">-- Pilih --</option>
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
                            <h4 class="modal-title"><i class="fa fa-bookmark"></i> Booking: {{ $namaIM2 }}</h4>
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
                                    <label>Tujuan <span class="text-danger">*</span></label>
                                    <select name="submission_type" class="form-control" required>
                                        <option value="warehouse">Cek Gudang</option>
                                        <option value="purchasing">Langsung ke Purchasing</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <textarea name="note" class="form-control" rows="2">Pengajuan dari PPIC untuk {{ $prodDisplay }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-warning btn-submit-pr">
                                    <i class="fa fa-shopping-cart"></i> Ajukan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal R&D tidak diperlukan — R&D konfirmasi via modul formulasi (buat trial baru) --}}

    @endforeach

    {{-- ===== MODAL BULK BOOKING (level halaman) ===== --}}
    <div class="modal fade" id="modal-bulk-booking" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-bookmark"></i> Booking Semua Bahan Baku
                        <small class="text-muted" id="bulk-booking-subtitle"></small>
                    </h4>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" style="font-size:12px;">
                        <i class="fa fa-info-circle"></i>
                        Sistem akan otomatis memilih batch terbaik (FEFO) untuk setiap bahan baku.
                        Periksa dan konfirmasi untuk melakukan booking massal.
                    </div>
                    <div class="form-group">
                        <label>Keterangan (opsional)</label>
                        <textarea id="bulk-booking-keterangan" class="form-control" rows="2" placeholder="Keterangan untuk semua booking...">Booking massal dari PPIC untuk {{ $prodDisplay }}</textarea>
                    </div>
                    <hr>
                    <h5><i class="fa fa-list"></i> Bahan Baku yang Akan Dibooking:</h5>
                    <div id="bulk-booking-loading" class="text-center" style="padding:30px;display:none;">
                        <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                        <p class="text-muted" style="margin-top:10px;">Mencari batch terbaik...</p>
                    </div>
                    <div id="bulk-booking-items">
                        <table class="table table-bordered table-condensed" id="bulk-booking-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Bahan Baku</th>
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
                        <label>Tujuan <span class="text-danger">*</span></label>
                        <select id="bulk-submission-type" class="form-control" required>
                            <option value="warehouse">Cek Gudang</option>
                            <option value="purchasing">Langsung ke Purchasing</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea id="bulk-note" class="form-control" rows="2">Pengajuan massal dari PPIC untuk {{ $prodDisplay }}</textarea>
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
                        <i class="fa fa-shopping-cart"></i> Ajukan Semua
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
                                        <select name="items[0][old_ingredient_master_id]" class="form-control revision-select">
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
                                        <select name="items[0][new_ingredient_master_id]" class="form-control revision-select ingredient-ajax" required>
                                            <option value="">-- Pilih --</option>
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

    {{-- ===== MODAL RIWAYAT PERUBAHAN ===== --}}
    <div class="modal fade" id="modal-riwayat" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-history"></i> Riwayat Perubahan
                        <small class="text-muted">Cek Bahan Baku</small>
                    </h4>
                </div>
                <div class="modal-body" id="riwayat-body">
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
<script>
$(document).ready(function() {
    $('#btn-sync-formula').on('click', function() {
        Swal.fire({
            title: 'Sesuaikan dengan Formula?',
            html: 'Detail bahan baku akan disesuaikan dengan komposisi formula terbaru.<br>' +
                  '<small class="text-warning">Detail yang sudah dibooking atau diajukan PR tidak akan diubah.</small>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#337ab7',
            confirmButtonText: '<i class="fa fa-refresh"></i> Ya, Sesuaikan',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("ppic.material-check.sync-formula", $check->id) }}',
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        Swal.fire('Berhasil', res.message, 'success').then(function() {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        var msg = xhr.responseJSON?.message || 'Gagal sinkronisasi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    $('#btn-refresh-stock').on('click', function() {
        Swal.fire({
            title: 'Refresh Stok?',
            text: 'Data stok terkini akan diperbarui.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Refresh!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memperbarui...',
                    text: 'Mohon tunggu',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: '{{ route("ppic.material-check.refresh-stock", $check->id) }}',
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message || 'Stok berhasil diperbarui',
                            timer: 1500,
                            showConfirmButton: true
                        }).then(() => { location.reload(); });
                    },
                    error: function(xhr) {
                        var msg = 'Terjadi kesalahan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });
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
                url: '{{ route("ppic.material-check.update-notes", $check->id) }}',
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

    $(document).on('click', '.btn-edit-check-show', function() {
        var hasBooking = $(this).data('has-booking');
        var editUrl = $(this).data('edit-url');
        var bookingCount = $(this).data('booking-count');

        if (hasBooking == 1) {
            Swal.fire({
                icon: 'warning',
                title: 'Tidak Dapat Mengedit',
                text: bookingCount + ' bahan sudah dibooking. Batalkan booking terlebih dahulu melalui halaman ini.',
                confirmButtonText: 'Tutup'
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
                text: bookingCount + ' bahan sudah dibooking. Batalkan booking terlebih dahulu.',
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

    $('#btn-lihat-riwayat').on('click', function() {
        $('#riwayat-body').html('<div class="text-center" style="padding:30px;"><i class="fa fa-spinner fa-spin fa-2x text-muted"></i><p class="text-muted" style="margin-top:10px;">Memuat data...</p></div>');
        $('#modal-riwayat').modal('show');
        $.get('{{ route("ppic.material-check.detail-history", $check->id) }}', function(data) {
            if (!data || data.length === 0) {
                $('#riwayat-body').html('<div class="alert alert-info" style="margin:0;">Belum ada riwayat perubahan.</div>');
                return;
            }
            var html = '<table class="table table-condensed table-hover" style="margin:0;"><thead><tr><th>#</th><th>Perubahan</th><th>User</th><th>Waktu</th></tr></thead><tbody>';
            $.each(data, function(i, r) {
                html += '<tr>' +
                    '<td>' + (i + 1) + '</td>' +
                    '<td>' + r.deskripsi + '</td>' +
                    '<td>' + r.user + '</td>' +
                    '<td style="white-space:nowrap;">' + r.waktu + '</td>' +
                    '</tr>';
            });
            html += '</tbody></table>';
            $('#riwayat-body').html(html);
        }).fail(function() {
            $('#riwayat-body').html('<div class="alert alert-danger" style="margin:0;">Gagal memuat riwayat.</div>');
        });
    });
});
</script>
@endpush

@include('pages.admin.ppic.material_check.partials._scripts')
