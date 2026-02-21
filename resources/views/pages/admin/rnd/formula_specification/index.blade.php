@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view formula specifications')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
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
        <div class="row">
            <div class="col-md-3">
                <div class="panel panel-primary">
                    <div class="panel-body text-center">
                        <h3 class="text-primary">{{ $stats['total_count'] }}</h3>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-secondary">
                    <div class="panel-body text-center">
                        <h3 class="text-muted">{{ $stats['no_specification_count'] }}</h3>
                        <p class="mb-0">Belum Dikerjakan</p>
                    </div>
                </div>
            </div>
            @php
                $colors = [
                    'PENDING' => 'info',
                    'PROCESS' => 'warning',
                    'REVISION' => 'warning',
                    'FINISH' => 'success',
                    'CANCEL' => 'danger',
                    'CANCELED' => 'danger'
                ];
            @endphp
            @foreach($statusOptions as $code => $label)
            <div class="col-md-2">
                <div class="panel panel-{{ $colors[strtoupper($code)] ?? 'secondary' }}">
                    <div class="panel-body text-center">
                        <h3 class="text-{{ $colors[strtoupper($code)] ?? 'muted' }}">{{ $stats[strtolower($code) . '_count'] ?? 0 }}</h3>
                        <p class="mb-0">{{ $label->name ?? $label }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="status-filter-container">
                            <div class="status-nav-wrapper">
                                <ul class="status-nav">
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter active" data-status="all">
                                            <span class="status-icon bg-gray"><i class="fa fa-list"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Semua</span>
                                                <span class="status-count">{{ $totalCount }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="no_specification">
                                            <span class="status-icon bg-info"><i class="fa fa-file-o"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">Belum Dikerjakan</span>
                                                <span class="status-count">{{ $statusCounts['no_specification'] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    @php
                                        $iconColors = [
                                            'PENDING' => 'info',
                                            'PROCESS' => 'warning',
                                            'REVISION' => 'warning',
                                            'FINISH' => 'success',
                                            'CANCEL' => 'danger',
                                            'CANCELED' => 'danger'
                                        ];
                                        $icons = [
                                            'PENDING' => 'clock-o',
                                            'PROCESS' => 'cog',
                                            'REVISION' => 'cog',
                                            'FINISH' => 'check',
                                            'CANCEL' => 'times',
                                            'CANCELED' => 'times'
                                        ];
                                    @endphp
                                    @foreach($statusOptions as $code => $label)
                                    <li class="status-item">
                                        <a href="javascript:void(0)" class="status-link status-filter" data-status="{{ $code }}">
                                            <span class="status-icon bg-{{ $iconColors[strtoupper($code)] ?? 'gray' }}"><i class="fa fa-{{ $icons[strtoupper($code)] ?? 'circle' }}"></i></span>
                                            <div class="status-info">
                                                <span class="status-label">{{ $label->name ?? $label }}</span>
                                                <span class="status-count">{{ $statusCounts[strtolower($code)] ?? 0 }}</span>
                                            </div>
                                        </a>
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <table id="specifications-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Formulasi & Produk</th>
                            <th>Tim</th>
                            <th>Status Spesifikasi</th>
                            <th>Keterangan</th>
                            <th>Tanggal</th>
                            @if(auth()->user()->can('view formula specifications') || auth()->user()->can('edit formula specifications') || auth()->user()->can('delete formula specifications') || auth()->user()->can('create formula specifications'))
                            <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot

@endsection

@push('styles')
<style>
.status-nav-wrapper {
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 10px;
}
.status-nav-wrapper::-webkit-scrollbar {
    display: none;
}
.status-nav {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 12px;
    min-width: max-content;
}
.status-item {
    flex: 1;
}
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
.status-link:hover {
    background: #fcfcfc;
    border-color: #ccc;
}
.status-link.active {
    border-color: #337ab7;
    background: #f4f8fb;
    border-width: 2px;
}
.status-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: #fff;
    font-size: 14px;
}
.bg-gray { background-color: #808b96; }
.bg-info { background-color: #3498db; }
.bg-secondary { background-color: #95a5a6; }
.bg-warning { background-color: #f39c12; }
.bg-success { background-color: #27ae60; }
.bg-danger { background-color: #e74c3c; }
.status-info {
    display: flex;
    flex-direction: column;
}
.status-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 4px;
}
.status-count {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.status-link.active .status-label {
    color: #337ab7;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @if(auth()->user()->can('view formula specifications'))
    let currentStatusFilter = 'all';
    
    const table = $('#specifications-table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: "{{ route('formula-specifications.index') }}",
            data: function(d) {
                d.status_filter = currentStatusFilter;
            },
            error: function(xhr, error, code) {
                console.log('Ajax error:', xhr.responseText);
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, width: '5%'},
            {data: 'formula_info', name: 'formula_info', orderable: false, width: '20%'},
            {data: 'team_info', name: 'team_info', orderable: false, width: '15%'},
            {data: 'specification_status', name: 'specification_status', orderable: false, width: '15%'},
            {data: 'notes', name: 'notes', orderable: false, width: '25%'},
            {data: 'created_date', name: 'created_at', width: '10%'},
            @if(auth()->user()->can('view formula specifications') || auth()->user()->can('edit formula specifications') || auth()->user()->can('delete formula specifications') || auth()->user()->can('create formula specifications'))
            {data: 'action', name: 'action', orderable: false, searchable: false, width: '10%'}
            @endif
        ],
        order: [[6, 'desc']],
        pageLength: 25,
        language: {
            url: "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        }
    });

    $('.status-filter').on('click', function() {
        const status = $(this).data('status');
        $('.status-filter').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = status;
        table.ajax.reload();
    });

    function updateStatusCounts() {
        $.ajax({
            url: "{{ route('formula-specifications.status-counts') }}",
            method: 'GET',
            success: function(response) {
                $('.status-filter[data-status="all"] .status-count').text(response.total);
                $('.status-filter[data-status="no_specification"] .status-count').text(response.counts.no_specification || 0);
                
                Object.keys(response.counts).forEach(function(key) {
                    if (key !== 'no_specification') {
                        $('.status-filter[data-status="' + key.toUpperCase() + '"] .status-count').text(response.counts[key] || 0);
                    }
                });
            }
        });
    }

    $(document).on('click', '.delete-specification', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        if (confirm('Apakah Anda yakin ingin menghapus spesifikasi ini?')) {
            $.ajax({
                url: `/portal/formula-specifications/${id}`,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    table.ajax.reload();
                    updateStatusCounts();
                    alert(response.message);
                },
                error: function(xhr) {
                    alert('Terjadi kesalahan saat menghapus data');
                }
            });
        }
    });

    updateStatusCounts();
    
    setInterval(function() {
        updateStatusCounts();
    }, 30000);
    
    // Read More / Read Less functionality
    $(document).on('click', '.read-more-link', function(e) {
        e.preventDefault();
        const container = $(this).closest('.note-container');
        const shortNote = container.find('.note-short');
        const fullNote = container.find('.note-full');
        
        if (fullNote.is(':visible')) {
            fullNote.hide();
            shortNote.show();
            $(this).text('Read More');
        } else {
            shortNote.hide();
            fullNote.show();
            $(this).text('Read Less');
        }
    });
    @endif
});
</script>
@endpush