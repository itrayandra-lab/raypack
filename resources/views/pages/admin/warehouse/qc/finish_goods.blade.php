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
    .bg-success { background-color: #27ae60; }
    .bg-danger { background-color: #e74c3c; }
    .bg-warning { background-color: #f0ad4e; }
    .bg-info { background-color: #5bc0de; }
    .status-info { display: flex; flex-direction: column; }
    .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
    .dt-top { margin-bottom: 10px; }
    .dt-top > div { display: flex; align-items: center; }
    #fg-qc-table_filter { display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin: 0; width: 100%; }
    #fg-qc-table_filter label { margin: 0; font-weight: normal; }
    .dt-bottom { margin-top: 10px; }
    .dt-bottom > div { display: flex; align-items: center; min-height: 34px; }
    .dt-bottom > div:first-child { justify-content: flex-start; }
    .dt-bottom > div:nth-child(2) { justify-content: center; }
    .dt-bottom > div:last-child { justify-content: flex-end; }
    #fg-qc-table_length label { margin: 0; font-weight: normal; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
    #fg-qc-table_length select { width: auto; display: inline-block; margin: 0; }
    #fg-qc-table_paginate .pagination { margin: 0; vertical-align: middle; }
</style>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h3 class="panel-title" style="margin:0;">{{ $page }}</h3></div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
                @endif
                @php
                    $cards = [
                        ['semua', 'semua', 'bg-gray', 'fa-list', 'SEMUA'],
                        ['Draft', 'draft', 'bg-gray', 'fa-pencil', 'DRAFT'],
                        ['Check QC', 'check_qc', 'bg-warning', 'fa-clock-o', 'CHECK QC'],
                        ['Karantina', 'karantina', 'bg-info', 'fa-exclamation-triangle', 'KARANTINA'],
                        ['Release', 'release', 'bg-success', 'fa-check', 'RELEASE'],
                        ['Tolak', 'tolak', 'bg-danger', 'fa-times', 'TOLAK'],
                    ];
                @endphp
                <div class="status-nav-wrapper" style="margin-bottom:10px;">
                    <ul class="status-nav">
                        @foreach($cards as [$val, $key, $bg, $icon, $label])
                        <li class="status-item">
                            <a href="{{ route('warehouse.qc.produk-jadi', ['status_filter' => $val]) }}" class="status-link {{ $statusFilter === $val ? 'active' : '' }}" data-status="{{ $val }}">
                                <span class="status-icon {{ $bg }}"><i class="fa {{ $icon }}"></i></span>
                                <div class="status-info"><span class="status-label">{{ $label }}</span><span class="status-count">{{ $statusCounts[$key] }}</span></div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
                <div class="table-responsive">
                    <table id="fg-qc-table" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th style="width:140px;">QC / Batch</th>
                                <th style="width:30%;">Produk</th>
                                <th>No BPOM</th>
                                <th style="width:170px;">Tanggal / Checker</th>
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
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    let currentStatus = '{{ $statusFilter }}';
    const table = $('#fg-qc-table').DataTable({
        processing: true,
        serverSide: true,
        dom: '<"row dt-top"<"col-sm-6 dt-top-left"><"col-sm-6"f>>rt<"row dt-bottom"<"col-sm-4"i><"col-sm-4"l><"col-sm-4"p>>',
        ajax: {
            url: '{{ route('warehouse.qc.produk-jadi') }}',
            data: function (d) { d.status_filter = currentStatus; }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'qc_info', name: 'qc_info', orderable: false },
            { data: 'produk', name: 'produk', orderable: false },
            { data: 'no_bpom', name: 'no_bpom', orderable: false },
            { data: 'tgl', name: 'tgl', orderable: false, searchable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data.",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            search: "Cari:",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    $('.status-link').on('click', function (e) {
        e.preventDefault();
        $('.status-link').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        const url = new URL(window.location.href);
        url.searchParams.set('status_filter', currentStatus);
        window.history.replaceState({}, '', url);
        table.ajax.reload();
    });
});
</script>
@endpush
