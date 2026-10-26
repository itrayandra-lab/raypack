@extends('layouts.admin.app')
@section('title', 'Detail Stok Produk Jadi')
@section('content')
<div class="row">
    <div class="col-md-12">

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- Info Stok --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Detail Stok: {{ $stock->batch_number }}</h3>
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
                                <th>Nama Produk</th>
                                <td>{{ $stock->produk_label ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori Item</th>
                                <td>{{ $stock->produk_category ?? '-' }}</td>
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
                                <th>Referensi Produksi</th>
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
                                        {{ $stock->expiry_date->format('d/m/Y') }}
                                        @if($stock->expiry_date->isPast())
                                            <span class="label label-danger">KADALUWARSA</span>
                                        @elseif(now()->startOfDay()->diffInDays($stock->expiry_date, false) <= 3)
                                            <span class="label label-warning">Segera Exp.</span>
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
                                    @if($stock->qty_available <= 0 && $stock->canReleaseManually())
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
                                        $badge = $badgeMap[$stock->qc_status_display] ?? 'default';
                                    @endphp
                                    <span class="label label-{{ $badge }}">{{ $stock->qc_status_display }}</span>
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

        {{-- Stok per Dus --}}
        @if($boxes->isNotEmpty())
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">Stok per Dus</h3>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped">
                        <thead>
                            <tr>
                                <th>No. Dus</th>
                                <th>ID Dus</th>
                                <th>Qty Dus</th>
                                <th>Packaging</th>
                                <th>Qty Keluar</th>
                                <th>Qty Sisa</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $sumDus = 0;
                                $sumKeluar = 0;
                                $sumSisa = 0;
                            @endphp
                            @foreach($boxes as $box)
                            @php
                                $sumDus += (float) $box->total_units;
                                $sumKeluar += (float) $box->outgoing_quantity;
                                $sumSisa += $box->qty_sisa;
                            @endphp
                            <tr>
                                <td>{{ $box->box_number }}</td>
                                <td>{{ $box->box_code }}</td>
                                <td>{{ fmt_qty($box->total_units) }}</td>
                                <td>
                                    @if($box->packaging_type === 'inner_box')
                                    <span class="label label-info">Inner Box</span>
                                    <div class="text-muted" style="font-size:11px;">{{ $box->packaging_summary }}</div>
                                    @else
                                    <span class="label label-default">Direct</span>
                                    @endif
                                </td>
                                <td class="text-danger">{{ fmt_qty($box->outgoing_quantity) }}</td>
                                <td class="text-bold">{{ fmt_qty($box->qty_sisa) }}</td>
                                <td class="text-center">
                                    <span class="label {{ $box->warehouse_status_badge }}">{{ $box->warehouse_status_label }}</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="active">
                                <th colspan="2">Total</th>
                                <th>{{ fmt_qty($sumDus) }}</th>
                                <th></th>
                                <th>{{ fmt_qty($sumKeluar) }}</th>
                                <th>{{ fmt_qty($sumSisa) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        @endif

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
                                <td>{{ $mv->reference_no ?? '-' }}</td>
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
                                <td>{{ $reserve->reference_no ?? '-' }}</td>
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

        <div style="margin-top:15px;">
            <a href="{{ route('warehouse.gudang-pj.index') }}" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
            @can('gudang-pj.stock.edit')
            <a href="{{ route('warehouse.gudang-pj.edit', $stock) }}" class="btn btn-warning">
                <i class="fa fa-edit"></i> Edit
            </a>
            @endcan
            @can('gudang-pj.release')
            @if($stock->item_type === 'FinishGoodItem')
            <a href="{{ route('warehouse.gudang-pj.keluar-dus.page', $stock) }}" class="btn btn-primary">
                <i class="fa fa-sign-out"></i> Pengeluaran
            </a>
            <a href="{{ route('warehouse.gudang-pj.retur-dus.page', $stock) }}" class="btn btn-warning">
                <i class="fa fa-undo"></i> Retur
            </a>
            @endif
            @endcan
            @can('gudang-pj.stock.delete')
            <button type="button" class="btn btn-danger" id="btn-delete">
                <i class="fa fa-trash"></i> Hapus
            </button>
            @endcan
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    $('#btn-delete').on('click', function () {
        Swal.fire({
            title: 'Yakin Hapus Stok?',
            html: 'Batch: <strong>{{ $stock->batch_number }}</strong><br><br>' +
                  'Semua riwayat movement akan ikut terhapus.<br>' +
                  '<span class="text-danger">Tindakan ini TIDAK DAPAT DIBATALKAN!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: '{{ route("warehouse.gudang-pj.destroy", $stock) }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE'
                },
                success: function (response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: response.message || 'Stok berhasil dihapus',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(function () {
                        window.location.href = '{{ route("warehouse.gudang-pj.index") }}';
                    });
                },
                error: function (xhr) {
                    var errorMsg = 'Gagal menghapus stok';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: errorMsg
                    });
                }
            });
        });
    });
});
</script>
@endpush
