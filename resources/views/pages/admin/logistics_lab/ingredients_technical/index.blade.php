@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view ingredients technical')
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
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Informasi Bahan Teknis</h4>
            <p><strong>Database Bahan Kimia R&D</strong> - Sistem ini menyimpan spesifikasi teknis dan legalitas bahan baku untuk pengembangan produk:</p>
            <ul class="mb-0">
                <li><strong>Spesifikasi Teknis</strong> - CAS number, appearance, pH range</li>
                <li><strong>Dokumentasi</strong> - MSDS dan COA untuk keamanan dan kualitas</li>
                <li><strong>Legalitas</strong> - Status sertifikasi halal dan compliance</li>
                <li><strong>Storage Info</strong> - Shelf life dan catatan penyimpanan khusus</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create ingredients technical')
                    <a href="{{ route('ingredients-technical.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </a>
                    @endcan
                </div>

                <div class="row" style="margin-bottom:10px;">
                    <div class="col-sm-4">
                        <label style="font-weight:600;">Cari Bahan / INCI / Fungsi</label>
                        <input type="text" id="filter-bahan" class="form-control input-sm" placeholder="Ketik kata kunci...">
                    </div>
                </div>

                <table id="ingredients-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Master Bahan / Supplier</th>
                            <th>INCI Name</th>
                            <th>Fungsi</th>
                            <th>Status Halal</th>
                            <th>Tipe Stok</th>
                            <th>Status Bahan</th>
                            @canany(['edit ingredients technical', 'delete ingredients technical'])
                            <th>Action</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('scripts')
<style>
#ingredients-table .func-name-cell {
    white-space: nowrap;
}
#ingredients-table .func-name-cell .copy-func {
    display: none;
    margin-left: 5px;
    color: #4a90d9;
    cursor: pointer;
    font-size: 12px;
    vertical-align: middle;
}
#ingredients-table .func-name-cell:hover .copy-func {
    display: inline-block;
}
#ingredients-table .func-name-cell .copy-func:hover {
    color: #2a4b7a;
}
#ingredients-table .func-name-cell .copy-func.copied {
    color: #28a745;
}
#ingredients-table .func-names-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
#ingredients-table .func-names-table td {
    padding: 1px 4px;
    border-bottom: 1px dashed #e8e8e8;
}
#ingredients-table .func-name-cell .func-name {
    float: left;
    max-width: 70%;
    overflow: hidden;
    text-overflow: ellipsis;
}
#ingredients-table .func-name-cell .func-pct {
    float: right;
    color: #666;
}
#ingredients-table .func-names-table tr:last-child td {
    border-bottom: none;
}
#ingredients-table tbody mark {
    background: #ffe066;
    color: #333;
    padding: 0 1px;
    border-radius: 2px;
    font-weight: 600;
}
</style>
<script>
$(document).ready(function() {
    @can('view ingredients technical')
    const table = $('#ingredients-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ingredients-technical.index') }}",
            error: function(xhr, error, code) {
                console.log('Ajax error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'master_supplier', name: 'master_supplier', orderable: false, searchable: true },
            { data: 'inci_names', name: 'inci_names', orderable: false, searchable: true },
            { data: 'function_names', name: 'function_names', orderable: false },
            { data: 'halal_status', name: 'halal_status', orderable: false, searchable: false },
            { data: 'type_stock', name: 'type_stock', orderable: false, searchable: false },
            { data: 'status', name: 'status', orderable: false, searchable: false }
            @canany(['edit ingredients technical', 'delete ingredients technical'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });

    // Column-wide search (bahan, INCI, fungsi)
    $('#filter-bahan').on('keyup change', function() {
        table.search(this.value).draw();
    });

    // Highlight matching search terms
    function highlightMatches() {
        const terms = [];
        const searchVal = table.search();
        if (searchVal) terms.push(searchVal);
        if ($('#filter-bahan').val()) terms.push($('#filter-bahan').val());

        $('#ingredients-table tbody mark').each(function() {
            const parent = $(this).parent();
            $(this).replaceWith(document.createTextNode($(this).text()));
            parent.contents().unwrap();
        });

        if (!terms.length) return;

        const walker = document.createTreeWalker(
            document.getElementById('ingredients-table').querySelector('tbody'),
            NodeFilter.SHOW_TEXT,
            { acceptNode: function(node) {
                return node.parentElement.closest('a, button, script, style') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
            }}
        );
        const textNodes = [];
        while (walker.nextNode()) textNodes.push(walker.currentNode);

        const esc = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const joined = terms.map(esc).join('|');
        const re = new RegExp('(' + joined + ')', 'gi');

        textNodes.forEach(function(node) {
            if (node.nodeValue && re.test(node.nodeValue)) {
                re.lastIndex = 0;
                const frag = document.createDocumentFragment();
                const tmp = document.createElement('div');
                tmp.innerHTML = node.nodeValue.replace(re, '<mark>$1</mark>');
                while (tmp.firstChild) frag.appendChild(tmp.firstChild);
                node.parentNode.replaceChild(frag, node);
            }
        });
    }

    table.on('draw', highlightMatches);
    @endcan

    $(document).on('click', '.copy-func', function(e) {
        e.preventDefault();
        const name = $(this).data('func');
        const btn = $(this);
        const copyText = () => {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(name);
            }
            const ta = document.createElement('textarea');
            ta.value = name;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            try { document.execCommand('copy'); } catch (err) {}
            document.body.removeChild(ta);
            return Promise.resolve();
        };
        copyText().then(() => {
            btn.addClass('copied');
            btn.find('i').removeClass('fa-copy').addClass('fa-check');
            setTimeout(() => {
                btn.removeClass('copied');
                btn.find('i').addClass('fa-copy').removeClass('fa-check');
            }, 1200);
        });
    });

    @can('delete ingredients technical')
    $(document).on('click', '.delete-ingredient', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('ingredients-technical.index') }}/" + id,
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        const res = xhr.responseJSON || {};
                        const msg = res.message || 'Gagal menghapus data';
                        let html = msg;
                        if (res.usages && res.usages.length) {
                            html = msg +
                                '<ul class="text-left" style="margin-top:10px;padding-left:20px;">' +
                                res.usages.map(u => '<li>' + u + '</li>').join('') +
                                '</ul>';
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal menghapus',
                            html: html
                        });
                    }
                });
            }
        });
    });
    @endcan
});
</script>
@endpush