@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <i class="fa fa-info-circle"></i>
            <strong>Master Produk</strong> adalah katalog produk yang dibuat berdasarkan formulasi yang telah diterima (received).
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    <a href="{{ route('products.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Tambah Produk</span>
                    </a>
                    <div class="btn-group" style="margin-left:10px;">
                        <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-filter"></i> <span id="filter-label">Aktif</span> <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu" id="filter-menu">
                            <li><a href="#" data-filter="active" class="filter-option">Aktif</a></li>
                            <li><a href="#" data-filter="trashed" class="filter-option">Arsip</a></li>
                            <li><a href="#" data-filter="all" class="filter-option">Semua</a></li>
                        </ul>
                    </div>
                </div>

                <table id="products-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="25%">Produk & Kategori</th>
                            <th width="20%">Brand & Customer</th>
                            <th width="20%">Formulasi</th>
                            <th width="15%">BPOM Info</th>
                            <th width="10%">Varian Ukuran</th>
                            <th width="8%">Status</th>
                            <th width="10%">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Detail Produk</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="detail-content">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
#products-table td:nth-child(2) {
    white-space: normal !important;
    word-break: break-word;
    min-width: 180px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let currentFilter = 'active';

    const table = $('#products-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('products.index') }}",
            data: function(d) {
                d.filter = currentFilter;
            },
            error: function(xhr, error, code) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'product_info', name: 'name' },
            { data: 'brand_info', name: 'brand.brand_name' },
            { data: 'formulation_info', name: 'formulation.formula_no' },
            { data: 'bpom_info', name: 'no_bpom' },
            { data: 'variants_display', name: 'variants_display', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    $('#filter-menu .filter-option').on('click', function(e) {
        e.preventDefault();
        currentFilter = $(this).data('filter');
        $('#filter-label').text($(this).text());
        table.ajax.reload();
    });

    $(document).on('click', '.view-product', function() {
        const id = $(this).data('id');
        $.ajax({
            url: "{{ route('products.index') }}/" + id,
            method: 'GET',
            success: function(response) {
                const bpomHtml = '<h5>BPOM</h5><table class="table table-bordered">' +
                    '<tr><td><strong>Pabrik/Manufactured</strong></td><td>' + (response.product.pendaftar_bpom || '-') + '</td></tr>' +
                    '<tr><td><strong>Perusahaan Pemohon Notifikasi</strong></td><td>' + (response.product.notification_applicant_company || '-') + '</td></tr>' +
                    '<tr><td><strong>No BPOM</strong></td><td>' + (response.product.no_bpom || '-') + '</td></tr>' +
                    '<tr><td><strong>No Halal</strong></td><td>' + (response.product.no_halal || '-') + '</td></tr>' +
                    '<tr><td><strong>No Kemenkes</strong></td><td>' + (response.product.no_kemenkes || '-') + '</td></tr>' +
                    (response.bpom_name ? '<tr><td><strong>Nama BPOM</strong></td><td>' + response.bpom_name + '</td></tr>' : '') +
                    '</table>';

                const formulasiHtml = '<h5>Formulasi</h5><table class="table table-bordered">' +
                    '<tr><td><strong>No Formulasi</strong></td><td>' + response.formulation_info.formula_no + '</td></tr>' +
                    '<tr><td><strong>Nama Produk Formula</strong></td><td>' + response.formulation_info.product_name + '</td></tr>' +
                    '<tr><td><strong>Status</strong></td><td><span class="badge badge-success">' + response.formulation_info.status + '</span></td></tr>' +
                    '</table>';

                let content = '<div class="row"><div class="col-md-6"><h5>Informasi Dasar</h5><table class="table table-bordered">' +
                    '<tr><td><strong>SKU Code</strong></td><td>' + (response.product.sku_code || '-') + '</td></tr>' +
                    '<tr><td><strong>Nama Produk</strong></td><td>' + response.product.name + '</td></tr>' +
                    '<tr><td><strong>Status</strong></td><td><span class="badge ' + response.product.status_color + '">' + response.product.status_label + '</span></td></tr>' +
                    '<tr><td><strong>Deskripsi</strong></td><td>' + (response.product.description || '-') + '</td></tr>' +
                    '<tr><td><strong>Dibuat</strong></td><td>' + response.product.created_at + '</td></tr>' +
                    '<tr><td><strong>Diupdate</strong></td><td>' + response.product.updated_at + '</td></tr></table>' +
                    '<h5>Brand & Kategori</h5><table class="table table-bordered">' +
                    '<tr><td><strong>Brand</strong></td><td>' + response.brand_info.name + ' (' + response.brand_info.code + ')<br><small class="text-muted">' + response.brand_info.customer + '</small></td></tr>' +
                    '<tr><td><strong>Kategori</strong></td><td>' + response.category_info.name + ' (' + response.category_info.code + ')</td></tr>' +
                    '</table></div>' +
                    '<div class="col-md-6">' + bpomHtml + formulasiHtml + '</div></div>' +
                    '<div class="row"><div class="col-md-12"><h5>Varian Ukuran</h5><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>No</th><th>Netto</th><th>Satuan</th><th>Display</th></tr></thead><tbody>';
                if (response.variants.length > 0) {
                    response.variants.forEach(function(variant, index) {
                        content += '<tr><td>' + (index + 1) + '</td><td>' + variant.netto + '</td><td>' + variant.uom_name + ' (' + variant.uom_symbol + ')</td><td><span class="badge badge-info">' + variant.display_name + '</span></td></tr>';
                    });
                } else {
                    content += '<tr><td colspan="4" class="text-center text-muted">Belum ada varian ukuran</td></tr>';
                }
                content += '</tbody></table></div></div></div>';
                $('#detail-content').html(content);
                $('#detailModal').modal('show');
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal memuat detail produk' });
            }
        });
    });

    $(document).on('click', '.edit-product', function() {
        window.location.href = "{{ route('products.index') }}/" + $(this).data('id') + "/edit";
    });

    $(document).on('click', '.delete-product', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Produk akan dipindahkan ke arsip.',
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
                        Swal.fire({ icon: 'success', title: 'Terhapus!', text: response.message, timer: 2000 });
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Gagal menghapus produk' });
                    }
                });
            }
        });
    });

    $(document).on('click', '.restore-product', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        Swal.fire({
            title: 'Yakin ingin memulihkan?',
            text: 'Produk akan dikembalikan ke daftar aktif.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, pulihkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('products.restore', ':id') }}".replace(':id', id),
                    method: 'POST',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({ icon: 'success', title: 'Dipulihkan!', text: response.message, timer: 2000 });
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Gagal memulihkan produk' });
                    }
                });
            }
        });
    });
});
</script>
@endpush