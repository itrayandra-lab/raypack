@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-theme@0.1.0-beta.10/dist/select2-bootstrap.min.css" rel="stylesheet" />
<style>
    .confirm-data-check {
        position: relative;
        display: inline-block;
    }
    .confirm-data-check input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        margin: 0;
        pointer-events: none;
    }
    .confirm-data-check label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        cursor: pointer;
        font-weight: normal;
        user-select: none;
    }
    .confirm-data-check .confirm-data-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border: 1px solid #999;
        border-radius: 3px;
        background: #fff;
        flex: 0 0 18px;
        transition: all .15s ease-in-out;
    }
    .confirm-data-check .confirm-data-box i {
        font-size: 12px;
        line-height: 1;
        color: #fff;
        opacity: 0;
    }
    .confirm-data-check input[type="checkbox"]:checked + label .confirm-data-box {
        background: #28a745;
        border-color: #28a745;
    }
    .confirm-data-check input[type="checkbox"]:checked + label .confirm-data-box i {
        opacity: 1;
    }
    .confirm-data-check input[type="checkbox"]:focus + label .confirm-data-box {
        box-shadow: 0 0 0 2px rgba(40, 167, 69, .25);
    }
    .confirm-data-check input[type="checkbox"].parsley-error + label .confirm-data-box {
        border-color: #dc3545;
    }
    .confirm-data-error ul.parsley-errors-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-text-o"></i> Buat Invoice
                    <span id="po-title-label"></span>
                </h3>
                <div class="pull-right" style="margin-top:-25px;">
                    <a href="{{ route('invoices.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">

                {{-- Pilih PO --}}
                <div class="form-group">
                    <label><strong>Pilih Purchase Order <span class="text-danger">*</span></strong></label>
                    <select id="select-po" class="form-control" style="width:100%;">
                        <option value="">-- Pilih PO --</option>
                        @if($po)
                            @php
                                $selectedSupplierLabel = $po->supplier
                                    ? (($po->supplier->prefix ? $po->supplier->prefix . ' ' : '') . $po->supplier->supplier_name)
                                    : '-';
                            @endphp
                            <option value="{{ $po->id }}" data-supplier-code="{{ $po->supplier->supplier_code ?? 'SUPP' }}" selected>
                                {{ $po->po_number }} — {{ $selectedSupplierLabel }}
                            </option>
                        @endif
                    </select>
                </div>

                <div id="po-info-bar" style="display:none;" class="well well-sm">
                    <div class="row">
                        <div class="col-md-3"><small class="text-muted">Supplier</small><div id="po-supplier"><strong>-</strong></div></div>
                        <div class="col-md-3"><small class="text-muted">Customer</small><div id="po-customer"><strong>-</strong></div></div>
                        <div class="col-md-2"><small class="text-muted">Tanggal PO</small><div id="po-date">-</div></div>
                        <div class="col-md-2"><small class="text-muted">Grand Total PO</small><div id="po-grand-total">-</div></div>
                        <div class="col-md-2"><small class="text-muted">PPN</small><div id="po-ppn">-</div></div>
                    </div>
                </div>

                <hr>

                <form id="form-generate" method="POST" action="">
                    @csrf
                    <input type="hidden" id="total-dp-paid" value="{{ $po ? $totalDpPaid : 0 }}">
                    <input type="hidden" name="discount_mode" id="discount_mode" value="nominal">
                    <input type="hidden" name="discount_percentage" id="discount_percentage" value="0">
                    <input type="hidden" name="discount_amount" id="discount_amount" value="0">

                    {{-- No. Invoice --}}
                    <div class="row" id="invoice-no-row" style="display:none;">
                        <div class="col-md-8">
                            <div class="form-group" style="margin-bottom:0;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
                                    <label style="margin-bottom:0;">No. Invoice</label>
                                    <button type="button" class="btn btn-default btn-xs" id="btn-used-no">
                                        <i class="fa fa-list"></i> Lihat Nomor Terpakai
                                    </button>
                                </div>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="input-group">
                                            <input type="text" name="invoice_no" id="invoice_no" class="form-control" value="{{ $defaultInvoiceNo }}" placeholder="Otomatis sesuai format">
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default" id="btn-refresh-no" title="Generate ulang otomatis"><i class="fa fa-refresh"></i></button>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <select id="invoice_no_options" class="form-control"></select>
                                    </div>
                                </div>
                                <small class="text-muted" style="display:block; margin-top:5px;">Pilih nomor kosong yang tersedia. Rekomendasi terpilih otomatis; Anda tetap bisa mengetik nomor lain.</small>
                                <small class="text-danger" id="invoice-no-error" style="display:none;"></small>
                            </div>
                        </div>
                    </div>

                    {{-- Baris 1 --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tipe Invoice <span class="text-danger">*</span></label>
                                <select name="type" id="type" class="form-control" required>
                                    <option value="PROFORMA" {{ (!$po || $existingProformas->count() == 0) ? 'selected' : '' }}>Proforma Invoice (DP)</option>
                                    <option value="FINAL" {{ ($po && $existingProformas->count() > 0) ? 'selected' : '' }}>Invoice Final (Pelunasan)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" style="display:none;">
                            <div class="form-group">
                                <label>Company</label>
                                <select name="company_id" id="company_id" class="form-control select2-form">
                                    <option value="">-- Pilih Company --</option>
                                    @foreach($companies as $c)
                                        <option value="{{ $c->id }}" data-nama="{{ strtolower($c->nama) }}">{{ $c->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Rekening Bank <span class="text-danger">*</span></label>
                                <select name="bank_account_id" id="bank_account_id" class="form-control" required>
                                    <option value="">-- Pilih Rekening --</option>
                                    @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->bank->bank_name ?? 'Bank' }} - {{ $acc->account_number }} ({{ $acc->account_name }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PPN <span class="text-danger">*</span></label>
                                <select name="ppn_mode" id="ppn_mode" class="form-control" required>
                                    <option value="0">Non PPN (0%)</option>
                                    <option value="ppn">PPN ({{ $ppnRate }}%)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Baris 2 --}}
                    <div class="row">
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Invoice Date <span class="text-danger">*</span></label>
                                <input type="date" name="invoice_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Jatuh Tempo</label>
                                <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(30)->format('Y-m-d') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Baris 3 --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Catatan</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan..."></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Proforma DP Section --}}
                    <div id="proforma-section" class="well well-sm" style="background:#f5faff;border-color:#d0e7ff;">
                        <h5 style="margin-top:0;"><i class="fa fa-money"></i> Pengaturan Uang Muka (DP)</h5>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Mode DP</label>
                                    <select name="dp_mode" id="dp_mode" class="form-control">
                                        <option value="percentage">Persentase (%)</option>
                                        <option value="nominal">Nominal (Rp)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3" id="dp-pct-group">
                                <div class="form-group">
                                    <label>DP Persen</label>
                                    <div class="input-group">
                                        <input type="number" name="dp_percentage" id="dp_percentage" class="form-control" value="50" min="1" max="100" step="any">
                                        <span class="input-group-addon">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3" id="dp-nom-group" style="display:none;">
                                <div class="form-group">
                                    <label>DP Nominal</label>
                                    <div class="input-group">
                                        <span class="input-group-addon">Rp</span>
                                        <input type="number" name="dp_amount" id="dp_amount_input" class="form-control" value="0" min="0" step="any">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Final Section --}}
                    <div id="final-section" style="display:none;">
                        <div class="well well-sm" style="background:#f5fff5;border-color:#c5e8c5;">
                            <h5 style="margin-top:0;"><i class="fa fa-balance-scale"></i> Info Pelunasan</h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="text-muted">Total DP Terverifikasi</label>
                                    <p style="font-size:16px;font-weight:bold;color:#4CAF50;" id="dp-paid-display">Rp 0</p>
                                </div>
                                <div class="col-md-4">
                                    <label class="text-muted">Estimasi Sisa Tagihan</label>
                                    <p style="font-size:16px;font-weight:bold;color:#F44336;" id="sisa-tagihan-display">-</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Proforma Include Section --}}
                    <div id="proforma-include-section" class="well well-sm" style="{{ $existingProformas->count() > 0 ? '' : 'display:none;' }}">
                        <label style="font-weight:600;cursor:pointer;margin-bottom:4px;">
                            <input type="checkbox" name="include_proformas" id="include_proformas" value="1" checked>
                            Sertakan sisa tagihan Proforma ke Final Invoice ini
                        </label>
                        <div id="proforma-include-text" style="font-size:12px;color:#777;">
                            @foreach($existingProformas as $index => $ep)
                                {{ $ep->invoice_no }} (sisa Rp {{ number_format($ep->unpaid_balance, 0, ',', '.') }}){{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        </div>
                    </div>

                    {{-- Items --}}
                    <hr>
                    <h5><i class="fa fa-list"></i> Rincian Item</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-condensed">
                            <thead style="background:#f7f7f7;">
                                <tr>
                                    <th>Item / Deskripsi</th>
                                    <th width="80">Netto</th>
                                    <th width="90">Qty PO</th>
                                    <th width="130">Qty Invoice</th>
                                    <th width="150">Harga/Satuan</th>
                                    <th width="150">Subtotal</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-body">
                                @if($po)
                                    @foreach($po->items as $idx => $item)
                                        @php
                                            $prodName = '';
                                            if ($item->item_type === 'INGREDIENT' && $item->ingredient) {
                                                $prodName = $item->ingredient->ingredient_name ?? '';
                                            } elseif ($item->item_type === 'PACKAGING' && $item->packaging) {
                                                $prodName = \App\Models\PackagingType::formatDisplayName($item->packaging);
                                            } elseif ($item->product) {
                                                $prodName = $item->product->name ?? '';
                                            }

                                            // Label item: [Deskripsi] - [MEREK Produk]
                                            // Merek kapital semua, produk kapital di awal kata.
                                            $descText = trim((string) ($item->description ?? ''));
                                            $brandText = trim((string) ($item->brand?->brand_name
                                                ?? $item->product?->brand?->brand_name
                                                ?? $po->brand?->brand_name
                                                ?? ''));
                                            $brandText = mb_strtoupper($brandText);
                                            $prodName  = trim((string) $prodName);
                                            if ($prodName !== '') {
                                                $prodName = ucwords(mb_strtolower($prodName));
                                            }

                                            $brandProduct = trim($brandText . ' ' . $prodName);
                                            $label = collect([$descText, $brandProduct])
                                                ->filter(fn ($part) => $part !== '')
                                                ->implode(' - ');
                                            if (!$label) $label = '-';
                                        @endphp
                                        <tr>
                                            <td>
                                                <input type="hidden" name="items[{{ $idx }}][description]" value="{{ $label }}">
                                                <input type="hidden" name="items[{{ $idx }}][netto]" value="{{ $item->netto ?? 0 }}">
                                                <strong>{{ $label }}</strong>
                                                @if($item->formula)<br><small class="text-muted"><i class="fa fa-flask"></i> {{ $item->formula->formula_no }}</small>@endif
                                            </td>
                                            <td class="text-center">{{ $item->netto ? number_format($item->netto,2,',','.') : '-' }} @if($item->netto && $item->uom)<small class="text-muted">{{ $item->uom->symbol }}</small>@endif</td>
                                            <td class="text-right">{{ rtrim(rtrim(number_format((float) $item->qty, 3, ',', '.'), '0'), ',') }}</td>
                                            <td><input type="number" name="items[{{ $idx }}][qty]" class="form-control input-sm item-qty" value="{{ $item->qty }}" step="any" min="0" required></td>
                                            <td><input type="number" name="items[{{ $idx }}][price]" class="form-control input-sm item-price" value="{{ $item->price_per_qty ?? 0 }}" step="any" required></td>
                                            <td><input type="text" class="form-control input-sm item-subtotal" readonly></td>
                                            <td><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <button type="button" class="btn btn-default btn-sm" id="btn-add-row">
                        <i class="fa fa-plus"></i> Tambah Item Manual
                    </button>

                    {{-- Summary Kalkulasi --}}
                    <div class="row" style="margin-top:15px;">
                        <div class="col-md-6 col-md-offset-6">
                            <table class="table table-condensed table-bordered">
                                <tr>
                                    <td>
                                        Subtotal Item
                                        <button type="button" class="btn btn-xs btn-warning pull-right" id="btn-discount" title="Atur Diskon">
                                            <i class="fa fa-tag"></i> Diskon
                                        </button>
                                    </td>
                                    <td class="text-right" id="sum-subtotal">Rp 0</td>
                                </tr>
                                <tr id="row-discount" style="display:none;">
                                    <td class="text-muted">Diskon <span id="discount-label-pct"></span></td>
                                    <td class="text-right text-danger" id="sum-discount">- Rp 0</td>
                                </tr>
                                <tr id="row-after-discount" style="display:none;">
                                    <td class="text-muted">Setelah Diskon</td>
                                    <td class="text-right" id="sum-after-discount">Rp 0</td>
                                </tr>
                                <tr id="row-ppn" style="display:none;">
                                    <td>PPN <span id="ppn-rate-label">{{ $ppnRate }}%</span></td>
                                    <td class="text-right" id="sum-ppn">Rp 0</td>
                                </tr>
                                <tr id="row-pph23" style="display:none;">
                                    <td>PPh Pasal 23 <span id="pph23-rate-label">{{ $pph23Rate }}%</span> <small class="text-muted">(pengurang)</small></td>
                                    <td class="text-right text-danger" id="sum-pph23">- Rp 0</td>
                                </tr>
                                <tr class="active">
                                    <td><strong>Grand Total</strong></td>
                                    <td class="text-right text-primary" style="font-size:15px;" id="sum-grand"><strong>Rp 0</strong></td>
                                </tr>
                                <tr id="row-dp" style="display:none;">
                                    <td>Uang Muka (DP) <span id="dp-pct-label"></span></td>
                                    <td class="text-right text-info" id="sum-dp">Rp 0</td>
                                </tr>
                            </table>

                            {{-- PPh23 Toggle --}}
                            <div class="form-group">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="is_pph23" id="is_pph23" value="1">
                                        Kenakan PPh Pasal 23 ({{ $pph23Rate }}%)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="confirm-data-check" style="margin-top:15px; margin-bottom:10px;">
                        <input type="checkbox" id="confirm-data-checked" name="confirm_data_checked" value="1" required
                            data-parsley-required-message="Wajib dicentang sebelum menyimpan."
                            data-parsley-errors-container="#confirm-data-error">
                        <label for="confirm-data-checked">
                            <span class="confirm-data-box"><i class="fa fa-check"></i></span>
                            <span>Saya sudah mengecek data invoice sebelum menyimpan.</span>
                        </label>
                    </div>
                    <div id="confirm-data-error" class="confirm-data-error text-danger" style="margin-top:5px;"></div>

                    <div class="form-group" style="margin-top:10px;">
                        <button type="submit" class="btn btn-success btn-lg" id="btn-submit">
                            <i class="fa fa-check"></i> <span id="btn-label">Simpan Proforma Invoice</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal Diskon --}}
<div class="modal fade" id="modal-discount" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-tag"></i> Atur Diskon</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Mode Diskon</label>
                    <select id="modal-discount-mode" class="form-control">
                        <option value="nominal">Nominal (Rp)</option>
                        <option value="percentage">Persentase (%)</option>
                    </select>
                </div>
                <div class="form-group" id="modal-disc-nom-group">
                    <label>Nominal Diskon</label>
                    <div class="input-group">
                        <span class="input-group-addon">Rp</span>
                        <input type="number" id="modal-discount-nominal" class="form-control" value="0" min="0" step="any">
                    </div>
                </div>
                <div class="form-group" id="modal-disc-pct-group" style="display:none;">
                    <label>Persentase Diskon</label>
                    <div class="input-group">
                        <input type="number" id="modal-discount-pct" class="form-control" value="0" min="0" max="100" step="any">
                        <span class="input-group-addon">%</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-apply-discount">Terapkan</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Nomor Invoice Terpakai --}}
<div class="modal fade" id="modal-used-invoice-no" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-list"></i> Nomor Invoice Terpakai — <span id="used-no-period">-</span></h4>
            </div>
            <div class="modal-body">
                <p class="text-muted" style="margin-bottom:10px;">
                    Seri aktif: <strong id="used-no-series">-</strong>
                </p>
                <div class="table-responsive" style="max-height:420px; overflow-y:auto;">
                    <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th style="width:50px;">No</th>
                                <th>No. Invoice</th>
                                <th>Tanggal</th>
                                <th>PO</th>
                            </tr>
                        </thead>
                        <tbody id="used-no-body">
                            <tr><td colspan="4" class="text-center text-muted">Memuat...</td></tr>
                        </tbody>
                    </table>
                </div>
                <small class="text-muted">Hanya menampilkan nomor dengan seri yang sama. Nomor lama yang masih memakai format sebelumnya tetap dihitung. Nomor yang tidak ada di daftar berarti masih kosong.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    var ppnRate   = {{ $ppnRate }};
    var pph23Rate = {{ $pph23Rate }};
    var rowIdx    = {{ $po ? $po->items->count() : 0 }};
    var discountAmt = 0, discountPct = 0, discountMode = 'nominal';

    var confirmDataCheck = document.getElementById('confirm-data-checked');
    if (confirmDataCheck) {
        var updateConfirmMessage = function () {
            confirmDataCheck.setCustomValidity(confirmDataCheck.checked ? '' : 'Wajib dicentang sebelum menyimpan.');
        };
        confirmDataCheck.addEventListener('change', updateConfirmMessage);
        updateConfirmMessage();
    }

    if ($.fn.select2) {
        $('#select-po').select2({
            placeholder: '-- Pilih PO --',
            width: '100%',
            theme: 'bootstrap',
            minimumInputLength: 0,
            ajax: {
                url: "{{ route('invoices.purchase-orders') }}",
                dataType: 'json',
                delay: 300,
                data: function(params) {
                    return { q: params.term, page: params.page || 1 };
                },
                processResults: function(data) {
                    return { results: data.results, pagination: data.pagination };
                },
                cache: true
            }
        });

        $('#select-po').on('select2:select', function(e) {
            var code = (e.params.data && e.params.data.supplier_code) ? e.params.data.supplier_code : 'SUPP';
            $(this).find(':selected').attr('data-supplier-code', code);
        });

        $('#select-po').on('select2:open', function() {
            var $search = $(this).data('select2').dropdown.$search;
            if ($search && !$search.val()) { $search.trigger('input'); }
        });

        $('.select2-form').select2();
    }

    // Cocokkan supplier name dengan company, lalu fetch bank accounts
    function matchCompanyBySupplier(supplierName) {
        if (!supplierName) return;
        var s = supplierName.toLowerCase();
        var matched = null;
        $('#company_id option[data-nama]').each(function() {
            var c = ($(this).data('nama') || '').toLowerCase();
            if (c && (s.indexOf(c) !== -1 || c.indexOf(s) !== -1)) {
                matched = $(this).val();
                return false;
            }
        });
        if (matched) {
            $('#company_id').val(matched);
            if ($.fn.select2) { $('#company_id').trigger('change.select2'); }
            fetchBankAccounts(matched);
        }
    }

    function fetchBankAccounts(companyId) {
        if (!companyId) { $('#bank_account_id').html('<option value="">-- Pilih Rekening --</option>'); return; }
        $('#bank_account_id').html('<option value="">Memuat rekening...</option>').prop('disabled', true);
        $.get("{{ url('portal/invoices/bank-accounts-by-company') }}/" + companyId).done(function(res) {
            $('#bank_account_id').html('<option value="">-- Pilih Rekening --</option>');
            $.each(res, function(i, acc) { $('#bank_account_id').append('<option value="'+acc.id+'">'+acc.label+'</option>'); });
            if (res.length === 1) { $('#bank_account_id').val(res[0].id); }
        }).fail(function() {
            $('#bank_account_id').html('<option value="">-- Gagal memuat --</option>');
        }).always(function() { $('#bank_account_id').prop('disabled', false); });
    }

    // Manual company change → fetch bank accounts
    $('#company_id').on('change', function() { fetchBankAccounts($(this).val()); });

    // Preview No. Invoice (default format), bisa di-custom user
    function refreshInvoiceNo() {
        var poId = $('#select-po').val();
        if (!poId) {
            $('#invoice_no').val('');
            $('#invoice_no_options').empty();
            return;
        }
        var type = $('#type').val();
        var code = $('#select-po').find(':selected').data('supplier-code') || 'SUPP';
        var isPpn = $('#ppn_mode').val() === 'ppn' ? 1 : 0;
        $.get("{{ url('portal/invoices/preview-no') }}", { type: type, supplier_code: code, is_ppn: isPpn }).done(function(res) {
            var options = res.options || [];
            if (!options.length && res.invoice_no) { options = [res.invoice_no]; }

            var $options = $('#invoice_no_options').empty();
            $.each(options, function(i, no) {
                $options.append($('<option>').val(no).text(no + (i === 0 ? ' (Rekomendasi)' : '')));
            });

            if (options.length) {
                $('#invoice_no').val(res.invoice_no || options[0]);
                $options.val(res.invoice_no || options[0]);
            } else {
                $('#invoice_no').val('');
            }

            checkInvoiceNoUnique();
        });
    }
    $('#btn-refresh-no').on('click', refreshInvoiceNo);

    $('#invoice_no_options').on('change', function() {
        var val = $(this).val();
        if (!val) return;
        $('#invoice_no').val(val);
        checkInvoiceNoUnique();
    });

    $('#invoice_no').on('input', function() {
        if ($('#invoice_no_options').val() !== $(this).val()) {
            $('#invoice_no_options').val('');
        }
    });

    $('#btn-used-no').on('click', function() {
        var poId = $('#select-po').val();
        if (!poId) {
            Swal.fire('Peringatan', 'Pilih Purchase Order terlebih dahulu.', 'warning');
            return;
        }

        var type = $('#type').val();
        var code = $('#select-po').find(':selected').data('supplier-code') || 'SUPP';
        var isPpn = $('#ppn_mode').val() === 'ppn';
        var seriesLabel = (type === 'PROFORMA' ? 'Proforma (PI)' : 'Final (INV)') + ' / ' + code + ' / ' + (isPpn ? 'PPN' : 'Non-PPN');

        $('#used-no-period').text('-');
        $('#used-no-series').text(seriesLabel);
        $('#used-no-body').html('<tr><td colspan="4" class="text-center text-muted">Memuat...</td></tr>');
        $('#modal-used-invoice-no').modal('show');

        $.get("{{ url('portal/invoices/used-numbers') }}", {
            supplier_code: code,
            type: type,
            is_ppn: isPpn ? 1 : 0
        })
            .done(function(res) {
                $('#used-no-period').text(res.period || '-');
                var invoices = res.invoices || [];
                if (!invoices.length) {
                    $('#used-no-body').html('<tr><td colspan="4" class="text-center text-muted">Belum ada nomor terpakai untuk seri ini di bulan ini.</td></tr>');
                    return;
                }

                var html = '';
                $.each(invoices, function(i, inv) {
                    html += '<tr>';
                    html += '<td>' + (i + 1) + '</td>';
                    html += '<td>' + escHtml(inv.invoice_no || '-') + '</td>';
                    html += '<td>' + escHtml(inv.created_at || '-') + '</td>';
                    html += '<td>' + escHtml(inv.po_number || '-') + '</td>';
                    html += '</tr>';
                });
                $('#used-no-body').html(html);
            })
            .fail(function() {
                $('#used-no-body').html('<tr><td colspan="4" class="text-center text-danger">Gagal memuat data.</td></tr>');
            });
    });

    // Cek keunikan No. Invoice langsung ke database
    function checkInvoiceNoUnique() {
        var val = $.trim($('#invoice_no').val());
        var $err = $('#invoice-no-error');
        if (!val) { $err.hide(); $('#btn-submit').prop('disabled', false); return; }
        $.get("{{ url('portal/invoices/check-no') }}", { invoice_no: val }).done(function(res) {
            if (res.exists) {
                $err.text('No. Invoice "' + val + '" sudah digunakan oleh invoice lain. Gunakan nomor lain.');
                $err.show();
                $('#btn-submit').prop('disabled', true);
            } else {
                $err.hide();
                $('#btn-submit').prop('disabled', false);
            }
        });
    }
    $('#invoice_no').on('blur change', checkInvoiceNoUnique);

    @if($po)
        $('#form-generate').attr('action', "{{ route('invoices.generate-from-po', $po->id) }}");
        $('#po-title-label').html('dari PO: <strong>{{ $po->po_number }}</strong>');
        showPoInfo({ supplier_name: "{{ ($po->supplier->prefix ? $po->supplier->prefix . ' ' : '') . ($po->supplier->supplier_name ?? '-') }}", customer_name: "{{ $po->customer ? ($po->customer->greeting ? $po->customer->greeting . ' ' . $po->customer->nama_customer : $po->customer->nama_customer) : '-' }}", po_date_fmt: "{{ $po->po_date ? $po->po_date->format('d/m/Y') : '-' }}", grand_total: {{ $po->grand_total ?? 0 }}, tax_status: {{ $po->tax_status ?? 0 }} });
        $('#total-dp-paid').val({{ $totalDpPaid }});
        if ({{ $po->tax_status ?? 0 }} == 1) { $('#ppn_mode').val('ppn'); }
        matchCompanyBySupplier("{{ strtolower($po->supplier->supplier_name ?? '') }}");
    @endif

    calculateAll(); toggleSections(); refreshInvoiceNo();

    // PO change
    $('#select-po').on('change', function() {
        var poId = $(this).val();
        if (!poId) { $('#items-body').empty(); $('#po-info-bar').hide(); $('#invoice-no-row').hide(); $('#form-generate').attr('action',''); rowIdx=0; calculateAll(); return; }
        $.get("{{ url('portal/purchase-orders-in') }}/" + poId).done(function(res) {
            $('#form-generate').attr('action', "{{ url('portal/invoices/generate-from-po') }}/" + poId);
            $('#po-title-label').html('dari PO: <strong>' + res.po_number + '</strong>');
            var supplierName = res.supplier ? res.supplier.supplier_name : '-';
            var supplierLabel = res.supplier ? ((res.supplier.prefix ? res.supplier.prefix + ' ' : '') + res.supplier.supplier_name) : '-';
            var customerName = res.customer ? ((res.customer.greeting ? res.customer.greeting + ' ' : '') + res.customer.nama_customer) : '-';
            showPoInfo({ supplier_name: supplierLabel, customer_name: customerName, po_date_fmt: res.po_date ? formatDate(res.po_date) : '-', grand_total: parseFloat(res.grand_total)||0, tax_status: res.tax_status });
            if (res.tax_status == 1) { $('#ppn_mode').val('ppn'); } else { $('#ppn_mode').val('0'); }
            $('#total-dp-paid').val(parseFloat(res.total_dp_paid)||0);
            var pfTexts = [];
            if (res.proformas && res.proformas.length) {
                res.proformas.forEach(function(pf) {
                    var sisa = Math.max(0, (parseFloat(pf.grand_total)||0) - (parseFloat(pf.total_paid)||0));
                    pfTexts.push(pf.invoice_no + ' (sisa Rp ' + fmtNum(sisa) + ')');
                });
                $('#proforma-include-text').text(pfTexts.join(', '));
                if ($('#type').val() === 'FINAL') { $('#proforma-include-section').show(); }
            } else {
                $('#proforma-include-section').hide();
            }
            if (res.supplier && res.supplier.supplier_name) { matchCompanyBySupplier(supplierName); }
            $('#items-body').empty(); rowIdx = 0;
            if (res.items && res.items.length) {
                res.items.forEach(function(item) {
                    var prodName = '';
                    if (item.item_type === 'INGREDIENT' && item.ingredient) {
                        prodName = item.ingredient.ingredient_name || '';
                    } else if (item.item_type === 'PACKAGING' && item.packaging) {
                        prodName = item.packaging.full_name || item.packaging.package_name || '';
                    } else if (item.product) {
                        prodName = item.product.name || '';
                    }

                    // Label item: [Deskripsi] - [MEREK Produk]
                    // Merek kapital semua, produk kapital di awal kata.
                    var descText = (item.description || '').trim();
                    var brandText = ((item.brand && item.brand.brand_name)
                        || (item.product && item.product.brand && item.product.brand.brand_name)
                        || (res.brand && res.brand.brand_name)
                        || '').trim().toUpperCase();

                    var brandProduct = [brandText, titleCase(prodName.trim())]
                        .filter(function(part) { return part !== ''; })
                        .join(' ');
                    var label = [descText, brandProduct]
                        .filter(function(part) { return part !== ''; })
                        .join(' - ');
                    if (!label) label = '-';
                    var formulaNo = (item.formula && item.formula.formula_no) ? item.formula.formula_no : '';
                    var netto = parseFloat(item.netto)||0;
                    var uomSym = item.uom ? (item.uom.symbol||'') : '';
                    var qty = parseFloat(item.qty)||0;
                    
                    var price = parseFloat(item.price_per_qty)||0;
                    var nettoCell = netto > 0 ? fmtNum(netto)+' <small class="text-muted">'+uomSym+'</small>' : '-';
                    var descHtml = '<strong>'+escHtml(label)+'</strong>';
                    if (formulaNo) { descHtml += '<br><small class="text-muted"><i class="fa fa-flask"></i> '+escHtml(formulaNo)+'</small>'; }
                    $('#items-body').append('<tr><td><input type="hidden" name="items['+rowIdx+'][description]" value="'+escHtml(label)+'"><input type="hidden" name="items['+rowIdx+'][netto]" value="'+netto+'">'+descHtml+'</td><td class="text-center">'+nettoCell+'</td><td class="text-right">'+fmtNum(qty)+'</td><td><input type="number" name="items['+rowIdx+'][qty]" class="form-control input-sm item-qty" value="'+qty+'" step="any" min="0" required></td><td><input type="number" name="items['+rowIdx+'][price]" class="form-control input-sm item-price" value="'+price+'" step="any" required></td><td><input type="text" class="form-control input-sm item-subtotal" readonly></td><td><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td></tr>');
                    rowIdx++;
                });
            }
            calculateAll();
            refreshInvoiceNo();
        }).fail(function() { Swal.fire('Error','Gagal memuat data PO.','error'); });
    });

    function showPoInfo(d) {
        $('#po-supplier').html('<strong>'+d.supplier_name+'</strong>');
        $('#po-customer').html('<strong>'+(d.customer_name||'-')+'</strong>');
        $('#po-date').text(d.po_date_fmt);
        $('#po-grand-total').text('Rp '+fmtRp(d.grand_total));
        $('#po-ppn').html(d.tax_status==1 ? '<span class="label label-success">PPN</span>' : '<span class="label label-default">Non PPN</span>');
        $('#po-info-bar').show();
        $('#invoice-no-row').show();
    }

    // Add row
    $('#btn-add-row').on('click', function() {
        $('#items-body').append('<tr><td><input type="text" name="items['+rowIdx+'][description]" class="form-control input-sm" placeholder="Deskripsi item" required><input type="hidden" name="items['+rowIdx+'][netto]" value="0"></td><td class="text-center">-</td><td class="text-right">-</td><td><input type="number" name="items['+rowIdx+'][qty]" class="form-control input-sm item-qty" value="1" step="any" min="0" required></td><td><input type="number" name="items['+rowIdx+'][price]" class="form-control input-sm item-price" value="0" step="any" required></td><td><input type="text" class="form-control input-sm item-subtotal" readonly></td><td><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i></button></td></tr>');
        rowIdx++; calculateAll();
    });
    $(document).on('click', '.btn-remove-row', function() {
        if ($('#items-body tr').length <= 1) { Swal.fire('Peringatan','Minimal 1 item.','warning'); return; }
        $(this).closest('tr').remove(); calculateAll();
    });

    // Discount modal
    $('#btn-discount').on('click', function() {
        $('#modal-discount-mode').val(discountMode).trigger('change');
        $('#modal-discount-nominal').val(discountAmt);
        $('#modal-discount-pct').val(discountPct);
        $('#modal-discount').modal('show');
    });
    $('#modal-discount-mode').on('change', function() {
        if ($(this).val() === 'percentage') { $('#modal-disc-nom-group').hide(); $('#modal-disc-pct-group').show(); }
        else { $('#modal-disc-nom-group').show(); $('#modal-disc-pct-group').hide(); }
    });
    $('#btn-apply-discount').on('click', function() {
        discountMode = $('#modal-discount-mode').val();
        discountPct  = parseFloat($('#modal-discount-pct').val()) || 0;
        discountAmt  = parseFloat($('#modal-discount-nominal').val()) || 0;
        $('#discount_mode').val(discountMode);
        $('#discount_percentage').val(discountPct);
        $('#discount_amount').val(discountAmt);
        $('#modal-discount').modal('hide');
        calculateAll();
    });

    // Events
    $('#type').on('change', function() { toggleSections(); calculateAll(); refreshInvoiceNo(); });
    $('#dp_mode').on('change', function() {
        if ($(this).val()==='percentage') { $('#dp-pct-group').show(); $('#dp-nom-group').hide(); }
        else { $('#dp-pct-group').hide(); $('#dp-nom-group').show(); }
        calculateAll();
    });
    $('#ppn_mode').on('change', function() { calculateAll(); refreshInvoiceNo(); });
    $('#is_pph23').on('change', calculateAll);
    $(document).on('input', '.item-qty, .item-price, #dp_percentage, #dp_amount_input', calculateAll);

    function toggleSections() {
        var type = $('#type').val();
        if (type === 'PROFORMA') {
            $('#proforma-section').show(); $('#final-section').hide(); $('#row-dp').show();
            $('#proforma-include-section').hide();
            $('#btn-label').text('Simpan Proforma Invoice');
        } else {
            $('#proforma-section').hide(); $('#final-section').show(); $('#row-dp').hide();
            if ($('#proforma-include-text').text().trim() !== '') { $('#proforma-include-section').show(); }
            $('#btn-label').text('Simpan Invoice Final');
        }
    }

    function calculateAll() {
        var subtotal = 0;
        $('.item-qty').each(function() {
            var row = $(this).closest('tr');
            var qty = parseFloat($(this).val())||0;
            var price = parseFloat(row.find('.item-price').val())||0;
            var sub = qty * price;
            row.find('.item-subtotal').val('Rp '+fmtRp(sub));
            subtotal += sub;
        });

        // Discount
        var disc = discountMode === 'percentage' ? subtotal * discountPct / 100 : discountAmt;
        var afterDisc = subtotal - disc;

        // PPN
        var isPpn = $('#ppn_mode').val() === 'ppn';
        var ppn   = isPpn ? afterDisc * ppnRate / 100 : 0;

        // PPh23
        var isPph23 = $('#is_pph23').is(':checked');
        var pph23   = isPph23 ? afterDisc * pph23Rate / 100 : 0;

        // Grand Total
        var grand = afterDisc + ppn - pph23;

        // DP
        var type = $('#type').val();
        var dpAmt = 0;
        if (type === 'PROFORMA') {
            if ($('#dp_mode').val() === 'percentage') {
                dpAmt = grand * ((parseFloat($('#dp_percentage').val())||0) / 100);
            } else {
                dpAmt = parseFloat($('#dp_amount_input').val())||0;
            }
        }

        // Update UI
        $('#sum-subtotal').text('Rp '+fmtRp(subtotal));
        if (disc > 0) {
            $('#row-discount').show();
            $('#row-after-discount').show();
            var discLabel = discountMode === 'percentage' ? '('+discountPct+'%)' : '';
            $('#discount-label-pct').text(discLabel);
            $('#sum-discount').text('- Rp '+fmtRp(disc));
            $('#sum-after-discount').text('Rp '+fmtRp(afterDisc));
        } else {
            $('#row-discount').hide();
            $('#row-after-discount').hide();
        }
        if (isPpn) { $('#row-ppn').show(); $('#sum-ppn').text('Rp '+fmtRp(ppn)); } else { $('#row-ppn').hide(); }
        if (isPph23) { $('#row-pph23').show(); $('#sum-pph23').text('- Rp '+fmtRp(pph23)); } else { $('#row-pph23').hide(); }
        $('#sum-grand').html('<strong>Rp '+fmtRp(grand)+'</strong>');
        if (type === 'PROFORMA') {
            var dpPct = parseFloat($('#dp_percentage').val())||0;
            $('#dp-pct-label').text($('#dp_mode').val()==='percentage' ? '('+dpPct+'%)' : '');
            $('#sum-dp').text('Rp '+fmtRp(dpAmt));
        }

        // Final sisa
        var totalDpPaid = parseFloat($('#total-dp-paid').val())||0;
        if (type === 'FINAL') {
            $('#sisa-tagihan-display').text('Rp '+fmtRp(Math.max(0, grand - totalDpPaid)));
        }
    }

    function formatDate(str) { var p=str.split('T')[0].split('-'); return p[2]+'/'+p[1]+'/'+p[0]; }
    function fmtRp(v) { return parseFloat(v||0).toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2}); }
    function fmtNum(v) { return parseFloat(v||0).toLocaleString('id-ID',{minimumFractionDigits:0,maximumFractionDigits:0}); }
    function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    // Kapital di awal tiap kata (contoh: "CHAVIVA ..." -> "Chaviva ...").
    function titleCase(s) { return String(s||'').toLowerCase().replace(/(^|\s)\S/g, function(c) { return c.toUpperCase(); }); }

    $('#form-generate').on('submit', function(e) {
        e.preventDefault();
        if (!$(this).attr('action')) { Swal.fire('Peringatan','Pilih Purchase Order terlebih dahulu.','warning'); return; }
        if (!$('#confirm-data-checked').is(':checked')) {
            $('#confirm-data-checked')[0].reportValidity();
            return;
        }
        var btn = $('#btn-submit');
        btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        $.ajax({
            url: $(this).attr('action'), type: 'POST', data: $(this).serialize(),
            success: function(res) {
                if (res.success) { Swal.fire({title:'Berhasil!',text:res.message,icon:'success',confirmButtonText:'Lihat Invoice'}).then(function(){window.location.href=res.redirect;}); }
                else { Swal.fire('Gagal!',res.message||'Terjadi kesalahan.','error'); btn.prop('disabled',false).html('<i class="fa fa-check"></i> Simpan'); }
            },
            error: function(err) {
                var msg = err.responseJSON?.message || Object.values(err.responseJSON?.errors||{}).flat().join('\n') || 'Terjadi kesalahan.';
                Swal.fire('Gagal!',msg,'error');
                btn.prop('disabled',false).html('<i class="fa fa-check"></i> Simpan');
            }
        });
    });
});
</script>
@endpush
