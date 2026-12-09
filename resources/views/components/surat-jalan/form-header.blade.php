@php
    $d = $delivery;
    $sjNoVal       = $d ? $d->sj_no : ($previewNumber ?? '');
    $dateVal       = $d ? $d->delivery_date->format('Y-m-d') : now()->format('Y-m-d');
    $poDateVal     = $d && $d->po_date ? $d->po_date->format('d/m/Y') : '';
    $categoryCodeVal = $d && $d->category_code ? ($d->category_code instanceof \App\Enums\SuratJalanCategory ? $d->category_code->value : $d->category_code) : '';
    $customerIdVal = $d ? $d->customer_id : '';
    $phoneVal      = $d ? $d->phone_number : '';
    $senderPhoneVal = $d ? $d->sender_phone_number : '';
    $receiverVal   = $d ? $d->receiver_name : '';
    $addressVal    = $d ? $d->delivery_address : '';
    $noteVal       = $d ? $d->note : '';
    $companyIdVal  = $d ? $d->company_id : ($defaultCompanyId ?? '');
    $companyList   = $companies ?? collect();
@endphp

<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-file-text-o"></i> Data Surat Jalan</h3>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Company <span class="text-danger">*</span></label>
                    <select id="company_id" name="company_id" class="form-control" required>
                        <option value="">-- Pilih Company --</option>
                        @foreach($companyList as $company)
                            <option value="{{ $company->id }}" {{ $companyIdVal == $company->id ? 'selected' : '' }}>
                                {{ $company->nama }}{{ $company->code ? ' (' . $company->code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>No. Surat Jalan</label>
                    <input type="text" id="sj_no" name="sj_no" class="form-control" value="{{ $sjNoVal }}" placeholder="Nomor otomatis, dapat diubah manual">
                    <input type="hidden" id="sj_no_manual" name="sj_no_manual" value="0">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Tanggal Surat Jalan <span class="text-danger">*</span></label>
                    <input type="date" id="delivery_date" name="delivery_date" class="form-control" required value="{{ $dateVal }}">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Kategori <span class="text-danger">*</span></label>
                    <select id="category_id" name="category_code" class="form-control" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->value }}" data-code="{{ $cat->value }}"
                                {{ $categoryCodeVal == $cat->value ? 'selected' : '' }}>
                                {{ $cat->label() }} ({{ $cat->value }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>No. PO (Opsional)</label>
                    <select id="po_id" name="po_id" class="form-control select2-po"></select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Tanggal PO</label>
                    <input type="text" id="po_date" class="form-control" value="{{ $poDateVal }}" readonly>
                </div>
            </div>
        </div>

        <div class="row" id="po-existing-alert-row" style="display:none;">
            <div class="col-md-12">
                <div style="display:flex;align-items:flex-start;gap:12px;background:#fff8e6;border:1px solid #f5d78e;border-left:4px solid #f0a500;border-radius:8px;padding:12px 14px;margin-bottom:14px;box-shadow:0 1px 3px rgba(0,0,0,.04);">
                    <div style="width:34px;height:34px;flex:0 0 34px;border-radius:50%;background:#fef0c7;color:#b7791f;display:flex;align-items:center;justify-content:center;font-size:16px;">
                        <i class="fa fa-exclamation-triangle"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:700;color:#8a5a00;margin-bottom:2px;">PO sudah digunakan di Surat Jalan</div>
                        <div id="po-existing-alert-text" style="font-size:12px;color:#8a6d3b;line-height:1.5;"></div>
                    </div>
                    <button type="button" id="btn-check-po-existing" class="btn btn-warning btn-sm" style="white-space:nowrap;border-radius:6px;font-weight:600;">
                        <i class="fa fa-search"></i> Cek
                    </button>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Customer (Opsional)</label>
                    <select id="customer_id" name="customer_id" class="form-control select2-customer">
                        <option value="">-- Pilih Customer --</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" data-code="{{ $customer->code_cust }}"
                                {{ $customerIdVal == $customer->id ? 'selected' : '' }}>
                                {{ $customer->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group" id="address-select-wrap">
                    <label style="display:block;">Alamat Pengiriman
                        <a href="javascript:void(0);" class="btn-add-address pull-right" style="font-weight:normal;font-size:12px;" title="Tambah alamat baru ke customer ini (tersimpan ke CRM)">
                            <i class="fa fa-plus"></i> Tambah Alamat
                        </a>
                    </label>
                    <select id="customer_address_id" name="customer_address_id" class="form-control select2-address">
                        <option value="">-- Pilih Alamat --</option>
                        @if($d && $d->customerAddress)
                            <option value="{{ $d->customer_address_id }}" selected
                                data-address="{{ $d->customerAddress->address }}"
                                data-phone="{{ $d->customerAddress->phone_number }}"
                                data-name="{{ $d->customerAddress->name }}"
                                data-receiver="{{ $d->customerAddress->receiver_name }}">
                                {{ ($d->customerAddress->name ? $d->customerAddress->name . ' - ' : '') . ($d->customerAddress->address ?: $d->delivery_address) }}
                            </option>
                        @endif
                    </select>
                </div>
                <div class="form-group" id="address-manual-wrap" style="display:none;">
                    <label style="display:block;">Alamat Pengiriman
                        <a href="javascript:void(0);" class="btn-add-address pull-right" style="font-weight:normal;font-size:12px;" title="Tambah alamat baru ke customer ini (tersimpan ke CRM)">
                            <i class="fa fa-plus"></i> Tambah Alamat
                        </a>
                    </label>
                    <input type="text" id="delivery_address_manual" class="form-control" placeholder="Ketik alamat pengiriman" value="{{ $addressVal }}">
                </div>
                <input type="hidden" id="delivery_address" name="delivery_address" value="{{ $addressVal }}">
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="text" id="phone_number" name="phone_number" class="form-control" value="{{ $phoneVal }}" placeholder="Ketik no. telepon">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Nama Penerima <span class="text-danger">*</span></label>
                    <input type="text" id="receiver_name" name="receiver_name" class="form-control" required value="{{ $receiverVal }}" placeholder="Nama penerima di lokasi">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>No. Telepon Pengirim</label>
                    <input type="text" id="sender_phone_number" name="sender_phone_number" class="form-control" value="{{ $senderPhoneVal }}" placeholder="Ketik no. telepon pengirim">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Catatan</label>
                    <textarea id="note" name="note" class="form-control" rows="2">{{ $noteVal }}</textarea>
                </div>
            </div>
        </div>

        <input type="hidden" id="address_name" name="address_name">
    </div>
</div>

<div class="modal fade" id="poExistingModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius:10px;overflow:hidden;">
            <div class="modal-header" style="background:#fff;color:#2c3e50;border-bottom:1px solid #e5e5e5;">
                <button type="button" class="close" data-dismiss="modal" style="color:#333;opacity:.6;">&times;</button>
                <h4 class="modal-title"><i class="fa fa-file-text-o"></i> Data Surat Jalan <span id="poExistingModalPo" style="color:#b7791f;"></span></h4>
            </div>
            <div class="modal-body" id="poExistingModalBody" style="background:#f7f9fb;max-height:70vh;overflow-y:auto;"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
