@extends('layouts.admin.app')
@section('title', 'Retur ke Sekunder')
@section('content')
<div class="row">
    <div class="col-md-12">

        <div class="panel panel-warning">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0"><i class="fa fa-undo"></i> Retur Dus ke Sekunder</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-pj.show', $stock) }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    Retur <strong>penuh</strong> memakai ID dus/QR yang sama dan status dus menjadi
                    <span class="label label-warning">Return</span>.
                    Retur <strong>sebagian</strong> membuat dus baru untuk bagian yang diretur; dus lama
                    tetap di gudang dengan sisa qty dan wajib dicetak ulang sebelum dikirim lagi.
                    Dus yang masih berstatus <strong>Dikirim</strong> harus diterima terlebih dahulu
                    agar qty-nya tercatat di stok GPJ sebelum diretur.
                </div>

                <div class="row" style="margin-bottom:20px;">
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">Batch Number</th>
                                <td>{{ $stock->batch_number }}</td>
                            </tr>
                            <tr>
                                <th>Nama Produk</th>
                                <td>{{ $stock->produk_label ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori Item</th>
                                <td>{{ $stock->produk_category ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">Lokasi Gudang</th>
                                <td>{{ optional($stock->warehouse)->wh_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Qty Tersedia</th>
                                <td>{{ fmt_qty($stock->qty_available) }}</td>
                            </tr>
                            <tr>
                                <th>Status QC</th>
                                <td>
                                    @php
                                        $badgeMap = ['Release'=>'success','Check QC'=>'warning','Tolak'=>'danger','Karantina'=>'info'];
                                        $badge = $badgeMap[$stock->qc_status_display] ?? 'default';
                                    @endphp
                                    <span class="label label-{{ $badge }}">{{ $stock->qc_status_display }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                @if($boxes->isEmpty())
                    <div class="alert alert-warning text-center" style="margin-bottom:0;">
                        <i class="fa fa-inbox" style="font-size:28px;display:block;margin-bottom:8px;"></i>
                        Tidak ada dus yang bisa diretur untuk stok ini.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:75px;">No Dus</th>
                                    <th>ID Dus</th>
                                    <th style="width:105px;">Qty Dus</th>
                                    <th>Packaging</th>
                                    <th style="width:105px;">Qty Keluar</th>
                                    <th style="width:105px;">Qty Sisa</th>
                                    <th style="width:170px;">Qty Retur</th>
                                    <th style="width:210px;">Alasan Retur</th>
                                    <th style="width:100px;">Status</th>
                                    <th style="width:95px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($boxes as $box)
                                @php
                                    $canReturn = (float) $box->outgoing_quantity <= 0 && $box->qty_sisa > 0;
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $box->box_number }}</td>
                                    <td>
                                        <code>{{ $box->box_code }}</code>
                                        @if($box->needs_reprint)
                                        <div><span class="label label-danger" style="margin-top:4px;">Perlu print ulang</span></div>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ fmt_qty($box->total_units) }}</td>
                                    <td>
                                        @if($box->packaging_type === 'inner_box')
                                        <span class="label label-info">Inner Box</span>
                                        <div class="text-muted" style="font-size:11px;">{{ $box->packaging_summary }}</div>
                                        @else
                                        <span class="label label-default">Direct</span>
                                        @endif
                                    </td>
                                    <td class="text-right {{ (float) $box->outgoing_quantity > 0 ? 'text-danger' : '' }}">
                                        {{ fmt_qty($box->outgoing_quantity) }}
                                    </td>
                                    <td class="text-right"><strong>{{ fmt_qty($box->qty_sisa) }}</strong></td>
                                    <td>
                                        @if($canReturn)
                                            <input type="number" form="retur-form-{{ $box->id }}"
                                                   name="qty" class="form-control input-sm"
                                                   value="{{ (float) $box->qty_sisa }}"
                                                   min="0.01" max="{{ (float) $box->qty_sisa }}" step="0.01" required>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($canReturn)
                                            <input type="text" form="retur-form-{{ $box->id }}"
                                                   name="reason" class="form-control input-sm"
                                                   placeholder="Contoh: salah kirim / retur produksi" maxlength="500">
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="label {{ $box->warehouse_status_badge }}">{{ $box->warehouse_status_label }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($canReturn)
                                            <form id="retur-form-{{ $box->id }}" method="POST"
                                                  action="{{ route('warehouse.gudang-pj.retur-dus') }}"
                                                  style="display:inline;"
                                                  onsubmit="return confirm('Retur dus {{ $box->box_code }} ke sekunder?');">
                                                @csrf
                                                <input type="hidden" name="stock_id" value="{{ $stock->id }}">
                                                <input type="hidden" name="box_id" value="{{ $box->id }}">
                                                <button type="submit" class="btn btn-warning btn-sm" title="Retur ke Sekunder">
                                                    <i class="fa fa-undo"></i> Retur
                                                </button>
                                            </form>
                                        @else
                                            <span class="label label-default" title="Tidak bisa retur">Terkunci</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted" style="font-size:12px;margin:8px 0 0;">
                        Dus dengan qty keluar &gt; 0 tidak dapat diretur. Qty retur boleh sebagian dari qty sisa.
                    </p>
                @endif

            </div>
        </div>

    </div>
</div>
@endsection
