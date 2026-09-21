@if($step === 'sample-request')
    @if($data)
        <div class="row">
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>No. Request</strong></td><td>: {{ $data->no_request }}</td></tr>
                    <tr><td><strong>Nama Produk</strong></td><td>: {{ $data->product_name }}</td></tr>
                    <tr><td><strong>Brand</strong></td><td>: {{ $data->brand->brand_name ?? '-' }}</td></tr>
                    <tr><td><strong>Customer</strong></td><td>: {{ $data->customer->full_name ?? '-' }}</td></tr>
                    <tr><td><strong>Target Price</strong></td><td>: {{ $data->target_price ? 'Rp '.number_format($data->target_price, 0, ',', '.') : '-' }}</td></tr>
                    <tr><td><strong>Kategori</strong></td><td>: {{ $data->category->name ?? '-' }}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>Status</strong></td><td>: {!! $data->status_badge !!}</td></tr>
                    <tr><td><strong>Tgl Pengajuan</strong></td><td>: {{ optional($data->created_at)->format('d/m/Y H:i') }}</td></tr>
                    <tr><td><strong>Netto</strong></td><td>: {{ $data->netto_value ? rtrim(rtrim(number_format($data->netto_value, 3), '0'), '.') . ' ' . ($data->nettoUom->uom_name ?? '') : '-' }}</td></tr>
                    <tr><td><strong>Peluncuran</strong></td><td>: {{ optional($data->launching_schedule)->format('d/m/Y') ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
        @if($data->note_marketing)
        <div class="alert alert-warning" style="margin-top:8px;margin-bottom:0;padding:8px 12px;font-size:12px;">
            <i class="fa fa-comment-o"></i> <strong>Marketing:</strong> {{ $data->note_marketing }}
        </div>
        @endif
        @if($data->note_rnd)
        <div class="alert alert-info" style="margin-top:8px;margin-bottom:0;padding:8px 12px;font-size:12px;">
            <i class="fa fa-comment-o"></i> <strong>R&D:</strong> {{ $data->note_rnd }}
        </div>
        @endif
        <div class="text-muted" style="margin-top:10px;padding-top:8px;border-top:1px solid #e0e0e0;font-size:11px;">
            <i class="fa fa-user-plus"></i> Dibuat oleh: <strong>{{ $data->creator->name ?? '-' }}</strong> &middot; {{ optional($data->created_at)->format('d/m/Y H:i') }}
            @if($data->updater && $data->updated_at && $data->updated_at != $data->created_at)
                &middot; <i class="fa fa-pencil"></i> Diupdate oleh: <strong>{{ $data->updater->name ?? '-' }}</strong> &middot; {{ $data->updated_at->format('d/m/Y H:i') }}
            @endif
        </div>
    @else
        <div class="text-muted text-center">Belum ada data Sample Request.</div>
    @endif

@elseif($step === 'formulation')
    @if($data)
        <div class="row">
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>No. Formula</strong></td><td>: <strong class="text-primary">{{ $data->formula_no }}</strong></td></tr>
                    <tr><td><strong>Nama Produk</strong></td><td>: {{ $data->product_name }}</td></tr>
                    <tr><td><strong>Customer</strong></td><td>: {{ $data->customer->full_name ?? '-' }}</td></tr>
                    <tr><td><strong>Trial No</strong></td><td>: {{ $data->trial_no ?? '-' }}</td></tr>
                    <tr><td><strong>Trial Date</strong></td><td>: {{ optional($data->trial_date)->format('d/m/Y') ?? '-' }}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>Status</strong></td><td>: <span class="badge badge-{{ $data->status === 'release' ? 'success' : ($data->status === 'checking' ? 'warning' : 'default') }}">{{ $data->status_label }}</span></td></tr>
                    <tr><td><strong>Total %</strong></td><td>: {{ rtrim(rtrim(number_format($data->total_percentage, 3, ',', '.'), '0'), ',') }}%</td></tr>
                    <tr><td><strong>Netto</strong></td><td>: {{ rtrim(rtrim(number_format($data->netto, 3), '0'), '.') }} {{ $data->unit }}</td></tr>
                    <tr><td><strong>Formulator</strong></td><td>: {{ $data->formulator->name ?? '-' }}</td></tr>
                    <tr><td><strong>Operator</strong></td><td>: {{ $data->operator->name ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
        @if($data->notes)
        <div class="alert alert-info" style="margin-top:8px;margin-bottom:0;padding:8px 12px;font-size:12px;">
            <i class="fa fa-comment-o"></i> {{ $data->notes }}
        </div>
        @endif
        @if($data->details->count() > 0)
        <h6 style="margin-top:12px;font-weight:bold;">Bahan Baku</h6>
        <table class="table table-bordered table-sm">
            <thead><tr><th>No</th><th>Fase</th><th>Bahan</th><th>Fungsi</th></tr></thead>
            <tbody>
                @foreach($data->details->sortBy('phase') as $i => $d)
                <tr>
                    <td class="text-center">{{ $i+1 }}</td>
                    <td><span class="badge badge-info">{{ $d->phase }}</span></td>
                    <td>{{ $d->ingredientMaster->name ?? '-' }}</td>
                    <td>{{ $d->function->function_name ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        <div class="text-muted" style="margin-top:10px;padding-top:8px;border-top:1px solid #e0e0e0;font-size:11px;">
            <i class="fa fa-user-plus"></i> Dibuat oleh: <strong>{{ $data->creator->name ?? '-' }}</strong> &middot; {{ optional($data->created_at)->format('d/m/Y H:i') }}
            @if($data->updater && $data->updated_at && $data->updated_at != $data->created_at)
                &middot; <i class="fa fa-pencil"></i> Diupdate oleh: <strong>{{ $data->updater->name ?? '-' }}</strong> &middot; {{ $data->updated_at->format('d/m/Y H:i') }}
            @endif
        </div>
    @else
        <div class="text-muted text-center">Belum ada data Formulasi.</div>
    @endif

@elseif($step === 'specification')
    @if($data)
        <div class="row">
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>No. Formula</strong></td><td>: {{ $data->formula->formula_no ?? '-' }}</td></tr>
                    <tr><td><strong>Nama Produk</strong></td><td>: {{ $data->formula->product_name ?? '-' }}</td></tr>
                    <tr><td><strong>Customer</strong></td><td>: {{ $data->formula->customer->full_name ?? '-' }}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>Operator</strong></td><td>: {{ $data->formula->operator->name ?? '-' }}</td></tr>
                    <tr><td><strong>Tgl Dev R&D</strong></td><td>: {{ optional($data->dev_rnd_date)->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td><strong>Status</strong></td><td>: <span class="badge {{ $data->status_color }}">{{ $data->status_label }}</span></td></tr>
                </table>
            </div>
        </div>

        <h5 style="margin-top:14px;font-weight:bold;"><i class="fa fa-eye"></i> Spesifikasi Fisik</h5>
        <table class="table table-bordered">
            <tbody>
                <tr><td width="20%" class="bg-light"><strong>Warna</strong></td><td>{{ $data->color ?: '-' }}</td></tr>
                <tr><td class="bg-light"><strong>Bentuk</strong></td><td>{{ $data->form_types ?: '-' }}</td></tr>
                <tr><td class="bg-light"><strong>Bau</strong></td><td>{{ $data->odor ?: '-' }}</td></tr>
                <tr><td class="bg-light"><strong>Kemasan</strong></td><td>{{ $data->packagingType->package_name ?? '-' }}</td></tr>
                <tr><td class="bg-light"><strong>Homogenitas</strong></td><td>{{ $data->homogeneity ?: '-' }}</td></tr>
            </tbody>
        </table>

        <h5 style="margin-top:14px;font-weight:bold;"><i class="fa fa-flask"></i> Parameter Uji</h5>
        <table class="table table-bordered">
            <thead class="bg-dark text-white">
                <tr>
                    <th colspan="2">Parameter Uji</th>
                    <th width="30%">Standar</th>
                    <th width="30%">Hasil Pemeriksaan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="2" class="bg-light"><strong>pH</strong></td>
                    <td>{{ $data->ph_standard ?: '-' }}</td>
                    <td>{{ $data->ph_result ?: '-' }}</td>
                </tr>
                <tr>
                    <td rowspan="5" class="bg-light" style="vertical-align: middle;"><strong>Viskositas</strong></td>
                    <td class="bg-light"><strong>Rotor</strong></td>
                    <td>{{ $data->viscosity_standard_rotor ?: '-' }}</td>
                    <td>{{ $data->viscosity_result_rotor ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="bg-light"><strong>Revs</strong></td>
                    <td>{{ $data->revs_standard ?: '-' }}</td>
                    <td>{{ $data->revs_result ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="bg-light"><strong>Time</strong></td>
                    <td>{{ $data->viscosity_time_standard ?: '-' }}</td>
                    <td>{{ $data->viscosity_time_result ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="bg-light"><strong>Angel</strong></td>
                    <td>{{ $data->angle_standard ?: '-' }}</td>
                    <td>{{ $data->angle_result ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="bg-light"><strong>Range</strong></td>
                    <td>{{ $data->range_standard ?: '-' }}</td>
                    <td>{{ $data->range_result ?: '-' }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="bg-light"><strong>Berat Jenis</strong></td>
                    <td>{{ $data->density_standard ?: '-' }}</td>
                    <td>{{ $data->density_result ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        @if($data->note)
        <div class="well" style="margin-top:12px;margin-bottom:0;">
            <strong>Catatan:</strong><br>
            {{ $data->note }}
        </div>
        @endif

        <style>
            .bg-dark { background-color: #343a40 !important; color: white !important; }
            .bg-light { background-color: #f8f9fa !important; }
        </style>
    @else
        <div class="text-muted text-center">Belum ada data Spesifikasi.</div>
    @endif

@elseif($step === 'procedures')
    @if($data && $data->count() > 0)
        <table class="table table-bordered table-sm">
            <thead><tr><th width="10%">Langkah</th><th>Prosedur</th></tr></thead>
            <tbody>
                @foreach($data->sortBy('step_no') as $proc)
                <tr>
                    <td class="text-center"><span class="badge badge-primary">{{ $proc->step_no }}</span></td>
                    <td>{{ $proc->description }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="text-muted text-center">Belum ada Prosedur Pembuatan.</div>
    @endif

@elseif($step === 'product-approval')
    @if($data)
        <div class="row">
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>No. Approval</strong></td><td>: <strong class="text-primary">{{ $data->approval_no }}</strong></td></tr>
                    <tr><td><strong>Tgl Approval</strong></td><td>: {{ optional($data->approval_date)->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td><strong>Status</strong></td><td>: <span class="badge badge-{{ $data->status === 'approved' ? 'success' : ($data->status === 'waiting_signoff' ? 'warning' : 'default') }}">{{ ucfirst($data->status) }}</span></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>Aplikasi</strong></td><td>: {{ $data->application ?? '-' }}</td></tr>
                    <tr><td><strong>Catatan</strong></td><td>: {{ $data->other_notes ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
        @if($data->signoffs->count() > 0)
        <h6 style="margin-top:12px;font-weight:bold;">Signoff</h6>
        <table class="table table-bordered table-sm">
            <thead><tr><th>Role</th><th>Status</th><th>Signed By</th><th>Tanggal</th></tr></thead>
            <tbody>
                @foreach($data->signoffs as $sign)
                <tr>
                    <td>{{ ucfirst($sign->role) }}</td>
                    <td><span class="badge badge-{{ $sign->sign_status === 'approved' ? 'success' : 'default' }}">{{ ucfirst($sign->sign_status) }}</span></td>
                    <td>{{ $sign->signedBy->name ?? $sign->signed_name ?? '-' }}</td>
                    <td>{{ optional($sign->signed_at)->format('d/m/Y') ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        <div class="text-muted" style="margin-top:10px;padding-top:8px;border-top:1px solid #e0e0e0;font-size:11px;">
            <i class="fa fa-user-plus"></i> Dibuat oleh: <strong>{{ $data->creator->name ?? '-' }}</strong> &middot; {{ optional($data->created_at)->format('d/m/Y H:i') }}
            @if($data->updater && $data->updated_at && $data->updated_at != $data->created_at)
                &middot; <i class="fa fa-pencil"></i> Diupdate oleh: <strong>{{ $data->updater->name ?? '-' }}</strong> &middot; {{ $data->updated_at->format('d/m/Y H:i') }}
            @endif
        </div>
    @else
        <div class="text-muted text-center">Belum ada Product Approval.</div>
    @endif

@elseif($step === 'bpom')
    <h4 style="font-size:14px;font-weight:700;margin:0 0 10px;"><i class="fa fa-file-text-o"></i> Submissions Bpom</h4>
    @if($data && $data->count() > 0)
        @foreach($data as $bp)
            <div style="margin-bottom:12px;padding:12px;background:#fff;border:1px solid #e0e0e0;border-radius:6px;">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin:0;">
                            <tr><td width="35%"><strong>Brand</strong></td><td>: {{ $bp->bpom->brand->brand_name ?? '-' }}</td></tr>
                            <tr><td><strong>Produk</strong></td><td>: {{ $bp->product_name }}</td></tr>
                            <tr><td><strong>Bentuk</strong></td><td>: {{ $bp->product_form ?? '-' }}</td></tr>
                            <tr><td><strong>Warna</strong></td><td>: {{ $bp->product_color ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin:0;">
                            <tr><td width="35%"><strong>Kode BPOM</strong></td><td>: <strong>{{ $bp->bpom->code ?? '-' }}</strong></td></tr>
                            <tr><td><strong>Netto</strong></td><td>: {{ $bp->formatted_netto }}</td></tr>
                            <tr><td><strong>Kemasan</strong></td><td>: {{ $bp->formatted_packaging }}</td></tr>
                        </table>
                    </div>
                </div>
                <div class="text-muted" style="margin-top:8px;padding-top:6px;border-top:1px solid #e0e0e0;font-size:11px;">
                    <i class="fa fa-user-plus"></i> Dibuat oleh: <strong>{{ $bp->bpom->creator->name ?? '-' }}</strong> &middot; {{ optional($bp->created_at)->format('d/m/Y H:i') }}
                </div>
            </div>
        @endforeach
    @else
        <div class="text-muted text-center">Belum ada data Submissions Bpom.</div>
    @endif

    <hr>
    @include('pages.admin.master_data.products.partials.monitoring-legal-current', ['product' => $product, 'type' => 'bpom'])
    <h4 style="font-size:14px;font-weight:700;margin:0 0 10px;"><i class="fa fa-history"></i> History No. BPOM</h4>
    <div id="monitoring-bpom-history">
        <div class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat history...</div>
    </div>

@elseif($step === 'halal')
    @include('pages.admin.master_data.products.partials.monitoring-legal-current', ['product' => $product, 'type' => 'halal'])
    <h4 style="font-size:14px;font-weight:700;margin:0 0 10px;"><i class="fa fa-history"></i> History No. Halal</h4>
    <div id="monitoring-halal-history">
        <div class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat history...</div>
    </div>

@elseif($step === 'kemenkes')
    @include('pages.admin.master_data.products.partials.monitoring-legal-current', ['product' => $product, 'type' => 'kemenkes'])
    <h4 style="font-size:14px;font-weight:700;margin:0 0 10px;"><i class="fa fa-history"></i> History No. Kemenkes</h4>
    <div id="monitoring-kemenkes-history">
        <div class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Memuat history...</div>
    </div>

@elseif($step === 'delivery')
    @if($data && $data->count() > 0)
        @foreach($data->groupBy('delivery_id') as $deliveryId => $items)
            @php $delivery = $items->first()->delivery; @endphp
            <div style="margin-bottom:12px;padding:12px;background:#fff;border:1px solid #e0e0e0;border-radius:6px;">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin:0;">
                            <tr><td width="35%"><strong>No. SJ</strong></td><td>: <strong class="text-primary">{{ $delivery->sj_no ?? '-' }}</strong></td></tr>
                            <tr><td><strong>Customer</strong></td><td>: {{ $delivery->customer->full_name ?? '-' }}</td></tr>
                            <tr><td><strong>Penerima</strong></td><td>: {{ $delivery->receiver_name ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin:0;">
                            <tr><td width="35%"><strong>Status</strong></td><td>: <span class="badge badge-{{ $delivery->status_delivery === 'received' ? 'success' : ($delivery->status_delivery === 'sent' ? 'info' : 'default') }}">{{ ucfirst($delivery->status_delivery) }}</span></td></tr>
                            <tr><td><strong>Tgl Kirim</strong></td><td>: {{ optional($delivery->delivery_date)->format('d/m/Y') ?? '-' }}</td></tr>
                            <tr><td><strong>Alamat</strong></td><td>: <small>{{ $delivery->delivery_address ?? '-' }}</small></td></tr>
                        </table>
                    </div>
                </div>
                <div class="text-muted" style="margin-top:8px;padding-top:6px;border-top:1px solid #e0e0e0;font-size:11px;">
                    <i class="fa fa-user-plus"></i> Pengirim: <strong>{{ $delivery->sender->name ?? '-' }}</strong>
                    @if($delivery->created_at)
                        &middot; {{ $delivery->created_at->format('d/m/Y H:i') }}
                    @endif
                </div>
            </div>
        @endforeach
    @else
        <div class="text-muted text-center">Belum ada pengiriman sampel.</div>
    @endif

@elseif($step === 'purchase-order')
    <div class="table-responsive">
        <table id="monitoring-po-table" class="table table-striped table-bordered" style="width:100%">
            <thead>
                <tr>
                    <th width="3%" style="text-align:center;"></th>
                    <th width="4%">No</th>
                    <th>PO Number</th>
                    <th>Kategori</th>
                    <th style="text-align:center;">Invoice</th>
                    <th style="text-align:right;">Grand Total PO</th>
                    <th style="text-align:right;">Dibayar</th>
                    <th style="text-align:right;">Sisa</th>
                </tr>
            </thead>
        </table>
    </div>
@endif