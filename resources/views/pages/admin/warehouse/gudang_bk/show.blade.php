@extends('layouts.admin.app')
@section('title', 'Detail Stok Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">

        {{-- Info Stok --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Stok: {{ $stock->batch_number }}</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">Batch Number</th>
                                <td>{{ $stock->batch_number }}</td>
                            </tr>
                            <tr>
                                <th>Nama Item</th>
                                <td>{{ $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori Item</th>
                                <td>{{ $stock->item_category ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td>{{ optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Lokasi Gudang</th>
                                <td>{{ optional($stock->warehouse)->wh_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Satuan</th>
                                <td>{{ uom_lowest_label($stock->uom) ?? $stock->uom_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Referensi PO</th>
                                <td>{{ $stock->po_reference ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">Tanggal Masuk</th>
                                <td>{{ $stock->date_in ? $stock->date_in->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Exp.</th>
                                <td>
                                    @if($stock->expiry_date)
                                        @php
                                            $daysLeft = now()->startOfDay()->diffInDays($stock->expiry_date, false);
                                        @endphp
                                        {{ $stock->expiry_date->format('d/m/Y') }}
                                        @if($daysLeft < 0)
                                            <span class="label label-danger">KADALUWARSA</span>
                                        @elseif($daysLeft <= 7)
                                            <span class="label label-danger">{{ $daysLeft == 0 ? 'Hari ini exp' : ($daysLeft == 1 ? '1 hari lagi exp' : $daysLeft . ' hari lagi exp') }}</span>
                                        @elseif($daysLeft <= 30)
                                            @php $weeks = ceil($daysLeft / 7); @endphp
                                            <span class="label label-warning">{{ $weeks >= 4 ? '1 bulan lagi exp' : $weeks . ' minggu lagi exp' }}</span>
                                        @elseif($daysLeft <= 90)
                                            <span class="label label-info">{{ ceil($daysLeft / 30) . ' bulan lagi exp' }}</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Qty Total</th>
                                <td>{{ fmt_qty($stock->qty_total) }}</td>
                            </tr>
                            <tr>
                                <th>Qty Tersedia</th>
                                <td>
                                    {{ fmt_qty($stock->qty_available) }}
                                    @if($stock->qty_available <= 0 && $stock->status_qc === 'Release')
                                        <span class="label label-danger">STOK HABIS</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Qty Reserved</th>
                                <td>{{ fmt_qty($stock->qty_reserved) }}</td>
                            </tr>
                            <tr>
                                <th>Status QC</th>
                                <td>
                                    @php
                                        $badgeMap = ['Release'=>'success','Check QC'=>'warning','Tolak'=>'danger','Karantina'=>'info'];
                                        $badge = $badgeMap[$stock->status_qc] ?? 'default';
                                    @endphp
                                    <span class="label label-{{ $badge }}">{{ $stock->status_qc }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>COA</th>
                                <td>
                                    @if($stock->coa && $stock->coa->file_path)
                                        <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank" class="btn btn-xs btn-info">
                                            <i class="fa fa-file"></i> Lihat COA
                                        </a>
                                    @else
                                        <span class="text-muted">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Catatan</th>
                                <td>{{ $stock->note ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Riwayat Pergerakan Stok --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Riwayat Pergerakan Stok</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Qty Perubahan</th>
                                <th>Sisa</th>
                                <th>Referensi</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $runningBalance = (float) $stock->qty_available; @endphp
                            @forelse($movements as $mv)
                            @php
                                $sisaSetelah = $runningBalance;
                                $runningBalance = $runningBalance - (float) $mv->qty_change;
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($mv->transaction_date)->format('d/m/Y') }}</td>
                                <td>
                                    @php
                                        $mvBadge = ['Masuk'=>'success','Keluar'=>'danger','Sampling'=>'warning','Reject'=>'danger','Stok Awal'=>'info'];
                                        $mvColor = $mvBadge[$mv->movement_type] ?? 'default';
                                    @endphp
                                    <span class="label label-{{ $mvColor }}">{{ $mv->movement_type }}</span>
                                </td>
                                <td class="{{ $mv->qty_change >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $mv->qty_change >= 0 ? '+' : '' }}{{ fmt_qty($mv->qty_change) }}
                                </td>
                                <td class="text-bold">{{ fmt_qty($sisaSetelah) }}</td>
                                <td>{{ $mv->referensi_product ?? $mv->reference_no ?? '-' }}</td>
                                <td>{{ $mv->notes ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada riwayat pergerakan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Booking Aktif --}}
        @if($activeReserves->count() > 0)
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">Booking Aktif (Pending)</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Requester</th>
                                <th>Qty Booking</th>
                                <th>Referensi</th>
                                <th>Keterangan</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeReserves as $reserve)
                            <tr>
                                <td>{{ optional($reserve->requester)->name ?? '-' }}</td>
                                <td>{{ fmt_qty($reserve->qty_number) }}</td>
                                <td>{{ $reserve->referensi_product ?? $reserve->reference_no ?? '-' }}</td>
                                <td>{{ $reserve->keterangan ?? '-' }}</td>
                                <td>{{ $reserve->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection
