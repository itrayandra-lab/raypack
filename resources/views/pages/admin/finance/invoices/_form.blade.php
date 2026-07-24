{{-- PO Summary --}}
<div class="row">
    <div class="col-md-6">
        <table class="table table-condensed">
            <tr>
                <th width="35%" class="text-muted">No. PO</th>
                <td><strong>{{ $po->po_number }}</strong></td>
            </tr>
            <tr>
                <th class="text-muted">Tanggal PO</th>
                <td>{{ $po->po_date ? $po->po_date->format('d F Y') : '-' }}</td>
            </tr>
            <tr>
                <th class="text-muted">Supplier</th>
                <td>{{ $po->supplier->supplier_name ?? '-' }}</td>
            </tr>
        </table>
    </div>
    <div class="col-md-6">
        <table class="table table-condensed">
            <tr>
                <th width="35%" class="text-muted">Subtotal PO</th>
                <td>{{ $po->currency->code ?? 'IDR' }} {{ number_format($po->subtotal ?? 0, 2, ',', '.') }}</td>
            </tr>
            <tr>
                <th class="text-muted">Pajak PO</th>
                <td>
                    @if($po->tax_status)
                        <span class="label label-success">PPN</span>
                    @else
                        <span class="label label-default">Non PPN</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th class="text-muted">Grand Total PO</th>
                <td><strong class="text-primary">{{ $po->currency->code ?? 'IDR' }} {{ number_format($po->grand_total ?? 0, 2, ',', '.') }}</strong></td>
            </tr>
        </table>
    </div>
</div>

{{-- Existing Proforma Info --}}
@if($existingProformas->count() > 0)
<div class="alert alert-info" style="border-left:5px solid #2196F3;">
    <i class="fa fa-info-circle"></i>
    <strong>PO ini sudah memiliki {{ $existingProformas->count() }} Proforma Invoice.</strong>
    DP terverifikasi: <strong>Rp {{ number_format($totalDpPaid, 2, ',', '.') }}</strong>
    <table class="table table-condensed table-bordered" style="margin-top:8px;background:white;">
        <thead><tr style="background:#f9f9f9;">
            <th>No. Invoice</th><th>DP</th><th>Grand Total</th><th>Terbayar</th><th>Status</th>
        </tr></thead>
        <tbody>
            @foreach($existingProformas as $ep)
            <tr>
                <td><a href="{{ route('invoices.show', $ep->id) }}" target="_blank">{{ $ep->invoice_no }}</a></td>
                <td>{{ $ep->dp_percentage }}%</td>
                <td>Rp {{ number_format($ep->grand_total, 2, ',', '.') }}</td>
                <td>Rp {{ number_format($ep->total_paid, 2, ',', '.') }}</td>
                <td>
                    @if($ep->unpaid_balance <= 0)
                        <span class="label label-success">Lunas</span>
                    @else
                        <span class="label label-warning">Belum Lunas</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<hr>

<form id="form-generate" method="POST" action="{{ route('invoices.generate-from-po', $po->id) }}">
    @csrf
    <input type="hidden" id="total-dp-paid" value="{{ $totalDpPaid }}">

    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                <label>Tipe Invoice <span class="text-danger">*</span></label>
                <select name="type" id="type" class="form-control" required>
                    @if($existingProformas->count() > 0)
                        <option value="FINAL" selected>Invoice Final (Pelunasan)</option>
                        <option value="PROFORMA">Proforma Invoice Baru (DP Lanjutan)</option>
                    @else
                        <option value="PROFORMA" selected>Proforma Invoice (DP)</option>
                        <option value="FINAL">Invoice Final (Pelunasan)</option>
                    @endif
                </select>
                <small class="text-muted" id="type-hint"><i class="fa fa-lightbulb-o"></i> Proforma = tagih uang muka (DP).</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Company</label>
                <select name="company_id" id="company_id" class="form-control select2-form">
                    <option value="">-- Pilih Company --</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" data-nama="{{ $company->nama }}">{{ $company->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Rekening Bank <span class="text-danger">*</span></label>
                <select name="bank_account_id" id="bank_account_id" class="form-control" required>
                    <option value="">-- Pilih Rekening --</option>
                    @foreach($bankAccounts as $acc)
                        <option value="{{ $acc->id }}">
                            {{ $acc->bank->bank_name ?? 'Bank' }} - {{ $acc->account_number }} ({{ $acc->account_name }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>PPN</label>
                <select name="tax_attribute_id" id="tax_attribute_id" class="form-control">
                    <option value="">Non PPN</option>
                    @foreach($taxes as $tax)
                        <option value="{{ $tax->id }}" {{ ($po->tax_status && $tax->id == $defaultTaxId) ? 'selected' : '' }}>
                            {{ $tax->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Jatuh Tempo</label>
                <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(30)->format('Y-m-d') }}">
            </div>
        </div>
        <div class="col-md-9">
            <div class="form-group">
                <label>Catatan</label>
                <textarea name="notes" class="form-control" rows="1" placeholder="Catatan tambahan (opsional)..."></textarea>
            </div>
        </div>
    </div>

    {{-- Proforma DP Section --}}
    <div id="proforma-section" class="well well-sm" style="background:#f5faff;border-color:#d0e7ff;">
        <h5 style="margin-top:0;"><i class="fa fa-money"></i> Pengaturan Uang Muka (DP)</h5>
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label>Mode DP <span class="text-danger">*</span></label>
                    <select name="dp_mode" id="dp_mode" class="form-control">
                        <option value="percentage">Persentase (%)</option>
                        <option value="nominal">Nominal (Rp)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3" id="dp-pct-group">
                <div class="form-group">
                    <label>DP Persen <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="number" name="dp_percentage" id="dp_percentage" class="form-control" value="50" min="1" max="100" step="any">
                        <span class="input-group-addon">%</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3" id="dp-nom-group" style="display:none;">
                <div class="form-group">
                    <label>DP Nominal <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-addon">Rp</span>
                        <input type="number" name="dp_amount" id="dp_amount" class="form-control" value="0" min="0" step="any">
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <label>Estimasi DP</label>
                <p class="form-control-static" style="font-size:18px;font-weight:bold;color:#2196F3;" id="dp-preview">-</p>
            </div>
        </div>
    </div>

    {{-- Final Invoice Section --}}
    <div id="final-section" style="display:none;">
        <div class="well well-sm" style="background:#f5fff5;border-color:#c5e8c5;">
            <h5 style="margin-top:0;"><i class="fa fa-balance-scale"></i> Info Pelunasan</h5>
            <div class="row">
                <div class="col-md-4">
                    <label class="text-muted">Total DP Sudah Terverifikasi</label>
                    <p style="font-size:16px;font-weight:bold;color:#4CAF50;">Rp {{ number_format($totalDpPaid, 2, ',', '.') }}</p>
                </div>
                <div class="col-md-4">
                    <label class="text-muted">Grand Total PO</label>
                    <p style="font-size:16px;font-weight:bold;">Rp {{ number_format($po->grand_total ?? 0, 2, ',', '.') }}</p>
                </div>
                <div class="col-md-4">
                    <label class="text-muted">Estimasi Sisa Tagihan</label>
                    <p style="font-size:16px;font-weight:bold;color:#F44336;" id="sisa-tagihan-display">-</p>
                </div>
            </div>
        </div>
    </div>

    <hr>
    <h5><i class="fa fa-list"></i> Rincian Item</h5>

    <div class="table-responsive">
        <table class="table table-bordered table-condensed" id="items-table">
            <thead style="background:#f7f7f7;">
                <tr>
                    <th>Item / Deskripsi</th>
                    <th width="80">Netto</th>
                    <th width="90">Qty PO</th>
                    <th width="130">Qty Invoice</th>
                    <th width="150">Harga/Satuan</th>
                    <th width="150">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($po->items as $idx => $item)
                    @php
                        if ($item->item_type === 'INGREDIENT' && $item->ingredient) {
                            $label = $item->ingredient->ingredient_name ?? '-';
                        } elseif ($item->item_type === 'PACKAGING' && $item->packaging) {
                            $label = \App\Models\PackagingType::formatDisplayName($item->packaging);
                        } elseif ($item->product) {
                            $label = trim(($item->product->brand->brand_name ?? '') . ' ' . $item->product->name);
                        } else {
                            $label = $item->description ?? '-';
                        }
                    @endphp
                    <tr>
                        <td>
                            <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $label }}">
                            <input type="hidden" name="items[{{ $idx }}][netto]" value="{{ $item->netto ?? 0 }}">
                            <strong>{{ $label }}</strong>
                            @if($item->netto)
                                <br><small class="text-muted">{{ number_format($item->netto, 2) }} {{ $item->uom->symbol ?? '' }}</small>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->netto ? number_format($item->netto, 2) : '-' }}</td>
                        <td class="text-center">{{ number_format($item->qty, 2) }}</td>
                        <td>
                            <input type="number" name="items[{{ $idx }}][qty]" class="form-control input-sm item-qty"
                                value="{{ $item->qty }}" step="any" min="0" required>
                        </td>
                        <td>
                            <input type="number" name="items[{{ $idx }}][price]" class="form-control input-sm item-price"
                                value="{{ $item->price_per_qty ?? 0 }}" step="any" required>
                        </td>
                        <td>
                            <input type="text" class="form-control input-sm item-subtotal" readonly>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">Subtotal Item</th>
                    <th><span id="subtotal-display">-</span></th>
                </tr>
                <tr id="ppn-row">
                    <th colspan="5" class="text-right text-muted" id="ppn-label">PPN</th>
                    <th class="text-muted"><span id="ppn-display">-</span></th>
                </tr>
                <tr id="dp-summary-row">
                    <th colspan="5" class="text-right text-info">Tagihan DP</th>
                    <th class="text-info"><span id="dp-total-display">-</span></th>
                </tr>
                <tr class="active" style="border-top:2px solid #333;">
                    <th colspan="5" class="text-right" style="font-size:14px;">Total yang Ditagih</th>
                    <th class="text-primary" style="font-size:16px;"><span id="grand-display">-</span></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="form-group" style="margin-top:20px;">
        <button type="submit" class="btn btn-success btn-lg" id="btn-submit">
            <i class="fa fa-check"></i> <span id="btn-label">Simpan Proforma Invoice</span>
        </button>
    </div>
</form>
