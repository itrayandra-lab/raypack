@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php $defaultWh = 'all'; @endphp
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                {{-- Warehouse Status Filter --}}
                <div style="margin-bottom:8px">
                    <ul class="wh-nav">
                        <li><a href="javascript:void(0)" class="wh-filter{{ $defaultWh === 'all' ? ' active' : '' }}" data-wh="all"><span>Semua</span> <span class="wh-count" id="wh-count-all">{{ $whCounts['all'] ?? 0 }}</span></a></li>
                        <li><a href="javascript:void(0)" class="wh-filter{{ $defaultWh === 'Pending' ? ' active' : '' }}" data-wh="Pending"><span>Antrian Gudang</span> <span class="wh-count" id="wh-count-Pending">{{ $whCounts['Pending'] ?? 0 }}</span></a></li>
                        <li><a href="javascript:void(0)" class="wh-filter{{ $defaultWh === 'Unavailable' ? ' active' : '' }}" data-wh="Unavailable"><span>Review Purchasing</span> <span class="wh-count" id="wh-count-Unavailable">{{ $whCounts['Unavailable'] ?? 0 }}</span></a></li>
                        <li><a href="javascript:void(0)" class="wh-filter{{ $defaultWh === 'Skipped' ? ' active' : '' }}" data-wh="Skipped"><span>Langsung Purchasing</span> <span class="wh-count" id="wh-count-Skipped">{{ $whCounts['Skipped'] ?? 0 }}</span></a></li>
                        <li><a href="javascript:void(0)" class="wh-filter{{ $defaultWh === 'Available' ? ' active' : '' }}" data-wh="Available"><span>Selesai</span> <span class="wh-count" id="wh-count-Available">{{ $whCounts['Available'] ?? 0 }}</span></a></li>
                    </ul>
                </div>

                {{-- Status Filter per Item --}}
                <div class="status-nav-wrapper" style="margin-bottom:16px">
                    <small style="font-weight:600;color:#999;margin-bottom:4px;display:block;letter-spacing:1px">STATUS ITEM</small>
                    <ul class="status-nav">
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                <div class="status-info"><span class="status-label">Semua Status</span><span class="status-count" id="count-all">{{ $totalCount }}</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Pending">
                                <span class="status-icon bg-gray-dark"><i class="fa fa-clock-o"></i></span>
                                <div class="status-info"><span class="status-label">Pending</span><span class="status-count" id="count-Pending">{{ $statusCounts['Pending'] ?? 0 }}</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Approved">
                                <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                <div class="status-info"><span class="status-label">Disetujui</span><span class="status-count" id="count-Approved">{{ $statusCounts['Approved'] ?? 0 }}</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Partial">
                                <span class="status-icon bg-warning"><i class="fa fa-adjust"></i></span>
                                <div class="status-info"><span class="status-label">Sebagian</span><span class="status-count" id="count-Partial">{{ $statusCounts['Partial'] ?? 0 }}</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Rejected">
                                <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                <div class="status-info"><span class="status-label">Ditolak</span><span class="status-count" id="count-Rejected">{{ $statusCounts['Rejected'] ?? 0 }}</span></div>
                            </a>
                        </li>
                        <li class="status-item">
                            <a href="javascript:void(0)" class="status-link status-filter" data-status="Hold">
                                <span class="status-icon bg-info"><i class="fa fa-pause"></i></span>
                                <div class="status-info"><span class="status-label">Hold</span><span class="status-count" id="count-Hold">{{ $statusCounts['Hold'] ?? 0 }}</span></div>
                            </a>
                        </li>
                    </ul>
                </div>

                @can('create purchase requests')
                <div style="margin-bottom:12px">
                    <a href="{{ route('purchase-requests.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Buat Permintaan Pembelian
                    </a>
                </div>
                @endcan

                @can('approve purchase requests')
                <div style="margin-bottom:12px">
                    <button type="button" id="review-selected-btn" class="btn btn-warning btn-sm" style="display:none">
                        <i class="fa fa-check-square-o"></i> Review Terpilih (<span id="selected-count">0</span>)
                    </button>
                </div>
                @endcan

                {{-- Info untuk Gudang --}}
                @can('warehouse check purchase requests')
                <div class="alert alert-primary" style="margin-bottom: 15px; border-left: 4px solid #337ab7;">
                    <i class="fa fa-cubes"></i> <strong>Informasi untuk Gudang:</strong>
                    <p style="margin: 5px 0 0 0;">
                        Klik tombol <span class="badge badge-primary"><i class="fa fa-cubes"></i> Cek Gudang</span> 
                        di kolom <strong>Aksi</strong> untuk mengecek ketersediaan barang.
                    </p>
                </div>
                @endcan

                {{-- Info untuk Approver --}}
                @can('approve purchase requests')
                <div class="alert alert-info" style="margin-bottom: 15px; border-left: 4px solid #3498db;">
                    <i class="fa fa-info-circle"></i> <strong>Informasi untuk Approver:</strong>
                    <p style="margin: 5px 0 0 0;">
                        Klik tombol <span class="badge badge-warning"><i class="fa fa-check-square-o"></i> Review</span> 
                        di kolom <strong>Aksi</strong> untuk menyetujui, menolak, atau menunda item permintaan pembelian.
                    </p>
                </div>
                @endcan

                <table id="pr-table" class="table table-striped table-bordered dt-responsive" style="width:100%">
                    <thead>
                        <tr>
                            <th width="4%"><input type="checkbox" id="select-all"></th>
                            <th width="18%">Info Permintaan</th>
                            <th width="27%">Nama Barang</th>
                            <th width="12%">Qty</th>
                            <th width="13%">Cek Gudang</th>
                            <th width="13%">Status Item</th>
                            <th width="13%">Aksi</th>
                        </tr>
                    </thead>
                </table>

            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Item --}}
@can('edit purchase requests')
<div class="modal fade" id="editItemModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-edit"></i> Edit Item</h4>
            </div>
            <form id="edit-item-form">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit-item-id">
                <input type="hidden" id="edit-item-id-hidden" name="item_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Jenis Barang <span class="text-danger">*</span></label>
                        <select name="item_type" id="edit-item-type" class="form-control" required>
                            <option value="INGREDIENT">Bahan Baku</option>
                            <option value="PACKAGING">Kemasan</option>
                            <option value="OTHER">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nama Barang <span class="text-danger">*</span></label>
                        {{-- Select2 untuk INGREDIENT/PACKAGING --}}
                        <select id="edit-item-select2" class="form-control" style="width:100%;display:none;"></select>
                        {{-- Free text untuk OTHER --}}
                        <input type="text" name="item_name" id="edit-item-name" class="form-control" placeholder="Nama barang..." required>
                    </div>
                    <div class="form-group">
                        <label>Supplier (Opsional)</label>
                        <select name="supplier_id" id="edit-item-supplier" class="form-control">
                            <option value="">-- Pilih Supplier (Opsional) --</option>
                            @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="edit-item-qty" class="form-control" min="0.0001" step="any" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Satuan <span class="text-danger">*</span></label>
                                <select name="uom_id" id="edit-item-uom" class="form-control" required>
                                    <option value="">-- Pilih --</option>
                                    @foreach($uoms as $uom)
                                    <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Tgl Dibutuhkan</label>
                        <input type="date" name="required_date" id="edit-item-date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="note" id="edit-item-note" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- Modal Review Item --}}
@can('approve purchase requests')
<div class="modal fade" id="reviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Review Item: <span id="modal-item-name"></span></h4>
            </div>
            <form id="review-form">
                @csrf
                <input type="hidden" id="review-item-id">
                <input type="hidden" id="review-item-ids" name="item_ids" value="">
                <div class="modal-body">
                    {{-- Loading --}}
                    <div id="review-loading" style="display:none; text-align:center; padding:30px">
                        <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
                        <p class="text-muted" style="margin-top:10px">Memuat data item...</p>
                    </div>

                    {{-- List item untuk batch review --}}
                    <div id="review-item-list" style="display:none">
                        <div class="alert alert-info" id="review-multi-info" style="margin-bottom:12px">
                            <i class="fa fa-info-circle"></i> <span id="review-multi-count"></span>
                        </div>
                        <div style="max-height:260px; overflow-y:auto; margin-bottom:16px; border:1px solid #e0e0e0; border-radius:4px">
                            <table class="table table-condensed table-striped" style="margin-bottom:0">
                                <thead>
                                    <tr>
                                        <th width="4%"><input type="checkbox" id="select-all-review" checked></th>
                                        <th width="3%">#</th>
                                        <th width="15%">No. PR</th>
                                        <th width="25%">Nama Barang</th>
                                        <th width="23%">Supplier</th>
                                        <th width="12%">Qty</th>
                                        <th width="8%">Satuan</th>
                                        <th width="10%">Tgl Dibutuhkan</th>
                                    </tr>
                                </thead>
                                <tbody id="review-item-list-body"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="item_status" id="review-status" class="form-control" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Approved">✅ Disetujui (semua qty)</option>
                            <option value="Partial">⚡ Sebagian (qty tertentu)</option>
                            <option value="Rejected">❌ Ditolak</option>
                            <option value="Hold">⏸ Hold / Tunda</option>
                        </select>
                    </div>
                    <div class="form-group" id="qty-approved-group" style="display:none">
                        <label>Qty Disetujui <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="qty_approved" id="review-qty-approved" class="form-control" min="0.0001" step="any">
                            <span class="input-group-addon" id="review-qty-max"></span>
                        </div>
                        <small class="text-muted">Qty yang diminta: <span id="review-qty-requested"></span></small>
                    </div>
                    <div class="form-group">
                        <label>Catatan</label>
                        <textarea name="approval_note" id="review-note" class="form-control" rows="3" placeholder="Alasan / catatan untuk pemohon..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="review-submit-btn"><i class="fa fa-save"></i> Simpan Review</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- Modal Cek Gudang --}}
@can('warehouse check purchase requests')
<div class="modal fade" id="warehouseCheckModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-cubes"></i> Cek Gudang: <span id="wh-item-name"></span></h4>
            </div>
            <form id="warehouse-check-form">
                @csrf
                <input type="hidden" id="wh-item-id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Status Ketersediaan <span class="text-danger">*</span></label>
                        <select name="warehouse_status" id="wh-status" class="form-control" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Available">✅ Tersedia (stok ada, tidak perlu beli)</option>
                            <option value="Unavailable">❌ Tidak Tersedia (teruskan ke Purchasing)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan Gudang</label>
                        <textarea name="warehouse_note" id="wh-note" class="form-control" rows="3" placeholder="Contoh: Stok tersedia di rak A-12 / Stok habis, perlu PO"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="wh-submit-btn"><i class="fa fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container { width: 100% !important; }
.status-nav-wrapper { overflow-x: auto; padding-bottom: 8px; }
.status-nav-wrapper::-webkit-scrollbar { display: none; }
.status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 10px; min-width: max-content; }
.status-item { flex: 1; }
.status-link { display: flex; align-items: center; padding: 10px 14px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s; min-width: 110px; }
.status-link:hover { background: #f9f9f9; border-color: #ccc; }
.status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
.status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 10px; color: #fff; font-size: 14px; flex-shrink: 0; }
.bg-gray { background-color: #808b96; }
.bg-gray-dark { background-color: #aaa; }
.bg-primary-nav { background-color: #337ab7; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.bg-info { background-color: #3498db; }
.status-info { display: flex; flex-direction: column; }
.status-label { font-size: 10px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
.status-count { font-size: 18px; font-weight: 700; color: #333; line-height: 1; }
.status-link.active .status-label { color: #337ab7; }

.wh-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 4px; min-width: max-content; }
.wh-nav li { margin: 0; }
.wh-nav li a { display: flex; align-items: center; gap: 6px; padding: 6px 14px; background: #f5f5f5; border: 1px solid transparent; border-radius: 20px; text-decoration: none !important; font-size: 12px; color: #666; transition: all 0.2s; white-space: nowrap; }
.wh-nav li a:hover { background: #e8e8e8; }
.wh-nav li a.active { background: #337ab7; color: #fff; border-color: #337ab7; }
.wh-nav li a.active .wh-count { color: #fff; }
.wh-count { font-weight: 700; font-size: 13px; color: #888; }

#review-item-list table thead th { position: sticky; top: 0; background: #f5f5f5; z-index: 1; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {

    // Toggle read more/less untuk note PR
    $(document).on('click', '.toggle-note', function () {
        const cell = $(this).closest('small');
        cell.find('.note-short, .note-full').toggle();
    });
    let currentWh = 'all';
    let currentStatus = 'all';

    const table = $('#pr-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('purchase-requests.index') }}",
            data: function (d) {
                d.status = currentStatus;
                d.warehouse_status = currentWh;
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'checkbox', orderable: false, searchable: false },
            { data: 'pr_info', orderable: false },
            { data: 'item_info', orderable: false },
            { data: 'qty_info', orderable: false, searchable: false },
            { data: 'warehouse_status_badge', orderable: false, searchable: false },
            { data: 'status_badge', orderable: false },
            { data: 'action', orderable: false, searchable: false },
        ],
        pageLength: 10,
    });

    // Warehouse status filter
    $('.wh-filter').on('click', function () {
        $('.wh-filter').removeClass('active');
        $(this).addClass('active');
        currentWh = $(this).data('wh');
        table.ajax.reload();
    });

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload();
    });

    function updateCounts() {
        $.get("{{ route('purchase-requests.index') }}", { get_counts: true }, function (res) {
            const total = (res.Pending||0)+(res.Approved||0)+(res.Partial||0)+(res.Rejected||0)+(res.Hold||0);
            $('#count-all').text(total);
            $('#count-Pending').text(res.Pending || 0);
            $('#count-Approved').text(res.Approved || 0);
            $('#count-Partial').text(res.Partial || 0);
            $('#count-Rejected').text(res.Rejected || 0);
            $('#count-Hold').text(res.Hold || 0);
        });
    }

    table.on('draw', updateCounts);

    // Hapus item
    $(document).on('click', '.btn-delete-item', function () {
        const id   = $(this).data('id');
        const name = $(this).data('name');
        Swal.fire({
            title: 'Hapus item ini?',
            html: '<strong>' + name + '</strong>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/purchase-requests/item') }}/" + id,
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Dihapus', text: res.message, timer: 1200, showConfirmButton: false })
                            .then(() => table.ajax.reload());
                    },
                    error: function (xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
                    }
                });
            }
        });
    });

    // Modal edit item
    $(document).on('click', '.btn-edit-item', function () {
        const btn = $(this);
        const type = btn.data('type');
        $('#edit-item-id').val(btn.data('id'));
        $('#edit-item-type').val(type);
        $('#edit-item-qty').val(btn.data('qty'));
        $('#edit-item-uom').val(btn.data('uom-id'));
        $('#edit-item-supplier').val(btn.data('supplier-id') || '');
        $('#edit-item-date').val(btn.data('required-date') || '');
        $('#edit-item-note').val(btn.data('note') || '');
        $('#edit-item-id-hidden').val(btn.data('item-id') || '');

        // Handle nama barang berdasarkan tipe
        handleEditItemType(type, btn.data('name'), btn.data('item-id'));

        $('#editItemModal').modal('show');
    });

    const searchUrl = "{{ route('purchase-requests.search-items') }}";

    function handleEditItemType(type, currentName, currentId) {
        const sel = $('#edit-item-select2');
        const txt = $('#edit-item-name');

        if (sel.data('select2')) sel.select2('destroy');

        if (type === 'INGREDIENT' || type === 'PACKAGING') {
            txt.hide().prop('required', false);
            sel.show();

            sel.select2({
                placeholder: type === 'INGREDIENT' ? 'Cari bahan baku...' : 'Cari kemasan...',
                allowClear: true,
                dropdownParent: $('#editItemModal'),
                minimumInputLength: 0,
                ajax: {
                    url: searchUrl,
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ type: type, q: params.term || '' }),
                    processResults: data => ({ results: data.results })
                }
            });

            // Pre-fill nilai yang sudah ada
            if (currentId && currentName) {
                const opt = new Option(currentName, currentId, true, true);
                sel.append(opt).trigger('change');
            }

            sel.on('select2:select', function (e) {
                txt.val(e.params.data.text);
                $('#edit-item-id-hidden').val(e.params.data.id);
            }).on('select2:clear', function () {
                txt.val('');
                $('#edit-item-id-hidden').val('');
            });
        } else {
            sel.hide().val(null);
            txt.show().prop('required', true).val(currentName || '');
        }
    }

    // Saat ganti tipe di modal
    $('#edit-item-type').on('change', function () {
        handleEditItemType($(this).val(), '', '');
    });

    $('#edit-item-form').on('submit', function (e) {
        e.preventDefault();
        const id  = $('#edit-item-id').val();
        const type = $('#edit-item-type').val();

        // Sync nama dari select2 ke item_name
        if (type === 'INGREDIENT' || type === 'PACKAGING') {
            const sel = $('#edit-item-select2');
            const opt = sel.find('option:selected');
            if (opt.val()) {
                $('#edit-item-name').val(opt.text()).prop('disabled', false);
                $('#edit-item-id-hidden').val(opt.val());
            }
            $('#edit-item-name').prop('disabled', false);
        }

        const btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "{{ url('portal/purchase-requests/item') }}/" + id,
            type: 'POST',
            data: $(this).serialize() + '&_method=PUT',
            success: function (res) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                $('#editItemModal').modal('hide');
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false })
                    .then(() => table.ajax.reload());
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                let msg = xhr.responseJSON?.message || 'Terjadi kesalahan';
                if (xhr.responseJSON?.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                Swal.fire({ icon: 'error', title: 'Error', html: msg });
            }
        });
    });

    // Helper untuk escape HTML
    function e(str) {
        return $('<div>').text(str).html();
    }

    // ============================================================
    // CHECKBOX SELECT ALL (hanya Pending) & REVIEW SELECTED
    // ============================================================
    const selectedItems = new Set();

    function updateSelectedButton() {
        const count = selectedItems.size;
        $('#selected-count').text(count);
        $('#review-selected-btn').toggle(count > 0);
    }

    // Sync visible checkboxes with selectedItems set on draw
    function syncCheckboxes() {
        $('.item-checkbox').each(function () {
            const id = $(this).val();
            $(this).prop('checked', selectedItems.has(id));
        });
        // Update #select-all state: checked if all visible pending checkboxes are checked
        const visible = $('.item-checkbox').length;
        const checked = $('.item-checkbox:checked').length;
        $('#select-all').prop('checked', visible > 0 && visible === checked);
    }

    // Handle individual checkbox changes (delegated because table redraws)
    $(document).on('change', '.item-checkbox', function () {
        const id = $(this).val();
        if ($(this).is(':checked')) {
            selectedItems.add(id);
        } else {
            selectedItems.delete(id);
            $('#select-all').prop('checked', false);
        }
        updateSelectedButton();
    });

    // Select all / deselect all — fetch ALL pending IDs from server (cross-page)
    $('#select-all').on('change', function () {
        if (currentStatus !== 'all' && currentStatus !== 'Pending') {
            $(this).prop('checked', false);
            return;
        }
        const isChecked = $(this).is(':checked');
        if (isChecked) {
            const $cb = $(this);
            $cb.prop('disabled', true).after(' <i class="fa fa-spinner fa-spin text-primary" id="select-all-spinner"></i>');
            $.get("{{ route('purchase-requests.pending-ids') }}", function (res) {
                res.ids.forEach(function (id) {
                    selectedItems.add(String(id));
                });
                $('.item-checkbox').prop('checked', true);
                updateSelectedButton();
            }).always(function () {
                $cb.prop('disabled', false);
                $('#select-all-spinner').remove();
            });
        } else {
            selectedItems.clear();
            $('.item-checkbox').prop('checked', false);
            updateSelectedButton();
        }
    });

    // On table draw: sync checkboxes, keep selectedItems intact (cross-page selection)
    table.on('draw', function () {
        syncCheckboxes();
    });

    // Review selected button — fetch item details and show list
    $('#review-selected-btn').on('click', function () {
        const ids = Array.from(selectedItems);
        const $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memuat...');

        $('#review-item-ids').val(JSON.stringify(ids));
        $('#review-item-id').val('');
        $('#modal-item-name').text(ids.length + ' item terpilih');
        $('#review-status').val('');
        $('#review-qty-approved').val('');
        $('#review-qty-requested').text('-');
        $('#review-qty-max').text('-');
        $('#qty-approved-group').hide();
        $('#review-note').val('');

        // Show loading, hide list
        $('#review-loading').show();
        $('#review-item-list').hide();
        $('#reviewModal').modal('show');

        // Fetch item details
        $.get("{{ route('purchase-requests.selected-items-detail') }}", { item_ids: ids }, function (res) {
            const tbody = $('#review-item-list-body');
            tbody.empty();
            const suppliers = res.suppliers || [];
            res.items.forEach(function (item, i) {
                let supplierOpts = '<option value="">-- Pilih Supplier --</option>';
                suppliers.forEach(function (s) {
                    const sel = String(s.id) === String(item.supplier_id) ? ' selected' : '';
                    supplierOpts += '<option value="' + s.id + '"' + sel + '>' + e(s.text) + '</option>';
                });
                tbody.append(
                    '<tr data-item-id="' + item.id + '">' +
                        '<td><input type="checkbox" class="review-item-cb" checked value="' + item.id + '"></td>' +
                        '<td>' + (i + 1) + '</td>' +
                        '<td>' + item.request_number + '</td>' +
                        '<td><strong>' + e(item.item_name) + '</strong><br><small class="text-muted">' + item.item_type_label + '</small></td>' +
                        '<td><select class="form-control input-sm review-supplier" data-item-id="' + item.id + '">' + supplierOpts + '</select></td>' +
                        '<td><input type="number" class="form-control input-sm review-qty" value="' + item.quantity + '" min="0.0001" step="any" style="width:100px"></td>' +
                        '<td>' + item.uom_symbol + '</td>' +
                        '<td>' + item.required_date + '</td>' +
                    '</tr>'
                );
            });
            // Init Select2 on supplier dropdowns
            $('.review-supplier').select2({
                placeholder: '-- Pilih Supplier --',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#reviewModal'),
            });
            $('#review-multi-count').text(ids.length + ' item akan direview dengan status yang sama.');
            $('#review-loading').hide();
            $('#review-item-list').show();
        }).fail(function () {
            $('#review-loading').hide();
            $('#review-item-list').hide();
            Swal.fire('Error', 'Gagal memuat detail item.', 'error');
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> Review Terpilih (' + ids.length + ')');
        });
    });

    // Select all / deselect all in modal review list
    $(document).on('change', '#select-all-review', function () {
        $('.review-item-cb').prop('checked', $(this).is(':checked'));
    });

    $(document).on('change', '.review-item-cb', function () {
        const visible = $('.review-item-cb').length;
        const checked = $('.review-item-cb:checked').length;
        $('#select-all-review').prop('checked', visible > 0 && visible === checked);
    });

    // Modal review - single item
    $(document).on('click', '.btn-review', function () {
        const btn = $(this);
        $('#review-item-ids').val('');
        $('#review-multi-info').hide();
        $('#review-item-list').hide();
        $('#review-loading').hide();
        $('#review-item-id').val(btn.data('id'));
        $('#modal-item-name').text(btn.data('name'));
        $('#review-status').val(btn.data('status') || '');
        $('#review-qty-approved').val(btn.data('qty-approved') || btn.data('qty'));
        $('#review-qty-requested').text(btn.data('qty'));
        $('#review-qty-max').text(btn.data('qty'));
        $('#review-note').val(btn.data('note') || '');

        const st = btn.data('status');
        $('#qty-approved-group').toggle(st === 'Partial');

        $('#reviewModal').modal('show');
    });

    $('#review-status').on('change', function () {
        $('#qty-approved-group').toggle($(this).val() === 'Partial');
    });

    $('#review-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#review-submit-btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        const isBatch = $('#review-item-list').is(':visible');
        let url, data;

        if (isBatch) {
            // Batch review — collect per-item data from modal table
            const items = [];
            $('#review-item-list-body tr').each(function () {
                const $cb = $(this).find('.review-item-cb');
                if (!$cb.is(':checked')) return;
                const itemData = {
                    id: $cb.val(),
                };
                const supplierVal = $(this).find('.review-supplier').val();
                if (supplierVal) itemData.supplier_id = supplierVal;
                const qtyVal = $(this).find('.review-qty').val();
                if (qtyVal) itemData.quantity = qtyVal;
                items.push(itemData);
            });
            url = "{{ route('purchase-requests.review-selected') }}";
            data = {
                _token: "{{ csrf_token() }}",
                items: items,
                item_status: $('#review-status').val(),
                qty_approved: $('#review-qty-approved').val(),
                approval_note: $('#review-note').val(),
            };
        } else {
            // Single item review
            const id = $('#review-item-id').val();
            url = "{{ url('portal/purchase-requests/review-item') }}/" + id;
            data = $(this).serialize();
        }

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (res) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Review');
                $('#reviewModal').modal('hide');
                selectedItems.clear();
                updateSelectedButton();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false })
                    .then(() => table.ajax.reload());
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Review');
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // ============================================================
    // WAREHOUSE CHECK
    // ============================================================
    $(document).on('click', '.btn-warehouse-check', function () {
        const btn = $(this);
        $('#wh-item-id').val(btn.data('id'));
        $('#wh-item-name').text(btn.data('name'));
        $('#wh-status').val('');
        $('#wh-note').val('');
        $('#warehouseCheckModal').modal('show');
    });

    $('#warehouse-check-form').on('submit', function (e) {
        e.preventDefault();
        const id = $('#wh-item-id').val();
        const btn = $('#wh-submit-btn');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "{{ url('portal/purchase-requests/warehouse-check') }}/" + id,
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                $('#warehouseCheckModal').modal('hide');
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false })
                    .then(() => table.ajax.reload());
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

});
</script>
@endpush