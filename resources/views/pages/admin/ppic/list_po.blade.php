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
                        <a href="#" class="btn btn-success btn-sm" id="sync-data">
                            <i class="fa fa-sync-alt"></i> <span id="sync-text">Syncron Data Baru</span>
                            <span class="spinner-border spinner-border-sm d-none" id="sync-loading" role="status"
                                aria-hidden="true"></span>
                        </a>
                    </div>
                    <table id="table-list" class="table table-striped table-bordered dt-responsive nowrap"
                        style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No PO</th>
                                <th>Customer</th>
                                <th>Nama Product</th>
                                <th>Netto</th>
                                <th>QTY</th>
                                <th>No Formulasi</th>
                                <th>Tanggal PO</th>
                                <th>Status</th>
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
        document.addEventListener('DOMContentLoaded', function() {
            const table = $('#table-list').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('ppic.list_po.index') }}',
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'No PO',
                        name: 'No PO'
                    },
                    {
                        data: 'Customer',
                        name: 'Customer'
                    },
                    {
                        data: 'Nama Product',
                        name: 'Nama Product'
                    },
                    {
                        data: 'Netto',
                        name: 'Netto'
                    },
                    {
                        data: 'QTY',
                        name: 'QTY'
                    },
                    {
                        data: 'No Formulasi',
                        name: 'No Formulasi'
                    },
                    {
                        data: 'Tanggal PO',
                        name: 'Tanggal PO'
                    },
                    {
                        data: 'Status',
                        name: 'Status'
                    }
                ]
            });

            // Handle sync button click
            $('#sync-data').on('click', function(e) {
                e.preventDefault();

                $('#sync-text').text('Syncing...');
                $('#sync-loading').removeClass('d-none');
                $('#sync-data').prop('disabled', true);

                $.ajax({
                    url: '{{ route('ppic.sync_data') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        $('#sync-text').text('Syncron Data Baru');
                        $('#sync-loading').addClass('d-none');
                        $('#sync-data').prop('disabled', false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: response.success || 'Data synced successfully!',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        location.reload();
                        table.ajax.url('{{ route('ppic.list_po.index') }}?refresh=true').load();
                    },
                    error: function() {
                        $('#sync-text').text('Syncron Data Baru');
                        $('#sync-loading').addClass('d-none');
                        $('#sync-data').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to sync data.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                });
            });
        });
    </script>
@endpush
