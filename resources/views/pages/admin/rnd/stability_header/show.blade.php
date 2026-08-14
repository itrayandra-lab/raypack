@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Formula Header Info -->
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> Informasi Formulasi
                </h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">No. Formulasi:</th>
                                <td>{{ $header->formula ? $header->formula->formula_no : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nama Produk:</th>
                                <td>{{ $header->formula ? $header->formula->product_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Customer:</th>
                                <td>{{ $header->formula && $header->formula->customer ? $header->formula->customer->full_name : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">No Percobaan:</th>
                                <td>{{ $header->formula ? $header->formula->trial_no : '-' }}</td>
                            </tr>
                            <tr>
                                <th>No. Request:</th>
                                <td>{{ $header->request ? $header->request->no_request : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Status Formulasi:</th>
                                <td>{{ $header->formula ? $header->formula->status_label : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stability Test Details -->
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-thermometer-half"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-4">
                    @can('edit stability headers')
                    <a href="{{ route('stability-headers.edit', $header->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-edit"></i> Edit Stability Test
                    </a>
                    @endcan
                    <a href="{{ route('stability-headers.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <tbody>
                            <tr>
                                <th width="25%">Data No</th>
                                <td>{{ $header->data_no ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Develop</th>
                                <td>{{ $header->dev_date ? $header->dev_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Hari</th>
                                <td>{{ $header->day ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Overall Status</th>
                                <td>
                                    @php
                                        $badges = [
                                            'Stabil' => 'badge-success',
                                            'Stabil dg Catatan' => 'badge-info',
                                            'Tidak Stabil' => 'badge-danger',
                                            'Proses' => 'badge-warning',
                                            'Masih Doc Aja' => 'badge-secondary',
                                            'Tidak Lanjut' => 'badge-dark',
                                        ];
                                    @endphp
                                    <span class="badge {{ $badges[$header->overall_status] ?? 'badge-secondary' }}">{{ $header->overall_status }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Final Conclusion</th>
                                <td>{{ $header->final_conclusion ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Packaging Note</th>
                                <td>{{ $header->packaging_note ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Completion Date</th>
                                <td>{{ $header->completion_date ? $header->completion_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Dibuat Pada</th>
                                <td>{{ $header->created_at ? $header->created_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
</style>
@endpush
