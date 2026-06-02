@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
@endpush

@section('content')

@cannot('view product approvals')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-danger">
            <strong>Akses Ditolak!</strong> Anda tidak memiliki izin untuk melihat halaman ini.
        </div>
    </div>
</div>
@else

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create product approvals')
                    <a href="{{ route('product-approvals.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Buat Product Approval</span>
                    </a>
                    @endcan
                </div>

                <table id="approval-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="20%">No. Approval & Tanggal</th>
                            <th width="20%">Formula</th>
                            <th width="15%">Customer</th>
                            <th width="15%">Manufacture</th>
                            <th width="15%">Nama Produk Notifikasi</th>
                            <th width="10%">Status</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@endcannot

{{-- Modal Catatan RnD --}}
<div class="modal fade" id="modal-rnd-note" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-sticky-note text-info"></i> Catatan RnD</h4>
            </div>
            <div class="modal-body">
                <textarea id="rnd-note-input" class="form-control" rows="6" placeholder="Tulis catatan RnD di sini..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" id="btn-save-rnd-note" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    @can('view product approvals')
    const table = $('#approval-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('product-approvals.index') }}",
            type: 'GET',
            error: function(xhr, error, code) {
                console.log('Error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data'
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'approval_info', name: 'approval_no' },
            { data: 'formula_info', name: 'formula_info', orderable: false },
            { data: 'customer_info', name: 'customer_info', orderable: false },
            { data: 'manufacture_info', name: 'manufacture_info', orderable: false },
            { data: 'bpom_product_info', name: 'bpom_product_info', orderable: false },
            { data: 'status_badge', name: 'status' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']]
    });

    $(document).on('click', '.delete-approval', function(e) {
        e.preventDefault();
        const approvalId = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Product Approval?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/product-approvals') }}/" + approvalId,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            table.ajax.reload();
                            Swal.fire('Terhapus!', response.message, 'success');
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan saat menghapus data', 'error');
                    }
                });
            }
        });
    });

    // Catatan RnD
    let currentRndApprovalId = null;
    $(document).on('click', '.btn-rnd-note', function(e) {
        e.preventDefault();
        currentRndApprovalId = $(this).data('id');
        const note = $(this).data('note') || '';
        $('#rnd-note-input').val(note);
        $('#modal-rnd-note').modal('show');
    });

    $('#btn-save-rnd-note').on('click', function() {
        if (!currentRndApprovalId) return;
        const note = $('#rnd-note-input').val();
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "{{ url('portal/product-approvals') }}/" + currentRndApprovalId + '/rnd-note',
            type: 'POST',
            data: { _token: "{{ csrf_token() }}", rnd_note: note },
            success: function(res) {
                $('#modal-rnd-note').modal('hide');
                table.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1500, showConfirmButton: false });
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            }
        });
    });

    // Read more / less
    $(document).on('click', '.read-more-link', function() {
        const wrap = $(this).closest('.rnd-note-text');
        wrap.find('.note-short').hide();
        wrap.find('.note-full').show();
    });
    $(document).on('click', '.read-less-link', function() {
        const wrap = $(this).closest('.rnd-note-text');
        wrap.find('.note-full').hide();
        wrap.find('.note-short').show();
    });
    @endcan
});
</script>
@endpush
