<div style="margin-bottom:10px;">
    <select class="form-control input-sm" id="halal-bb-filter-status" style="width:180px;display:inline-block;">
        <option value="">Semua Status</option>
        <option value="sudah">Sudah</option>
        <option value="belum">Belum</option>
    </select>
</div>

<table class="table table-bordered table-hover" id="halal-bb-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Ingredient</th>
            <th>No Halal</th>
            <th>Status</th>
            <th>Masa Berlaku</th>
            <th>File</th>
            <th>Aksi</th>
        </tr>
    </thead>
</table>

@push('scripts')
<script>
$(function() {
    const table = $('#halal-bb-table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        ajax: {
            url: '{{ route("halal.ingredients-data") }}',
            data: function(d) {
                d.status = $('#halal-bb-filter-status').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, width: '5%' },
            { data: 'ingredient', name: 'ingredient', orderable: true, searchable: true },
            { data: 'no_halal', name: 'no_halal', orderable: true, searchable: true },
            { data: 'status_halal', name: 'status_halal', orderable: false, searchable: false, width: '8%' },
            { data: 'masa_berlaku', name: 'halal_certificate_start_date', orderable: true, searchable: false },
            { data: 'file', name: 'file', orderable: false, searchable: false, width: '8%' },
            { data: 'action', name: 'action', orderable: false, searchable: false, width: '12%' },
        ],
        order: [[1, 'asc']],
        lengthMenu: [10, 25, 50, 100],
        pageLength: 25,
    });

    $('#halal-bb-filter-status').on('change', function() {
        table.ajax.reload();
    });
});
</script>
@endpush