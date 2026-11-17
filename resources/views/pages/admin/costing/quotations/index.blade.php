@extends('layouts.admin.app')

@section('title', 'Quotation')

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
        <div class="panel panel-primary">
            <div class="panel-heading clearfix">
                <h3 class="panel-title pull-left">Quotation</h3>
                @can('create quotations')
                    <a class="btn btn-success btn-sm pull-right" href="{{ route('costing.quotations.create') }}"><i class="fa fa-plus"></i> Buat Quotation</a>
                @endcan
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead><tr><th>No</th><th>No Quotation</th><th>Customer</th><th>Jumlah Produk</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
                        <tbody>
                        @forelse($quotations as $q)
                            <tr>
                                <td>{{ $quotations->firstItem() + $loop->index }}</td>
                                <td><strong>{{ $q->label() }}</strong></td>
                                <td>{{ $q->customer?->full_name ?? '-' }}</td>
                                <td>{{ $q->items_count }}</td>
                                <td><span class="label {{ $q->status === 'approved' ? 'label-success' : 'label-warning' }}">{{ $q->status === 'approved' ? 'Disetujui' : 'Draft' }}</span></td>
                                <td>{{ $q->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-nowrap">
                                    <a class="btn btn-info btn-xs" href="{{ route('costing.quotations.show', $q) }}">Detail</a>
                                    @can('edit quotations')
                                        @if($q->status !== 'approved')
                                            <a class="btn btn-warning btn-xs" href="{{ route('costing.quotations.edit', $q) }}"><i class="fa fa-edit"></i> Edit</a>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Belum ada quotation.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $quotations->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
