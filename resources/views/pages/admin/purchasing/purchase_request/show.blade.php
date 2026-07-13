@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@php
    $statusMap = [
        'Draft'     => ['label' => 'Draft',              'color' => 'default'],
        'Submitted' => ['label' => 'Menunggu Disetujui', 'color' => 'warning'],
        'Approved'  => ['label' => 'Disetujui',          'color' => 'success'],
        'Rejected'  => ['label' => 'Ditolak',            'color' => 'danger'],
    ];
    $statusEntry = $statusMap[$purchaseRequest->status] ?? ['label' => $purchaseRequest->status, 'color' => 'default'];
    $statusColor = $statusEntry['color'];
    $statusLabel = $statusEntry['label'];
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    {{ $page }} — {{ $purchaseRequest->request_number }}
                    <span class="badge badge-{{ $statusColor }} pull-right">{{ $statusLabel }}</span>
                </h3>
            </div>
            <div class="panel-body">

                <div class="row">
                    <div class="col-md-4">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">No Request</th>
                                <td>{{ $purchaseRequest->request_number }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal</th>
                                <td>{{ $purchaseRequest->request_date->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <th>Requester</th>
                                <td>{{ $purchaseRequest->requester?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><span class="badge badge-{{ $statusColor }}">{{ $statusLabel }}</span></td>
                            </tr>
                            @if($purchaseRequest->note)
                            <tr>
                                <th>Catatan</th>
                                <td>{{ $purchaseRequest->note }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <hr>
                <h4>Item yang Diminta</h4>
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenis</th>
                            <th>Nama Barang</th>
                            <th>Qty</th>
                            <th>Satuan</th>
                            <th>Tgl Dibutuhkan</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchaseRequest->items as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><span class="label label-default">{{ $item->item_type }}</span></td>
                            <td>
                                @if($item->item_type === 'PACKAGING' && $item->packagingType)
                                    {{ \App\Models\PackagingType::formatDisplayName($item->packagingType) }}
                                @else
                                    {{ $item->item_name ?? '-' }}
                                @endif
                            </td>
                            <td>{{ rtrim(rtrim(number_format($item->quantity, 4, ',', '.'), '0'), ',') }}</td>
                            <td>{{ $item->uom?->symbol ?? '-' }}</td>
                            <td>{{ $item->required_date ? $item->required_date->format('d/m/Y') : '-' }}</td>
                            <td>{{ $item->note ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted">Tidak ada item.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            </div>
            <div class="panel-footer">
                <a href="{{ route('purchase-requests.index') }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
                @can('edit purchase requests')
                    @if($purchaseRequest->status === 'Draft')
                    <a href="{{ route('purchase-requests.edit', $purchaseRequest->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="submitRequest({{ $purchaseRequest->id }})">
                        <i class="fa fa-paper-plane"></i> Ajukan Permintaan
                    </button>
                    @endif
                @endcan
                @can('edit purchase requests any status')
                    @if($purchaseRequest->status !== 'Draft')
                    <a href="{{ route('purchase-requests.edit', $purchaseRequest->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                    @endif
                @endcan
                @can('approve purchase requests')
                    @if($purchaseRequest->status === 'Submitted')
                    <button type="button" class="btn btn-success btn-sm" onclick="approveRequest({{ $purchaseRequest->id }})">
                        <i class="fa fa-check"></i> Setujui
                    </button>
                    @endif
                @endcan
                @can('reject purchase requests')
                    @if($purchaseRequest->status === 'Submitted')
                    <button type="button" class="btn btn-danger btn-sm" onclick="rejectRequest({{ $purchaseRequest->id }})">
                        <i class="fa fa-times"></i> Tolak
                    </button>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function submitRequest(id) {
    Swal.fire({ title: 'Ajukan Permintaan Pembelian?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Ajukan', cancelButtonText: 'Batal' })
        .then(r => {
            if (r.isConfirmed) {
                $.post("{{ url('portal/purchase-requests') }}/" + id + "/submit", { _token: "{{ csrf_token() }}" })
                    .done(res => { Swal.fire('Berhasil', res.message, 'success').then(() => location.reload()); })
                    .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
}
function approveRequest(id) {
    Swal.fire({ title: 'Setujui Permintaan Pembelian?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Setujui', cancelButtonText: 'Batal' })
        .then(r => {
            if (r.isConfirmed) {
                $.post("{{ url('portal/purchase-requests') }}/" + id + "/approve", { _token: "{{ csrf_token() }}" })
                    .done(res => { Swal.fire('Berhasil', res.message, 'success').then(() => location.reload()); })
                    .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
}
function rejectRequest(id) {
    Swal.fire({ title: 'Tolak Permintaan Pembelian?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Ya, Tolak', cancelButtonText: 'Batal' })
        .then(r => {
            if (r.isConfirmed) {
                $.post("{{ url('portal/purchase-requests') }}/" + id + "/reject", { _token: "{{ csrf_token() }}" })
                    .done(res => { Swal.fire('Berhasil', res.message, 'success').then(() => location.reload()); })
                    .fail(xhr => { Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error'); });
            }
        });
}
</script>
@endpush
