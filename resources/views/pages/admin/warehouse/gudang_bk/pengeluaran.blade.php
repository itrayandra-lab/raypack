@extends('layouts.admin.app')
@section('title', 'Pengeluaran Bahan Pengemas')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Pengeluaran Bahan Pengemas</h3>
                <div class="panel-options">
                    <a href="{{ route('warehouse.gudang-bk.index') }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke Stok
                    </a>
                </div>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    Halaman ini sedang dalam pengembangan. Untuk pengeluaran manual, gunakan tombol <strong>Keluar</strong> pada halaman daftar stok.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
