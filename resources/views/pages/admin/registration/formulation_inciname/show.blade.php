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
                                    <tr class="{{ !$ingredient['has_inciname'] ? 'danger' : '' }}">
                                        <td class="text-center">{{ $ingredient['no'] }}</td>
                                        <td class="text-center"><span class="badge badge-info">{{ $ingredient['fase'] }}</span></td>
                                        <td><small>{{ $ingredient['ingredient_name'] }}</small></td>
                                        <td><small>{{ $ingredient['supplier'] }}</small></td>
                                        <td><small>{{ $ingredient['function'] }}</small></td>
                                        <td class="text-right">{{ rtrim(rtrim(number_format($ingredient['percentage'], 3, ',', '.'), '0'), ',') }}%</td>
                                        <td class="text-center">
                                            @if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0)
                                                <a href="#" 
                                                   class="inci-info-btn" 
                                                   data-toggle="popover" 
                                                   data-trigger="hover" 
                                                   data-placement="left"
                                                   data-html="true"
                                                   data-content='
                                                   <div>
                                                       <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 15px;">
                                                           <i class="fa fa-flask"></i> <strong style="font-size: 13px;">INCI Name Information</strong>
                                                       </div>
                                                       @foreach($ingredient['inciname_list'] as $index => $inci)
                                                       <div style="background: #f8f9fa; padding: 12px 15px; margin-bottom: 8px; border-left: 3px solid #667eea;">
                                                           <div style="margin-bottom: 8px;">
                                                               <strong style="color: #667eea; font-size: 14px; display: block;">{{ $inci['inci_name'] }}</strong>
                                                           </div>
                                                           <table style="width: 100%; font-size: 12px; color: #495057;">
                                                               <tr>
                                                                   <td style="width: 90px; padding: 2px 0; vertical-align: top;">
                                                                       <i class="fa fa-percent" style="width: 18px; color: #6c757d;"></i>
                                                                       <span style="color: #6c757d;">Breakdown:</span>
                                                                   </td>
                                                                   <td style="padding: 2px 0; vertical-align: top;">
                                                                       <strong>{{ $inci['percentage_breakdown'] }}%</strong>
                                                                   </td>
                                                               </tr>
                                                               <tr>
                                                                   <td style="width: 90px; padding: 2px 0; vertical-align: top;">
                                                                       <i class="fa fa-cog" style="width: 18px; color: #6c757d;"></i>
                                                                       <span style="color: #6c757d;">Function:</span>
                                                                   </td>
                                                                   <td style="padding: 2px 0; vertical-align: top;">
                                                                       <strong>{{ $inci['function_name'] }}</strong>
                                                                   </td>
                                                               </tr>
                                                           </table>
                                                       </div>
                                                       @endforeach
                                                   </div>
                                                   '
                                                   style="cursor: pointer;">
                                                    <i class="fa fa-check-circle text-success" style="font-size: 16px;"></i>
                                                </a>
                                            @else
                                                <i class="fa fa-times-circle text-danger" style="font-size: 16px;"></i>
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
                        <h4 class="text-primary" style="margin-top: 20px;">Breakdown INCINAME</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover">
                                <thead class="bg-primary" style="background-color: #337ab7; color: white;">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="40%">Bahan Baku</th>
                                        <th width="40%">Inciname</th>
                                        <th width="15%">Presentase</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $no = 1; @endphp
                                    @foreach($ingredients as $ingredient)
                                        @if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0)
                                            @foreach($ingredient['inciname_list'] as $index => $inci)
                                            <tr>
                                                <td class="text-center">{{ $no++ }}</td>
                                                @if($index == 0)
                                                <td rowspan="{{ count($ingredient['inciname_list']) }}" style="vertical-align: middle;">
                                                    <small>{{ $ingredient['ingredient_name'] }}</small>
                                                </td>
                                                @endif
                                                <td><small>{{ $inci['inci_name'] }}</small></td>
                                                <td class="text-right">
                                                    <input type="number" 
                                                           class="form-control input-sm text-right percentage-input" 
                                                           value="{{ rtrim(rtrim(number_format($inci['percentage_breakdown'], 2, '.', ''), '0'), '.') }}" 
                                                           step="0.01" 
                                                           min="0" 
                                                           max="100"
                                                           style="padding: 2px 5px; height: 26px; font-size: 12px;">
                                                </td>
                                            </tr>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="3" class="text-right"><strong>TOTAL PRESENTASE</strong></td>
                                        <td class="text-right">
                                            <strong id="total-percentage">
                                                @php
                                                    $total = 0;
                                                    foreach($ingredients as $ingredient) {
                                                        if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0) {
                                                            foreach($ingredient['inciname_list'] as $inci) {
                                                                $total += $inci['percentage_breakdown'];
                                                            }
                                                        }
                                                    }
                                                    echo rtrim(rtrim(number_format($total, 2, '.', ''), '0'), '.');
                                                @endphp%
                                            </strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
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
.popover {
    max-width: 350px !important;
    width: 350px !important;
    border: none;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
}
.popover-content {
    padding: 0;
    width: 350px;
}
.inci-info-btn {
    text-decoration: none;
    transition: all 0.3s;
}
.inci-info-btn:hover {
    transform: scale(1.2);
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
     $('[data-toggle="popover"]').popover({
        html: true,
        container: 'body',
        trigger: 'hover',
        template: '<div class="popover" role="tooltip"><div class="arrow"></div><div class="popover-content"></div></div>'
    });

    function calculateTotal() {
        let total = 0;
        $('.percentage-input').each(function() {
            let value = parseFloat($(this).val()) || 0;
            total += value;
        });
        
        let formattedTotal = total.toFixed(2).replace(/\.?0+$/, '');
        $('#total-percentage').text(formattedTotal + '%');
    }

    $('.percentage-input').on('input change', function() {
        calculateTotal();
    });
});
</script>
@endpush
