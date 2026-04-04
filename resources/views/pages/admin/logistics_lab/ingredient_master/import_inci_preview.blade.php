@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">

        {{-- Summary cards --}}
        <div class="row" style="margin-bottom:16px;">
            <div class="col-md-4">
                <div class="panel panel-success" style="margin-bottom:0;">
                    <div class="panel-body text-center">
                        <h2 style="margin:0;color:#27ae60;">{{ count($validRows) }}</h2>
                        <p style="margin:4px 0 0;">Siap Disimpan</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel panel-warning" style="margin-bottom:0;">
                    <div class="panel-body text-center">
                        <h2 style="margin:0;color:#f39c12;">{{ count($dupRows) }}</h2>
                        <p style="margin:4px 0 0;">Duplikat (dilewati)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel panel-danger" style="margin-bottom:0;">
                    <div class="panel-body text-center">
                        <h2 style="margin:0;color:#e74c3c;">{{ count($errorRows) }}</h2>
                        <p style="margin:4px 0 0;">Error</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Valid --}}
        @if(count($validRows))
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-check-circle"></i> Data Siap Disimpan ({{ count($validRows) }})</h3>
            </div>
            <div class="panel-body" style="padding:0;">
                <table class="table table-bordered table-condensed" style="margin:0;">
                    <thead class="bg-success" style="color:#fff;">
                        <tr>
                            <th>Baris</th>
                            <th>Ingredient</th>
                            <th>INCI Name</th>
                            <th>% Breakdown</th>
                            <th>Fungsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($validRows as $row)
                        <tr>
                            <td>{{ $row['row'] }}</td>
                            <td><small class="text-muted">#{{ $row['ingredient_master_id'] }}</small> {{ $row['ingredient_name'] }}</td>
                            <td>{{ $row['inci_name'] }}</td>
                            <td>{{ $row['percentage_breakdown'] }}%</td>
                            <td>{{ $row['function_name'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Duplicate --}}
        @if(count($dupRows))
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Duplikat — Sudah Ada di Database ({{ count($dupRows) }})</h3>
            </div>
            <div class="panel-body" style="padding:0;">
                <table class="table table-bordered table-condensed" style="margin:0;">
                    <thead class="bg-warning">
                        <tr>
                            <th>Baris</th>
                            <th>Ingredient</th>
                            <th>INCI Name</th>
                            <th>% Breakdown</th>
                            <th>Fungsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dupRows as $row)
                        <tr>
                            <td>{{ $row['row'] }}</td>
                            <td><small class="text-muted">#{{ $row['ingredient_master_id'] }}</small> {{ $row['ingredient_name'] }}</td>
                            <td>{{ $row['inci_name'] }}</td>
                            <td>{{ $row['percentage_breakdown'] }}%</td>
                            <td>{{ $row['function_name'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Errors --}}
        @if(count($errorRows))
        <div class="panel panel-danger">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-times-circle"></i> Error — Tidak Dapat Diproses ({{ count($errorRows) }})</h3>
            </div>
            <div class="panel-body" style="padding:0;">
                <table class="table table-bordered table-condensed" style="margin:0;">
                    <thead class="bg-danger" style="color:#fff;">
                        <tr>
                            <th>Baris</th>
                            <th>Data</th>
                            <th>Keterangan Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($errorRows as $err)
                        <tr>
                            <td>{{ $err['row'] }}</td>
                            <td>
                                <small>
                                    master_id: {{ $err['master_id'] }},
                                    inci: {{ $err['inci_name'] }},
                                    pct: {{ $err['pct'] }},
                                    func: {{ $err['func_id'] }}
                                </small>
                            </td>
                            <td class="text-danger">{{ implode('; ', $err['errors']) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Action buttons --}}
        <div class="panel panel-default">
            <div class="panel-body text-right">
                <a href="{{ route('ingredient-master.index') }}" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Batal
                </a>
                @if(count($validRows))
                <form action="{{ route('ingredient-master.confirm-inci') }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan {{ count($validRows) }} Data Valid
                    </button>
                </form>
                @else
                <span class="text-muted">Tidak ada data valid untuk disimpan.</span>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
