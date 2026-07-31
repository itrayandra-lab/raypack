@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
    .status-item { flex: 1; }
    .status-link { display: flex; align-items: center; padding: 10px 15px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s ease-in-out; }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
    .status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 12px; color: #fff; font-size: 14px; }
    .bg-gray { background-color: #808b96; }
    .bg-default { background-color: #95a5a6; }
    .bg-info { background-color: #5bc0de; }
    .bg-warning { background-color: #f0ad4e; }
    .bg-success { background-color: #27ae60; }
    .status-info { display: flex; flex-direction: column; }
    .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row" style="margin-bottom:15px;">
    <div class="col-md-12">
        <div class="status-filter-container">
            <div class="status-nav-wrapper">
                <ul class="status-nav">
                    <li class="status-item">
                        <a href="{{ route('ppic.sekunder.index', ['status' => 'semua']) }}" class="status-link {{ $statusFilter === 'semua' ? 'active' : '' }}" data-status="semua">
                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                            <div class="status-info">
                                <span class="status-label">Semua</span>
                                <span class="status-count">{{ $statusCounts['semua'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.sekunder.index', ['status' => 'draft']) }}" class="status-link {{ $statusFilter === 'draft' ? 'active' : '' }}" data-status="draft">
                            <span class="status-icon bg-default"><i class="fa fa-file-o"></i></span>
                            <div class="status-info">
                                <span class="status-label">Draft</span>
                                <span class="status-count">{{ $statusCounts['draft'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.sekunder.index', ['status' => 'pending']) }}" class="status-link {{ $statusFilter === 'pending' ? 'active' : '' }}" data-status="pending">
                            <span class="status-icon bg-info"><i class="fa fa-pause"></i></span>
                            <div class="status-info">
                                <span class="status-label">Ditunda</span>
                                <span class="status-count">{{ $statusCounts['pending'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.sekunder.index', ['status' => 'proses']) }}" class="status-link {{ $statusFilter === 'proses' ? 'active' : '' }}" data-status="proses">
                            <span class="status-icon bg-warning"><i class="fa fa-play"></i></span>
                            <div class="status-info">
                                <span class="status-label">Diproses</span>
                                <span class="status-count">{{ $statusCounts['proses'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.sekunder.index', ['status' => 'selesai']) }}" class="status-link {{ $statusFilter === 'selesai' ? 'active' : '' }}" data-status="selesai">
                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                            <div class="status-info">
                                <span class="status-label">Selesai</span>
                                <span class="status-count">{{ $statusCounts['selesai'] }}</span>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $pageTitle }}</h3>
                <div style="float:right;margin-top:-22px;">
                    <a href="{{ route('ppic.sekunder.packing-result') }}" class="btn btn-success btn-xs"><i class="fa fa-box"></i> Hasil Packing</a>
                </div>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('info') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table id="sekunder-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Informasi Produk</th>
                                <th>Informasi Sekunder</th>
                                <th>Proses Sekunder</th>
                                <th>Waktu Proses</th>
                                <th>Status</th>
                                <th style="width:100px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
{{-- Modal Kirim ke Gudang Produk Jadi --}}
<div class="modal fade" id="modalKirimGudang" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="" id="formKirimGudang">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Kirim Stok ke Gudang Produk Jadi</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Produk</label>
                        <p class="form-control-static" id="produkDisplay">-</p>
                    </div>
                    <div class="form-group">
                        <label>Batch Number</label>
                        <p class="form-control-static"><strong id="batchNoDisplay">-</strong></p>
                    </div>
                    <div class="form-group">
                        <label>No. Dus yang Dikirim <span style="color:red;">*</span></label>
                        <input type="text" id="boxInput" class="form-control" placeholder="Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9">
                        <span style="font-size:11px;color:#888;">Gunakan format: <b>all</b> (semua), <b>1-5</b> (range), <b>1,3,5</b> (spesifik), atau kombinasi <b>1-3,5,7-9</b></span>
                    </div>
                    <div class="form-group">
                        <label>Label Terpilih</label>
                        <div id="selectedBoxList" style="max-height:150px;overflow-y:auto;border:1px solid #ddd;border-radius:4px;padding:8px;background:#f9f9f9;min-height:40px;">
                            <span class="text-muted" style="font-size:12px;">Belum ada label dipilih.</span>
                        </div>
                    </div>
                    <div>
                        <strong>Total Qty: <span id="totalSelectedQty">0</span> pcs</strong>
                    </div>
                    <div id="boxListContainer" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnKirimGudang" disabled><i class="fa fa-archive"></i> Kirim ke Gudang</button>
                </div>
            </div>
        </form>
    </div>
</div>
{{-- Modal Print Label --}}
<div class="modal fade" id="modalPrintLabel" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Print Label Dus</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Produk</label>
                    <p class="form-control-static" id="printProdukDisplay">-</p>
                </div>
                <div class="form-group">
                    <label>Batch Number</label>
                    <p class="form-control-static"><strong id="printBatchDisplay">-</strong></p>
                </div>
                <div class="form-group">
                    <label>Pilih No. Dus untuk Dicetak <span style="color:red;">*</span></label>
                    <input type="text" id="printBoxInput" class="form-control" placeholder="Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9">
                    <span style="font-size:11px;color:#888;">Gunakan format: <b>all</b> (semua), <b>1-5</b> (range), <b>1,3,5</b> (spesifik), atau kombinasi <b>1-3,5,7-9</b></span>
                </div>
                <div class="form-group">
                    <label>Label Terpilih</label>
                    <div id="printSelectedBoxList" style="max-height:150px;overflow-y:auto;border:1px solid #ddd;border-radius:4px;padding:8px;background:#f9f9f9;min-height:40px;">
                        <span class="text-muted" style="font-size:12px;">Belum ada label dipilih.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success" id="btnPrintLabel" disabled><i class="fa fa-print"></i> Print Label</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = '{{ $statusFilter }}';

    const table = $('#sekunder-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('ppic.sekunder.index') }}',
            data: function (d) {
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'informasi_produk', name: 'informasi_produk', orderable: false },
            { data: 'informasi_sekunder', name: 'informasi_sekunder', orderable: false },
            { data: 'proses_sekunder', name: 'proses_sekunder', orderable: false, searchable: false },
            { data: 'waktu_proses', name: 'waktu_proses', orderable: false, searchable: false },
            { data: 'status_label', name: 'status_label', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data job sekunder.",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    $('.status-link').on('click', function (e) {
        e.preventDefault();
        $('.status-link').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    var availableBoxes = [];

    $(document).on('click', '.kirim-gudang-btn', function (e) {
        e.preventDefault();
        var itemId = $(this).data('item-id');
        var batch = $(this).data('batch');
        var produk = $(this).data('produk');
        var url = '{{ route("ppic.sekunder.kirim-gudang-produk-jadi", "__ID__") }}'.replace('__ID__', itemId);
        $('#produkDisplay').text(produk);
        $('#batchNoDisplay').text(batch);
        $('#formKirimGudang').attr('action', url);
        $('#boxInput').val('').prop('disabled', true).attr('placeholder', 'Memuat label dus...');
        $('#totalSelectedQty').text('0');
        $('#selectedBoxList').html('<span class="text-muted" style="font-size:12px;">Memuat label dus...</span>');
        $('#btnKirimGudang').prop('disabled', true);
        $('#modalKirimGudang').modal('show');

        $.ajax({
            url: '{{ route("ppic.sekunder.boxes.available", "__ID__") }}'.replace('__ID__', itemId),
            method: 'GET',
            dataType: 'json',
            success: function (boxes) {
                availableBoxes = boxes || [];
                $('#boxInput').prop('disabled', false).attr('placeholder', 'Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9');
                if (availableBoxes.length === 0) {
                    $('#selectedBoxList').html('<span class="text-muted" style="font-size:12px;">Tidak ada label dus yang tersedia untuk dikirim.</span>');
                } else {
                    $('#boxInput').trigger('input');
                }
            },
            error: function () {
                availableBoxes = [];
                $('#boxInput').prop('disabled', false).attr('placeholder', 'Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9');
                Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Gagal memuat data label dus.', confirmButtonText: 'OK' });
            }
        });
    });

    function parseBoxInput(input, boxes) {
        if (!boxes || boxes.length === 0) return [];
        input = input.trim().toLowerCase();
        if (!input) return [];

        var selectedNos = new Set();

        if (input === 'all') {
            boxes.forEach(function (b) { selectedNos.add(b.no_dus); });
            return boxes;
        }

        var parts = input.split(',');
        for (var p = 0; p < parts.length; p++) {
            var part = parts[p].trim();
            var rangeMatch = part.match(/^(\d+)\s*-\s*(\d+)$/);
            if (rangeMatch) {
                var start = parseInt(rangeMatch[1]);
                var end = parseInt(rangeMatch[2]);
                for (var n = start; n <= end; n++) {
                    selectedNos.add(n);
                }
            } else {
                var num = parseInt(part);
                if (!isNaN(num)) {
                    selectedNos.add(num);
                }
            }
        }

        return boxes.filter(function (b) { return selectedNos.has(b.no_dus); });
    }

    $('#boxInput').on('input', function () {
        var selected = parseBoxInput($(this).val(), availableBoxes);
        var total = 0;
        var html = '';

        if (selected.length === 0) {
            $('#selectedBoxList').html('<span class="text-muted" style="font-size:12px;">Belum ada label dipilih.</span>');
            $('#totalSelectedQty').text('0');
            $('#btnKirimGudang').prop('disabled', true);
            return;
        }

        selected.sort(function (a, b) { return (a.no_dus || 0) - (b.no_dus || 0); });
        $.each(selected, function (i, box) {
            var qty = parseFloat(box.qty_dus) || 0;
            var qtyFmt = qty.toLocaleString('id-ID');
            html += '<span style="display:inline-block;padding:2px 8px;margin:2px;border:1px solid #337ab7;border-radius:3px;background:#eef5fb;font-size:12px;">';
            html += '<strong>' + (box.id_dus || '-') + '</strong> — ' + qtyFmt + ' pcs';
            html += '<input type="hidden" name="box_ids[]" value="' + (box.id || '') + '">';
            html += '</span>';
            total += qty;
        });

        $('#selectedBoxList').html(html);
        $('#totalSelectedQty').text(total.toLocaleString('id-ID'));
        $('#btnKirimGudang').prop('disabled', false);
    });

    $('#formKirimGudang').on('submit', function (e) {
        e.preventDefault();
        var inputs = $(this).find('input[name="box_ids[]"]');
        if (inputs.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Perhatian!', text: 'Pilih minimal satu label dus.' });
            return;
        }
        var form = $(this);
        var btn = form.find('[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            dataType: 'json',
            timeout: 60000,
            success: function (res) {
                $('#modalKirimGudang').modal('hide');
                form[0].reset();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Berhasil dikirim ke Gudang Produk Jadi', showConfirmButton: false, timer: 2000 });
            },
            error: function (xhr) {
                var msg = 'Gagal menyimpan data';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var errs = Object.values(xhr.responseJSON.errors).flat();
                    msg = errs.join('<br>');
                }
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonText: 'OK' });
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="fa fa-archive"></i> Kirim ke Gudang');
            }
        });
    });

    // Print Label
    var printAvailableBoxes = [];
    var printItemId = null;
    var printUrl = '';

    $(document).on('click', '.print-label-btn', function (e) {
        e.preventDefault();
        printItemId = $(this).data('item-id');
        var produk = $(this).data('produk');
        var batch = $(this).data('batch');
        printUrl = '{{ route("ppic.sekunder.print-label", "__ID__") }}'.replace('__ID__', printItemId);
        $('#printProdukDisplay').text(produk);
        $('#printBatchDisplay').text(batch);
        $('#printBoxInput').val('').prop('disabled', true).attr('placeholder', 'Memuat label dus...');
        $('#printSelectedBoxList').html('<span class="text-muted" style="font-size:12px;">Memuat label dus...</span>');
        $('#btnPrintLabel').prop('disabled', true);
        $('#modalPrintLabel').modal('show');

        $.ajax({
            url: '{{ route("ppic.sekunder.boxes.printable", "__ID__") }}'.replace('__ID__', printItemId),
            method: 'GET',
            dataType: 'json',
            success: function (boxes) {
                printAvailableBoxes = boxes || [];
                $('#printBoxInput').prop('disabled', false).attr('placeholder', 'Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9');
                if (printAvailableBoxes.length === 0) {
                    $('#printSelectedBoxList').html('<span class="text-muted" style="font-size:12px;">Tidak ada label dus tersedia.</span>');
                } else {
                    $('#printBoxInput').trigger('input');
                }
            },
            error: function () {
                printAvailableBoxes = [];
                $('#printBoxInput').prop('disabled', false).attr('placeholder', 'Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9');
                Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Gagal memuat data label dus.', confirmButtonText: 'OK' });
            }
        });
    });

    $('#printBoxInput').on('input', function () {
        var selected = parseBoxInput($(this).val(), printAvailableBoxes);
        var html = '';

        if (selected.length === 0) {
            $('#printSelectedBoxList').html('<span class="text-muted" style="font-size:12px;">Belum ada label dipilih.</span>');
            $('#btnPrintLabel').prop('disabled', true);
            return;
        }

        selected.sort(function (a, b) { return (a.no_dus || 0) - (b.no_dus || 0); });
        $.each(selected, function (i, box) {
            var qty = parseFloat(box.qty_dus) || 0;
            var qtyFmt = qty.toLocaleString('id-ID');
            html += '<span style="display:inline-block;padding:2px 8px;margin:2px;border:1px solid #27ae60;border-radius:3px;background:#eef9ee;font-size:12px;">';
            html += '<strong>' + (box.id_dus || '-') + '</strong> — ' + qtyFmt + ' pcs';
            html += '<input type="hidden" class="print-box-id" value="' + (box.id || '') + '">';
            html += '</span>';
        });

        $('#printSelectedBoxList').html(html);
        $('#btnPrintLabel').prop('disabled', false);
    });

    $('#btnPrintLabel').on('click', function () {
        var boxIds = [];
        $('.print-box-id').each(function () {
            boxIds.push($(this).val());
        });
        if (boxIds.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Perhatian!', text: 'Pilih minimal satu label dus.' });
            return;
        }
        var url = printUrl + '?box_ids[]=' + boxIds.join('&box_ids[]=');
        window.open(url, '_blank');
    });
});
</script>
@endpush
