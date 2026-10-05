@php
    $labels = ['bpom' => 'BPOM', 'halal' => 'Halal', 'kemenkes' => 'Kemenkes'];
    $label = $labels[$type] ?? strtoupper($type);
    $iconMap = ['bpom' => 'fa-certificate', 'halal' => 'fa-star', 'kemenkes' => 'fa-building'];

    $no    = $product->{'no_' . $type};
    $start = $product->{$type . '_start_date'};
    $end   = $product->{$type . '_end_date'};
    $file  = $product->{$type . '_attachment'};
@endphp
<div class="row">
    <div class="col-md-6">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th colspan="2" style="background:#f7f7f7;">
                        <i class="fa {{ $iconMap[$type] }}"></i> No. {{ $label }}
                        <span class="label label-success pull-right">Aktif</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr><td width="40%"><strong>No {{ $label }}</strong></td><td><strong>{{ $no ?? '-' }}</strong></td></tr>
                <tr><td><strong>Masa Berlaku</strong></td><td>{{ optional($start)->format('d/m/Y') ?? '-' }} s/d {{ optional($end)->format('d/m/Y') ?? '-' }}</td></tr>
                <tr>
                    <td><strong>File</strong></td>
                    <td>
                        @if($file)
                            <a href="{{ asset('storage/' . $file) }}" target="_blank" class="btn btn-xs btn-primary">
                                <i class="fa fa-paperclip"></i> Lihat file
                            </a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>