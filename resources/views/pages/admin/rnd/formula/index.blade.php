@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view formulas')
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
        <!-- Dashboard Stats -->
        <div class="row">
            <div class="col-md-2">
                <div class="panel panel-primary">
                    <div class="panel-body text-center">
                        <h3 class="text-primary">{{ $stats['total_count'] }}</h3>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-secondary">
                    <div class="panel-body text-center">
                        <h3 class="text-muted">{{ $stats['draft_count'] }}</h3>
                        <p class="mb-0">Draft</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-warning">
                    <div class="panel-body text-center">
                        <h3 class="text-warning">{{ $stats['in_progress_count'] }}</h3>
                        <p class="mb-0">Progress</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-info">
                    <div class="panel-body text-center">
                        <h3 class="text-info">{{ $stats['completed_count'] }}</h3>
                        <p class="mb-0">Selesai</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-success">
                    <div class="panel-body text-center">
                        <h3 class="text-success">{{ $stats['approved_count'] }}</h3>
                        <p class="mb-0">Approved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="panel panel-danger">
                    <div class="panel-body text-center">
                        @can('view pending requests')
                        <a href="{{ route('formulas.pending-requests') }}" class="text-decoration-none">
                            <h3 class="text-danger">
                                @php
                                    $pendingRequests = \App\Models\SampleRequest::where('status', 'release')
                                        ->whereDoesntHave('formulas')->count();
                                @endphp
                                {{ $pendingRequests }}
                            </h3>
                            <p class="mb-0">Pending</p>
                        </a>
                        @else
                        <h3 class="text-danger">
                            @php
                                $pendingRequests = \App\Models\SampleRequest::where('status', 'release')
                                    ->whereDoesntHave('formulas')->count();
                            @endphp
                            {{ $pendingRequests }}
                        </h3>
                        <p class="mb-0">Pending</p>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create formulas')
                    <a href="{{ route('formulas.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> <span>Buat Formulasi Baru</span>
                    </a>
                    @endcan
                    @can('view pending requests')
                    <a href="{{ route('formulas.pending-requests') }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-clock-o"></i> <span>Request Pending</span>
                        @if($pendingRequests > 0)
                            <span class="badge badge-danger">{{ $pendingRequests }}</span>
                        @endif
                    </a>
                    @endcan
                </div>

                <table id="formulas-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Formulasi</th>
                            <th>No. Request</th>
                            <th>Produk & Customer</th>
                            <th>Trial & Seq</th>
                            <th>Tim & Spesifikasi</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            @if(auth()->user()->can('view formulas') || auth()->user()->can('edit formulas'))
                            <th>Aksi</th>
                            @endif
                            @can('create trial')
                            <th>Trial Baru</th>
                            @endcan
                            @can('edit formulas')
                            <th>Edit/Fase</th>
                            @endcan
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    @if(auth()->user()->can('view formulas'))
    const table = $('#formulas-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('formulas.index') }}",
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
            { data: 'formula_no_link', name: 'formula_no' },
            { data: 'sample_request_no', name: 'sample_request_no' },
            { data: 'product_info', name: 'product_name' },
            { data: 'trial_sequence_info', name: 'trial_no' },
            { data: 'team_specs_info', name: 'formulator_name' },
            { data: 'status_badge', name: 'status' },
            { data: 'created_date', name: 'created_at' }
            @if(auth()->user()->can('view formulas') || auth()->user()->can('edit formulas'))
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endif
            @if(auth()->user()->can('create trial'))
            ,{ data: 'trial_action', name: 'trial_action', orderable: false, searchable: false }
            @endif
            @if(auth()->user()->can('edit formulas'))
            ,{ data: 'edit_action', name: 'edit_action', orderable: false, searchable: false }
            @endif
        ],
        order: [[0, 'asc']]
    });
    @endif

    @if(auth()->user()->can('edit formulas'))
    // Handle delete formula
    $(document).on('click', '.delete-formula', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        Swal.fire({
            title: 'Hapus Formulasi?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('formulas.destroy', ':id') }}".replace(':id', id),
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 2000
                        });
                        table.ajax.reload();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.error || xhr.responseJSON?.message || 'Gagal menghapus formulasi'
                        });
                    }
                });
            }
        });
    });
    @endif
});
</script>
@endpush