<div class="detail-inner">
    <form class="form-review-items" data-id="{{ $purchaseRequest->id }}">
        @csrf
        <table class="table table-bordered table-condensed" style="margin-bottom:8px">
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="10%">Jenis</th>
                    <th width="24%">Nama Barang</th>
                    <th width="7%">Qty Minta</th>
                    <th width="8%">Qty Acc</th>
                    <th width="6%">Satuan</th>
                    <th width="10%">Tgl Dibutuhkan</th>
                    <th width="10%">Status Item</th>
                    <th width="16%">Catatan Purchasing</th>
                    @can('approve purchase requests')
                    @if($purchaseRequest->status === 'Submitted')
                    <th width="5%"></th>
                    @endif
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse($purchaseRequest->items as $i => $item)
                @php
                    $s = $statusMap[$item->item_status ?? 'Pending'] ?? ['label' => 'Pending', 'color' => 'default'];
                    $isUrgent = $item->required_date && $item->required_date->diffInDays(now(), false) >= -3;
                    $typeMap = ['INGREDIENT' => ['label' => 'Bahan Baku', 'color' => 'info'], 'PACKAGING' => ['label' => 'Kemasan', 'color' => 'primary'], 'OTHER' => ['label' => 'Lainnya', 'color' => 'default']];
                    $t = $typeMap[$item->item_type] ?? ['label' => $item->item_type, 'color' => 'default'];
                @endphp
                <tr class="{{ $isUrgent ? 'warning' : '' }}">
                    <td>{{ $i + 1 }}
                        <input type="hidden" name="items[{{ $i }}][id]" value="{{ $item->id }}">
                    </td>
                    <td><span class="label label-{{ $t['color'] }}">{{ $t['label'] }}</span></td>
                    <td>
                        @if($item->item_type === 'PACKAGING' && $item->packagingType)
                            {{ \App\Models\PackagingType::formatDisplayName($item->packagingType) }}
                        @else
                            {{ $item->item_name ?? '-' }}
                        @endif
                        @if($isUrgent && $item->required_date)
                            @php $diff = now()->startOfDay()->diffInDays($item->required_date, false); @endphp
                            <br><small class="text-danger"><i class="fa fa-exclamation-circle"></i>
                                {{ $diff < 0 ? 'Terlambat '.abs($diff).' hari' : ($diff === 0 ? 'Hari ini' : $diff.' hari lagi') }}
                            </small>
                        @endif
                    </td>
                    <td class="text-right">{{ rtrim(rtrim(number_format($item->quantity, 4, ',', '.'), '0'), ',') }}</td>
                    <td class="text-right">
                        @can('approve purchase requests')
                        @if($purchaseRequest->status === 'Submitted')
                            <input type="number" name="items[{{ $i }}][qty_approved]"
                                   class="form-control input-sm text-right qty-approved-input"
                                   value="{{ $item->qty_approved ?? $item->quantity }}"
                                   min="0" step="any" style="width:80px">
                        @else
                            {{ $item->qty_approved !== null ? rtrim(rtrim(number_format($item->qty_approved, 4, ',', '.'), '0'), ',') : '-' }}
                        @endif
                        @else
                            {{ $item->qty_approved !== null ? rtrim(rtrim(number_format($item->qty_approved, 4, ',', '.'), '0'), ',') : '-' }}
                        @endcan
                    </td>
                    <td>{{ $item->uom?->symbol ?? '-' }}</td>
                    <td>{{ $item->required_date ? $item->required_date->format('d/m/Y') : '-' }}</td>
                    <td>
                        @can('approve purchase requests')
                        @if($purchaseRequest->status === 'Submitted')
                            <select name="items[{{ $i }}][item_status]" class="form-control input-sm item-status-select">
                                @foreach(['Pending','Approved','Partial','Rejected','Hold'] as $st)
                                <option value="{{ $st }}" {{ ($item->item_status ?? 'Pending') === $st ? 'selected' : '' }}>
                                    {{ ['Pending'=>'Pending','Approved'=>'Disetujui','Partial'=>'Sebagian','Rejected'=>'Ditolak','Hold'=>'Hold'][$st] }}
                                </option>
                                @endforeach
                            </select>
                        @else
                            <span class="badge badge-{{ $s['color'] }}">{{ $s['label'] }}</span>
                        @endif
                        @else
                            <span class="badge badge-{{ $s['color'] }}">{{ $s['label'] }}</span>
                        @endcan
                    </td>
                    <td>
                        @can('approve purchase requests')
                        @if($purchaseRequest->status === 'Submitted')
                            <input type="text" name="items[{{ $i }}][approval_note]"
                                   class="form-control input-sm"
                                   value="{{ $item->approval_note }}"
                                   placeholder="Catatan...">
                        @else
                            <small class="text-muted">{{ $item->approval_note ?? '-' }}</small>
                        @endif
                        @else
                            <small class="text-muted">{{ $item->approval_note ?? '-' }}</small>
                        @endcan
                    </td>
                    @can('approve purchase requests')
                    @if($purchaseRequest->status === 'Submitted')
                    <td></td>
                    @endif
                    @endcan
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted">Tidak ada item.</td></tr>
                @endforelse
            </tbody>
        </table>

        @can('approve purchase requests')
        @if($purchaseRequest->status === 'Submitted')
        <div class="text-right">
            <button type="submit" class="btn btn-primary btn-sm btn-save-review">
                <i class="fa fa-save"></i> Simpan Review
            </button>
        </div>
        @endif
        @endcan
    </form>
</div>

<script>
$(document).off('submit', '.form-review-items').on('submit', '.form-review-items', function (e) {
    e.preventDefault();
    const form = $(this);
    const id   = form.data('id');
    const btn  = form.find('.btn-save-review');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

    // Serialize ke array of objects
    const items = [];
    form.find('tbody tr').each(function (idx) {
        const row = $(this);
        items.push({
            id:            row.find('input[name*="[id]"]').val(),
            item_status:   row.find('select[name*="[item_status]"]').val(),
            qty_approved:  row.find('input[name*="[qty_approved]"]').val(),
            approval_note: row.find('input[name*="[approval_note]"]').val(),
        });
    });

    $.ajax({
        url: '/portal/purchase-requests/' + id + '/review-items',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ _token: $('meta[name="csrf-token"]').attr('content'), items: items }),
        success: function (res) {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Review');
            Swal.fire('Berhasil', res.message, 'success').then(() => {
                if (typeof table !== 'undefined') table.ajax.reload();
            });
        },
        error: function (xhr) {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Review');
            Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
        }
    });
});
</script>
