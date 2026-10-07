@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('edit surat jalan')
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
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-pencil"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @if(session('error'))
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-circle"></i> {{ session('error') }}
                </div>
                @endif

                <form id="form-surat-jalan" action="{{ route('surat-jalan.update', $delivery->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('components.surat-jalan.form-header', [
                        'delivery' => $delivery,
                        'mode' => 'edit',
                    ])

                    @include('components.surat-jalan.form-items', ['delivery' => $delivery])

                    <div class="form-group">
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-save"></i> Perbarui Surat Jalan
                        </button>
                        <a href="{{ route('surat-jalan.show', $delivery->id) }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Batal
                        </a>
                    </div>
                </form>

                @include('components.surat-jalan.batch-modal')
                @include('components.surat-jalan.address-modal')
                @include('components.surat-jalan.stock-modal')
            </div>
        </div>
    </div>
</div>
@endcannot
@endsection

@push('scripts')
@include('components.surat-jalan.form-scripts', ['delivery' => $delivery, 'mode' => 'edit'])
@endpush
