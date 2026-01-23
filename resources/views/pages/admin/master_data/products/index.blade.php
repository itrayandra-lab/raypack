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
            <h4><i class="fa fa-info-circle"></i> Informasi Master Produk</h4>
            <p><strong>Master Produk</strong> adalah katalog produk yang dibuat berdasarkan formulasi yang telah selesai. Setiap produk memiliki:</p>
            <ul class="mb-0">
                <li><strong>Brand</strong> - Merek produk dari customer tertentu</li>
                <li><strong>Kategori</strong> - Jenis kategori produk (Skincare, Haircare, dll)</li>
                <li><strong>Formulasi</strong> - Formula yang menjadi dasar produk</li>
                <li><strong>Varian Ukuran</strong> - Berbagai ukuran netto dengan satuan yang berbeda</li>
            </ul>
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
                </div>

                <table id="products-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>SKU</th>
                            <th>Nama Produk</th>
                            <th>Brand</th>
                            <th>Kategori</th>
                            <th>Formulasi</th>
                            <th>Varian Ukuran</th>
                            <th>Status</th>
                            <th>Aksi</th>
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

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#products-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('products.index') }}",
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
            { data: 'sku_code', name: 'sku_code' },
            { data: 'product_name', name: 'name' },
            { data: 'brand_info', name: 'brand_info', orderable: false },
            { data: 'category_name', name: 'category_name' },
            { data: 'formulation_info', name: 'formulation_info', orderable: false },
            { data: 'variants_display', name: 'variants_display', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status_badge', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    $(document).on('click', '.view-product', function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: "{{ route('products.index') }}/" + id,
            method: 'GET',
            success: function(response) {
                let content = `
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Informasi Dasar</h5>
                            <table class="table table-bordered">
                                <tr><td><strong>SKU Code</strong></td><td>${response.product.sku_code || '-'}</td></tr>
                                <tr><td><strong>Nama Produk</strong></td><td>${response.product.name}</td></tr>
                                <tr><td><strong>Status</strong></td><td><span class="badge ${response.product.status_color}">${response.product.status_label}</span></td></tr>
                                <tr><td><strong>Deskripsi</strong></td><td>${response.product.description || '-'}</td></tr>
                                <tr><td><strong>Dibuat</strong></td><td>${response.product.created_at}</td></tr>
                                <tr><td><strong>Diupdate</strong></td><td>${response.product.updated_at}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5>Informasi Referensi</h5>
                            <table class="table table-bordered">
                                <tr><td><strong>Brand</strong></td><td>${response.brand_info.name} (${response.brand_info.code})<br><small class="text-muted">${response.brand_info.customer}</small></td></tr>
                                <tr><td><strong>Kategori</strong></td><td>${response.category_info.name} (${response.category_info.code})</td></tr>
                                <tr><td><strong>Formulasi</strong></td><td>${response.formulation_info.formula_no}<br><small class="text-muted">${response.formulation_info.product_name}</small><br><span class="badge badge-success">${response.formulation_info.status}</span></td></tr>
                            </table>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <h5>Varian Ukuran</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Netto</th>
                                            <th>Satuan</th>
                                            <th>Display</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                `;
                
                if (response.variants.length > 0) {
                    response.variants.forEach(function(variant, index) {
                        content += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${variant.netto}</td>
                                <td>${variant.uom_name} (${variant.uom_symbol})</td>
                                <td><span class="badge badge-info">${variant.display_name}</span></td>
                            </tr>
                        `;
                    });
                } else {
                    content += '<tr><td colspan="4" class="text-center text-muted">Belum ada varian ukuran</td></tr>';
                }
                
                content += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                `;
                
                $('#detail-content').html(content);
                $('#detailModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat detail produk'
                });
            }
        });
    });

    $(document).on('click', '.edit-product', function() {
        const id = $(this).data('id');
        window.location.href = "{{ route('products.index') }}/" + id + "/edit";
    });

    $(document).on('click', '.delete-product', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data produk dan semua variannya akan dihapus!',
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
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus produk'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush