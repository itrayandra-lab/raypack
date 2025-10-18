@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Manajemen {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @can('create materialdetail')
                    <div class="panel-action">
                        <a href="{{ route('materialdetail.create') }}" class="btn btn-success btn-sm">
                            <i class="fa fa-plus"></i> <span>Tambah Data</span>
                        </a>
                    </div>
                @endcan

                <table id="material-detail-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Pemasok</th>
                            <th>Nama Bahan Baku</th>
                            <th>Fungsi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="detailModalLabel">Detail Bahan Baku</h4>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr><th width="30%">Kode</th><td id="detail_code"></td></tr>
                    <tr><th>Nama Pemasok</th><td id="detail_supplier"></td></tr>
                    <tr><th>Tipe</th><td id="detail_type"></td></tr>
                    <tr><th>Nama Bahan Baku</th><td id="detail_raw_material"></td></tr>
                    <tr><th>Fungsi Bahan Baku</th><td id="detail_function"></td></tr>
                    <tr><th>Status Halal</th><td id="detail_is_halal"></td></tr>
                    <tr><th>Tipe Stok</th><td id="detail_stock_type"></td></tr>
                    <tr><th>Jumlah Stok</th><td id="detail_stock_quantity"></td></tr>
                    <tr><th>Produsen</th><td id="detail_manufacturer"></td></tr>
                    <tr><th>Negara Produsen</th><td id="detail_manufacturer_country"></td></tr>
                    <tr><th>Bentuk Sediaan</th><td id="detail_dosage_form"></td></tr>
                    <tr><th>Lembaga Sertifikasi Halal</th><td id="detail_halal_certified_by"></td></tr>
                    <tr><th>Nomor Sertifikat Halal</th><td id="detail_halal_certificate_number"></td></tr>
                    <tr><th>Tanggal Kedaluwarsa Sertifikat</th><td id="detail_halal_certificate_expiry"></td></tr>
                    <tr><th>File Terkait</th><td id="detail_files"></td></tr>
                </table>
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
document.addEventListener('DOMContentLoaded', function () {
    const table = $('#material-detail-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('materialdetail.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'code', name: 'code' },
            { data: 'supplier_name', name: 'supplier.name' },
            { data: 'raw_material_name', name: 'rawMaterial.name' },
            { data: 'function_name', name: 'functionMaterial.name' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    // Handle klik tombol detail
    $('body').on('click', '.detail-trigger', function () {
        const id = $(this).data('id');
        $.get("{{ url('/portal/materialdetail') }}/" + id, function (data) {
            $('#detail_code').text(data.code);
            $('#detail_supplier').text(data.supplier ? data.supplier.name : '-');
            $('#detail_type').text(data.type == 1 ? 'Detail Material' : 'Antara');
            $('#detail_raw_material').text(data.raw_material ? data.raw_material.name : '-');
            $('#detail_function').text(data.function_material ? data.function_material.name : (data.function || '-'));
            $('#detail_is_halal').html(data.is_halal ? '<span class="label label-success">HALAL</span>' : '<span class="label label-danger">TIDAK HALAL</span>');
            $('#detail_stock_type').text(data.stock_type || '-');
            $('#detail_stock_quantity').text(data.stock_quantity || '-');
            $('#detail_manufacturer').text(data.manufacturer || '-');
            $('#detail_manufacturer_country').text(data.manufacturer_country || '-');
            $('#detail_dosage_form').text(data.dosage_form || '-');
            $('#detail_halal_certified_by').text(data.halal_certified_by || '-');
            $('#detail_halal_certificate_number').text(data.halal_certificate_number || '-');
            $('#detail_halal_certificate_expiry').text(data.halal_certificate_expiry || '-');
            
            let filesHtml = 'Tidak ada file';
            if(data.files && data.files.length > 0) {
                filesHtml = '<ul>';
                data.files.forEach(file => {
                    filesHtml += `<li><a href="/storage/${file.file_path}" target="_blank">${file.name} (${file.type})</a></li>`;
                });
                filesHtml += '</ul>';
            }
            $('#detail_files').html(filesHtml);

            $('#detailModal').modal('show');
        });
    });

    // Handle klik tombol hapus
    $('body').on('click', '.delete-btn', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        const url = `{{ url('/portal/materialdetail') }}/${id}`;
        
        Swal.fire({
            title: "Apakah Anda yakin?",
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Ya, hapus!",
            cancelButtonText: "Batal"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire('Terhapus!', response.message, 'success');
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', xhr.responseJSON?.message || 'Gagal menghapus data.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
