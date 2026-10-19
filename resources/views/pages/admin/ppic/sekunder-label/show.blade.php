@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h4 class="panel-title" style="margin:0;"><i class="fa fa-eye"></i> Detail Label — Batch {{ $item->batch_no }}</h4>
            </div>
            <div class="panel-body">
                @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                <div style="margin-bottom:12px;">
                    <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                    @can('ppic.sekunder-label.edit')
                    <a href="{{ route('ppic.sekunder-label.edit', $item->id) }}" class="btn btn-sm btn-warning"><i class="fa fa-edit"></i> Edit / Tambah Qty</a>
                    @endcan
                </div>
                @php
                    $prod = $item->production;
                    $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                    $nettoVal = $prod?->netto;
                    $nettoFmt = ($nettoVal === null || $nettoVal === '') ? '-' : (((float) $nettoVal == (int) (float) $nettoVal) ? number_format((float) $nettoVal, 0, ',', '.') : rtrim(rtrim(number_format((float) $nettoVal, 3, ',', '.'), '0'), ','));
                    $byStatus = $boxes->groupBy('status_gudang');
                    $cntSt = function ($st) use ($byStatus) { return $byStatus->has($st) ? $byStatus->get($st)->count() : 0; };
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
                        <th>Label Dus</th>
                        <td>{{ $stats['labeled_dus'] }} dus ({{ number_format($stats['labeled_qty'], 0, ',', '.') }} pcs)</td>
                        <th>Sisa Label</th>
                        <td><strong>{{ number_format($stats['remaining_label'], 0, ',', '.') }}</strong> pcs</td>
                    </tr>
                    <tr>
                        <th>Terkirim ke GPJ</th>
                        <td>
                            <span class="label {{ $stats['terkirim_dus'] > 0 ? 'label-success' : 'label-default' }}">{{ $stats['terkirim_dus'] }} dus ({{ number_format($stats['terkirim_qty'], 0, ',', '.') }} pcs)</span>
                            <span class="text-muted" style="font-size:11px;margin-left:6px;">dikirim: {{ $cntSt('dikirim') }} · diterima: {{ $cntSt('diterima') }} · dikeluarkan: {{ $cntSt('dikeluarkan') }} dus</span>
                        </td>
                        <th>Belum Terkirim</th>
                        <td>
                            <span class="label {{ $stats['draft_dus'] > 0 ? 'label-warning' : 'label-default' }}">{{ $stats['draft_dus'] }} dus ({{ number_format($stats['draft_qty'], 0, ',', '.') }} pcs)</span>
                            <span class="text-muted" style="font-size:11px;margin-left:6px;">masih Draft — siap dicentang &amp; dikirim</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Label Dus ({{ $boxes->count() }})</h4></div>
            <div class="panel-body">
                <div style="margin-bottom:12px;">
                    @can('ppic.sekunder-label.print')
                    <button type="button" class="btn btn-info" id="btnPrint" disabled><i class="fa fa-print"></i> Print Label</button>
                    @endcan
                    @can('ppic.sekunder-label.kirim')
                    <button type="button" class="btn btn-success" id="btnKirim" disabled><i class="fa fa-archive"></i> Kirim ke Gudang Produk Jadi</button>
                    @endcan
                    <p class="text-muted" style="margin:6px 0 0;font-size:11px;">Centang dus yang mau di-print / dikirim ke Gudang Produk Jadi. Dus yang sudah dikirim ditandai dan terkunci (tidak bisa dicentang).</p>
                </div>
                <div class="panel panel-default" style="margin-bottom:0;">
                    <div class="panel-body" style="padding:12px 15px;">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="label-dus-table" style="width:100%; margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th style="width:35px;"><div class="dus-check"><input type="checkbox" id="checkAll"><label></label></div></th>
                                        <th>ID Dus</th>
                                        <th>No. Dus</th>
                                        <th>Qty</th>
                                        <th>Status Gudang</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.panel { margin-bottom:14px; }
/* Tabel Label Dus - padding & rapih */
#label-dus-table th, #label-dus-table td {
    padding: 10px 12px !important;
    vertical-align: middle;
}
#label-dus-table thead th {
    background: #f5f5f5;
    font-weight: 700;
    border-bottom: 2px solid #ddd;
}

/* Custom checkbox Label Dus - class sendiri (.dus-check), tidak ikut style .checkbox global */
#label-dus-table .dus-check {
    position: relative;
    display: inline-block;
    width: 18px;
    height: 18px;
    margin: 0;
    vertical-align: middle;
}
#label-dus-table .dus-check input[type="checkbox"] {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    margin: 0;
    cursor: pointer;
    z-index: 2;
    outline: none !important;
}
#label-dus-table .dus-check label {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    padding: 0;
    display: block;
    cursor: pointer;
}
#label-dus-table .dus-check label::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 18px;
    height: 18px;
    background-color: #ffffff;
    border: 1px solid #cccccc;
    border-radius: 3px;
    box-sizing: border-box;
    transition: 0.3s ease-in-out;
}
#label-dus-table .dus-check input[type="checkbox"]:checked + label::before {
    background-color: #01ba9a;
    border-color: #01ba9a;
}
#label-dus-table .dus-check label::after {
    content: "\f00c";
    font-family: 'FontAwesome';
    position: absolute;
    top: 0;
    left: 0;
    width: 18px;
    height: 18px;
    color: #ffffff;
    font-size: 11px;
    line-height: 18px;
    text-align: center;
    display: none;
}
#label-dus-table .dus-check input[type="checkbox"]:checked + label::after {
    display: block;
}

/* Dus yang sudah dikirim: baris ditandai + checkbox terkunci */
#label-dus-table tbody tr.row-sent > td {
    background-color: #eef9f4 !important;
}
#label-dus-table .dus-check input[type="checkbox"]:disabled,
#label-dus-table .dus-check input[type="checkbox"]:disabled + label {
    cursor: not-allowed;
}
#label-dus-table .dus-check input[type="checkbox"]:disabled + label::before {
    background-color: #f2f4f7;
    border-color: #cfd6dd;
}
#label-dus-table .dus-check input[type="checkbox"]:disabled + label::after {
    content: "\f023";
    display: block;
    color: #98a2b3;
}

/* Badge indikator jumlah ceklis di tombol aksi */
#btnPrint .badge, #btnKirim .badge {
    background-color: rgba(0, 0, 0, 0.3);
    color: #ffffff !important;
    font-size: 11px;
    margin-left: 3px;
    padding: 3px 7px;
    vertical-align: middle;
}
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var itemId = {{ $item->id }};
    var selected = {};

    var table = $('#label-dus-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: '{{ route('ppic.sekunder-label.show', $item->id) }}' },
        pageLength: 50,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
        order: [[2, 'asc']],
        columns: [
            { data: 'check', name: 'check', orderable: false, searchable: false, className: 'text-center' },
            { data: 'id_dus', name: 'id_dus', searchable: false },
            { data: 'no_dus', name: 'no_dus', searchable: false, className: 'text-center' },
            { data: 'qty_dus', name: 'qty_dus', searchable: false, className: 'text-right' },
            { data: 'status_gudang', name: 'status_gudang', orderable: false, searchable: false, className: 'text-center' }
        ],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        },
        rowCallback: function (row, data) {
            if (Object.prototype.hasOwnProperty.call(selected, String(data.id))) {
                $(row).find('.box-check:not(:disabled)').prop('checked', true);
            }
        },
        drawCallback: function () {
            var enabled = table.rows({ page: 'current' }).nodes().toArray().map(function (node) {
                return $(node).find('.box-check:not(:disabled)')[0];
            }).filter(Boolean);
            if (!enabled.length) {
                $('#checkAll').prop({ checked: false, disabled: true });
            } else {
                var allChecked = enabled.every(function (el) { return el.checked; });
                $('#checkAll').prop({ disabled: false, checked: allChecked });
            }
        }
    });

    function updateActionButtons() {
        var count = Object.keys(selected).length;
        var badge = count ? ' <span class="badge">' + count + '</span>' : '';
        $('#btnPrint').prop('disabled', count === 0).html('<i class="fa fa-print"></i> Print Label' + badge);
        $('#btnKirim').prop('disabled', count === 0).html('<i class="fa fa-archive"></i> Kirim ke Gudang Produk Jadi' + badge);
    }
    updateActionButtons();

    $('#label-dus-table tbody').on('change', '.box-check', function () {
        var id = $(this).val();
        if (this.checked) {
            selected[id] = String($(this).data('status'));
        } else {
            delete selected[id];
        }
        updateActionButtons();
    });

    $('#checkAll').on('change', function () {
        var checked = $(this).prop('checked');
        table.rows({ page: 'current' }).every(function () {
            var $cb = $(this.node()).find('.box-check:not(:disabled)');
            if (!$cb.length) return;
            $cb.prop('checked', checked);
            var id = $cb.val();
            if (checked) {
                selected[id] = String($cb.data('status'));
            } else {
                delete selected[id];
            }
        });
        updateActionButtons();
    });

    $('#btnKirim').on('click', function () {
        var total = Object.keys(selected).length;
        var ids = Object.keys(selected).filter(function (id) { return selected[id] === 'draft'; });
        if (!ids.length) { Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Pilih dulu label (status Draft) yang akan dikirim.' }); return; }
        var skip = total - ids.length;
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
        var ids = Object.keys(selected);
        var url = '{{ route('ppic.sekunder-label.print-label', $item->id) }}';
        if (ids.length) url += '?' + $.param({ box_ids: ids });
        window.open(url, '_blank');
    });
});
</script>
@endpush
