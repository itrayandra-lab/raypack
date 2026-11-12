@extends('layouts.admin.app')
@section('title', 'Master Kurs')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Master Kurs</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action" style="margin-bottom: 20px;">
                    <a href="{{ route('converters.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> Add New Kurs
                    </a>
                </div>

                <table class="table table-bordered table-striped" id="converters-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>From Currency</th>
                            <th>To Currency</th>
                            <th>Rate Buy</th>
                            <th>Rate Sell</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th width="100px">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var table = $('#converters-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('converters.index') }}",
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'from_currency_name', name: 'from_currency_name'},
            {data: 'to_currency_name', name: 'to_currency_name'},
            {data: 'rate_buy', name: 'rate_buy'},
            {data: 'rate_sell', name: 'rate_sell'},
            {data: 'start_date', name: 'start_date'},
            {data: 'end_date', name: 'end_date'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ]
    });
});

function deleteData(id) {
    if (confirm('Are you sure you want to delete this kurs?')) {
        $.ajax({
            url: "{{ url('admin/converters') }}/" + id,
            type: "POST",
            data: {
                '_method': 'DELETE',
                '_token': '{{ csrf_token() }}'
            },
            success: function(data) {
                $('#converters-table').DataTable().ajax.reload();
                alert('Kurs deleted successfully');
            },
            error: function() {
                alert('Something went wrong!');
            }
        });
    }
}
</script>
@endpush
