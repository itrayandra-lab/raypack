@extends('layouts.admin.app')
@section('title', 'Status Item Stok Bahan Pengemas')

@push('styles')
<style>
.select2-container--default .select2-selection--single {
    height: 34px; border: 1px solid #d2d6de; border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">

        {{-- Filter Card --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-filter"></i> Filter Kondisi Stok</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kondisi Stok</label>
                            <select id="filter-condition" class="form-control">
                                <option value="">Semua Kondisi</option>
                                <option value="ready">Stok Ready</option>
                                <option value="reserved">Ada Booking</option>
                                <option value="habis">Stok Habis</option>
                                <option value="menipis">Stok Menipis</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2" id="filter-threshold-wrap" style="display:none">
                        <div class="form-group">
                            <label>Kurang dari</label>
                            <input type="number" id="filter-threshold" class="form-control" value="10" min="1" placeholder="Qty">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-filter" class="btn btn-primary btn-block">
                                <i class="fa fa-search"></i> Cari
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" id="btn-reset" class="btn btn-default btn-block">
                                <i class="fa fa-times"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Status Item Stok Bahan Pengemas</h3>
            </div>
            <div class="panel-body">

                <div class="table-responsive">
                    <table id="condition-table" class="table table-bordered table-hover table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Item</th>
                                <th>Total Qty Tersedia</th>
                                <th>Total Qty Booking</th>
                                <th>Kondisi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Detail Batch --}}
<div class="modal fade" id="modalBatchDetail" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-cubes"></i> Detail Batch - <span id="modal-item-name"></span></h4>
            </div>
            <div class="modal-body">
                <div id="batch-loading" class="text-center text-muted" style="padding:20px;display:none;">
                    <i class="fa fa-spinner fa-spin"></i> Memuat data...
                </div>
                <div id="batch-empty" class="alert alert-info" style="display:none;">
                    <i class="fa fa-info-circle"></i> Tidak ada batch ditemukan.
                </div>
                <div id="batch-content" style="display:none;">
                    <table class="table table-bordered table-condensed" style="margin-bottom:8px;">
                        <thead>
                            <tr style="background:#f5f5f5;">
                                <th>Batch</th>
                                <th>Supplier</th>
                                <th>Tanggal Masuk</th>
                                <th>Exp. Date</th>
                                <th>Qty Tersedia</th>
                                <th>Qty Booking</th>
                                <th>Status QC</th>
                            </tr>
                        </thead>
                        <tbody id="batch-tbody"></tbody>
                    </table>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    $('#filter-condition').on('change', function () {
        $('#filter-threshold-wrap').toggle($(this).val() === 'menipis');
    });

    let condition = '';
    let threshold = '';

    const table = $('#condition-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouse.gudang-bk.stock-condition') }}",
            data: function (d) {
                d.condition = condition;
                d.threshold = threshold;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'item_name', name: 'item_name', render: function(data, type, row) {
                return '<a href="javascript:void(0)" class="btn-item-detail" data-item-id="' + row.item_id + '" data-type="bk">' + data + '</a>';
            }},
            { data: 'total_available_display', className: 'text-right', searchable: false, orderable: false },
            { data: 'total_reserved_display', className: 'text-right', searchable: false, orderable: false },
            { data: 'badge', orderable: false, searchable: false },
        ],
        order: [],
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Semua"]],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Belum ada data stok",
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

    $('#btn-filter').on('click', function () {
        condition = $('#filter-condition').val();
        threshold = $('#filter-threshold').val();
        table.ajax.reload();
    });

    $('#btn-reset').on('click', function () {
        $('#filter-condition').val('').trigger('change');
        $('#filter-threshold').val('10');
        condition = '';
        threshold = '';
        table.ajax.reload();
    });

    // Klik item → buka modal detail batch
    $(document).on('click', '.btn-item-detail', function () {
        var itemId = $(this).data('item-id');
        var itemName = $(this).text().trim();

        $('#modal-item-name').text(itemName);
        $('#batch-loading').show();
        $('#batch-empty').hide();
        $('#batch-content').hide();
        $('#batch-tbody').empty();
        $('#modalBatchDetail').modal('show');

        $.getJSON('{{ route("warehouse.gudang-bk.stock-condition.batch-detail") }}', { item_id: itemId }, function (data) {
            $('#batch-loading').hide();
            if (data.length === 0) {
                $('#batch-empty').show();
                return;
            }
            var tbody = $('#batch-tbody').empty();
            $.each(data, function (i, batch) {
                var expired = batch.is_expired;
                var rowClass = expired ? 'danger' : '';
                var badgeClass = expired ? 'label-danger' : 'label-success';
                var badgeText = expired ? 'Kadaluwarsa' : 'Aktif';
                tbody.append(
                    '<tr class="' + rowClass + '">' +
                        '<td><strong>' + batch.batch_number + '</strong></td>' +
                        '<td>' + batch.supplier + '</td>' +
                        '<td>' + batch.date_in + '</td>' +
                        '<td>' + batch.expiry_date +
                            ' <span class="label ' + badgeClass + '">' + badgeText + '</span>' +
                        '</td>' +
                        '<td class="text-right">' + batch.qty_available + '</td>' +
                        '<td class="text-right">' + batch.qty_reserved + '</td>' +
                        '<td>' + batch.status_qc + '</td>' +
                    '</tr>'
                );
            });
            $('#batch-content').show();
        }).fail(function () {
            $('#batch-loading').hide();
            $('#batch-empty').text('Gagal memuat data.').show();
        });
    });
});
</script>
@endpush
