@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $map->inci_name }}</h3>
            </div>
            <div class="panel-body" id="inci-details">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">INCI Name</th>
                                <td><strong>{{ $map->inci_name }}</strong></td>
                            </tr>
                            <tr>
                                <th>Ingredient Master</th>
                                <td>
                                    @if($map->ingredientMaster)
                                        <a href="{{ route('ingredient-master.show', $map->ingredientMaster->id) }}" class="text-primary">
                                            {{ $map->ingredientMaster->name }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Percentage Breakdown</th>
                                <td>
                                    <span class="badge badge-info">{{ $map->percentage_breakdown }}%</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Function</th>
                                <td>
                                    @if($map->ingredientFunction)
                                        <span class="badge badge-success">{{ $map->ingredientFunction->function_name }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Supplier</th>
                                <td>
                                    @if($map->supplier)
                                        {{ $map->supplier->getFullNameAttribute() }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Supplier Code</th>
                                <td>{{ $map->supplier ? $map->supplier->supplier_code : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Dibuat</th>
                                <td>{{ $map->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Diperbarui</th>
                                <td>{{ $map->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <a href="{{ route('ingredient-inci-map.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            @if($map->ingredientMaster)
                                <a href="{{ route('ingredient-master.show', $map->ingredientMaster->id) }}#inci-names" class="btn btn-info">
                                    <i class="fa fa-link"></i> Lihat di Master Bahan
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    if (window.location.hash === '#inci-details') {
        setTimeout(function() {
            $('html, body').animate({
                scrollTop: $('#inci-details').offset().top - 100
            }, 800);
        }, 100);
    }
});
</script>
@endpush