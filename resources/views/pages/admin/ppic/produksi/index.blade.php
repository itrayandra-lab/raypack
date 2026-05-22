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
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('error') }}
                    </div>
                @endif

                <div style="margin-bottom:15px;">
                    <a href="{{ route('ppic.produksi.create') }}" class="btn btn-primary" style="margin-bottom:10px;"><i class="fa fa-plus"></i> Tambah Produksi</a>
                    <div class="status-nav-wrapper">
                        <ul class="status-nav">
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                    <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                    <div class="status-info"><span class="status-label">Semua</span><span class="status-count" id="count-all">{{ $totalCount }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="pending">
                                    <span class="status-icon bg-gray-dark"><i class="fa fa-clock-o"></i></span>
                                    <div class="status-info"><span class="status-label">Pending</span><span class="status-count" id="count-pending">{{ $statusCounts['pending'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="planned">
                                    <span class="status-icon bg-info"><i class="fa fa-calendar"></i></span>
                                    <div class="status-info"><span class="status-label">Direncanakan</span><span class="status-count" id="count-planned">{{ $statusCounts['planned'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="in_progress">
                                    <span class="status-icon bg-warning"><i class="fa fa-spinner"></i></span>
                                    <div class="status-info"><span class="status-label">Diproses</span><span class="status-count" id="count-in_progress">{{ $statusCounts['in_progress'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="completed">
                                    <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                    <div class="status-info"><span class="status-label">Selesai</span><span class="status-count" id="count-completed">{{ $statusCounts['completed'] }}</span></div>
                                </a>
                            </li>
                            <li class="status-item">
                                <a href="javascript:void(0)" class="status-link status-filter" data-status="rejected">
                                    <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                    <div class="status-info"><span class="status-label">Ditolak</span><span class="status-count" id="count-rejected">{{ $statusCounts['rejected'] }}</span></div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="produksi-table" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 30px;">#</th>
                                <th style="width: 180px;">Info PO</th>
                                <th>Produk</th>
                                <th>Batch</th>
                                <th>Netto & Qty</th>
                                <th>Estimasi Produk</th>
                                <th style="width: 140px;">Tgl Produksi</th>
                                <th style="width: 120px;">Status</th>
                                <th style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Item --}}
<div class="modal fade" id="modalEditItem" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formEditItem" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Item Produksi</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>No. Batch</label>
                    <input type="text" id="edit_batch_no" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Qty (kg)</label>
                    <input type="number" step="0.001" min="0" name="qty" id="edit_qty" class="form-control">
                </div>
                <div class="form-group">
                    <label>Tanggal Produksi</label>
                    <input type="date" name="production_date" id="edit_production_date" class="form-control">
                </div>
                <div class="form-group">
                    <label>Expired Date</label>
                    <input type="date" name="expired_date" id="edit_expired_date" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mesin</label>
                    <select name="machine_id" id="edit_machine_id" class="form-control">
                        <option value="">-- Pilih Mesin --</option>
                        @foreach($machines as $mc)
                            <option value="{{ $mc->id }}">{{ $mc->machine_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="planned">Direncanakan</option>
                        <option value="in_progress">Diproses</option>
                        <option value="completed">Selesai</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
.tgl-produksi-input, .status-select { min-width: 100px; }
td.td-status-pending { background: #e8e8e8 !important; }
td.td-status-planned { background: #d4eaf7 !important; }
td.td-status-in_progress { background: #fdf5ce !important; }
td.td-status-completed { background: #d4f0d4 !important; }
td.td-status-rejected { background: #f5d4d4 !important; }
.status-pending { background: #f0f0f0; color: #666 !important; font-weight: 700 !important; }
.status-planned { background: #d9edf7; color: #31708f !important; font-weight: 700 !important; }
.status-in_progress { background: #fcf8e3; color: #8a6d3b !important; font-weight: 700 !important; }
.status-completed { background: #dff0d8; color: #3c763d !important; font-weight: 700 !important; }
.status-rejected { background: #f2dede; color: #a94442 !important; font-weight: 700 !important; }

.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }
.bg-gray { background-color: #808b96; }
.bg-gray-dark { background-color: #aaa; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.bg-info { background-color: #3498db; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = 'all';

    const table = $('#produksi-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ppic.produksi.index') }}",
            data: function (d) { d.status = currentStatus; }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'info_po', name: 'info_po', orderable: false, searchable: true },
            { data: 'product_info', name: 'product_info' },
            { data: 'batch_info', name: 'batch_info' },
            { data: 'netto_qty', name: 'netto_qty', orderable: false, searchable: false },
            { data: 'estimasi', name: 'estimasi', orderable: false, searchable: false },
            { data: 'tgl_produksi', name: 'tgl_produksi', orderable: true, searchable: false,
              createdCell: function (td, cellData) {
                  if (cellData) {
                      var m = cellData.match(/status-(\w+)/);
                      if (m) $(td).addClass('td-status-' + m[1]);
                  }
              }
            },
            { data: 'status', orderable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data produksi",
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

    function updateRencana(id, data) {
        $.ajax({
            url: '{{ route("ppic.produksi.update-rencana", ":id") }}'.replace(':id', id),
            method: 'POST',
            data: $.extend({ _token: '{{ csrf_token() }}' }, data),
            success: function () {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Data berhasil diperbarui.', timer: 1500, showConfirmButton: false });
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan.';
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            }
        });
    }

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    $(document).on('change', '.tgl-produksi-input', function () {
        const id = $(this).data('id');
        const val = $(this).val();
        updateRencana(id, { production_date: val });
    });

    $(document).on('change', '.status-select', function () {
        const id = $(this).data('id');
        const val = $(this).val();
        $(this).removeClass('status-pending status-planned status-in_progress status-completed status-rejected').addClass('status-' + val);
        updateRencana(id, { status: val });
    });

    // Edit Item Modal
    var editItemId = null;
    $(document).on('click', '.btn-edit-item', function () {
        var btn = $(this);
        editItemId = btn.data('id');
        $('#edit_batch_no').val(btn.data('batch'));
        $('#edit_qty').val(btn.data('qty'));
        $('#edit_production_date').val(btn.data('production_date'));
        $('#edit_expired_date').val(btn.data('expired_date'));
        $('#edit_machine_id').val(btn.data('machine_id') || '');
        $('#edit_status').val(btn.data('status'));
        $('#modalEditItem').modal('show');
    });

    $('#formEditItem').on('submit', function (e) {
        e.preventDefault();
        var btn = $(this).find('[type="submit"]');
        btn.prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: '{{ route("ppic.produksi.update-item", ":id") }}'.replace(':id', editItemId),
            method: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                if (res.success) {
                    $('#modalEditItem').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Item produksi berhasil diperbarui.', timer: 1500, showConfirmButton: false });
                }
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            },
            complete: function () {
                btn.prop('disabled', false).text('Simpan');
            }
        });
    });
});
</script>
@endpush
