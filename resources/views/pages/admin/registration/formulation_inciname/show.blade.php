@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-group" id="accordion" role="tablist" aria-multiselectable="true">
                    <div class="panel panel-default">
                        <div class="panel-heading" role="tab" id="headingInfo">
                            <h4 class="panel-title">
                                <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapseInfo" aria-expanded="false" aria-controls="collapseInfo" class="collapsed">
                                    <i class="fa fa-info-circle"></i> Informasi Formula & Penamaan BPOM
                                    <i class="fa fa-angle-down pull-right"></i>
                                </a>
                            </h4>
                        </div>
                        <div id="collapseInfo" class="panel-collapse collapse" role="tabpanel" aria-labelledby="headingInfo">
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <h4 class="text-primary" style="margin-top: 0;">Informasi Formula</h4>
                                        <table class="table table-borderless table-condensed">
                                            <tr>
                                                <td width="20%"><strong>No. Formula</strong></td>
                                                <td width="5%">:</td>
                                                <td><strong class="text-primary">{{ $formula->formula_no }}</strong></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Nama Produk</strong></td>
                                                <td>:</td>
                                                <td>{{ $formula->product_name ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Customer</strong></td>
                                                <td>:</td>
                                                <td>{{ $formula->customer ? $formula->customer->full_name : '-' }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Brand Produk</strong></td>
                                                <td>:</td>
                                                <td>
                                                    @if($bpomData)
                                                        <i class="fa fa-tag text-muted"></i> {{ $bpomData['brand_name'] }}
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Penamaan BPOM</strong></td>
                                                <td>:</td>
                                                <td>
                                                    @if($bpomData)
                                                        <span class="text-success">
                                                            <i class="fa fa-file-text-o"></i> {{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-danger">
                                                            <i class="fa fa-exclamation-circle"></i> Belum ada data penamaan
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>

                                        @if($bpomData)
                                        <h4 class="text-primary" style="margin-top: 20px;">Detail Penamaan BPOM</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-sm">
                                                <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                                    <tr>
                                                        <th>PENAMAAN</th>
                                                        <th>NETTO</th>
                                                        <th>KEMASAN PRIMER</th>
                                                        <th>BENTUK</th>
                                                        <th>WARNA</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td><strong>{{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}</strong></td>
                                                        <td>{{ $bpomData['nettos'] }}</td>
                                                        <td>{{ $bpomData['packaging_primer'] }}</td>
                                                        <td>{{ $bpomData['product_form'] }}</td>
                                                        <td>{{ $bpomData['product_color'] }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-7">
                        <h4 class="text-primary" style="margin-top: 20px;">Daftar Bahan Baku & Inciname</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover">
                                <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="8%">Fase</th>
                                        <th width="30%">Bahan Baku</th>
                                        <th width="20%">Supplier</th>
                                        <th width="15%">Fungsi</th>
                                        <th width="10%">%</th>
                                        <th width="12%">Inci</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ingredients as $ingredient)
                                    <tr class="{{ !$ingredient['has_inciname'] ? 'danger' : '' }}" 
                                        @if($ingredient['has_inciname'])
                                        data-toggle="tooltip" 
                                        data-placement="top" 
                                        title="{{ $ingredient['inciname'] }}"
                                        style="cursor: pointer;"
                                        @endif>
                                        <td class="text-center">{{ $ingredient['no'] }}</td>
                                        <td class="text-center"><span class="badge badge-info">{{ $ingredient['fase'] }}</span></td>
                                        <td><small>{{ $ingredient['ingredient_name'] }}</small></td>
                                        <td><small>{{ $ingredient['supplier'] }}</small></td>
                                        <td><small>{{ $ingredient['function'] }}</small></td>
                                        <td class="text-right">{{ rtrim(rtrim(number_format($ingredient['percentage'], 3, ',', '.'), '0'), ',') }}%</td>
                                        <td class="text-center">
                                            @if($ingredient['has_inciname'])
                                                <i class="fa fa-check text-success"></i>
                                            @else
                                                <i class="fa fa-times text-danger"></i>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Tidak ada data bahan baku</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="5" class="text-right"><strong>TOTAL</strong></td>
                                        <td class="text-right"><strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 3, ',', '.'), '0'), ',') }}%</strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="panel panel-default" style="border: 2px solid #337ab7;">
                            <div class="panel-heading" style="background-color: #337ab7; color: white;">
                                <h4 class="panel-title" style="margin: 0;">
                                    <i class="fa fa-edit"></i> Form Update Inciname
                                </h4>
                            </div>
                            <div class="panel-body">
                                @if(!$bpomData)
                                    <div class="alert alert-danger">
                                        <i class="fa fa-exclamation-triangle"></i> <strong>Tidak dapat update!</strong><br>
                                        Data penamaan BPOM belum tersedia untuk formula ini.
                                    </div>
                                @else
                                <form id="update-form">
                                    @csrf
                                    
                                    <div class="alert alert-info">
                                        <small>
                                            <i class="fa fa-info-circle"></i> <strong>Info:</strong><br>
                                            Form untuk update data Inciname akan ditambahkan di sini.
                                        </small>
                                    </div>

                                    <div class="form-group" style="margin-top: 20px;">
                                        <button type="submit" class="btn btn-primary btn-block" disabled>
                                            <i class="fa fa-save"></i> Simpan Update (Coming Soon)
                                        </button>
                                    </div>
                                </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 20px;">
                    <a href="{{ route('registration.formulation-inciname.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali ke List
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td {
    border: none !important;
    padding: 5px 8px !important;
}
.table-condensed td {
    padding: 5px 8px !important;
}
.table-hover tbody tr.danger:hover {
    background-color: #f2dede !important;
}
.table tbody tr.danger {
    background-color: #f9e6e6;
}
.panel-title a {
    display: block;
    text-decoration: none;
    color: #333;
}
.panel-title a:hover {
    text-decoration: none;
    color: #337ab7;
}
.panel-title a .fa-angle-down {
    transition: transform 0.3s;
}
.panel-title a.collapsed .fa-angle-down {
    transform: rotate(-90deg);
}
.tooltip-inner {
    max-width: 300px;
    text-align: left;
    background-color: #333;
    padding: 8px 12px;
}
@media (max-width: 768px) {
    .col-md-7, .col-md-5 {
        margin-bottom: 20px;
    }
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('[data-toggle="tooltip"]').tooltip({
        html: true,
        container: 'body'
    });
});
</script>
@endpush
