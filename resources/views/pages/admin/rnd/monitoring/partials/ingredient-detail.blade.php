<!-- Basic Information -->
<div class="row">
    <div class="col-md-12">
        <h5><i class="fa fa-info-circle text-primary"></i> Informasi Dasar Bahan</h5>
        <table class="table table-bordered">
            <tr>
                <td width="25%"><strong>Nama Bahan</strong></td>
                <td>{{ $ingredient->name }}</td>
            </tr>
            <tr>
                <td><strong>CAS Number</strong></td>
                <td>{{ $ingredient->cas_number ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Usage Percentage</strong></td>
                <td>{{ $ingredient->usage_percentage ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Dosage Form</strong></td>
                <td>{{ $ingredient->dosage_form ?? '-' }}</td>
            </tr>
        </table>
    </div>
</div>

<!-- INCI Names Information -->
@if($ingredient->inciMaps && $ingredient->inciMaps->count() > 0)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <h5><i class="fa fa-tags text-success"></i> INCI Names & Fungsi</h5>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>INCI Name</th>
                        <th>Percentage Breakdown</th>
                        <th>Fungsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ingredient->inciMaps as $inciMap)
                        <tr>
                            <td><strong>{{ $inciMap->inci_name }}</strong></td>
                            <td>{{ number_format($inciMap->percentage_breakdown, 12) }}%</td>
                            <td>
                                <span class="badge badge-info">
                                    {{ $inciMap->ingredientFunction->function_name ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- General Functions -->
@if($ingredient->functions && $ingredient->functions->count() > 0)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <h5><i class="fa fa-cogs text-info"></i> Fungsi Umum</h5>
        <div class="well well-sm">
            @foreach($ingredient->functions as $function)
                <span class="badge badge-primary" style="margin-right: 5px; margin-bottom: 5px;">
                    {{ $function->function_name }}
                </span>
            @endforeach
        </div>
    </div>
</div>
@endif

<!-- Technical Information -->
@if($ingredient->technicalIngredients && $ingredient->technicalIngredients->count() > 0)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <h5><i class="fa fa-flask text-warning"></i> Informasi Teknis</h5>
        @foreach($ingredient->technicalIngredients as $technical)
            <div class="panel panel-default" style="margin-bottom: 15px;">
                <div class="panel-heading">
                    <h6 class="panel-title">
                        <strong>{{ $technical->ingredient_code }}</strong> - {{ $technical->ingredient_name }}
                        <span class="pull-right">
                            <span class="badge {{ $technical->halal_status_badge }}">
                                {{ $technical->halal_status_label }}
                            </span>
                        </span>
                    </h6>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-condensed">
                                <tr>
                                    <td width="40%"><strong>Supplier</strong></td>
                                    <td>{{ $technical->supplier->supplier_name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Appearance</strong></td>
                                    <td>{{ $technical->appearance ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Odor</strong></td>
                                    <td>{{ $technical->odor ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>pH Range</strong></td>
                                    <td>{{ $technical->ph_range ?? '-' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-condensed">
                                <tr>
                                    <td width="40%"><strong>Shelf Life</strong></td>
                                    <td>{{ $technical->shelf_life_months ? $technical->shelf_life_months . ' bulan' : '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Producer Country</strong></td>
                                    <td>{{ $technical->producer_country ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Halal Certification</strong></td>
                                    <td>{{ $technical->halal_certification_body ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Status Halal</strong></td>
                                    <td>
                                        <span class="badge {{ $technical->halal_status_badge }}">
                                            {{ $technical->halal_status_label }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    @if($technical->technical_note)
                    <div class="row">
                        <div class="col-md-12">
                            <h6><strong>Technical Note:</strong></h6>
                            <div class="alert alert-info" style="margin-bottom: 10px;">
                                {{ $technical->technical_note }}
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    <!-- File Downloads -->
                    @if($technical->msds_file_path || $technical->coa_sample_path || $technical->specification_file_path)
                    <div class="row">
                        <div class="col-md-12">
                            <h6><strong>Dokumen:</strong></h6>
                            <div class="btn-group" role="group">
                                @if($technical->msds_file_path)
                                    <a href="{{ asset('storage/' . $technical->msds_file_path) }}" 
                                       target="_blank" class="btn btn-sm btn-danger">
                                        <i class="fa fa-file-pdf-o"></i> MSDS
                                    </a>
                                @endif
                                @if($technical->coa_sample_path)
                                    <a href="{{ asset('storage/' . $technical->coa_sample_path) }}" 
                                       target="_blank" class="btn btn-sm btn-success">
                                        <i class="fa fa-file-text-o"></i> COA Sample
                                    </a>
                                @endif
                                @if($technical->specification_file_path)
                                    <a href="{{ asset('storage/' . $technical->specification_file_path) }}" 
                                       target="_blank" class="btn btn-sm btn-info">
                                        <i class="fa fa-file-o"></i> Specification
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Security Statement -->
@if($ingredient->security_statement)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <h5><i class="fa fa-shield text-danger"></i> Security Statement</h5>
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle"></i>
            {{ $ingredient->security_statement }}
        </div>
    </div>
</div>
@endif

<!-- CIR File -->
@if($ingredient->cir_file_path)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <h5><i class="fa fa-file-text text-info"></i> CIR File</h5>
        <div class="well well-sm">
            <a href="{{ asset('storage/' . $ingredient->cir_file_path) }}" 
               target="_blank" class="btn btn-sm btn-primary">
                <i class="fa fa-download"></i> Download CIR File
            </a>
        </div>
    </div>
</div>
@endif

<!-- Warning Messages -->
@if((!$ingredient->inciMaps || $ingredient->inciMaps->count() === 0) && 
    (!$ingredient->technicalIngredients || $ingredient->technicalIngredients->count() === 0))
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle"></i> 
            Belum ada informasi INCI dan data teknis yang terdaftar untuk bahan ini.
        </div>
    </div>
</div>
@elseif(!$ingredient->inciMaps || $ingredient->inciMaps->count() === 0)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> 
            Belum ada INCI name yang terdaftar untuk bahan ini.
        </div>
    </div>
</div>
@elseif(!$ingredient->technicalIngredients || $ingredient->technicalIngredients->count() === 0)
<div class="row" style="margin-top: 20px;">
    <div class="col-md-12">
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> 
            Belum ada data teknis yang terdaftar untuk bahan ini.
        </div>
    </div>
</div>
@endif