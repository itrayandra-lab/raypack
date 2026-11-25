@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    // [kunci, kelas warna, ikon, label]
    $cards = [
        'draft' => ['bg-gray', 'fa-pencil', 'DRAFT'],
        'sudah' => ['bg-success', 'fa-check', 'SUDAH ADA COA'],
        'semua' => ['bg-info', 'fa-list', 'SEMUA'],
    ];
@endphp
<style>
    .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; }
    .status-nav-wrapper::-webkit-scrollbar { display: none; }
    .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
    .status-item { flex: 1; }
    .status-link { display: flex; align-items: center; padding: 10px 15px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s ease-in-out; cursor: pointer; }
    .status-link:hover { background: #fcfcfc; border-color: #ccc; }
    .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
    .status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 12px; color: #fff; font-size: 14px; }
    .bg-gray { background-color: #808b96; }
    .bg-success { background-color: #27ae60; }
    .bg-info { background-color: #5bc0de; }
    .status-info { display: flex; flex-direction: column; }
    .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
    .status-link.active .status-label { color: #337ab7; }
    .table-responsive { overflow-x: visible; }
    .table-responsive .dropdown-menu { position: absolute !important; }
</style>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="status-nav-wrapper" style="margin-bottom:10px;">
                    <ul class="status-nav" id="coa-cards">
                        @foreach($cards as $key => [$bg, $icon, $label])
                        <li class="status-item">
                            <a href="#" class="status-link {{ $key === 'draft' ? 'active' : '' }}" data-status="{{ $key }}">
                                <span class="status-icon {{ $bg }}"><i class="fa {{ $icon }}"></i></span>
                                <div class="status-info"><span class="status-label">{{ $label }}</span><span class="status-count" id="count-{{ $key }}">{{ $counts[$key] ?? 0 }}</span></div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <label style="margin:0; font-weight:normal; display:inline-flex; align-items:center; gap:5px; white-space:nowrap;">
                        Tampilkan
                        <select id="coa-length" class="form-control input-sm" style="width:auto;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        data
                    </label>

                    <div class="input-group input-group-sm" style="max-width:360px;">
                        <input type="text" id="coa-search" class="form-control" placeholder="Cari no. batch, brand, produk, QC...">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-default" id="coa-search-btn"><i class="fa fa-search"></i></button>
                        </span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="coa-table" class="table table-bordered table-striped table-hover" style="width:100%;">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>No. Batch</th>
                                <th>Brand</th>
                                <th>Nama Produk</th>
                                <th>QC (Checking Ruahan)</th>
                                <th style="width:130px;">Status</th>
                                <th style="width:140px;">Aksi</th>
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
    let currentStatus = 'draft';

    const table = $('#coa-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('qc.coa-finished-goods.index') }}',
            data: function (d) { d.status = currentStatus; }
        },
        dom: 'rtip',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'batch', name: 'batch_no' },
            { data: 'brand', name: 'brand_name' },
            { data: 'product', name: 'product_name' },
            { data: 'qc', name: 'qc', orderable: false },
            { data: 'status_label', name: 'status_label', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-nowrap' },
        ],
        order: [],
        language: {
            processing: "Memproses...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada batch pada filter ini.",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        }
    });

    // Card filter status COA + angka card ikut data terbaru dari server
    $('#coa-cards').on('click', '.status-link', function (e) {
        e.preventDefault();
        currentStatus = this.dataset.status;
        $('#coa-cards .status-link').removeClass('active');
        $(this).addClass('active');
        table.ajax.reload();
    });
    table.on('xhr.dt', function (e, settings, json) {
        if (! json || ! json.counts) return;
        Object.keys(json.counts).forEach(function (k) { $('#count-' + k).text(json.counts[k]); });
    });

    $('#coa-length').on('change', function () { table.page.len(parseInt(this.value, 10)).draw(); });

    let searchTimer;
    $('#coa-search').on('keyup', function () {
        clearTimeout(searchTimer);
        const keyword = this.value;
        searchTimer = setTimeout(function () { table.search(keyword).draw(); }, 400);
    });
    $('#coa-search-btn').on('click', function () {
        table.search($('#coa-search').val()).draw();
    });
});
</script>
@endpush
