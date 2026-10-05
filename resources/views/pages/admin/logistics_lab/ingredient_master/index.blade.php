@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view ingredient master')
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
            <h4><i class="fa fa-info-circle"></i> Informasi Master Bahan Global</h4>
            <p><strong>Database Global Bahan R&D</strong> - Sistem ini menyimpan standar bahan secara umum untuk referensi pengembangan produk:</p>
            <ul class="mb-0">
                <li><strong>Data Standar</strong> - Multiple INCI names, CAS number, dan informasi umum bahan</li>
                <li><strong>Rekomendasi Penggunaan</strong> - Persentase penggunaan yang disarankan</li>
                <li><strong>Keamanan</strong> - Security statement dan file CIR (Cosmetic Ingredient Review)</li>
                <li><strong>Fungsi Multiple</strong> - Satu bahan dapat memiliki beberapa fungsi dan INCI names</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create ingredient master')
                    <a href="{{ route('ingredient-master.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </a>
                    
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-download"></i> Import Data <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('ingredient-master.download-template') }}"><i class="fa fa-file-excel-o text-success"></i> Download Template Bahan</a></li>
                            <li><a href="#" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload text-primary"></i> Import Data Bahan</a></li>
                            <li role="separator" class="divider"></li>
                            <li><a href="#" data-toggle="modal" data-target="#importInciModal"><i class="fa fa-upload text-warning"></i> Import Data INCI</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <div class="row" style="margin-bottom:10px;">
                    <div class="col-sm-4">
                        <label style="font-weight:600;">Cari Nama Bahan</label>
                        <input type="text" id="filter-bahan" class="form-control input-sm" placeholder="Ketik nama bahan...">
                    </div>
                    <div class="col-sm-4">
                        <label style="font-weight:600;">Cari INCI Name</label>
                        <input type="text" id="filter-inci" class="form-control input-sm" placeholder="Ketik nama INCI...">
                    </div>
                </div>

                <table id="ingredients-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Bahan</th>
                            <th>INCI Names</th>
                            <th>Fungsi</th>
                            <th>% Penggunaan</th>
                            @canany(['edit ingredient master', 'delete ingredient master'])
                            <th>Action</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@can('create ingredient master')
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="importModalLabel">
                    <i class="fa fa-upload"></i> Import Data Master Bahan Global
                </h4>
            </div>
            <form id="importForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h5><i class="fa fa-info-circle"></i> Petunjuk Import:</h5>
                        <ul class="mb-0">
                            <li>Download template Excel terlebih dahulu</li>
                            <li>Isi data sesuai format yang disediakan</li>
                            <li>Kode fungsi harus sudah terdaftar dalam sistem</li>
                            <li>Untuk multiple fungsi, pisahkan dengan koma (contoh: MOIST,HUMID)</li>
                            <li>Untuk multiple INCI names, pisahkan dengan koma (contoh: Water,Aqua)</li>
                            <li>Gunakan dropdown untuk memudahkan input</li>
                            <li>File maksimal 10MB dengan format .xlsx atau .xls</li>
                        </ul>
                    </div>
                    
                    <div class="form-group">
                        <label for="import_file">Pilih File Excel <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="import_file" name="import_file" accept=".xlsx,.xls" required>
                        <small class="text-muted">Format: .xlsx, .xls (Maksimal 10MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-upload"></i> Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endcannot

@can('create ingredient master')
<div class="modal fade" id="importInciModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-upload"></i> Import INCI Name</h4>
            </div>
            <form id="importInciForm" action="{{ route('ingredient-master.import-inci') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        Kolom yang dibutuhkan: <strong>ingredient_master_id, inci_name, percentage_breakdown, function_id</strong>
                    </div>
                    <div class="form-group">
                        <label>File Excel (.xlsx / .xls) <span class="text-danger">*</span></label>
                        <input type="file" name="inci_import_file" class="form-control" accept=".xlsx,.xls" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fa fa-search"></i> Preview
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<style>
#ingredients-table tbody mark {
    background: #ffe066;
    color: #333;
    padding: 0 1px;
    border-radius: 2px;
    font-weight: 600;
}
.badge-info {
    margin: 2px;
    display: inline-block;
}
.badge-info:hover {
    background-color: #31708f !important;
    text-decoration: none;
}
.inci-names-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 5px;
    font-size: 12px;
}
.inci-names-table td {
    padding: 1px 4px;
    border-bottom: 1px dashed #e8e8e8;
}
.inci-names-table tr:last-child td {
    border-bottom: none;
}
.func-names-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.func-names-table td {
    padding: 1px 4px;
    border-bottom: 1px dashed #e8e8e8;
}
.func-names-table tr:last-child td {
    border-bottom: none;
}
.inci-name-cell {
    white-space: nowrap;
}
.inci-name-cell .copy-inci {
    display: none;
    margin-left: 5px;
    color: #4a90d9;
    cursor: pointer;
    font-size: 12px;
    vertical-align: middle;
}
.inci-name-cell:hover .copy-inci {
    display: inline-block;
}
.inci-name-cell .copy-inci:hover {
    color: #2a4b7a;
}

/* highlight - copied feedback on copy icon */
.inci-name-cell .copy-inci.copied {
    color: #28a745;
}
.func-name-cell {
    white-space: nowrap;
}
.func-name-cell .copy-func {
    display: none;
    margin-left: 5px;
    color: #4a90d9;
    cursor: pointer;
    font-size: 12px;
    vertical-align: middle;
}
.func-name-cell:hover .copy-func {
    display: inline-block;
}
.func-name-cell .copy-func:hover {
    color: #2a4b7a;
}
.func-name-cell .copy-func.copied {
    color: #28a745;
}
#ingredients-table,
#ingredients-table td,
#ingredients-table th,
.inci-names-table,
.inci-names-table td {
    -webkit-user-select: text !important;
    -moz-user-select: text !important;
    -ms-user-select: text !important;
    user-select: text !important;
}
</style>
<script>
$(document).ready(function() {
    @can('view ingredient master')
    const table = $('#ingredients-table').DataTable({
        processing: true,
        serverSide: true,
        order: [[1, 'asc']],
        ajax: {
            url: "{{ route('ingredient-master.index') }}",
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
            { data: 'name', name: 'name', orderable: true, searchable: true },
            { data: 'inci_names', name: 'inci_names', orderable: false, searchable: true },
            { data: 'function_names', name: 'function_names' },
            { data: 'usage_percentage', name: 'usage_percentage' }
            @canany(['edit ingredient master', 'delete ingredient master'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });

    // Column-specific search
    $('#filter-bahan').on('keyup change', function() {
        table.column(1).search(this.value).draw();
    });
    $('#filter-inci').on('keyup change', function() {
        table.column(2).search(this.value).draw();
    });

    // Highlight matching search terms
    function highlightMatches() {
        const terms = [];
        if (table.search()) terms.push(table.search());
        if ($('#filter-bahan').val()) terms.push($('#filter-bahan').val());
        if ($('#filter-inci').val()) terms.push($('#filter-inci').val());

        // clear previous highlights
        $('#ingredients-table tbody mark').each(function() {
            const parent = $(this).parent();
            $(this).replaceWith(document.createTextNode($(this).text()));
            parent.contents().unwrap();
        });

        if (!terms.length) return;

        const win = window;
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

    // Copy single INCI name
    $(document).on('click', '.copy-inci', function(e) {
        e.preventDefault();
        const name = $(this).data('inci');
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
            if (typeof toastr !== 'undefined') {
                toastr.success('Nama INCI disalin: ' + name);
            }
        });
    });

    // Copy single function name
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
            if (typeof toastr !== 'undefined') {
                toastr.success('Fungsi disalin: ' + name);
            }
        });
    });

    @can('delete ingredient master')
    $(document).on('click', '.delete-ingredient', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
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
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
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

    @can('create ingredient master')
    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimpor...');
        
        $.ajax({
            url: "{{ route('ingredient-master.import') }}",
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $('#importModal').modal('hide');
                $('#importForm')[0].reset();
                table.ajax.reload();
                
                let message = response.message;
                if (response.success_count > 0) {
                    message += `<br><strong>Berhasil:</strong> ${response.success_count} data`;
                }
                if (response.error_count > 0) {
                    message += `<br><strong>Gagal:</strong> ${response.error_count} data`;
                }
                
                Swal.fire({
                    icon: response.success ? 'success' : 'warning',
                    title: response.success ? 'Import Berhasil!' : 'Import Selesai dengan Peringatan',
                    html: message,
                    timer: response.success ? 3000 : null,
                    showConfirmButton: !response.success
                });
            },
            error: function(xhr) {
                let errorMessage = 'Gagal mengimpor data';
                
                if (xhr.responseJSON) {
                    errorMessage = xhr.responseJSON.message;
                    
                    if (xhr.responseJSON.errors && xhr.responseJSON.errors.length > 0) {
                        let errorDetails = '<br><br><strong>Detail Error:</strong><ul>';
                        xhr.responseJSON.errors.slice(0, 5).forEach(function(error) {
                            errorDetails += `<li>Baris ${error.row}: ${error.errors.join(', ')}</li>`;
                        });
                        if (xhr.responseJSON.errors.length > 5) {
                            errorDetails += `<li>... dan ${xhr.responseJSON.errors.length - 5} error lainnya</li>`;
                        }
                        errorDetails += '</ul>';
                        errorMessage += errorDetails;
                    }
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Import Gagal',
                    html: errorMessage,
                    width: '600px'
                });
            },
            complete: function() {
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });

    $('#importModal').on('hidden.bs.modal', function() {
        $('#importForm')[0].reset();
        $('#importForm').find('.is-invalid').removeClass('is-invalid');
        $('#importForm').find('.invalid-feedback').remove();
    });
    @endcan
    @endcan
});
</script>
@endpush