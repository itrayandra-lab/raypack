@extends('layouts.admin.app')
@section('title', 'MCP Akses')

@section('content')

@cannot('view mcp access')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>MCP Akses</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">MCP Akses</h3>
            </div>
            <div class="panel-body">
                <ul class="nav nav-tabs mcp-nav-tabs" role="tablist" style="margin-bottom:15px;">
                    <li role="presentation" class="active">
                        <a href="#mcp-tab-akses" aria-controls="mcp-tab-akses" role="tab" data-toggle="tab">
                            <i class="fa fa-key"></i> Daftar Akses
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#mcp-tab-aktivitas" aria-controls="mcp-tab-aktivitas" role="tab" data-toggle="tab">
                            <i class="fa fa-history"></i> Aktivitas
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="mcp-tab-akses">
                        <div class="status-nav-wrapper" style="margin-bottom:15px;">
                            <ul class="status-nav">
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                        <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                        <div class="status-info"><span class="status-label">Semua</span><span class="status-count" id="count-all">{{ $totalCount }}</span></div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="aktif">
                                        <span class="status-icon bg-success"><i class="fa fa-check"></i></span>
                                        <div class="status-info"><span class="status-label">Aktif</span><span class="status-count" id="count-aktif">{{ $statusCounts['aktif'] }}</span></div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="kedaluwarsa">
                                        <span class="status-icon bg-warning"><i class="fa fa-clock-o"></i></span>
                                        <div class="status-info"><span class="status-label">Kedaluwarsa</span><span class="status-count" id="count-kedaluwarsa">{{ $statusCounts['kedaluwarsa'] }}</span></div>
                                    </a>
                                </li>
                                <li class="status-item">
                                    <a href="javascript:void(0)" class="status-link status-filter" data-status="dicabut">
                                        <span class="status-icon bg-danger"><i class="fa fa-times"></i></span>
                                        <div class="status-info"><span class="status-label">Dicabut</span><span class="status-count" id="count-dicabut">{{ $statusCounts['dicabut'] }}</span></div>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <table id="mcp-access-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Pengguna</th>
                                    <th>Client MCP</th>
                                    <th>Nama Token</th>
                                    <th>Scope</th>
                                    <th>Status</th>
                                    <th>Dibuat Pada</th>
                                    <th>Kedaluwarsa</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                    <div role="tabpanel" class="tab-pane" id="mcp-tab-aktivitas">
                        <p class="text-muted" style="margin-bottom:12px;">
                            <i class="fa fa-info-circle"></i> Ringkasan pemanggilan tool MCP per pengguna, dihitung dari log audit.
                        </p>
                        <table id="mcp-activity-table" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Pengguna</th>
                                    <th>Email</th>
                                    <th>Total Call</th>
                                    <th>Tool yang Dipakai</th>
                                    <th>Klien MCP</th>
                                    <th>Terakhir Dipakai</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('styles')
<style>
    .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
    .status-item { flex: 1; }
    .status-link {
        display: flex; align-items: center; padding: 10px 15px; background: #fff;
        border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important;
        transition: all 0.2s ease-in-out;
    }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
    .status-icon {
        width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center;
        justify-content: center; margin-right: 12px; color: #fff; font-size: 14px;
    }
    .bg-gray { background-color: #808b96; }
    .bg-success { background-color: #27ae60; }
    .bg-warning { background-color: #f39c12; }
    .bg-danger { background-color: #e74c3c; }
    .status-info { display: flex; flex-direction: column; }
    .status-label {
        font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase;
        line-height: 1; margin-bottom: 4px;
    }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
    .mcp-nav-tabs { border-bottom: 1px solid #ddd; }
    .mcp-nav-tabs > li > a { font-weight: 600; color: #555; }
    .mcp-nav-tabs > li.active > a,
    .mcp-nav-tabs > li.active > a:hover,
    .mcp-nav-tabs > li.active > a:focus { color: #337ab7; }
    .mcp-tool-badge {
        display: inline-block; margin: 2px 3px 2px 0; font-size: 11px;
        font-weight: normal; line-height: 1.4; padding: 3px 6px;
    }
    #mcp-activity-table td { vertical-align: top; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function () {
    @can('view mcp access')
    var currentStatus = 'all';

    var table = $('#mcp-access-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('mcp-access.index') }}',
            data: function (d) {
                d.status = currentStatus === 'all' ? '' : currentStatus;
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'user', name: 'user_name', orderable: false, searchable: false },
            { data: 'client', name: 'client_name', orderable: false, searchable: false },
            { data: 'token_name', name: 'name', searchable: false },
            { data: 'scopes', name: 'scopes', orderable: false, searchable: false },
            { data: 'status', name: 'revoked', orderable: false, searchable: false },
            { data: 'created_at', name: 'created_at', searchable: false },
            { data: 'expires_at', name: 'expires_at', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[6, 'desc']]
    });

    $('.status-filter').on('click', function () {
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        table.ajax.reload(null, false);
    });

    var activityTable = null;
    var activityLoaded = false;

    $('a[href="#mcp-tab-aktivitas"]').on('shown.bs.tab', function () {
        if (activityLoaded) {
            return;
        }
        activityLoaded = true;

        activityTable = $('#mcp-activity-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            scrollX: true,
            ajax: {
                url: '{{ route('mcp-access.activity') }}',
                error: function (xhr) {
                    Swal.fire('Gagal!', 'Tidak bisa memuat aktivitas MCP (HTTP ' + xhr.status + ').', 'error');
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'user_name', name: 'user_name', orderable: false, searchable: false },
                { data: 'user_email', name: 'user_email', orderable: false, searchable: false },
                { data: 'total', name: 'total', searchable: false },
                { data: 'tools', name: 'tools', orderable: false, searchable: false },
                { data: 'client', name: 'client', orderable: false, searchable: false },
                { data: 'last_call', name: 'last_call', orderable: false, searchable: false }
            ],
            order: [[3, 'desc']]
        });
    });

    $(document).on('click', '.btn-revoke-mcp', function () {
        var btn = this;
        var original = btn.innerHTML;
        var url = btn.dataset.url;
        var nama = btn.dataset.nama || 'koneksi ini';

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Koneksi "' + nama + '" akan dicabut dan tidak dapat digunakan kembali.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, cabut!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (! result.isConfirmed) {
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                if (! response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                if (data.counts) {
                    $('#count-aktif').text(data.counts.aktif);
                    $('#count-kedaluwarsa').text(data.counts.kedaluwarsa);
                    $('#count-dicabut').text(data.counts.dicabut);
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Koneksi berhasil dicabut',
                    showConfirmButton: false,
                    timer: 1500
                });

                table.ajax.reload(null, false);
            })
            .catch(function () {
                Swal.fire('Gagal!', 'Tidak bisa mencabut koneksi. Coba lagi.', 'error');
            })
            .finally(function () {
                if (document.body.contains(btn)) {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            });
        });
    });
    @endcan
});
</script>
@endpush
