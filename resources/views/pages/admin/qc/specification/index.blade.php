@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title" style="margin:0;">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                @php
                    // [kunci, kelas warna, ikon, label]
                    $cards = [
                        'semua' => ['bg-gray', 'fa-list', 'SEMUA'],
                        'belum' => ['bg-warning', 'fa-clock-o', 'BELUM ADA SPESIFIKASI'],
                        'sudah' => ['bg-success', 'fa-check', 'SUDAH ADA SPESIFIKASI'],
                    ];
                    if ($type === 'BULK') {
                        $cards['riwayat'] = ['bg-info', 'fa-history', 'RIWAYAT (FORMULASI LAMA)'];
                    }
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
                    .bg-danger { background-color: #e74c3c; }
                    .bg-warning { background-color: #f0ad4e; }
                    .bg-info { background-color: #5bc0de; }
                    .status-info { display: flex; flex-direction: column; }
                    .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
                    .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
                    .status-link.active .status-label { color: #337ab7; }
                    .table-responsive { overflow-x: visible; }
                    .table-responsive .dropdown-menu { position: absolute !important; }
                </style>
                <div class="status-nav-wrapper" style="margin-bottom:10px;">
                    <ul class="status-nav" id="spec-cards">
                        @foreach($cards as $key => [$bg, $icon, $label])
                        <li class="status-item">
                            <a href="#" class="status-link {{ $key === 'belum' ? 'active' : '' }}" data-status="{{ $key }}">
                                <span class="status-icon {{ $bg }}"><i class="fa {{ $icon }}"></i></span>
                                <div class="status-info"><span class="status-label">{{ $label }}</span><span class="status-count" id="count-{{ $key }}">{{ $counts[$key] ?? 0 }}</span></div>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                    <span></span>

                    <div class="hpp-actions">
                        @can('create ' . $cfg['permission'])
                        <a href="{{ route('qc.specifications.create', $slug) }}" class="btn btn-success btn-sm">
                            <i class="fa fa-plus"></i> Buat {{ $page }}
                        </a>
                        @endcan
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="spec-table" class="table table-bordered table-striped table-hover" style="width:100%;">
                        <thead>
                            <tr>
                                <th style="width:30px;">No</th>
                                <th>
                                    @if($type === 'RAW_MATERIAL') Nama Bahan Baku
                                    @elseif($type === 'PACKAGING') Nama Bahan Pengemas
                                    @else Nama Produk @endif
                                </th>
                                <th>{{ in_array($type, ['RAW_MATERIAL', 'PACKAGING']) ? 'Supplier' : ($type === 'BULK' ? 'No Formulasi' : 'No. BPOM') }}</th>
                                <th>Diinput Oleh</th>
                                <th style="width:200px;">Aksi</th>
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
    var csrf = document.querySelector('meta[name="csrf-token"]').content;

    var currentStatus = 'belum';

    var table = $('#spec-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('qc.specifications.index', $slug) }}',
            data: function (d) { d.status = currentStatus; }
        },
        pageLength: 25,
        language: {
            processing: 'Memuat data...',
            lengthMenu: 'Tampilkan _MENU_ data',
            zeroRecords: 'Tidak ada data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(difilter dari _MAX_ total data)',
            search: 'Cari:',
            paginate: { first: 'Pertama', last: 'Terakhir', next: 'Selanjutnya', previous: 'Sebelumnya' }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'subject_name', name: 'subject_name', render: function (d, t, row) { return row.subject_label; } },
            { data: 'extra_name', name: 'extra_name', render: function (d, t, row) { return row.extra_label; } },
            { data: 'creator_label', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'asc']]
    });

    // Card filter status + angka card ikut data terbaru dari server
    $('#spec-cards').on('click', '.status-link', function (e) {
        e.preventDefault();
        currentStatus = this.dataset.status;
        $('#spec-cards .status-link').removeClass('active');
        $(this).addClass('active');
        table.ajax.reload();
    });
    table.on('xhr.dt', function (e, settings, json) {
        if (! json || ! json.counts) return;
        Object.keys(json.counts).forEach(function (k) { $('#count-' + k).text(json.counts[k]); });
    });

    // Hapus via AJAX (alert hapus seragam sesuai Aturan 1)
    $('#spec-table').on('click', '.btn-delete-spec', function (e) {
        e.preventDefault();
        // Tombol loading: tombol "Aksi" milik baris ini
        var btn = $(this).closest('.btn-group').find('.dropdown-toggle')[0];
        var url = this.dataset.url;

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (! result.isConfirmed) return;

            var original = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

            fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                if (! response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (data) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
                table.ajax.reload(null, false);
            })
            .catch(function () {
                Swal.fire('Gagal!', 'Terjadi kesalahan. Coba lagi.', 'error');
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = original;
            });
        });
    });
});
</script>
@endpush
