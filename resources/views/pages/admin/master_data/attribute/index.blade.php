@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create attributes')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createAttributeModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    
                    <div class="btn-group ml-2">
                        <select id="filter_group" class="form-control input-sm">
                            <option value="">Filter Group: All</option>
                            @foreach($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <table id="attribute-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">Group</th>
                            <th width="15%">Code</th>
                            <th width="20%">Name</th>
                            <th width="10%">Type</th>
                            <th width="10%">Status</th>
                            <th width="15%">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@can('create attributes')
<div class="modal fade" id="createAttributeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Attribute</h4>
            </div>
            <form id="create-attribute-form" action="{{ route('attributes.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Group <span class="text-danger">*</span></label>
                        <select name="group_id" class="form-control" required>
                            <option value="">Pilih Group</option>
                            @foreach($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="UPPERCASE_UNDERSCORE" required>
                    </div>
                    <div class="form-group">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Attribute Name" required>
                    </div>
                    <div class="form-group">
                        <label>Data Type <span class="text-danger">*</span></label>
                        <select name="data_type" class="form-control" required>
                            <option value="boolean">Boolean (Yes/No)</option>
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                            <option value="option">Option (Dropdown)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('edit attributes')
<div class="modal fade" id="editAttributeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Attribute</h4>
            </div>
            <form id="edit-attribute-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Group <span class="text-danger">*</span></label>
                        <select name="group_id" id="edit_group_id" class="form-control" required>
                            @foreach($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="edit_code" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Data Type <span class="text-danger">*</span></label>
                        <select name="data_type" id="edit_data_type" class="form-control" required>
                            <option value="boolean">Boolean (Yes/No)</option>
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                            <option value="option">Option (Dropdown)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" id="edit_is_active" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // DataTables
    const table = $('#attribute-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('attributes.index') }}",
            data: function(d) {
                d.group_id = $('#filter_group').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'group_name', name: 'group.name' },
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'data_type', name: 'data_type' },
            { data: 'is_active', name: 'is_active' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    $('#filter_group').change(function() {
        table.ajax.reload();
    });

    // Create
    $('#create-attribute-form').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#createAttributeModal').modal('hide');
                $('#create-attribute-form')[0].reset();
                table.ajax.reload();
                Swal.fire('Success', res.message, 'success');
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.message || 'Error occurred', 'error');
            }
        });
    });

    // Edit
    $(document).on('click', '.edit-attribute', function() {
        const id = $(this).data('id');
        $('#edit_group_id').val($(this).data('group_id'));
        $('#edit_code').val($(this).data('code'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_data_type').val($(this).data('data_type'));
        $('#edit_description').val($(this).data('description'));
        $('#edit_is_active').val($(this).data('is_active'));
        
        $('#edit-attribute-form').attr('action', "{{ route('attributes.index') }}/" + id);
        $('#editAttributeModal').modal('show');
    });

    $('#edit-attribute-form').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#editAttributeModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Success', res.message, 'success');
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.message || 'Error occurred', 'error');
            }
        });
    });

    // Delete
    $(document).on('click', '.delete-attribute', function() {
         const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Attribute?',
            text: "Data yang dihapus tidak bisa dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('attributes.index') }}/" + id,
                    method: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        table.ajax.reload();
                        Swal.fire('Terhapus!', res.message, 'success');
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON.message || 'Gagal menghapus', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
