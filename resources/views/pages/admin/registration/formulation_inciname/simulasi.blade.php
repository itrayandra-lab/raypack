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
                <form id="form-cek-inciname" action="{{ route('registration.formulation-inciname.simulasi') }}" method="GET" class="form-inline" style="margin-bottom: 20px;">
                    <div class="form-group">
                        <div class="input-group">
                            <select name="formula_id"
                                    id="select-formula"
                                    class="form-control input-sm"
                                    style="width:350px;"
                                    autofocus>
                                @if(isset($formula))
                                <option value="{{ $formula->id }}" selected>{{ $formula->formula_no }} — {{ $formula->product_name ?? '-' }}</option>
                                @endif
                            </select>
                            <span class="input-group-btn">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fa fa-search"></i> Cek
                                </button>
                            </span>
                        </div>
                    </div>
                    @if(isset($formula))
                    <a href="{{ route('registration.formulation-inciname.simulasi') }}" class="btn btn-default btn-sm" style="margin-left:5px;">
                        <i class="fa fa-refresh"></i>
                    </a>
                    @endif
                </form>

                @if(isset($error))
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-circle"></i> {{ $error }}
                </div>
                @endif

                @if(isset($formula))
                <div class="row">
                    <div class="col-md-12">
                        <table class="table table-borderless table-condensed">
                            <tr>
                                <td width="15%"><strong>No. Formula</strong></td>
                                <td width="2%">:</td>
                                <td><strong class="text-primary">{{ $formula->formula_no }}</strong></td>
                                <td width="15%"><strong>Nama RND</strong></td>
                                <td width="2%">:</td>
                                <td>{{ $formula->product_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>:</td>
                                <td>{{ $formula->customer ? $formula->customer->full_name : '-' }}</td>
                                <td><strong>Nama BPOM</strong></td>
                                <td>:</td>
                                <td>
                                    @if($bpomData)
                                        <span class="text-success">{{ $bpomData['brand_name'] }} {{ $bpomData['product_name'] }}</span>
                                    @else
                                        <span class="text-danger">Belum ada data</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr style="border-top: 2px solid #337ab7;">

                <div class="row">
                    <div class="col-md-6">
                        <h4 class="text-primary" style="margin-top: 0;">
                            <i class="fa fa-list"></i> Daftar Bahan Baku & Inciname
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover table-cek">
                                <thead style="background-color: #337ab7;">
                                    <tr>
                                        <th width="5%" class="text-center">No</th>
                                        <th width="8%" class="text-center">Fase</th>
                                        <th width="40%">Bahan Baku</th>
                                        <th width="15%">Fungsi</th>
                                        <th width="10%" class="text-center">%</th>
                                        <th width="10%" class="text-center">Inci</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ingredients as $ingredient)
                                    <tr class="{{ !$ingredient['has_inciname'] ? 'danger' : '' }}">
                                        <td class="text-center">{{ $ingredient['no'] }}</td>
                                        <td class="text-center"><span class="badge badge-info">{{ $ingredient['fase'] }}</span></td>
                                        <td>
                                            <small><strong>{{ $ingredient['ingredient_name'] }}</strong></small><br>
                                            <small class="text-muted"><i class="fa fa-building-o"></i> {{ $ingredient['supplier'] }}</small>
                                        </td>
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
                                                       @foreach($ingredient['inciname_list'] as $inci)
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
                                        <td colspan="6" class="text-center text-muted">Tidak ada data bahan baku</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                        <td class="text-right"><strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 3, ',', '.'), '0'), ',') }}%</strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0;margin-bottom:8px;">
                            <h4 class="text-primary" style="margin:0;">
                                <i class="fa fa-table"></i> Breakdown INCINAME
                            </h4>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <select id="view-type" class="form-control input-sm" style="width:170px;font-size:12px;">
                                    <option value="rnd" {{ $type === 'rnd' ? 'selected' : '' }}>Research &amp; Development</option>
                                    <option value="regist" {{ $type === 'regist' ? 'selected' : '' }}>Registrasi</option>
                                </select>
                                <a id="btn-print"
                                   href="{{ route('registration.formulation-inciname.print', $formula->id) }}?type={{ $type }}"
                                   class="btn btn-success btn-sm" target="_blank">
                                    <i class="fa fa-print"></i> Print Report
                                </a>
                            </div>
                        </div>

                        <div id="table-view-rnd" class="table-responsive" {{ $type === 'regist' ? 'style=display:none' : '' }}>
                            <table class="table table-bordered table-sm table-hover table-cek">
                                <thead style="background-color: #337ab7;">
                                    <tr>
                                        <th width="8%" class="text-center">No</th>
                                        <th width="30%">Bahan Baku</th>
                                        <th width="30%">Inciname</th>
                                        <th width="20%">Fungsi</th>
                                        <th width="12%" class="text-center">Konversi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $no = 1; @endphp
                                    @foreach($ingredients as $ingredient)
                                        @if($ingredient['has_inciname'] && count($ingredient['inciname_list']) > 0)
                                            @foreach($ingredient['inciname_list'] as $index => $inci)
                                            @php $conversion = ($ingredient['percentage'] / 100) * $inci['percentage_breakdown']; @endphp
                                            <tr>
                                                <td class="text-center">{{ $no++ }}</td>
                                                @if($index == 0)
                                                <td rowspan="{{ count($ingredient['inciname_list']) }}" style="vertical-align: middle;">
                                                    <small>{{ $ingredient['ingredient_name'] }}</small>
                                                </td>
                                                @endif
                                                <td><small><strong>{{ $inci['inci_name'] }}</strong></small></td>
                                                <td><small>{{ $inci['function_name'] }}</small></td>
                                                <td class="text-right" style="background-color: #e8f5e9;">
                                                    <small><strong class="text-success">{{ rtrim(rtrim(number_format($conversion, 8, '.', ''), '0'), '.') }}%</strong></small>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="4" class="text-right"><strong>TOTAL KONVERSI</strong></td>
                                        <td class="text-right">
                                            <strong class="text-success">
                                                @php
                                                    $total = 0;
                                                    foreach($flatRows as $row) $total += $row['conversion'];
                                                    echo rtrim(rtrim(number_format($total, 8, '.', ''), '0'), '.');
                                                @endphp%
                                            </strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div id="table-view-regist" class="table-responsive" {{ $type === 'rnd' ? 'style=display:none' : '' }}>
                            <table class="table table-bordered table-sm table-hover table-cek">
                                <thead style="background-color: #337ab7;">
                                    <tr>
                                        <th width="8%" class="text-center">No</th>
                                        <th width="30%">Bahan Baku</th>
                                        <th width="30%">Inciname</th>
                                        <th width="20%">Fungsi</th>
                                        <th width="12%" class="text-center">Konversi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($flatRows as $row)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td><small>{{ $row['ingredient_name'] }}</small></td>
                                        <td><small><strong>{{ $row['inci_name'] }}</strong></small></td>
                                        <td><small>{{ $row['function_name'] }}</small></td>
                                        <td class="text-right" style="background-color: #e8f5e9;">
                                            <small><strong class="text-success">{{ rtrim(rtrim(number_format($row['conversion'], 8, '.', ''), '0'), '.') }}%</strong></small>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">Belum ada data inciname</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="4" class="text-right"><strong>TOTAL KONVERSI</strong></td>
                                        <td class="text-right">
                                            <strong class="text-success">
                                                @php
                                                    $total = 0;
                                                    foreach($flatRows as $row) $total += $row['conversion'];
                                                    echo rtrim(rtrim(number_format($total, 8, '.', ''), '0'), '.');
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
                    <a href="{{ route('registration.formulation-inciname.show', $formula->id) }}" class="btn btn-info">
                        <i class="fa fa-eye"></i> Lihat Detail Lengkap
                    </a>
                </div>
                @endif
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
.table-cek thead th {
    color: #fff !important;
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
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @if(isset($formula))
    var basePrintUrl = '{{ route("registration.formulation-inciname.print", $formula->id) }}';

    $('#view-type').on('change', function() {
        var val = $(this).val();
        if (val === 'rnd') {
            $('#table-view-rnd').show();
            $('#table-view-regist').hide();
        } else {
            $('#table-view-rnd').hide();
            $('#table-view-regist').show();
        }
        $('#btn-print').attr('href', basePrintUrl + '?type=' + val);
    });
    @endif

    $('#select-formula').select2({
        placeholder: 'Cari No Formula...',
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
            url: '{{ route("registration.formulation-inciname.search-formula") }}',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return { results: data.results, pagination: data.pagination };
            },
            cache: true
        },
        templateResult: function(data) {
            if (data.loading) return data.text;
            return $('<span>' + data.text + '</span>');
        },
        templateSelection: function(data) {
            return data.text || 'Cari No Formula...';
        }
    });

    $('[data-toggle="popover"]').popover({
        html: true,
        container: 'body',
        trigger: 'hover',
        template: '<div class="popover" role="tooltip"><div class="arrow"></div><div class="popover-content"></div></div>'
    });
});
</script>
@endpush
