@extends('layouts.admin.app')

@push('styles')
<style>
    .document-container {
        background: white;
        padding: 30px;
        border: 1px solid #ddd;
    }
    .doc-header {
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #333;
    }
    .doc-title {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 15px;
    }
    .doc-info {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .info-table {
        width: 100%;
        margin-bottom: 20px;
    }
    .info-table td {
        padding: 8px;
        border: 1px solid #ddd;
    }
    .info-table td:first-child {
        width: 30%;
        background: #f5f5f5;
        font-weight: 500;
    }
    .section-title {
        font-weight: bold;
        font-size: 16px;
        margin: 20px 0 10px 0;
        padding: 8px;
        background: #f0f0f0;
        border-left: 4px solid #337ab7;
    }
    .signoff-table {
        width: 100%;
        margin-top: 20px;
        border-collapse: collapse;
    }
    .signoff-table th,
    .signoff-table td {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: center;
    }
    .signoff-table th {
        background: #f5f5f5;
        font-weight: bold;
    }
    .attachment-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }
    .attachment-item {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: center;
    }
    .attachment-item img {
        max-width: 100%;
        height: auto;
        margin-bottom: 10px;
    }
    @media print {
        .no-print {
            display: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-inverse">
            <div class="panel-heading no-print">
                <h3 class="panel-title">{{ $page ?? 'Detail Product Approval' }}</h3>
            </div>
            <div class="panel-body">
                <div class="document-container">
                    <div class="doc-header">
                        <div class="doc-title">PRODUCT APPROVAL</div>
                        <div class="doc-info">
                            <div><strong>No. Dokumen:</strong> {{ $approval->approval_no }}</div>
                            <div><strong>Tanggal:</strong> {{ $approval->approval_date ? $approval->approval_date->format('d/m/Y') : '-' }}</div>
                        </div>
                        <div style="text-align: right;">
                            @php
                                $colors = [
                                    'draft' => 'default',
                                    'waiting_signoff' => 'warning',
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    'cancelled' => 'dark'
                                ];
                                $labels = [
                                    'draft' => 'Draft',
                                    'waiting_signoff' => 'Waiting Signoff',
                                    'approved' => 'Approved',
                                    'rejected' => 'Rejected',
                                    'cancelled' => 'Cancelled'
                                ];
                            @endphp
                            <span class="badge badge-{{ $colors[$approval->status] ?? 'default' }}" style="font-size: 14px; padding: 8px 12px;">
                                {{ $labels[$approval->status] ?? $approval->status }}
                            </span>
                        </div>
                    </div>

                    <div class="section-title">Produk Informasi</div>
                    <table class="info-table">
                        <tr>
                            <td>No. Permintaan Sampel</td>
                            <td>{{ $approval->formula->sampleRequest->no_request ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>No. Formulasi</td>
                            <td><strong class="text-primary">{{ $approval->formula->formula_no ?? '-' }}</strong></td>
                        </tr>
                        <tr>
                            <td>Nama Produk</td>
                            <td>{{ $approval->formula->product_name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Nama Produk Notifikasi</td>
                            <td>
                                @php
                                    $bpomProduct = \App\Models\BpomProduct::where('formula_id', $approval->formula_id)->with('bpom.brand')->first();
                                    if ($bpomProduct && $bpomProduct->bpom && $bpomProduct->bpom->brand) {
                                        echo '<strong>' . $bpomProduct->bpom->brand->brand_name . ' ' . $bpomProduct->product_name . '</strong>';
                                    } else {
                                        echo $approval->formula->product_name ?? '-';
                                        echo '<br><small class="text-warning"><i class="fa fa-info-circle"></i> Masih dalam proses pendaftaran BPOM</small>';
                                    }
                                @endphp
                            </td>
                        </tr>
                        <tr>
                            <td>Pabrik Manufacture</td>
                            <td>{{ $approval->manufacture->nama ?? '-' }}</td>
                        </tr>
                    </table>

                    <div class="section-title">Spesifikasi Analisis Produk</div>
                    <table class="info-table">
                        <tr>
                            <td>Bentuk</td>
                            <td>{{ $approval->formula->specification->form_types ?? $approval->formula->specification->form ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Warna</td>
                            <td>{{ $approval->formula->specification->color ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Aroma</td>
                            <td>{{ $approval->formula->specification->odor ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>pH</td>
                            <td>{{ $approval->formula->specification->ph_result ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Viskositas</td>
                            <td>{{ $approval->formula->specification->viscosity ?? '-' }}</td>
                        </tr>
                        @if($approval->application)
                        <tr>
                            <td>Aplikasi</td>
                            <td>{{ $approval->application }}</td>
                        </tr>
                        @endif
                        @if($approval->other_notes)
                        <tr>
                            <td>Lainnya</td>
                            <td>{{ $approval->other_notes }}</td>
                        </tr>
                        @endif
                    </table>

                    <div class="section-title">Lampiran Foto</div>
                    
                    <div style="margin-top: 20px;">
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
                            @php
                                $typeLabels = [
                                    'product_bulk' => 'Foto Sediaan',
                                    'primary_packaging' => 'Kemasan Primer',
                                    'secondary_packaging' => 'Kemasan Sekunder',
                                    'mockup' => 'Produk Jadi'
                                ];
                            @endphp
                            
                            @foreach(['product_bulk', 'primary_packaging', 'secondary_packaging', 'mockup'] as $type)
                            <div style="border: 1px solid #ddd; padding: 10px;">
                                <h5 style="font-weight: bold; margin-bottom: 10px; text-align: center; font-size: 14px;">{{ $typeLabels[$type] }}</h5>
                                
                                @if($approval->status !== 'approved')
                                <div class="no-print" style="margin-bottom: 10px; text-align: center;">
                                    <button class="btn btn-sm btn-success btn-upload" data-type="{{ $type }}">
                                        <i class="fa fa-upload"></i> Upload
                                    </button>
                                </div>
                                @endif
                                
                                <div id="attachments_{{ $type }}" style="min-height: 150px;">
                                    @php
                                        $attachments = $attachmentsByType->get($type, collect());
                                    @endphp
                                    @forelse($attachments as $attachment)
                                    <div class="attachment-item" id="attachment_{{ $attachment->id }}" style="margin-bottom: 10px; text-align: center;">
                                        @if(in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/webp']))
                                            <a href="{{ Storage::url($attachment->file_path) }}" target="_blank">
                                                <img src="{{ Storage::url($attachment->file_path) }}" alt="{{ $attachment->title ?? $attachment->file_name }}" style="max-width: 100%; height: auto; border: 1px solid #ddd;">
                                            </a>
                                        @elseif($attachment->mime_type === 'application/pdf')
                                            <div style="padding: 20px;">
                                                <i class="fa fa-file-pdf-o fa-3x text-danger"></i>
                                            </div>
                                        @else
                                            <div style="padding: 20px;">
                                                <i class="fa fa-file-o fa-3x text-muted"></i>
                                            </div>
                                        @endif
                                        <div style="margin-top: 10px;">
                                            @if($attachment->title)
                                                <strong style="font-size: 11px;">{{ $attachment->title }}</strong><br>
                                            @endif
                                            <small class="text-muted" style="font-size: 10px;">{{ $attachment->file_name }}</small><br>
                                            @if($attachment->description)
                                                <small style="font-size: 10px;">{{ $attachment->description }}</small><br>
                                            @endif
                                            <a href="{{ Storage::url($attachment->file_path) }}" target="_blank" class="btn btn-xs btn-primary" style="margin-top: 5px;">
                                                <i class="fa fa-download"></i>
                                            </a>
                                            @if($approval->status !== 'approved')
                                            <button class="btn btn-xs btn-danger btn-delete-attachment no-print" data-id="{{ $attachment->id }}" style="margin-top: 5px;">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                    @empty
                                    <div class="text-muted" style="padding: 20px; text-align: center; font-size: 12px;">Belum ada foto</div>
                                    @endforelse
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="section-title">Status Signoff</div>
                    
                    <table class="table table-bordered" style="margin-top: 20px;">
                        <thead>
                            <tr style="background: #f5f5f5;">
                                <th class="text-center" style="font-size: 16px; padding: 15px;">Paraf Petugas</th>
                                <th class="text-center" colspan="3" style="font-size: 16px; padding: 15px;">Disetujui oleh:</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="width: 25%; vertical-align: top; padding: 20px;">
                                    <div style="min-height: 150px;">
                                        <strong>Dibuat Oleh:</strong><br>
                                        {{ $approval->creator->name ?? '-' }}<br>
                                        <small class="text-muted">{{ $approval->created_at->format('d/m/Y H:i') }}</small>
                                    </div>
                                </td>
                                @foreach(['rnd' => 'RnD Lunaray', 'marketing' => 'Marketing', 'customer' => 'Customer'] as $roleKey => $roleLabel)
                                    @php
                                        $signoff = $approval->signoffs->where('role', $roleKey)->first();
                                    @endphp
                                    <td style="width: 25%; vertical-align: top; padding: 20px; text-align: center;">
                                        <div style="min-height: 150px;">
                                            @if($signoff && $signoff->sign_status === 'approved' && $signoff->verification_code)
                                                <div style="text-align: center;">
                                                    <div id="qr_{{ $roleKey }}" 
                                                         class="qr-signature-box" 
                                                         data-code="{{ $signoff->verification_code }}"
                                                         data-role="{{ $roleLabel }}"
                                                         data-signed-by="{{ $roleKey === 'customer' ? $signoff->signed_name : ($signoff->signedBy->name ?? '-') }}"
                                                         data-signed-at="{{ $signoff->signed_at ? $signoff->signed_at->format('d/m/Y H:i') : '-' }}"
                                                         style="display: inline-block; cursor: pointer; padding: 8px; border: 2px solid #ddd; background: white; border-radius: 4px; transition: all 0.3s;" 
                                                         onmouseover="this.style.borderColor='#337ab7'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.15)';"
                                                         onmouseout="this.style.borderColor='#ddd'; this.style.boxShadow='none';"></div>
                                                    <div style="margin-top: 12px;">
                                                        <strong>{{ $roleKey === 'customer' ? $signoff->signed_name : ($signoff->signedBy->name ?? '-') }}</strong><br>
                                                        <small class="text-muted">{{ $signoff->signed_at->format('d/m/Y H:i') }}</small>
                                                    </div>
                                                </div>
                                            @elseif($signoff && $signoff->sign_status === 'pending')
                                                @php
                                                    $canSign = false;
                                                    if ($roleKey === 'customer') {
                                                        $canSign = auth()->user()->can('sign customer approval');
                                                    } else {
                                                        $canSign = $signoff->canUserSign(auth()->id());
                                                    }
                                                @endphp
                                                @if($canSign)
                                                    <div style="padding: 30px 10px;">
                                                        @if($roleKey === 'customer')
                                                            <button class="btn btn-primary btn-sm" id="btnGenerateCustomerLink" style="margin-bottom: 10px;">
                                                                <i class="fa fa-link"></i> Generate Link
                                                            </button>
                                                            <div id="customerLinkContainer" style="display: none; margin-bottom: 10px;">
                                                                <div class="input-group input-group-sm">
                                                                    <input type="text" id="customerLinkInput" class="form-control" readonly style="font-size: 11px;">
                                                                    <span class="input-group-btn">
                                                                        <button class="btn btn-default" id="btnCopyLink" type="button">
                                                                            <i class="fa fa-copy"></i>
                                                                        </button>
                                                                    </span>
                                                                </div>
                                                                <small class="text-muted">Share link ini ke customer</small>
                                                            </div>
                                                            <br>
                                                        @endif
                                                        <button class="btn btn-success btn-sign" 
                                                                data-signoff-id="{{ $signoff->id }}"
                                                                data-role="{{ $signoff->role }}">
                                                            <i class="fa fa-pencil"></i><br>Tanda Tangan
                                                        </button>
                                                    </div>
                                                @else
                                                    <div style="padding: 30px 10px;">
                                                        <span class="badge badge-warning">Menunggu</span>
                                                    </div>
                                                @endif
                                            @elseif($signoff && $signoff->sign_status === 'rejected')
                                                <div style="padding: 30px 10px;">
                                                    <span class="badge badge-danger">Ditolak</span><br>
                                                    @if($signoff->note)
                                                        <small class="text-muted">{{ $signoff->note }}</small>
                                                    @endif
                                                </div>
                                            @else
                                                <div style="padding: 30px 10px;">
                                                    <span class="text-muted">-</span>
                                                </div>
                                            @endif
                                        </div>
                                        <div style="border-top: 1px solid #ddd; padding-top: 10px; margin-top: 10px;">
                                            <strong>{{ $roleLabel }}</strong>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>

                    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                        <small class="text-muted">
                            Dibuat oleh: {{ $approval->creator->name ?? '-' }} pada {{ $approval->created_at->format('d/m/Y H:i') }}
                            @if($approval->updater)
                                <br>Diupdate oleh: {{ $approval->updater->name }} pada {{ $approval->updated_at->format('d/m/Y H:i') }}
                            @endif
                        </small>
                    </div>
                </div>

                <div class="form-group no-print" style="margin-top: 20px;">
                    @can('edit product approvals')
                        @if($approval->status !== 'approved')
                        <a href="{{ route('product-approvals.edit', $approval->id) }}" class="btn btn-warning">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                        @endif
                    @endcan
                    <a href="{{ route('product-approvals.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <a href="{{ route('product-approvals.print', $approval->id) }}" class="btn btn-info" target="_blank">
                        <i class="fa fa-print"></i> Print PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tanda Tangan -->
<div class="modal fade" id="signModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tanda Tangan Approval</h4>
            </div>
            <form id="signForm">
                <input type="hidden" id="signoff_id" name="signoff_id">
                <input type="hidden" id="sign_role" name="sign_role">
                
                <div class="modal-body">
                    <div class="form-group" id="customer_name_group" style="display: none;">
                        <label for="customer_name">Nama Customer <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name" placeholder="Masukkan nama customer">
                    </div>
                    
                    <div class="form-group">
                        <label for="sign_note">Catatan (Opsional)</label>
                        <textarea class="form-control" id="sign_note" name="note" rows="3" placeholder="Tambahkan catatan jika diperlukan"></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Dengan menandatangani, Anda menyetujui approval ini. Kode verifikasi digital akan digenerate otomatis.
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="btnReject">
                        <i class="fa fa-times"></i> Tolak
                    </button>
                    <button type="button" class="btn btn-success" id="btnApprove">
                        <i class="fa fa-check"></i> Setuju & Tanda Tangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Lihat Tanda Tangan Digital -->
<div class="modal fade" id="viewSignatureModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-certificate"></i> Tanda Tangan Digital</h4>
            </div>
            <div class="modal-body">
                <div class="text-center" style="padding: 20px 0;">
                    <div id="view_qr_code_container" style="display: inline-block; padding: 15px; background: white; border: 2px solid #ddd; border-radius: 4px; margin-bottom: 20px;"></div>
                </div>
                
                <table class="table table-bordered">
                    <tr>
                        <th width="40%">Role</th>
                        <td id="view_role"></td>
                    </tr>
                    <tr>
                        <th>Ditandatangani Oleh</th>
                        <td id="view_signed_by"></td>
                    </tr>
                    <tr>
                        <th>Tanggal & Waktu</th>
                        <td id="view_signed_at"></td>
                    </tr>
                    <tr>
                        <th>Kode Verifikasi</th>
                        <td><code id="view_verification_code" style="font-size: 14px;"></code></td>
                    </tr>
                </table>
                
                <div class="alert alert-success">
                    <i class="fa fa-check-circle"></i> Tanda tangan digital ini telah terverifikasi dan sah
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Code -->
<div class="modal fade" id="verificationModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-check-circle text-success"></i> Tanda Tangan Berhasil</h4>
            </div>
            <div class="modal-body text-center">
                <div style="padding: 20px 0;">
                    <i class="fa fa-check-circle text-success" style="font-size: 64px;"></i>
                    <h4 style="margin: 20px 0 10px 0;">Approval Berhasil Ditandatangani</h4>
                    <p class="text-muted">Kode verifikasi digital telah digenerate</p>
                </div>
                
                <div class="form-group">
                    <label>Kode Verifikasi Digital</label>
                    <div style="background: #f5f5f5; padding: 15px; border-radius: 4px; border: 1px solid #ddd;">
                        <h4 id="verification_code_display" style="font-family: monospace; margin: 0; font-weight: bold;"></h4>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>QR Code</label><br>
                    <div id="qr_code_container" style="display: inline-block; padding: 10px; background: white; border: 1px solid #ddd; border-radius: 4px;"></div>
                </div>
                
                <div class="alert alert-info" style="text-align: left;">
                    <i class="fa fa-info-circle"></i> Simpan kode verifikasi ini untuk keperluan audit dan verifikasi dokumen
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" onclick="window.location.reload()">
                    <i class="fa fa-refresh"></i> Refresh Halaman
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Attachment -->
<div class="modal fade" id="uploadModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-upload"></i> Upload Foto</h4>
            </div>
            <form id="uploadForm" enctype="multipart/form-data">
                <input type="hidden" id="upload_type" name="type">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label for="upload_file">File <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="upload_file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                        <small class="text-muted">Format: JPG, PNG, WEBP, PDF. Max: 5MB</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="upload_title">Judul (Opsional)</label>
                        <input type="text" class="form-control" id="upload_title" name="title" placeholder="Masukkan judul foto">
                    </div>
                    
                    <div class="form-group">
                        <label for="upload_description">Deskripsi (Opsional)</label>
                        <textarea class="form-control" id="upload_description" name="description" rows="3" placeholder="Masukkan deskripsi"></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnUpload">
                        <i class="fa fa-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
function viewSignature(code, role, signedBy, signedAt) {
    $('#view_role').text(role);
    $('#view_signed_by').text(signedBy);
    $('#view_signed_at').text(signedAt);
    $('#view_verification_code').text(code);
    
    $('#view_qr_code_container').html('');
    const qrContainer = document.getElementById('view_qr_code_container');
    qrContainer.style.position = 'relative';
    
    const verifyUrl = window.location.origin + '/verify/' + code;
    
    new QRCode(qrContainer, {
        text: verifyUrl,
        width: 200,
        height: 200
    });
    
    setTimeout(function() {
        const img = document.createElement('img');
        img.src = '/assets/logo.png';
        img.style.cssText = 'position: absolute; width: 65px; height: 40px; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 5px; border-radius: 4px;';
        qrContainer.appendChild(img);
    }, 100);
    
    $('#viewSignatureModal').modal('show');
}

$(document).ready(function() {
    $('.qr-signature-box').each(function() {
        const element = this;
        const code = $(this).data('code');
        const role = $(this).data('role');
        const signedBy = $(this).data('signed-by');
        const signedAt = $(this).data('signed-at');
        
        const verifyUrl = window.location.origin + '/verify/' + code;
        
        new QRCode(element, {
            text: verifyUrl,
            width: 100,
            height: 100
        });
        
        setTimeout(function() {
            const img = document.createElement('img');
            img.src = '/assets/logo.png';
            img.style.cssText = 'position: absolute; width: 32px; height: 20px; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 3px; border-radius: 2px;';
            element.style.position = 'relative';
            element.appendChild(img);
        }, 100);
        
        $(this).on('click', function() {
            viewSignature(code, role, signedBy, signedAt);
        });
    });
    
    $('.btn-view-signature').on('click', function() {
        const code = $(this).data('code');
        const role = $(this).data('role');
        const signedBy = $(this).data('signed-by');
        const signedAt = $(this).data('signed-at');
        
        viewSignature(code, role, signedBy, signedAt);
    });
    
    $('.btn-sign').on('click', function() {
        const signoffId = $(this).data('signoff-id');
        const role = $(this).data('role');
        
        $('#signoff_id').val(signoffId);
        $('#sign_role').val(role);
        $('#sign_note').val('');
        $('#customer_name').val('');
        
        if (role === 'customer') {
            $('#customer_name_group').show();
            $('#customer_name').prop('required', true);
        } else {
            $('#customer_name_group').hide();
            $('#customer_name').prop('required', false);
        }
        
        $('#signModal').modal('show');
    });
    
    $('#btnApprove').on('click', function() {
        const signoffId = $('#signoff_id').val();
        const role = $('#sign_role').val();
        const note = $('#sign_note').val();
        const customerName = $('#customer_name').val();
        
        if (role === 'customer' && !customerName) {
            alert('Nama customer harus diisi');
            return;
        }
        
        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        $.ajax({
            url: '/portal/product-approvals/{{ $approval->id }}/signoffs/' + signoffId + '/sign',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                action: 'approve',
                note: note,
                customer_name: customerName
            },
            success: function(response) {
                if (response.success) {
                    $('#signModal').modal('hide');
                    $('#verification_code_display').text(response.verification_code);
                    
                    $('#qr_code_container').html('');
                    const qrVerifContainer = document.getElementById('qr_code_container');
                    qrVerifContainer.style.position = 'relative';
                    
                    const verifyUrl = window.location.origin + '/verify/' + response.verification_code;
                    
                    new QRCode(qrVerifContainer, {
                        text: verifyUrl,
                        width: 200,
                        height: 200
                    });
                    
                    setTimeout(function() {
                        const img = document.createElement('img');
                        img.src = '/assets/logo.png';
                        img.style.cssText = 'position: absolute; width: 65px; height: 40px; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 5px; border-radius: 4px;';
                        qrVerifContainer.appendChild(img);
                    }, 100);
                    
                    $('#verificationModal').modal('show');
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                    $('#btnApprove').prop('disabled', false).html('<i class="fa fa-check"></i> Setuju & Tanda Tangan');
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                alert(response?.message || 'Terjadi kesalahan');
                $('#btnApprove').prop('disabled', false).html('<i class="fa fa-check"></i> Setuju & Tanda Tangan');
            }
        });
    });
    
    $('#btnReject').on('click', function() {
        const signoffId = $('#signoff_id').val();
        const note = $('#sign_note').val();
        
        if (!note) {
            alert('Catatan penolakan harus diisi');
            return;
        }
        
        if (!confirm('Apakah Anda yakin ingin menolak approval ini?')) {
            return;
        }
        
        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        $.ajax({
            url: '/portal/product-approvals/{{ $approval->id }}/signoffs/' + signoffId + '/sign',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                action: 'reject',
                note: note
            },
            success: function(response) {
                if (response.success) {
                    alert('Approval berhasil ditolak');
                    window.location.reload();
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                    $('#btnReject').prop('disabled', false).html('<i class="fa fa-times"></i> Tolak');
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                alert(response?.message || 'Terjadi kesalahan');
                $('#btnReject').prop('disabled', false).html('<i class="fa fa-times"></i> Tolak');
            }
        });
    });
    
    // Generate Customer Link
    $('#btnGenerateCustomerLink').on('click', function() {
        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');
        
        $.ajax({
            url: '/portal/product-approvals/{{ $approval->id }}/generate-customer-link',
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    $('#customerLinkInput').val(response.link);
                    $('#customerLinkContainer').slideDown();
                    $('#btnGenerateCustomerLink').html('<i class="fa fa-check"></i> Link Generated').removeClass('btn-primary').addClass('btn-success');
                } else {
                    alert(response.message || 'Gagal generate link');
                    $('#btnGenerateCustomerLink').prop('disabled', false).html('<i class="fa fa-link"></i> Generate Link');
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                alert(response?.message || 'Terjadi kesalahan');
                $('#btnGenerateCustomerLink').prop('disabled', false).html('<i class="fa fa-link"></i> Generate Link');
            }
        });
    });
    
    // Copy Link
    $('#btnCopyLink').on('click', function() {
        const linkInput = document.getElementById('customerLinkInput');
        linkInput.select();
        linkInput.setSelectionRange(0, 99999); // For mobile devices
        
        try {
            document.execCommand('copy');
            $(this).html('<i class="fa fa-check"></i>').removeClass('btn-default').addClass('btn-success');
            
            setTimeout(() => {
                $(this).html('<i class="fa fa-copy"></i>').removeClass('btn-success').addClass('btn-default');
            }, 2000);
        } catch (err) {
            alert('Gagal copy link');
        }
    });
    
    $('.btn-upload').on('click', function() {
        const type = $(this).data('type');
        $('#upload_type').val(type);
        $('#upload_file').val('');
        $('#upload_title').val('');
        $('#upload_description').val('');
        $('#uploadModal').modal('show');
    });
    
    $('#uploadForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const type = $('#upload_type').val();
        
        $('#btnUpload').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
        
        $.ajax({
            url: '/portal/product-approvals/{{ $approval->id }}/attachments',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    $('#uploadModal').modal('hide');
                    alert('File berhasil diupload');
                    window.location.reload();
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                    $('#btnUpload').prop('disabled', false).html('<i class="fa fa-upload"></i> Upload');
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                alert(response?.message || 'Terjadi kesalahan saat upload');
                $('#btnUpload').prop('disabled', false).html('<i class="fa fa-upload"></i> Upload');
            }
        });
    });
    
    $('.btn-delete-attachment').on('click', function() {
        const attachmentId = $(this).data('id');
        
        if (!confirm('Apakah Anda yakin ingin menghapus foto ini?')) {
            return;
        }
        
        $.ajax({
            url: '/portal/product-approvals/{{ $approval->id }}/attachments/' + attachmentId,
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    $('#attachment_' + attachmentId).fadeOut(300, function() {
                        $(this).remove();
                    });
                    alert('File berhasil dihapus');
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                alert(response?.message || 'Terjadi kesalahan');
            }
        });
    });
});
</script>
@endpush
