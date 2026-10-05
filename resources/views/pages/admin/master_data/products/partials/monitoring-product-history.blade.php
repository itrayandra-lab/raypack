@if($histories->count() > 0)
    <div class="table-responsive">
        <table class="table table-condensed table-bordered table-striped ph-table" style="margin:0;">
            <thead>
                <tr class="active">
                    <th width="4%" class="ph-nowrap" style="text-align:center;">No</th>
                    <th class="ph-nowrap">No. {{ strtoupper($type) }}</th>
                    <th class="ph-nowrap">Masa Berlaku</th>
                    <th class="ph-nowrap">Status</th>
                    <th class="ph-nowrap">Pabrik/Manufactured</th>
                    <th class="ph-wrap">Lampiran</th>
                    <th class="ph-nowrap">Diubah Oleh</th>
                    <th class="ph-wrap">Catatan</th>
                    <th class="ph-nowrap">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($histories as $i => $h)
                    <tr>
                        <td style="text-align:center;">{{ $histories->firstItem() + $i }}</td>
                        <td><strong>{{ $h->{'no_' . $type} ?? '-' }}</strong></td>
                        <td>
                            @if($h->start_date || $h->end_date)
                                {{ $h->start_date ? \Carbon\Carbon::parse($h->start_date)->format('d/m/Y') : '-' }}
                                s/d
                                {{ $h->end_date ? \Carbon\Carbon::parse($h->end_date)->format('d/m/Y') : '-' }}
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $h->status ?? '-' }}</td>
                        <td>{{ $h->pendaftar_bpom ?? '-' }}</td>
                        <td>
                            @if(!empty($h->attachments))
                                @foreach($h->attachments as $att)
                                    <a href="{{ $att['url'] ?? '#' }}" target="_blank" class="label label-info" style="display:inline-block;margin-bottom:2px;">
                                        <i class="fa fa-paperclip"></i> {{ $att['name'] ?? 'File' }}
                                    </a>
                                @endforeach
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $h->changedBy->name ?? '-' }}</td>
                        <td><small>{{ $h->notes ?? '-' }}</small></td>
                        <td>{{ $h->created_at ? $h->created_at->format('d/m/Y H:i') : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="ph-pagination" data-type="{{ $type }}">
        <div class="ph-page-info">
            Menampilkan {{ $histories->firstItem() }}–{{ $histories->lastItem() }} dari {{ $histories->total() }} data
        </div>
        @if($histories->lastPage() > 1)
            <ul class="pagination pagination-sm" style="margin:0;">
                <li class="{{ $histories->onFirstPage() ? 'disabled' : '' }}">
                    <a href="javascript:void(0)" data-page="{{ $histories->currentPage() - 1 }}">&laquo;</a>
                </li>
                @for($p = max(1, $histories->currentPage() - 2); $p <= min($histories->lastPage(), $histories->currentPage() + 2); $p++)
                    <li class="{{ $p == $histories->currentPage() ? 'active' : '' }}">
                        <a href="javascript:void(0)" data-page="{{ $p }}">{{ $p }}</a>
                    </li>
                @endfor
                <li class="{{ $histories->currentPage() >= $histories->lastPage() ? 'disabled' : '' }}">
                    <a href="javascript:void(0)" data-page="{{ $histories->currentPage() + 1 }}">&raquo;</a>
                </li>
            </ul>
        @endif
    </div>
@else
    <div class="text-muted text-center">Belum ada history No. {{ strtoupper($type) }}.</div>
@endif
