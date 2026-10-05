@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Header Info --}}
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless">
                            <tr>
                                <td width="40%" style="padding-left:0"><strong>No. Penerimaan</strong></td>
                                <td><strong class="text-primary" style="font-size:15px">{{ $penerimaanPo->receipt_number }}</strong></td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>No. PO</strong></td>
                                <td>
                                    <a href="{{ route('procurement-orders.show', $penerimaanPo->procurement_order_id) }}" style="font-weight:600">
                                        {{ $penerimaanPo->procurementOrder?->po_number ?? '-' }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>Supplier</strong></td>
                                <td>{{ $penerimaanPo->supplier?->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>Tanggal Terima</strong></td>
                                <td>{{ $penerimaanPo->received_date->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td style="padding-left:0"><strong>No. Surat Jalan</strong></td>
                                <td>{{ $penerimaanPo->delivery_note ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless">
                            <tr>
                                <td width="40%"><strong>Status</strong></td>
                                <td>
                                    @if($penerimaanPo->status === 'confirmed')
                                        <span class="badge badge-success" style="font-size:13px; padding:6px 12px"><i class="fa fa-check"></i> Dikonfirmasi</span>
                                    @else
                                        <span class="badge badge-warning" style="font-size:13px; padding:6px 12px">Draft</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat Oleh</strong></td>
                                <td>{{ $penerimaanPo->creator?->name ?? '-' }}</td>
                            </tr>
                            @if($penerimaanPo->sender_name)
                            <tr>
                                <td><strong>Nama Pengirim</strong></td>
                                <td>{{ $penerimaanPo->sender_name }}</td>
                            </tr>
                            @endif
                            @if($penerimaanPo->notes)
                            <tr>
                                <td><strong>Catatan</strong></td>
                                <td>{{ $penerimaanPo->notes }}</td>
                            </tr>
                            @endif
                            @if($penerimaanPo->attachment_file)
                            <tr>
                                <td><strong>Lampiran Surat Jalan</strong></td>
                                <td>
                                    @php $ext = strtolower(pathinfo($penerimaanPo->attachment_file, PATHINFO_EXTENSION)); @endphp
                                    @if(in_array($ext, ['jpg','jpeg','png']))
                                        <a href="{{ asset('storage/' . $penerimaanPo->attachment_file) }}" target="_blank">
                                            <img src="{{ asset('storage/' . $penerimaanPo->attachment_file) }}"
                                                 style="max-height:80px; border-radius:4px; border:1px solid #ddd; cursor:pointer;">
                                        </a>
                                    @else
                                        <a href="{{ asset('storage/' . $penerimaanPo->attachment_file) }}" target="_blank" class="btn btn-xs btn-default">
                                            <i class="fa fa-file-o"></i> Lihat Lampiran
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <hr style="margin:20px 0">
                <h4 style="margin-bottom:12px"><i class="fa fa-list"></i> Item yang Diterima</h4>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="bg-primary" style="background-color:#337ab7; color:#fff;">
                            <tr>
                                <th width="5%" class="text-center">#</th>
                                <th width="25%">Nama Barang</th>
                                <th width="10%" class="text-center">Qty Diterima</th>
                                <th width="13%">Batch Number</th>
                                <th width="8%" class="text-center">Qty per Batch</th>
                                <th width="10%" class="text-center">Expired Date</th>
                                <th width="10%" class="text-center">COA</th>
                                <th width="24%">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($penerimaanPo->items as $i => $item)
                            <tr>
                                <td class="text-center" style="vertical-align:middle">{{ $i + 1 }}</td>
                                <td style="vertical-align:middle">
                                    <strong>{{ $item->description }}</strong>
                                    @if($item->procurementOrderItem)
                                        @php
                                            $typeMap = ['INGREDIENT'=>['Bahan Baku','primary'],'PACKAGING'=>['Kemasan','info'],'OTHER'=>['Lainnya','default']];
                                            $t = $typeMap[$item->procurementOrderItem->item_type] ?? ['?','default'];
                                        @endphp
                                        <br><span class="label label-{{ $t[1] }}" style="font-size:9px">{{ $t[0] }}</span>
                                    @endif
                                </td>
                                <td class="text-center" style="vertical-align:middle">
                                    <strong style="font-size:15px">{{ rtrim(rtrim(number_format($item->qty, 3), '0'), '.') }}</strong>
                                    <small class="text-muted">{{ $item->unit?->symbol ?? '-' }}</small>
                                </td>
                                <td style="vertical-align:middle">
                                    @if($item->stocks && $item->stocks->isNotEmpty())
                                        @foreach($item->stocks as $stock)
                                            <div style="margin-bottom:4px">
                                                <span class="badge badge-info" style="font-size:11px">{{ $stock->batch_number }}</span>
                                            </div>
                                        @endforeach
                                    @elseif($item->batch_number)
                                        <span class="badge badge-info">{{ $item->batch_number }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center" style="vertical-align:middle">
                                    @if($item->stocks && $item->stocks->isNotEmpty())
                                        @foreach($item->stocks as $stock)
                                            <div style="margin-bottom:4px;font-size:12px">
                                                {{ rtrim(rtrim(number_format($stock->original_qty, 3), '0'), '.') }}
                                                <small class="text-muted">{{ $item->unit?->symbol ?? '' }}</small>
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center" style="vertical-align:middle">
                                    @if($item->stocks && $item->stocks->isNotEmpty())
                                        @foreach($item->stocks as $stock)
                                            <div style="margin-bottom:4px;font-size:12px">
                                                {{ $stock->expiry_date ? $stock->expiry_date->format('d/m/Y') : '-' }}
                                            </div>
                                        @endforeach
                                    @elseif($item->expired_date)
                                        {{ $item->expired_date->format('d/m/Y') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center" style="vertical-align:middle">
                                    @if($item->coa_file)
                                        @php $ext = strtolower(pathinfo($item->coa_file, PATHINFO_EXTENSION)); @endphp
                                        @if(in_array($ext, ['jpg','jpeg','png']))
                                            <a href="{{ asset('storage/' . $item->coa_file) }}" target="_blank">
                                                <img src="{{ asset('storage/' . $item->coa_file) }}"
                                                     style="max-height:50px; border-radius:3px; border:1px solid #ddd;">
                                            </a>
                                        @else
                                            <a href="{{ asset('storage/' . $item->coa_file) }}" target="_blank" class="btn btn-xs btn-success">
                                                <i class="fa fa-file-pdf-o"></i> COA
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td style="vertical-align:middle">{{ $item->notes ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada item</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:16px">
                    <a href="{{ route('warehouse.penerimaan-po.edit-batch', $penerimaanPo->id) }}" class="btn btn-warning">
                        <i class="fa fa-edit"></i> Edit Batch
                    </a>
                    <button type="button" class="btn btn-danger" id="btn-hapus-penerimaan">
                        <i class="fa fa-trash"></i> Hapus Penerimaan
                    </button>
                    @php
                        $isPackagingReceipt = $penerimaanPo->items->contains(fn($i) => $i->procurementOrderItem?->item_type === 'PACKAGING');
                    @endphp
                    <a href="{{ $isPackagingReceipt ? route('warehouse.gudang-bk.pembelian') : route('warehouse.gudang-bb.pembelian') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td { border: none !important; padding: 6px 8px; }
.table > thead > tr > th { font-size: 12px; font-weight: 600; }
.table > tbody > tr > td { vertical-align: middle; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('#btn-confirm-penerimaan').on('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Konfirmasi Penerimaan',
            text: 'Apakah Anda yakin ingin mengkonfirmasi penerimaan ini? Status PO akan diperbarui.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#5cb85c',
            cancelButtonColor: '#d33',
            confirmButtonText: '<i class="fa fa-check"></i> Ya, Konfirmasi',
            cancelButtonText: '<i class="fa fa-times"></i> Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $('#form-confirm-penerimaan').submit();
            }
        });
    });

    $('#btn-hapus-penerimaan').on('click', function(e) {
        e.preventDefault();

        Swal.fire({
            title: 'Hapus Penerimaan',
            html: 'Apakah Anda yakin ingin menghapus penerimaan ini?<br><small class="text-danger"><i class="fa fa-exclamation-triangle"></i> Semua stok terkait akan dihapus dan qty PO akan dikembalikan.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus',
            cancelButtonText: '<i class="fa fa-times"></i> Batal',
            reverseButtons: true,
            input: undefined,
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("warehouse.penerimaan-po.destroy", $penerimaanPo->id) }}',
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
                                window.location.href = '{{ $isPackagingReceipt ? route("warehouse.gudang-bk.pembelian") : route("warehouse.gudang-bb.pembelian") }}';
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
@endpush
