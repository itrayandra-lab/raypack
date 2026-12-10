@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Status Alert -->
        @if($formula->status === 'draft')
            <div class="alert alert-secondary border alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-edit"></i> Status: Draft</h4>
                <p>Formulasi masih dalam tahap draft. Anda bisa mengedit dan menambahkan komposisi bahan.</p>
            </div>
        @elseif($formula->status === 'in_progress')
            <div class="alert alert-warning alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-clock-o"></i> Status: Sedang Dikerjakan</h4>
                <p>Formulasi sedang dalam proses pengerjaan. Pastikan semua komposisi sudah lengkap sebelum menyelesaikan.</p>
            </div>
        @elseif($formula->status === 'completed')
            <div class="alert alert-info alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-check-circle"></i> Status: Selesai</h4>
                <p>Formulasi telah selesai. Anda bisa membuat trial baru jika diperlukan.</p>
            </div>
        @elseif($formula->status === 'approved')
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-thumbs-up"></i> Status: Disetujui</h4>
                <p><strong>Formulasi telah disetujui!</strong> Formulasi ini siap untuk produksi.</p>
            </div>
        @elseif($formula->status === 'rejected')
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-times-circle"></i> Status: Ditolak</h4>
                <p>Formulasi ditolak. Silakan buat trial baru dengan perbaikan yang diperlukan.</p>
            </div>
        @endif
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $formula->formula_no }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            @if(in_array($formula->status, ['draft', 'in_progress']) && ($formula->is_customer_request_price
                                ? Auth::user()->can('edit customer request price formulas')
                                : Auth::user()->can('edit formulas')))
                                <a href="{{ route('formulas.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fa fa-edit"></i> Edit Formulasi
                                </a>
                            @endif
                            @can('create trial')
                                <button type="button" class="btn btn-primary btn-sm btn-create-trial" data-url="{{ route('formulas.create-trial', $formula->id) }}" data-is-crp="{{ (int) $formula->is_customer_request_price }}">
                                    <i class="fa fa-plus"></i> Buat Trial Baru
                                </button>
                            @endcan
                            <a href="{{ $formula->is_customer_request_price ? route('formulas-crp.index') : route('formulas.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <!-- Formula Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-info-circle"></i> Informasi Formulasi</h4>
                        <hr>
                        @if($formula->is_innovation)
                            <div class="alert alert-success" style="font-size: 18px; padding: 15px 20px; border-left: 6px solid #28a745;">
                                <strong><i class="fa fa-lightbulb-o"></i> Produk Inovasi</strong>
                                <span class="pull-right" style="font-size: 15px;">dibuat oleh: <strong>{{ $formula->creator->name ?? '-' }}</strong></span>
                            </div>
                        @endif
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>No. Formulasi</strong></td>
                                <td>{{ $formula->formula_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>No. Percobaan / No. Urut</strong></td>
                                <td>{{ $formula->trial_no }} | {{ $formula->sequence_no }}</td>
                            </tr>
                            <tr>
                                <td><strong>Sample Request</strong></td>
                                <td>{{ $formula->sampleRequest->no_request ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Customer</strong></td>
                                <td>{{ $formula->customer->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Sales</strong></td>
                                <td>
                                    {{ $formula->customer->salesPic->name ?? '-' }}

                                </td>
                            </tr>
                            <tr>
                                <td><strong>Nama Produk</strong></td>
                                <td>{{ $formula->product_name }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Tanggal Formulasi</strong></td>
                                <td>{{ $formula->trial_date->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Netto</strong></td>
                                <td>{{ rtrim(rtrim(number_format($formula->netto, 3, ',', '.'), '0'), ',') }} {{ $formula->unit }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Persentase</strong></td>
                                <td>
                                    <span class="{{ $formula->total_percentage == 100 ? 'text-success' : 'text-warning' }}">
                                        <strong>{{ rtrim(rtrim(number_format($formula->total_percentage, 4, ',', '.'), '0'), ',') }}%</strong>
                                    </span>
                                    @if($formula->total_percentage != 100)
                                        <small class="text-muted">(Belum 100%)</small>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Status</strong></td>
                                <td>
                                    <span class="badge {{ $formula->status_color }}">{{ $formula->status_label }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Team Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-users"></i> Tim Formulasi</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><strong>Sales (Marketing):</strong></label>
                            <p>{{ $formula->sales->nama ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><strong>Formulator:</strong></label>
                            <p>{{ $formula->formulator->name ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><strong>Operator:</strong></label>
                            <p>{{ $formula->operator->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Formula Composition -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-flask"></i> Komposisi Formula</h4>
                        <hr>
                    </div>
                </div>

                @if($formula->details->count() > 0)
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Fase</th>
                                            <th>Bahan Baku</th>
                                            <th>Fungsi</th>
                                            <th>Persentase (%)</th>
                                            <th>Jumlah Ditimbang ({{ $formula->unit }})</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($formula->details->sortBy('phase') as $index => $detail)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td><span class="badge badge-info">{{ $detail->phase }}</span></td>
                                                <td>{{ $detail->ingredientMaster->name ?? '-' }}</td>
                                                <td>{{ $detail->function->function_name ?? '-' }}</td>
                                                <td class="text-right">{{ rtrim(rtrim(number_format($detail->percentage, 4, ',', '.'), '0'), ',') }}%</td>
                                                <td class="text-right">{{ rtrim(rtrim(number_format($detail->quantity_weighted, 4, ',', '.'), '0'), ',') }}</td>
                                                <td>{{ $detail->note_change ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-light">
                                            <th colspan="4">Total</th>
                                            <th class="text-right">{{ rtrim(rtrim(number_format($formula->total_percentage, 4, ',', '.'), '0'), ',') }}%</th>
                                            <th class="text-right">{{ rtrim(rtrim(number_format($formula->details->sum('quantity_weighted'), 4, ',', '.'), '0'), ',') }} {{ $formula->unit }}</th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-warning">
                                <i class="fa fa-exclamation-triangle"></i> Belum ada komposisi bahan yang ditambahkan.
                                @if(in_array($formula->status, ['draft', 'in_progress']) && ($formula->is_customer_request_price
                                    ? Auth::user()->can('edit customer request price formulas')
                                    : Auth::user()->can('edit formulas')))
                                    <a href="{{ route('formulas.edit', $formula->id) }}" class="btn btn-warning btn-sm">
                                        <i class="fa fa-plus"></i> Tambah Komposisi
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Notes -->
                @if($formula->notes)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-comments"></i> Catatan</h4>
                        <hr>
                        <div class="alert alert-info">
                            {{ $formula->notes }}
                        </div>
                    </div>
                </div>
                @endif

                <!-- Audit Trail -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-history"></i> Riwayat</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Dibuat Oleh</strong></td>
                                <td>{{ $formula->creator->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Dibuat</strong></td>
                                <td>{{ $formula->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>Diupdate Oleh</strong></td>
                                <td>{{ $formula->updater->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal Update</strong></td>
                                <td>{{ $formula->updated_at ? $formula->updated_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @can('view formula ingredient history')
                    <!-- Riwayat Perubahan Bahan Baku -->
                    <div class="row" style="margin-top: 20px;">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-history"></i> Riwayat Perubahan Bahan Baku</h4>
                            <hr>
                            <div class="table-responsive">
                                <table id="table-formula-detail-history" class="table table-striped table-bordered" style="width:100%;">
                                    <thead>
                                        <tr>
                                            <th width="40">No</th>
                                            <th width="140">Waktu</th>
                                            <th>Perubahan</th>
                                            <th width="150">User</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                            <small class="text-muted">Perubahan bahan hanya dicatat saat formula berstatus Checking atau Release.</small>
                        </div>
                    </div>
                @endcan

                @can('view formula ingredient history')
                    <!-- Riwayat Perubahan dari Cek Bahan Baku -->
                    <div class="row" style="margin-top: 20px;">
                        <div class="col-md-12">
                            <h4 class="text-primary"><i class="fa fa-history"></i> Riwayat Perubahan Cek Bahan Baku</h4>
                            <hr>
                            <div class="table-responsive">
                                <table id="table-material-check-history" class="table table-striped table-bordered" style="width:100%;">
                                    <thead>
                                        <tr>
                                            <th width="40">No</th>
                                            <th width="140">Waktu</th>
                                            <th width="140">Cek BB</th>
                                            <th>Perubahan</th>
                                            <th width="150">User</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                            <small class="text-muted">Perubahan dari Cek Bahan Baku yang terkait dengan formula ini.</small>
                        </div>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('pages.admin.rnd.formula.partials.trial-action-script')
<script>
$(document).ready(function() {
    var baseOptions = {
        processing: true,
        serverSide: true,
        order: [[1, 'desc']],
        pageLength: 10
    };

    var detailTable = $('#table-formula-detail-history');
    if (detailTable.length) {
        detailTable.DataTable($.extend({}, baseOptions, {
            ajax: {
                url: '{{ route('formulas.ingredient-history', $formula->id) }}',
                type: 'GET',
                error: function (xhr) {
                    if (xhr && xhr.status !== 0) {
                        Swal.fire('Gagal!', 'Riwayat perubahan bahan tidak dapat dimuat.', 'error');
                    }
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'waktu', name: 'created_at' },
                { data: 'deskripsi', name: 'deskripsi', orderable: false, searchable: false },
                { data: 'user', name: 'created_by', orderable: false, searchable: false }
            ],
            language: {
                emptyTable: 'Belum ada riwayat perubahan bahan.'
            }
        }));
    }

    var materialTable = $('#table-material-check-history');
    if (materialTable.length) {
        materialTable.DataTable($.extend({}, baseOptions, {
            ajax: {
                url: '{{ route('formulas.material-check-history', $formula->id) }}',
                type: 'GET',
                error: function (xhr) {
                    if (xhr && xhr.status !== 0) {
                        Swal.fire('Gagal!', 'Riwayat Cek Bahan Baku tidak dapat dimuat.', 'error');
                    }
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'waktu', name: 'created_at' },
                { data: 'check', name: 'check_id', orderable: false, searchable: false },
                { data: 'deskripsi', name: 'deskripsi', orderable: false, searchable: false },
                { data: 'user', name: 'created_by', orderable: false, searchable: false }
            ],
            language: {
                emptyTable: 'Belum ada riwayat Cek Bahan Baku.'
            }
        }));
    }
});
</script>

@endpush