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
            <thead><tr><th>No</th><th>Fase</th><th>Bahan</th><th>Fungsi</th><th>%</th></tr></thead>
            <tbody>
                @foreach($data->details->sortBy('phase') as $i => $d)
                <tr>
                    <td class="text-center">{{ $i+1 }}</td>
                    <td><span class="badge badge-info">{{ $d->phase }}</span></td>
                    <td>{{ $d->ingredientMaster->name ?? '-' }}</td>
                    <td>{{ $d->function->function_name ?? '-' }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format($d->percentage, 3, ',', '.'), '0'), ',') }}%</td>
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
                    <tr><td width="35%"><strong>Bentuk</strong></td><td>: {{ $data->form_types ?? '-' }}</td></tr>
                    <tr><td><strong>Warna</strong></td><td>: {{ $data->color ?? '-' }}</td></tr>
                    <tr><td><strong>Aroma</strong></td><td>: {{ $data->odor ?? '-' }}</td></tr>
                    <tr><td><strong>pH</strong></td><td>: {{ $data->ph_standard ?? '-' }} | {{ $data->ph_result ?? '-' }}</td></tr>
                    <tr><td><strong>Viskositas</strong></td><td>: {{ $data->range_standard ?? '-' }} | {{ $data->range_result ?? '-' }}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-condensed table-borderless">
                    <tr><td width="35%"><strong>Status</strong></td><td>: <span class="badge badge-{{ $data->status === 'FINISH' ? 'success' : ($data->status === 'PROCESS' ? 'info' : ($data->status === 'REVISION' ? 'warning' : 'default')) }}">{{ $data->status_label }}</span></td></tr>
                    <tr><td><strong>Tgl Dev</strong></td><td>: {{ optional($data->dev_rnd_date)->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td><strong>Homogenitas</strong></td><td>: {{ $data->homogeneity ?? '-' }}</td></tr>
                    <tr><td><strong>Density</strong></td><td>: {{ $data->density_standard ?? '-' }} | {{ $data->density_result ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
        @if($data->note)
        <div class="alert alert-warning" style="margin-top:8px;margin-bottom:0;padding:8px 12px;font-size:12px;">
            <i class="fa fa-sticky-note"></i> {{ $data->note }}
        </div>
        @endif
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
                    <td>{{ $proc->procedure_text }}</td>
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
        <div class="text-muted text-center">Belum ada data BPOM.</div>
    @endif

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
    @if($data && $data->count() > 0)
        @foreach($data->groupBy('purchase_order_id') as $poId => $items)
            @php $po = $items->first()->purchaseOrder; @endphp
            <div style="margin-bottom:12px;padding:12px;background:#fff;border:1px solid #e0e0e0;border-radius:6px;">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin:0;">
                            <tr><td width="35%"><strong>No. PO</strong></td><td>: <strong class="text-primary">{{ $po->po_number ?? $po->order_number ?? '-' }}</strong></td></tr>
                            <tr><td><strong>Customer</strong></td><td>: {{ $po->customer->full_name ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin:0;">
                            <tr><td width="35%"><strong>Status</strong></td><td>: <span class="badge badge-info">{{ $po->statusOrder->name ?? '-' }}</span></td></tr>
                            <tr><td><strong>Tgl PO</strong></td><td>: {{ optional($po->po_date)->format('d/m/Y') ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>

                @if($po->invoices && $po->invoices->count() > 0)
                    <h6 style="margin:10px 0 6px;font-weight:bold;font-size:12px;"><i class="fa fa-file-text-o"></i> Invoice</h6>
                    @foreach($po->invoices as $inv)
                        @php
                            $payStatus = 'BELUM BAYAR';
                            $payBadge = 'danger';
                            if ($inv->unpaid_balance <= 0) {
                                $payStatus = 'LUNAS';
                                $payBadge = 'success';
                            } elseif ($inv->total_paid > 0) {
                                $payStatus = 'SEBAGIAN';
                                $payBadge = 'warning';
                            }
                        @endphp
                        <div style="margin-bottom:8px;padding:8px 10px;background:#f9f9f9;border:1px solid #e8e8e8;border-radius:4px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-condensed table-borderless" style="margin:0;font-size:11px;">
                                        <tr><td width="40%"><strong>No. Invoice</strong></td><td>: {{ $inv->invoice_no }}</td></tr>
                                        <tr>
                                            <td><strong>Tipe</strong></td>
                                            <td>:
                                                @if($inv->type === 'PROFORMA')
                                                    <span class="badge badge-warning">PROFORMA</span>
                                                @else
                                                    <span class="badge badge-primary">FINAL</span>
                                                @endif
                                                @if($inv->type === 'PROFORMA' && $inv->dp_percentage > 0)
                                                    (DP {{ $inv->dp_percentage }}%)
                                                @endif
                                            </td>
                                        </tr>
                                        @can('view purchase order prices')
                                        <tr><td><strong>Grand Total</strong></td><td>: Rp {{ number_format($inv->grand_total, 0, ',', '.') }}</td></tr>
                                        @else
                                        <tr><td><strong>Grand Total</strong></td><td>: <span style="filter:blur(5px);user-select:none;">Rp xxx.xxx</span></td></tr>
                                        @endcan
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-condensed table-borderless" style="margin:0;font-size:11px;">
                                        @can('view purchase order prices')
                                        <tr><td width="40%"><strong>Total Bayar</strong></td><td>: Rp {{ number_format($inv->total_paid, 0, ',', '.') }}</td></tr>
                                        <tr><td><strong>Sisa</strong></td><td>: <span class="{{ $inv->unpaid_balance > 0 ? 'text-danger' : 'text-success' }}">Rp {{ number_format($inv->unpaid_balance, 0, ',', '.') }}</span></td></tr>
                                        @else
                                        <tr><td><strong>Total Bayar</strong></td><td>: <span style="filter:blur(5px);user-select:none;">Rp xxx.xxx</span></td></tr>
                                        <tr><td><strong>Sisa</strong></td><td>: <span style="filter:blur(5px);user-select:none;">Rp xxx.xxx</span></td></tr>
                                        @endcan
                                        <tr><td><strong>Status Bayar</strong></td><td>: <span class="badge badge-{{ $payBadge }}">{{ $payStatus }}</span></td></tr>
                                    </table>
                                </div>
                            </div>
                            @if($inv->due_date)
                            <div style="font-size:11px;color:#888;margin-top:4px;">
                                <i class="fa fa-calendar"></i> Jatuh tempo: {{ $inv->due_date->format('d/m/Y') }}
                                @if($inv->due_date->isPast() && $inv->unpaid_balance > 0)
                                    <span class="label label-danger">Lewat</span>
                                @elseif($inv->due_date->diffInDays(now()) <= 7 && $inv->unpaid_balance > 0)
                                    <span class="label label-warning">Segera</span>
                                @endif
                            </div>
                            @endif
                            @if($inv->paymentLogs && $inv->paymentLogs->count() > 0)
                            <div style="font-size:11px;margin-top:4px;">
                                <i class="fa fa-history"></i> Pembayaran:
                                @foreach($inv->paymentLogs as $log)
                                    @can('view purchase order prices')
                                    <span class="label label-{{ $log->verified_at ? 'success' : 'default' }}" style="margin-right:3px;">
                                        Rp {{ number_format($log->amount_paid, 0, ',', '.') }}
                                        @if($log->verified_at) <i class="fa fa-check"></i> @endif
                                    </span>
                                    @else
                                    <span class="label label-{{ $log->verified_at ? 'success' : 'default' }}" style="margin-right:3px;filter:blur(4px);user-select:none;">
                                        Rp xxx.xxx
                                    </span>
                                    @endcan
                                @endforeach
                            </div>
                            @endif
                        </div>
                    @endforeach
                @endif

                <div class="text-muted" style="margin-top:8px;padding-top:6px;border-top:1px solid #e0e0e0;font-size:11px;">
                    <i class="fa fa-user-plus"></i> Dibuat oleh: <strong>{{ $po->creator->name ?? '-' }}</strong> &middot; {{ optional($po->created_at)->format('d/m/Y H:i') }}
                </div>
            </div>
        @endforeach
    @else
        <div class="text-muted text-center">Belum ada Purchase Order.</div>
    @endif
@endif