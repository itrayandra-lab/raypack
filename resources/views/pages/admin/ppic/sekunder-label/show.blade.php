@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h4 class="panel-title" style="margin:0;"><i class="fa fa-eye"></i> Detail Label — Batch {{ $item->batch_no }}</h4>
                <div>
                    <a href="{{ route('ppic.sekunder-label.edit', $item->id) }}" class="btn btn-sm btn-warning"><i class="fa fa-edit"></i> Edit / Tambah Qty</a>
                    <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-sm btn-white"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
            <div class="panel-body">
                @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @php
                    $prod = $item->production;
                    $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                    $nettoVal = $prod?->netto;
                    $nettoFmt = ($nettoVal === null || $nettoVal === '') ? '-' : (((float) $nettoVal == (int) (float) $nettoVal) ? number_format((float) $nettoVal, 0, ',', '.') : rtrim(rtrim(number_format((float) $nettoVal, 3, ',', '.'), '0'), ','));
                @endphp
                <table class="table table-bordered" style="margin-bottom:12px;">
                    <tr>
                        <th style="width:20%;">Produk</th>
                        <td style="width:30%;"><strong>{{ $namaProduk }}</strong></td>
                        <th style="width:20%;">No. Batch</th>
                        <td style="width:30%;"><strong>{{ $item->batch_no }}</strong></td>
                    </tr>
                    <tr>
                        <th>Netto / Expired</th>
                        <td>{{ $nettoFmt }}{{ $prod?->uom?->symbol ?? '' }} / {{ $item->expired_date ? date('my', strtotime($item->expired_date)) : '-' }}</td>
                        <th>Qty Dikerjakan</th>
                        <td><strong>{{ number_format($sekunder?->qty_dikerjakan ?? 0, 0, ',', '.') }}</strong> pcs (per dus: {{ number_format($sekunder?->qty_per_dus ?? 0, 0, ',', '.') }})</td>
                    </tr>
                    <tr>
                        <th>Label / Terkirim</th>
                        <td>{{ $stats['labeled_dus'] }} dus ({{ number_format($stats['labeled_qty'], 0, ',', '.') }} pcs) / Terkirim GPJ: <strong>{{ number_format($stats['terkirim_qty'], 0, ',', '.') }} pcs</strong></td>
                        <th>Sisa</th>
                        <td>Sisa label: <strong>{{ number_format($stats['remaining_label'], 0, ',', '.') }}</strong> pcs | Sisa kirim: <strong>{{ number_format($stats['sisa_kirim'], 0, ',', '.') }}</strong> pcs</td>
                    </tr>
                </table>
                <div>
                    <button type="button" class="btn btn-xs btn-info" id="btnPrint"><i class="fa fa-print"></i> Print Label</button>
                    <button type="button" class="btn btn-xs btn-success" id="btnKirim"><i class="fa fa-archive"></i> Kirim ke Gudang Produk Jadi</button>
                    <p class="text-muted" style="margin:6px 0 0;font-size:11px;">Centang dus untuk print ulang sebagian (semua status bisa di-print ulang berkali-kali); kosongkan centang untuk print semua dus.</p>
                </div>
            </div>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Label Dus ({{ $boxes->count() }})</h4></div>
            <div class="panel-body" style="padding:0;">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th style="width:35px;"><input type="checkbox" id="checkAll"></th>
                                <th>ID Dus</th>
                                <th>No. Dus</th>
                                <th>Qty</th>
                                <th>Status Gudang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($boxes as $b)
                            <tr>
                                <td><input type="checkbox" class="box-check" value="{{ $b->id }}" data-status="{{ $b->status_gudang }}"></td>
                                <td><strong>{{ $b->id_dus }}</strong></td>
                                <td>{{ $b->no_dus }}</td>
                                <td>{{ number_format((float) $b->qty_dus, 0, ',', '.') }} pcs</td>
                                <td>
                                    @if($b->status_gudang === 'draft')<span class="label label-default">Draft</span>
                                    @elseif($b->status_gudang === 'dikirim')<span class="label label-primary">Dikirim</span>
                                    @else<span class="label label-info">{{ $b->status_gudang }}</span>@endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var itemId = {{ $item->id }};
    $('#checkAll').on('change', function () { $('.box-check').prop('checked', $(this).prop('checked')); });
    $('#btnKirim').on('click', function () {
        var checked = $('.box-check:checked');
        var ids = checked.filter(function () { return $(this).data('status') === 'draft'; }).map(function () { return $(this).val(); }).get();
        if (!ids.length) { Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Pilih dulu label (status Draft) yang akan dikirim.' }); return; }
        var skip = checked.length - ids.length;
        var info = skip > 0 ? ' (' + skip + ' dus non-Draft diabaikan)' : '';
        Swal.fire({ title: 'Kirim ' + ids.length + ' dus ke Gudang Produk Jadi?' + info, icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, kirim' }).then(function (r) {
            if (!r.isConfirmed) return;
            $.ajax({
                url: '{{ route('ppic.sekunder-label.kirim') }}',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}', item_id: itemId, box_ids: ids },
                success: function (res) { Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 }); setTimeout(function () { location.reload(); }, 1500); },
                error: function (xhr) { Swal.fire({ icon: 'error', title: 'Gagal', html: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal mengirim.' }); }
            });
        });
    });
    $('#btnPrint').on('click', function () {
        var ids = $('.box-check:checked').map(function () { return $(this).val(); }).get();
        var url = '{{ route('ppic.sekunder-label.print-label', $item->id) }}';
        if (ids.length) url += '?' + $.param({ box_ids: ids });
        window.open(url, '_blank');
    });
});
</script>
@endpush
