{{-- Panel Keputusan Supplier + Buat PO Pengganti.
     Dipakai modul retur Bahan Baku & Kemasan (tabel retur sama).
     Variabel wajib: $returBarang, $canDecide,
     $routeStoreResolution, $routeDestroyResolution, $routeStoreReplacement --}}
@php
    $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
@endphp
                <hr>
                <h4><i class="fa fa-gavel"></i> Keputusan Supplier</h4>

                {{-- Daftar keputusan yang sudah dicatat --}}
@php
    $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
@endphp
                <div class="table-responsive">
                    <table class="table table-bordered" id="tabel-resolusi">
                        <thead class="bg-light">
                            <tr>
                                <th width="22%">Item</th>
                                <th width="12%">Jenis</th>
                                <th width="10%" class="text-right">Qty</th>
                                <th width="12%" class="text-right">Nilai Uang Kembali</th>
                                <th width="18%">PO Pengganti</th>
                                <th width="16%">Catatan / Diputuskan</th>
                                <th width="8%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $unresolvedReplacements = collect();
                            @endphp
                            @forelse ($returBarang->items as $item)
                                @foreach ($item->resolutions as $res)
                                    @php
                                        if ($res->resolution_type === 'Replacement' && !$res->replacement_po_id && $canDecide) {
                                            $unresolvedReplacements->push($res);
                                        }
                                        $typeBadge = [
                                            'Replacement' => ['label' => 'Diganti Barang', 'class' => 'primary'],
                                            'Refund'      => ['label' => 'Uang Kembali',  'class' => 'success'],
                                            'NoAction'    => ['label' => 'Tidak Diganti', 'class' => 'default'],
                                        ][$res->resolution_type] ?? ['label' => $res->resolution_type, 'class' => 'default'];
                                    @endphp
                                    <tr>
                                        <td>{{ $item->procurementOrderItem?->item_name ?? '-' }}</td>
                                        <td><span class="label label-{{ $typeBadge['class'] }}">{{ $typeBadge['label'] }}</span></td>
                                        <td class="text-right">{{ $fmtQty($res->qty) }} {{ $item->stock?->convertedUom?->symbol ?? '' }}</td>
                                        <td class="text-right">{{ $res->refund_amount ? 'Rp' . number_format((float) $res->refund_amount, 0, ',', '.') : '-' }}</td>
                                        <td>
                                            @if ($res->replacementPo)
                                                <a href="{{ route('procurement-orders.show', $res->replacement_po_id) }}" style="font-weight:600;color:#1a73e8">
                                                    {{ $res->replacementPo->po_number }}
                                                </a>
                                                <br><small class="label label-{{ $res->replacementPo->status === 'Draft' ? 'default' : 'info' }}">{{ $res->replacementPo->status }}</small>
                                            @elseif ($res->resolution_type === 'Replacement')
                                                <span class="label label-warning">Belum dibuatkan PO</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            {{ $res->notes ?? '-' }}
                                            <br><small class="text-muted">{{ $res->decided_at?->format('d/m/Y H:i') }} — {{ $res->decidedBy?->name ?? '-' }}</small>
                                        </td>
                                        <td class="text-center">
                                            @if (!$res->replacement_po_id)
                                                <button type="button" class="btn btn-xs btn-danger btn-del-resolution" data-url="{{ route($routeDestroyResolution, $res->id) }}">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Form catat keputusan baru --}}
@php
    $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
@endphp
                @if ($canDecide && $returBarang->items->contains(fn($it) => $it->sisaBelumSelesai() > 0))
                <div class="panel panel-default" style="margin-top:12px">
                    <div class="panel-heading"><strong><i class="fa fa-plus"></i> Catat Keputusan Supplier</strong></div>
                    <div class="panel-body">
                        <form action="{{ route($routeStoreResolution, $returBarang->id) }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Item Retur <span class="text-danger">*</span></label>
                                        <select name="retur_barang_item_id" id="sel-item-resolusi" class="form-control input-sm" required style="width:100%">
                                            @foreach ($returBarang->items as $item)
                                                @if ($item->sisaBelumSelesai() > 0)
                                                    <option value="{{ $item->id }}"
                                                        data-sisa="{{ $item->sisaBelumSelesai() }}"
                                                        data-uom="{{ $item->stock?->convertedUom?->symbol ?? '-' }}"
                                                        data-name="{{ $item->procurementOrderItem?->item_name }}">
                                                        {{ $item->procurementOrderItem?->item_name }} — sisa {{ $fmtQty($item->sisaBelumSelesai()) }} {{ $item->stock?->convertedUom?->symbol ?? '' }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Jenis Keputusan <span class="text-danger">*</span></label>
                                        <select name="resolution_type" id="sel-type-resolusi" class="form-control input-sm" required style="width:100%">
                                            <option value="Replacement">Diganti Barang</option>
                                            <option value="Refund">Uang Kembali</option>
                                            <option value="NoAction">Tidak Diganti</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Qty (batch)</label>
                                        <input type="number" name="qty" id="inp-qty-resolusi" class="form-control input-sm" step="0.0001" min="0.0001" placeholder="kosong = semua sisa">
                                        <small class="text-muted" id="hint-sisa"></small>
                                    </div>
                                </div>
                                <div class="col-md-2" id="wrap-refund" style="display:none">
                                    <div class="form-group">
                                        <label>Nilai Uang Kembali (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" name="refund_amount" class="form-control input-sm" step="1" min="1" placeholder="contoh: 38000">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Catatan</label>
                                        <input type="text" name="notes" class="form-control input-sm" maxlength="500" placeholder="opsional, mis: hasil negosiasi WA supplier">
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-save"></i> Simpan Keputusan</button>
                        </form>
                    </div>
                </div>
                @endif

                {{-- Buat PO Pengganti dari resolusi Replacement yang belum dituangkan --}}
@php
    $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
@endphp
                @if ($canDecide && $unresolvedReplacements->isNotEmpty())
                <div class="panel panel-primary" style="margin-top:12px">
                    <div class="panel-heading"><strong><i class="fa fa-file-text-o"></i> Buat PO Pengganti</strong> — untuk keputusan "Diganti Barang" yang belum punya PO</div>
                    <div class="panel-body">
                        <form action="{{ route($routeStoreReplacement, $returBarang->id) }}" method="POST">
                            @csrf
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th width="5%" class="text-center"><input type="checkbox" checked class="check-replacement"></th>
                                        <th>Item</th>
                                        <th class="text-right">Qty Keputusan (batch)</th>
                                        <th class="text-right">→ Satuan PO</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($unresolvedReplacements as $res)
                                    <tr>
                                        <td class="text-center"><input type="checkbox" name="resolution_ids[]" value="{{ $res->id }}" checked class="check-replacement"></td>
                                        <td>{{ $res->returBarItem->procurementOrderItem?->item_name ?? '-' }}</td>
                                        <td class="text-right">{{ $fmtQty($res->qty) }} {{ $res->returBarItem->stock?->convertedUom?->symbol ?? '' }}</td>
                                        <td class="text-right text-primary"><strong>{{ $fmtQty($res->returBarItem->konversiKeSatuanPo((float) $res->qty)) }} {{ $res->returBarItem->procurementOrderItem?->uom?->symbol ?? '' }}</strong></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="text-muted" style="font-size:12px">
                                <i class="fa fa-info-circle"></i> PO pengganti akan dibuat dengan status <strong>Draft</strong>, otomatis terhubung ke retur ini dan PO asal.
                                Hapus centang pada item yang tidak mau dimasukkan (misal penggantian dipecah beberapa PO).
                            </p>
                            <button type="submit" class="btn btn-primary btn-sm" onclick="this.form.submit(); this.disabled=true;">
                                <i class="fa fa-file-text-o"></i> Buat PO Pengganti
                            </button>
                        </form>
                    </div>
                </div>
                @endif

                {{-- Daftar PO pengganti yang pernah dibuat dari return ini --}}
@php
    $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
@endphp
                @php
                    $replacementPos = \App\Models\ProcurementOrder::where('source_return_id', $returBarang->id)->with('supplier')->orderByDesc('id')->get();
                @endphp
                @if ($replacementPos->isNotEmpty())
                <div class="panel panel-info" style="margin-top:12px">
                    <div class="panel-heading"><strong><i class="fa fa-link"></i> PO Pengganti dari Return Ini</strong></div>
                    <div class="panel-body">
                        <table class="table table-condensed table-bordered">
                            <thead><tr><th>No. PO</th><th>Tanggal</th><th>Status</th><th class="text-right">Grand Total</th></tr></thead>
                            <tbody>
                                @foreach ($replacementPos as $rp)
                                <tr>
                                    <td><a href="{{ route('procurement-orders.show', $rp->id) }}" style="font-weight:600;color:#1a73e8">{{ $rp->po_number }}</a></td>
                                    <td>{{ \Carbon\Carbon::parse($rp->po_date)->format('d/m/Y') }}</td>
                                    <td><span class="badge badge-{{ ['Draft'=>'default','Sent'=>'info','InDelivery'=>'warning','Partial'=>'primary','Received'=>'success','Return'=>'warning','Cancelled'=>'danger'][$rp->status] ?? 'default' }}">{{ $rp->status }}</span></td>
                                    <td class="text-right">Rp{{ number_format((float) $rp->grand_total, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif



