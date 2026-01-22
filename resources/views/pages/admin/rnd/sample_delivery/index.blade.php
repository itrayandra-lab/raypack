@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-truck"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>Informasi:</strong> Kelola surat jalan pengiriman sampel ke customer. Anda dapat membuat surat jalan baru, mengedit yang masih draft, dan mencetak dokumen surat jalan.
                </div>

                <div class="panel-action mb-3">
                    <a href="{{ route('sample-deliveries.create') }}" class="btn btn-success">
                        <i class="fa fa-plus"></i> Buat Surat Jalan Baru
                    </a>
                </div>

                <table id="deliveries-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">No. SJ & Tanggal</th>
                            <th width="20%">Customer</th>
                            <th width="15%">Pengirim</th>
                            <th width="15%">Penerima</th>
                            <th width="10%">Jumlah Item</th>
                            <th width="10%">Status</th>
                            <th width="10%">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#deliveries-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('sample-deliveries.index') }}",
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
            { data: 'sj_info', name: 'sj_no' },
            { data: 'customer_info', name: 'customer.nama_customer' },
            { data: 'sender_info', name: 'sender.name' },
            { data: 'receiver_info', name: 'receiver_name' },
            { data: 'items_count', name: 'items_count', orderable: false },
            { data: 'status_info', name: 'status_delivery' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });

    // Delete delivery
    $(document).on('click', '.delete-delivery', function() {
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Surat Jalan?',
            text: 'Surat jalan yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('sample-deliveries.destroy', ':id') }}".replace(':id', id),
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
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus surat jalan'
                        });
                    }
                });
            }
        });
    });

    // Handle status dropdown change
    $(document).on('change', '.status-dropdown', function() {
        const id = $(this).data('id');
        const newStatus = $(this).val();
        const dropdown = $(this);
        const originalStatus = dropdown.find('option:selected').data('original') || dropdown.find('option[selected]').val();
        
        const statusLabels = {
            'draft': 'Draft',
            'sent': 'Terkirim',
            'received': 'Diterima',
            'cancelled': 'Dibatalkan'
        };
        
        Swal.fire({
            title: 'Konfirmasi Update Status',
            text: 'Apakah Anda yakin ingin mengubah status menjadi "' + statusLabels[newStatus] + '"?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Update',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('sample-deliveries.update-status', ':id') }}".replace(':id', id),
                    method: 'POST',
                    data: {
                        status: newStatus,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        // Revert dropdown to original value
                        dropdown.val(originalStatus);
                        
                        let message = 'Terjadi kesalahan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: message
                        });
                    }
                });
            } else {
                // Revert dropdown to original value
                dropdown.val(originalStatus);
            }
        });
    });
});
</script>
@endpush