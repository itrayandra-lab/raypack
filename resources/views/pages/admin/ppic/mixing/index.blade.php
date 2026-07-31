@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row" style="margin-bottom:15px;">
    <div class="col-md-12">
        <div class="status-filter-container">
            <div class="status-nav-wrapper">
                <ul class="status-nav">
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'all']) }}" class="status-link {{ $statusFilter === 'all' ? 'active' : '' }}" data-status="all">
                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                            <div class="status-info">
                                <span class="status-label">Semua</span>
                                <span class="status-count">{{ $statusCounts['all'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'draft']) }}" class="status-link {{ $statusFilter === 'draft' ? 'active' : '' }}" data-status="draft">
                            <span class="status-icon bg-gray-dark"><i class="fa fa-file-o"></i></span>
                            <div class="status-info">
                                <span class="status-label">Draft</span>
                                <span class="status-count">{{ $statusCounts['draft'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'proses']) }}" class="status-link {{ $statusFilter === 'proses' ? 'active' : '' }}" data-status="proses">
                            <span class="status-icon bg-warning"><i class="fa fa-spinner"></i></span>
                            <div class="status-info">
                                <span class="status-label">Diproses</span>
                                <span class="status-count">{{ $statusCounts['proses'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'pending']) }}" class="status-link {{ $statusFilter === 'pending' ? 'active' : '' }}" data-status="pending">
                            <span class="status-icon bg-info"><i class="fa fa-pause"></i></span>
                            <div class="status-info">
                                <span class="status-label">Ditunda</span>
                                <span class="status-count">{{ $statusCounts['pending'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'check_qc']) }}" class="status-link {{ $statusFilter === 'check_qc' ? 'active' : '' }}" data-status="check_qc">
                            <span class="status-icon bg-primary"><i class="fa fa-flask"></i></span>
                            <div class="status-info">
                                <span class="status-label">Menunggu QC</span>
                                <span class="status-count">{{ $statusCounts['check_qc'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'revisi']) }}" class="status-link {{ $statusFilter === 'revisi' ? 'active' : '' }}" data-status="revisi">
                            <span class="status-icon bg-warning"><i class="fa fa-repeat"></i></span>
                            <div class="status-info">
                                <span class="status-label">Revisi</span>
                                <span class="status-count">{{ $statusCounts['revisi'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'diterima']) }}" class="status-link {{ $statusFilter === 'diterima' ? 'active' : '' }}" data-status="diterima">
                            <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                            <div class="status-info">
                                <span class="status-label">Diterima</span>
                                <span class="status-count">{{ $statusCounts['diterima'] }}</span>
                            </div>
                        </a>
                    </li>
                    <li class="status-item">
                        <a href="{{ route('ppic.mixing.index', ['status' => 'ditolak']) }}" class="status-link {{ $statusFilter === 'ditolak' ? 'active' : '' }}" data-status="ditolak">
                            <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                            <div class="status-info">
                                <span class="status-label">Ditolak</span>
                                <span class="status-count">{{ $statusCounts['ditolak'] }}</span>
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
                <h3 class="panel-title">{{ $page }}</h3>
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
                    <table id="mixing-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>Batch / Produksi</th>
                                <th>Produk</th>
                                <th>Waktu Pengerjaan</th>
                                <th>Operator</th>
                                <th>Status Mixing</th>
                                <th style="width:140px;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Modal Kirim Ruahan --}}
<div class="modal fade" id="modalKirimRuahan" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="" id="formKirimRuahan">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Kirim Ruahan ke Gudang</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-xs-6">
                            <div class="form-group">
                                <label>Batch Number</label>
                                <p class="form-control-static"><strong id="batchNoDisplay">-</strong></p>
                            </div>
                        </div>
                        <div class="col-xs-6">
                            <div class="form-group">
                                <label>Produk</label>
                                <p class="form-control-static" id="produkDisplay">-</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6">
                            <div class="form-group">
                                <label>Tanggal Kadaluarsa</label>
                                <p class="form-control-static" id="expiredDisplay">-</p>
                            </div>
                        </div>
                    </div>
                    <hr style="margin-top:5px;margin-bottom:12px;">
                    <div class="row">
                        <div class="col-xs-8">
                            <div class="form-group">
                                <label>Berat Aktual <span style="color:red;">*</span></label>
                                <input type="text" name="berat_ruahan_aktual" class="form-control" placeholder="Masukkan berat" required style="text-align:right;">
                            </div>
                        </div>
                        <div class="col-xs-4">
                            <div class="form-group">
                                <label>Satuan <span style="color:red;">*</span></label>
                                <select name="uom_id" class="form-control" required>
                                    @foreach(\App\Models\Uom::whereIn('symbol', ['gr','kg'])->orderBy('id')->get() as $u)
                                        <option value="{{ $u->id }}" {{ $u->symbol === 'gr' ? 'selected' : '' }}>{{ $u->symbol }} ({{ $u->name }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Masuk</label>
                        <input type="date" name="date_in" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Catatan (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Kirim ke Gudang</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .status-nav-wrapper {
        overflow-x: auto;
        padding-bottom: 10px;
    }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
        gap: 12px;
        min-width: max-content;
    }
    .status-item { flex: 1; }
    .status-link {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        text-decoration: none !important;
        transition: all 0.2s ease-in-out;
    }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active {
        border-color: #337ab7;
        background: #f4f8fb;
        border-width: 2px;
    }
    .status-icon {
        width: 32px; height: 32px; border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        margin-right: 12px; color: #fff; font-size: 14px;
    }
    .bg-gray { background-color: #808b96; }
    .bg-gray-dark { background-color: #5d6d7e; }
    .bg-info { background-color: #3498db; }
    .bg-warning { background-color: #f39c12; }
    .bg-primary { background-color: #337ab7; }
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .status-info { display: flex; flex-direction: column; }
    .status-label {
        font-size: 11px; color: #888; font-weight: 600;
        text-transform: uppercase; line-height: 1; margin-bottom: 4px;
    }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = '{{ $statusFilter }}';

    const table = $('#mixing-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('ppic.mixing.index') }}',
            data: function (d) {
                d.status = currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch_produksi', name: 'batch_produksi', orderable: false },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'waktu_pengerjaan', name: 'waktu_pengerjaan', orderable: false, searchable: false },
            { data: 'operator', name: 'operator', orderable: false, searchable: false },
            { data: 'status_mixing', name: 'status_mixing', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data mixing.",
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

    $(document).on('click', '.kirim-ruahan-btn', function (e) {
        e.preventDefault();
        var itemId = $(this).data('item-id');
        var batch = $(this).data('batch');
        var produk = $(this).data('produk');
        var expired = $(this).data('expired');
        var url = '{{ route("ppic.mixing.kirim-gudang-ruahan", "__ID__") }}'.replace('__ID__', itemId);
        $('#batchNoDisplay').text(batch);
        $('#produkDisplay').text(produk);
        $('#expiredDisplay').text(expired);
        $('#formKirimRuahan').attr('action', url);
        $('#modalKirimRuahan').modal('show');
    });

    $('#formKirimRuahan').on('submit', function (e) {
        e.preventDefault();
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
                $('#modalKirimRuahan').modal('hide');
                form[0].reset();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Berhasil dikirim ke Gudang Ruahan', showConfirmButton: false, timer: 2000 });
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
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Kirim ke Gudang');
            }
        });
    });
});
</script>
@endpush