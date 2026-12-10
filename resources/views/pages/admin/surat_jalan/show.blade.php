@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view surat jalan')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-text-o"></i> Detail Surat Jalan
                </h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    <strong>No. Surat Jalan:</strong> {{ $delivery->sj_no }}
                    <span class="pull-right">
                        @php
                            $statusBadges = [
                                'draft'     => ['Draft', 'label-default'],
                                'warehouse' => ['Disiapkan Gudang', 'label-info'],
                                'qc'        => ['Siap Dikirim', 'label-primary'],
                                'driver'    => ['Dalam Pengiriman', 'label-warning'],
                                'received'  => ['Diterima', 'label-success'],
                                'pending'   => ['Ditunda', 'label-warning'],
                                'cancelled' => ['Dibatalkan', 'label-danger'],
                            ];
                            [$statusLabel, $statusClass] = $statusBadges[$delivery->status] ?? [$delivery->status_label, 'label-default'];
                        @endphp
                        <span class="label {{ $statusClass }}">{{ $statusLabel }}</span>
                    </span>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr>
                                <th width="35%">Tanggal Surat Jalan</th>
                                <td>{{ $delivery->delivery_date ? $delivery->delivery_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori</th>
                                <td>{{ $delivery->category_label }}{{ $delivery->category_code ? ' (' . (is_object($delivery->category_code) ? $delivery->category_code->value : $delivery->category_code) . ')' : '' }}</td>
                            </tr>
                            <tr>
                                <th>No. PO</th>
                                <td>{{ $delivery->po ? $delivery->po->po_number : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal PO</th>
                                <td>{{ $delivery->po_date ? $delivery->po_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-striped">
                            <tr>
                                <th width="35%">Customer</th>
                                <td>{{ $delivery->customer ? $delivery->customer->full_name : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nama Penerima</th>
                                <td>{{ $delivery->receiver_name ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>No. Telepon</th>
                                <td>{{ $delivery->phone_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>No. Resi</th>
                                <td>
                                    <span id="resi-no-text">{{ $delivery->resi_no ?: '-' }}</span>
                                    @can('upload resi surat jalan')
                                    <button type="button" id="btn-open-resi" class="btn btn-warning btn-xs" data-toggle="modal" data-target="#modalResi">
                                        <i class="fa fa-upload"></i> <span id="btn-open-resi-text">{{ $delivery->resi_no ? 'Ubah Resi' : 'Upload Resi' }}</span>
                                    </button>
                                    @endcan
                                    <a id="resi-file-link" href="{{ $delivery->resi_file ? \Illuminate\Support\Facades\Storage::disk('public')->url($delivery->resi_file) : '#' }}" target="_blank" class="btn btn-info btn-xs" style="{{ $delivery->resi_file ? '' : 'display:none;' }}">
                                        <i class="fa fa-eye"></i> Lihat File
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <th>Alamat Pengiriman</th>
                                <td>
                                    @if($delivery->address_name)
                                        <strong>{{ $delivery->address_name }}</strong><br>
                                    @endif
                                    {{ $delivery->delivery_address ?: '-' }}
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($delivery->note)
                <div class="form-group">
                    <label>Catatan:</label>
                    <blockquote class="blockquote-reverse" style="margin-bottom:0;">
                        {{ $delivery->note }}
                    </blockquote>
                </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>{{ $delivery->isRegistrasi() ? 'No. SPK / No. Addendum' : 'Nama Barang' }}</th>
                                <th>No. NA</th>
                                @if($delivery->isFinishGood())
                                <th class="text-right">Qty PO</th>
                                @endif
                                <th class="text-right">Qty</th>
                                <th>Satuan</th>
                                <th>No. Batch</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($delivery->items as $i => $item)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $item->nama_produk }}</td>
                                <td>{{ $item->na_number ?: '-' }}</td>
                                @if($delivery->isFinishGood())
                                <td class="text-right">{{ $item->qty_po !== null ? number_format($item->qty_po, 0, ',', '.') : '-' }}</td>
                                @endif
                                <td class="text-right">{{ number_format($item->qty, 0, ',', '.') }}</td>
                                <td>{{ $item->uom ? ($item->uom->symbol ?: $item->uom->name) : '-' }}</td>
                                <td>{{ $item->batch_no ?: '-' }}</td>
                                <td>{{ $item->keterangan ?: '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">Tidak ada item.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($delivery->isFinishGood() && $delivery->movements->isNotEmpty())
                <div class="form-group">
                    <label>Riwayat Pengeluaran Barang (Gudang Produk Jadi):</label>
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:40px;">No</th>
                                <th>Tanggal</th>
                                <th>Batch</th>
                                <th>Referensi</th>
                                <th class="text-right">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($delivery->movements as $i => $mv)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $mv->transaction_date ? $mv->transaction_date->format('d/m/Y') : '-' }}</td>
                                <td>{{ $mv->batch_number ?: '-' }}</td>
                                <td>{{ $mv->reference_no ?: '-' }}</td>
                                <td class="text-right">{{ number_format(abs($mv->qty_change), 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                @php
                    $soPengirim = $delivery->signoffFor('pengirim');
                    $soGudang = $delivery->signoffFor('gudang');
                    $soQc = $delivery->signoffFor('qc');
                    $soDriver = $delivery->signoffFor('driver');
                    $soPenerima = $delivery->signoffFor('penerima');
                    $pengirimUrl = $soPengirim && $soPengirim->verification_code ? route('verification.verify', $soPengirim->verification_code) : null;
                    $shareUrl = $soPenerima ? route('public.surat-jalan.receive', $soPenerima->verification_code) : null;
                    $driverUrl = $soDriver ? route('public.surat-jalan.driver', $soDriver->verification_code) : null;
                    $gudangUrl = $soGudang ? route('public.surat-jalan.role-sign', ['role' => 'gudang', 'code' => $soGudang->verification_code]) : null;
                    $qcUrl = $soQc ? route('public.surat-jalan.role-sign', ['role' => 'qc', 'code' => $soQc->verification_code]) : null;
                    $fmtTs = fn($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y H:i') : '-';
                    $gudangName = $soGudang ? $soGudang->displayName() : '-';
                    $qcName = $soQc ? $soQc->displayName() : '-';
                    // QR lokal (QRGenerateHelper) — tanpa API remote
                    $qrImg = function (?string $url, int $width = 110): string {
                        if (!$url) {
                            return '';
                        }
                        $uri = qr_generate_data_uri($url, ['size' => 440, 'ecc' => 'M', 'logo_ratio' => 0.2]);
                        if (!$uri) {
                            return '';
                        }
                        return '<img src="' . $uri . '" alt="QR" width="' . $width . '" height="' . $width . '" style="display:inline-block;vertical-align:middle;">';
                    };
                @endphp
                <div class="form-group">
                    <label>Tanda Tangan &amp; QR Code:</label>
                    <div class="row">
                        {{-- PENGIRIM --}}
                        <div class="sj-sign-col col-sm-4 col-xs-6 text-center" style="margin-bottom:15px;">
                            <div class="panel panel-default" style="margin-bottom:0;">
                                <div class="panel-heading" style="padding:6px;"><strong>Pengirim</strong></div>
                                <div class="panel-body" style="min-height:170px;">
                                    @if($pengirimUrl)
                                    <div class="sj-qr" style="display:inline-block;">{!! $qrImg($pengirimUrl) !!}</div>
                                    @endif
                                    <div style="margin-top:6px; font-size:12px;">
                                        <strong>{{ $soPengirim ? $soPengirim->displayName() : ($delivery->sender ? $delivery->sender->name : '-') }}</strong><br>
                                        <span class="text-muted">{{ $fmtTs($soPengirim?->signed_at) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- GUDANG --}}
                        <div class="sj-sign-col col-sm-4 col-xs-6 text-center" style="margin-bottom:15px;">
                            <div class="panel panel-default" style="margin-bottom:0;">
                                <div class="panel-heading" style="padding:6px;"><strong>Gudang</strong></div>
                                <div class="panel-body" style="min-height:170px;">
                                    @if($soGudang?->isApproved())
                                        @if($gudangUrl)<div class="sj-qr" style="display:inline-block;">{!! $qrImg($gudangUrl) !!}</div>@endif
                                        <div style="margin-top:6px; font-size:12px;">
                                            <strong>{{ $gudangName }}</strong><br>
                                            <span class="text-muted">{{ $fmtTs($soGudang->signed_at) }}</span>
                                        </div>
                                    @else
                                        @if($gudangUrl)<div class="sj-qr" style="display:inline-block;">{!! $qrImg($gudangUrl) !!}</div>@endif
                                        <div class="text-muted" style="font-size:12px;">Scan untuk tanda tangan<br>tanpa login</div>
                                        @can('edit surat jalan')
                                        <button type="button" class="btn btn-xs btn-success btn-open-sign" data-role="gudang" data-title="Gudang" style="margin-top:6px;">
                                            <i class="fa fa-check"></i> Tanda Tangan
                                        </button>
                                        @endcan
                                    @endif
                                    @if($gudangUrl)
                                        @if($soGudang?->isApproved())
                                        <a href="{{ route('verification.verify', $soGudang->verification_code) }}" class="btn btn-success btn-sm" style="margin-top:6px;">
                                            <i class="fa fa-check-circle"></i> Lihat Verifikasi TTD
                                        </a>
                                        @else
                                        <div class="input-group input-group-sm" style="margin-top:6px;">
                                            <input type="text" class="form-control share-link-input" value="{{ $gudangUrl }}" readonly>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default btn-copy-sharelink" title="Salin link gudang"><i class="fa fa-copy"></i></button>
                                            </span>
                                        </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        {{-- QC --}}
                        <div class="sj-sign-col col-sm-4 col-xs-6 text-center" style="margin-bottom:15px;">
                            <div class="panel panel-default" style="margin-bottom:0;">
                                <div class="panel-heading" style="padding:6px;"><strong>QC</strong></div>
                                <div class="panel-body" style="min-height:170px;">
                                    @if($soQc?->isApproved())
                                        @if($qcUrl)<div class="sj-qr" style="display:inline-block;">{!! $qrImg($qcUrl) !!}</div>@endif
                                        <div style="margin-top:6px; font-size:12px;">
                                            <strong>{{ $qcName }}</strong><br>
                                            <span class="text-muted">{{ $fmtTs($soQc->signed_at) }}</span>
                                        </div>
                                    @else
                                        @if($qcUrl)<div class="sj-qr" style="display:inline-block;">{!! $qrImg($qcUrl) !!}</div>@endif
                                        <div class="text-muted" style="font-size:12px;">Scan untuk tanda tangan<br>tanpa login</div>
                                        @can('edit surat jalan')
                                        <button type="button" class="btn btn-xs btn-success btn-open-sign" data-role="qc" data-title="QC" style="margin-top:6px;">
                                            <i class="fa fa-check"></i> Tanda Tangan
                                        </button>
                                        @endcan
                                    @endif
                                    @if($qcUrl)
                                        @if($soQc?->isApproved())
                                        <a href="{{ route('verification.verify', $soQc->verification_code) }}" class="btn btn-success btn-sm" style="margin-top:6px;">
                                            <i class="fa fa-check-circle"></i> Lihat Verifikasi TTD
                                        </a>
                                        @else
                                        <div class="input-group input-group-sm" style="margin-top:6px;">
                                            <input type="text" class="form-control share-link-input" value="{{ $qcUrl }}" readonly>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default btn-copy-sharelink" title="Salin link QC"><i class="fa fa-copy"></i></button>
                                            </span>
                                        </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        {{-- DRIVER --}}
                        <div class="sj-sign-col col-sm-4 col-xs-6 text-center" style="margin-bottom:15px;">
                            <div class="panel panel-default" style="margin-bottom:0;">
                                <div class="panel-heading" style="padding:6px;"><strong>Driver</strong></div>
                                <div class="panel-body" style="min-height:170px;">
                                    @if($soDriver?->isApproved())
                                        @if($driverUrl)
                                        <div class="sj-qr" style="display:inline-block;">{!! $qrImg($driverUrl) !!}</div>
                                        @endif
                                        <div style="margin-top:6px; font-size:12px;">
                                            <strong>{{ $soDriver->displayName() }}</strong><br>
                                            <span class="text-muted">{{ $fmtTs($soDriver->signed_at) }}</span>
                                        </div>
                                    @else
                                        @if($driverUrl)<div class="sj-qr" style="display:inline-block;">{!! $qrImg($driverUrl) !!}</div>@endif
                                        <div class="text-muted" style="font-size:12px;">Scan untuk konfirmasi<br>tanpa login</div>
                                    @endif
                                    @if($driverUrl)
                                        @if($soDriver?->isApproved())
                                        <a href="{{ route('verification.verify', $soDriver->verification_code) }}" class="btn btn-success btn-sm" style="margin-top:6px;">
                                            <i class="fa fa-check-circle"></i> Lihat Verifikasi TTD
                                        </a>
                                        @else
                                        <div class="input-group input-group-sm" style="margin-top:6px;">
                                            <input type="text" class="form-control share-link-input" value="{{ $driverUrl }}" readonly>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default btn-copy-sharelink" title="Salin link driver"><i class="fa fa-copy"></i></button>
                                            </span>
                                        </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        {{-- PENERIMA --}}
                        <div class="sj-sign-col col-sm-4 col-xs-6 text-center" style="margin-bottom:15px;">
                            <div class="panel panel-default" style="margin-bottom:0;">
                                <div class="panel-heading" style="padding:6px;"><strong>Penerima</strong></div>
                                <div class="panel-body" style="min-height:170px;">
                                    @if($soPenerima?->isApproved())
                                        @if($soPenerima->sign_method === 'wet' && $soPenerima->photo)
                                        <img src="{{ asset('storage/' . $soPenerima->photo) }}" alt="TTD Penerima" style="max-width:100%; max-height:90px; border:1px solid #eee;">
                                        @elseif($shareUrl)
                                        <div class="sj-qr" style="display:inline-block;">{!! $qrImg($shareUrl) !!}</div>
                                        @endif
                                        <div style="margin-top:6px; font-size:12px;">
                                            <strong>{{ $soPenerima->displayName() }}</strong><br>
                                            <span class="text-muted">{{ $fmtTs($soPenerima->signed_at) }}</span>
                                        </div>
                                    @else
                                        @if($shareUrl)<div class="sj-qr" style="display:inline-block;">{!! $qrImg($shareUrl) !!}</div>@endif
                                        <div class="text-muted" style="font-size:12px;">Scan untuk tanda tangan<br>tanpa login</div>
                                    @endif
                                    @if($shareUrl)
                                        @if($soPenerima?->isApproved())
                                        <a href="{{ route('verification.verify', $soPenerima->verification_code) }}" class="btn btn-success btn-sm" style="margin-top:6px;">
                                            <i class="fa fa-check-circle"></i> Lihat Verifikasi TTD
                                        </a>
                                        @else
                                        <div class="input-group input-group-sm" style="margin-top:6px;">
                                            <input type="text" class="form-control share-link-input" value="{{ $shareUrl }}" readonly>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default btn-copy-sharelink" title="Salin link"><i class="fa fa-copy"></i></button>
                                            </span>
                                        </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted">QR menuju halaman verifikasi + tanda tangan/konfirmasi (tanpa login). QR tidak berubah setelah ditandatangani.</small>
                </div>

                <!-- Modal Tanda Tangan Gudang / QC -->
                <div class="modal fade" id="signRoleModal" tabindex="-1" role="dialog">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Tanda Tangan <span id="signRoleTitle">-</span></h4>
                            </div>
                            <form method="POST" id="signRoleForm">
                                @csrf
                                <div class="modal-body">
                                    <div class="alert alert-info" style="margin-bottom:15px;">
                                        <i class="fa fa-info-circle"></i>
                                        Penandatangan boleh siapa saja yang ditunjuk (tidak harus ber-jabatan gudang/QC),
                                        mis. untuk pengiriman urgent. Nama yang dipilih tercatat sebagai penandatangan.
                                    </div>
                                    <div class="form-group">
                                        <label>Nama Penandatangan <span class="text-danger">*</span></label>
                                        <select class="form-control" id="sign_user_id" name="user_id" required style="width:100%;">
                                            <option value="{{ auth()->id() }}" selected>{{ auth()->user()->name }} (Saya)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Tanda Tangan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    @can('print surat jalan')
                    <a href="{{ route('surat-jalan.print', $delivery->id) }}" target="_blank" class="btn btn-primary">
                        <i class="fa fa-print"></i> Cetak Surat Jalan
                    </a>
                    @endcan
                    @can('edit surat jalan')
                    <a href="{{ route('surat-jalan.edit', $delivery->id) }}" class="btn btn-warning">
                        <i class="fa fa-pencil"></i> Edit
                    </a>
                    @endcan
                    @can('edit surat jalan')
                    @if($delivery->canManualStatus())
                    <span style="margin-left:10px;"></span>
                    @if($delivery->status !== 'pending')
                    <form action="{{ route('surat-jalan.set-status', $delivery->id) }}" method="POST" class="js-status-form" style="display:inline;">
                        @csrf
                        <input type="hidden" name="status" value="pending">
                        <button type="submit" class="btn btn-default btn-sm"><i class="fa fa-pause"></i> Tunda</button>
                    </form>
                    @endif
                    @if($delivery->status !== 'cancelled')
                    <form action="{{ route('surat-jalan.set-status', $delivery->id) }}" method="POST" class="js-status-form" style="display:inline;">
                        @csrf
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-times"></i> Batalkan</button>
                    </form>
                    @endif
                    @if(in_array($delivery->status, ['pending', 'cancelled'], true))
                    <form action="{{ route('surat-jalan.set-status', $delivery->id) }}" method="POST" style="display:inline;">
                        @csrf
                        <input type="hidden" name="status" value="draft">
                        <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-play"></i> Aktifkan Lagi</button>
                    </form>
                    @endif
                    @endif
                    @endcan
                    <a href="{{ route('surat-jalan.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@can('upload resi surat jalan')
<div class="modal fade" id="modalResi" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Upload Resi Pengiriman</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="resi_no">No. Resi</label>
                    <input type="text" id="resi_no" class="form-control" maxlength="100" value="{{ $delivery->resi_no }}" placeholder="Ketik no. resi pengiriman">
                </div>
                <div class="form-group">
                    <label for="resi_file">File Resi (PDF/JPG/PNG, maks 5 MB)</label>
                    <input type="file" id="resi_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <small class="text-muted">Mengunggah file baru akan mengganti file resi sebelumnya.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" id="btn-save-resi" class="btn btn-success" data-url="{{ route('surat-jalan.upload-resi', $delivery->id) }}">
                    <i class="fa fa-save"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>
@endcan
@endcannot
@endsection

@push('styles')
<style>
    /* 5 kolom tanda tangan selalu sama rata (20% tiap kolom di layar md+) */
    @media (min-width: 992px) {
        .sj-sign-col { width: 20%; float: left; }
    }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    // Salin sharelink (driver / penerima)
    $('.btn-copy-sharelink').on('click', function () {
        var $input = $(this).closest('.input-group').find('.share-link-input');
        var text = $input.val();
        function ok() {
            Swal.fire({ icon: 'success', title: 'Disalin!', text: 'Link berhasil disalin.', timer: 1500, showConfirmButton: false });
        }
        function legacyCopy() {
            $input.select();
            try {
                if (document.execCommand('copy')) { ok(); return; }
            } catch (e) { /* lanjut ke prompt */ }
            prompt('Salin link berikut:', text);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(ok, legacyCopy);
        } else {
            legacyCopy();
        }
    });
    // Modal tanda tangan Gudang / QC dengan penandatangan pilihan
    var signBaseUrl = @json(url('portal/delivery-note/' . $delivery->id . '/sign'));
    $('#sign_user_id').select2({
        placeholder: 'Pilih penandatangan...',
        allowClear: false,
        dropdownParent: $('#signRoleModal'),
        ajax: {
            url: @json(route('surat-jalan.search-users')),
            dataType: 'json',
            delay: 250,
            data: function (params) { return { q: params.term || '', page: params.page || 1 }; },
            processResults: function (data, params) {
                params.page = params.page || 1;
                return {
                    results: data.results,
                    pagination: { more: !!data.has_more }
                };
            },
            cache: true
        },
        minimumInputLength: 0
    });
    $('.btn-open-sign').on('click', function () {
        var role = $(this).data('role');
        var title = $(this).data('title');
        $('#signRoleTitle').text(title);
        $('#signRoleForm').attr('action', signBaseUrl + '/' + role);
        $('#signRoleModal').modal('show');
    });

    $(document).on('submit', '.js-status-form', function (e) {
        if ($(this).data('confirmed')) {
            return true;
        }
        e.preventDefault();

        var $form = $(this);
        var isCancel = $form.find('input[name="status"]').val() === 'cancelled';

        Swal.fire({
            title: isCancel ? 'Batalkan surat jalan?' : 'Tunda surat jalan?',
            text: isCancel
                ? 'Surat jalan yang dibatalkan tidak dapat dilanjutkan (harus diaktifkan lagi secara manual).'
                : 'Surat jalan akan ditunda sementara.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: isCancel ? '#d33' : '#3085d6',
            cancelButtonColor: '#6c757d',
            confirmButtonText: isCancel ? 'Ya, batalkan!' : 'Ya, tunda!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                $form.data('confirmed', true).trigger('submit');
            }
        });
    });
});
</script>
<script>
(function () {
    var btn = document.getElementById('btn-save-resi');
    if (!btn) return;

    var original = btn.innerHTML;

    function errorText(data, status) {
        if (data && data.errors) return Object.values(data.errors).flat().join('\n');
        return (data && data.message) || ('Terjadi kesalahan (HTTP ' + status + ').');
    }

    btn.addEventListener('click', function () {
        var fd = new FormData();
        fd.append('resi_no', document.getElementById('resi_no').value);
        var file = document.getElementById('resi_file').files[0];
        if (file) fd.append('resi_file', file);

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(btn.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: fd
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) throw new Error(errorText(data, response.status));
                return data;
            });
        })
        .then(function (data) {
            document.getElementById('resi-no-text').textContent = data.resi_no || '-';
            document.getElementById('resi_no').value = data.resi_no || '';
            document.getElementById('btn-open-resi-text').textContent = data.resi_no ? 'Ubah Resi' : 'Upload Resi';

            var link = document.getElementById('resi-file-link');
            if (data.resi_url) {
                link.href = data.resi_url;
                link.style.display = '';
            }
            document.getElementById('resi_file').value = '';
            $('#modalResi').modal('hide');

            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
        })
        .catch(function (e) {
            Swal.fire('Gagal!', e.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = original;
        });
    });
})();
</script>
@endpush
