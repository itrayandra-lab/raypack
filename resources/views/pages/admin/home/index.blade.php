@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Selamat Datang di Dashboard ERP</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <h4><i class="fa fa-info-circle"></i> Informasi</h4>
                    <p>Selamat datang di sistem ERP Manufaktur Kosmetik. Sistem ini masih dalam tahap pengembangan.</p>
                </div>
                
                <div class="row">
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-body text-center">
                                <i class="fa fa-building fa-3x text-primary"></i>
                                <h4>Master Data</h4>
                                <p>Kelola data perusahaan dan master data lainnya</p>
                                <a href="{{ route('companies.index') }}" class="btn btn-primary">
                                    <i class="fa fa-arrow-right"></i> Lihat Perusahaan
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-body text-center">
                                <i class="fa fa-users fa-3x text-success"></i>
                                <h4>Manajemen User</h4>
                                <p>Kelola pengguna, peran, dan hak akses</p>
                                <a href="{{ route('users.index') }}" class="btn btn-success">
                                    <i class="fa fa-arrow-right"></i> Kelola User
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="panel panel-default">
                            <div class="panel-body text-center">
                                <i class="fa fa-cogs fa-3x text-warning"></i>
                                <h4>Sistem</h4>
                                <p>Pengaturan dan konfigurasi sistem</p>
                                <button class="btn btn-warning" disabled>
                                    <i class="fa fa-clock-o"></i> Coming Soon
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection