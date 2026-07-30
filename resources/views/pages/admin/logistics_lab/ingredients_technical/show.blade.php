@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $ingredientsTechnical->ingredient_name }}</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="30%"><strong>Ingredient Name / Nama Bahan:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredient_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>INCI Name / Nama INCI:</strong></td>
                                <td>{{ $ingredientsTechnical->inci_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>CAS Number / Nomor CAS:</strong></td>
                                <td>{{ $ingredientsTechnical->cas_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Kode Bahan / Ingredient Code:</strong></td>
                                <td><span class="badge badge-primary">{{ $ingredientsTechnical->ingredient_code }}</span></td>
                            </tr>
                            <tr>
                                <td><strong>Master Bahan Global:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>INCI Name:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->inci_name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>CAS Number:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->cas_number : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Function / Fungsi:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->ingredientMaster && $ingredientsTechnical->ingredientMaster->functions->count() > 0)
                                        @foreach($ingredientsTechnical->ingredientMaster->functions as $function)
                                            <span class="badge badge-info">{{ $function->function_name }}</span>
                                        @endforeach
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Trade Name / Nama Dagang:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredient_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Supplier / Pemasok:</strong></td>
                                <td>{{ $ingredientsTechnical->supplier ? $ingredientsTechnical->supplier->getFullNameAttribute() : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Producer Country / Negara Produsen:</strong></td>
                                <td>
                                    @php
                                        $countryCode = $ingredientsTechnical->producer_country;
                                        $countryName = '-';
                                        if ($countryCode) {
                                            $countries = \App\Models\IngredientsTechnical::getAsianCountries();
                                            $countryName = $countries[$countryCode] ?? $countryCode;
                                        }
                                    @endphp
                                    {{ $countryName }}
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Manufacturer / Produsen:</strong></td>
                                <td>{{ $ingredientsTechnical->manufacturer ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dosage Form / Bentuk Sediaan:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->dosage_form : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Appearance / Penampilan:</strong></td>
                                <td>{{ $ingredientsTechnical->appearance ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Odor / Bau:</strong></td>
                                <td>{{ $ingredientsTechnical->odor ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="30%"><strong>pH Range / Rentang pH:</strong></td>
                                <td>{{ $ingredientsTechnical->ph_range ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Shelf Life / Masa Simpan:</strong></td>
                                <td>{{ $ingredientsTechnical->shelf_life_months ? $ingredientsTechnical->shelf_life_months . ' bulan' : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Status / Status Halal:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->halal_status == 'Halal')
                                        <span class="badge badge-success">Halal</span>
                                    @else
                                        <span class="badge badge-warning">Belum</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certification Body / Lembaga Sertifikasi:</strong></td>
                                <td>{{ $ingredientsTechnical->halal_certification_body ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certificate Number / Nomor Sertifikat:</strong></td>
                                <td>{{ $ingredientsTechnical->halal_certificate_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Specification File / File Spesifikasi:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->specification_file_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->specification_file_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download Spesifikasi
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>MSDS File / File MSDS:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->msds_file_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->msds_file_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download MSDS
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>COA Sample / Contoh COA:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->coa_sample_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->coa_sample_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download COA
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat:</strong></td>
                                <td>{{ $ingredientsTechnical->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Diperbarui:</strong></td>
                                <td>{{ $ingredientsTechnical->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                @if($ingredientsTechnical->technical_note)
                <div class="row">
                    <div class="col-12">
                        <hr>
                        <h5><strong>Technical Note / Catatan Teknis:</strong></h5>
                        <div class="well">
                            {{ $ingredientsTechnical->technical_note }}
                        </div>
                    </div>
                </div>
                @endif
                
                <div class="form-group">
                    <a href="{{ route('ingredients-technical.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <a href="{{ route('ingredients-technical.edit', $ingredientsTechnical->id) }}" class="btn btn-warning">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection