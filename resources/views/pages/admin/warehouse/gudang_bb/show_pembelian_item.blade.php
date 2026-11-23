@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-cube"></i> Detail Item Pembelian
                </h3>
            </div>
            <div class="panel-body">
                {{-- Informasi Item --}}
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="35%"><strong>Nama Item</strong></td>
                                <td width="5%">:</td>
                                <td>
                                    <strong class="text-primary" style="font-size:16px">{{ $item->item_name }}</strong>
                                    <br><span class="badge badge-primary">{{ $item->item_type === 'INGREDIENT' ? 'Bahan Baku' : $item->item_type }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>No. PO</strong></td>
                                <td>:</td>
                                <td><strong>{{ $po->po_number }}</strong></td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal PO</strong></td>
                                <td>:</td>
                                <td>{{ \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Supplier</strong></td>
                                <td>:</td>
                                <td>{{ $po->supplier?->full_name ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="35%"><strong>Qty Dipesan</strong></td>
                                <td width="5%">:</td>
                                <td>
                                    <strong style="font-size:18px">{{ rtrim(rtrim(number_format($item->quantity, 3, '.', ''), '0'), '.') }}</strong>
                                    <span class="text-muted">{{ $item->uom?->symbol ?? '' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Qty Diterima</strong></td>
                                <td>:</td>
                                <td>
                                    <strong class="text-success" style="font-size:18px">{{ rtrim(rtrim(number_format($item->qty_received, 3, '.', ''), '0'), '.') }}</strong>
                                    <span class="text-muted">{{ $item->uom?->symbol ?? '' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Sisa Belum Diterima</strong></td>
                                <td>:</td>
                                <td>
                                    <strong class="text-primary" style="font-size:18px">{{ rtrim(rtrim(number_format($sisa, 3, '.', ''), '0'), '.') }}</strong>
                                    <span class="text-muted">{{ $item->uom?->symbol ?? '' }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                {{-- List Stok yang Sudah Masuk --}}
                @if($stocks->isNotEmpty())
                <h4 class="text-success"><i class="fa fa-cubes"></i> Stok yang Sudah Masuk</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background-color: #5cb85c; color: white;">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="15%">Batch Number</th>
                                <th width="15%" class="text-center">Qty Total</th>
                                <th width="15%" class="text-center">Qty Tersedia</th>
                                <th width="10%" class="text-center">Status QC</th>
                                <th width="10%" class="text-center">Tanggal Masuk</th>
                                <th width="10%" class="text-center">Expired</th>
                                <th width="10%" class="text-center">Gudang</th>
                                <th width="10%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stocks as $index => $stock)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>
                                    <strong class="text-primary">{{ $stock->batch_number }}</strong>
                                    @if($stock->coa && $stock->coa->file_path)
                                    <br>
                                    <a href="{{ asset('storage/' . $stock->coa->file_path) }}" target="_blank" class="btn btn-xs btn-success" title="Download COA" style="margin-top:3px">
                                        <i class="fa fa-download"></i> COA
                                    </a>
                                    @endif
                                    @if($stock->original_qty && $stock->converted_qty)
                                    <br>
                                    <small class="text-muted" style="font-size:10px">
                                        <i class="fa fa-exchange"></i> 
                                        {{ rtrim(rtrim(number_format($stock->original_qty, 3, '.', ','), '0'), '.') }} {{ $stock->originalUom?->symbol }}
                                        → 
                                        {{ rtrim(rtrim(number_format($stock->converted_qty, 3, '.', ','), '0'), '.') }} {{ $stock->convertedUom?->symbol }}
                                    </small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <strong>{{ rtrim(rtrim(number_format($stock->qty_total_display, 3, '.', ','), '0'), '.') }}</strong> {{ $stock->uom?->symbol }}
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-{{ $stock->qty_available > 0 ? 'success' : 'default' }}">
                                        {{ rtrim(rtrim(number_format($stock->qty_available_display, 3, '.', ','), '0'), '.') }} {{ $stock->uom?->symbol }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $qcColors = [
                                            'Check QC' => 'warning',
                                            'Release' => 'success',
                                            'Tolak' => 'danger',
                                            'Karantina' => 'info',
                                        ];
                                        $qcColor = $qcColors[$stock->status_qc] ?? 'default';
                                    @endphp
                                    <span class="badge badge-{{ $qcColor }}">{{ $stock->status_qc }}</span>
                                </td>
                                <td class="text-center">{{ \Carbon\Carbon::parse($stock->date_in)->format('d/m/Y') }}</td>
                                <td class="text-center">
                                    @if($stock->expiry_date)
                                        {{ \Carbon\Carbon::parse($stock->expiry_date)->format('d/m/Y') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <small>{{ $stock->warehouse?->wh_name ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('warehouse.gudang-bb.show', $stock->id) }}" class="btn btn-xs btn-info" title="Lihat Detail">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-success" style="margin-top:10px">
                    <i class="fa fa-info-circle"></i> <strong>Total {{ $stocks->count() }} batch</strong> stok sudah masuk untuk item ini.
                </div>
                @else
                <div class="alert alert-warning">
                    <i class="fa fa-info-circle"></i> Belum ada stok yang masuk untuk item ini.
                    @if($trashedCount > 0)
                    <br>
                    <i class="fa fa-undo"></i>
                    Ada <strong>{{ $trashedCount }}</strong> batch stok yang pernah dihapus.
                    <a href="{{ route('warehouse.gudang-bb.index', ['show_all' => 1]) }}">Buka daftar stok (termasuk yang terhapus) untuk memulihkan &raquo;</a>
                    @endif
                </div>
                @endif

                {{-- Action Buttons --}}
                <div class="form-group" style="margin-top: 20px;">
                    <a href="{{ route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke List
                    </a>
                    @can('wh-ing.purchase.receive')
                    @if($canReceive)
                    <a href="{{ route('warehouse.penerimaan-po.create', ['po_id' => $po->id, 'item_id' => $item->id]) }}" class="btn btn-primary">
                        <i class="fa fa-inbox"></i> Terima Barang
                    </a>
                    @endif
                    @endcan
                    @if($stocks->isNotEmpty())
                    <button type="button" class="btn btn-danger" id="btn-hapus-all-penerimaan">
                        <i class="fa fa-trash"></i> Hapus Semua Penerimaan
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td {
    border: none !important;
    padding: 5px 8px !important;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('#btn-hapus-all-penerimaan').on('click', function(e) {
        e.preventDefault();

        Swal.fire({
            title: 'Hapus Semua Penerimaan',
            html: 'Apakah Anda yakin ingin menghapus <strong>semua penerimaan</strong> untuk item ini?<br><small class="text-danger"><i class="fa fa-exclamation-triangle"></i> Semua stok terkait akan dihapus dan qty PO akan dikembalikan.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus Semua',
            cancelButtonText: '<i class="fa fa-times"></i> Batal',
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("warehouse.penerimaan-po.destroy-all-for-item", $item->id) }}',
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: response.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Gagal', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        var msg = 'Terjadi kesalahan.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
