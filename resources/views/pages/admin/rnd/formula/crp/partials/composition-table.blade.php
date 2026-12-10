{{-- Tabel komposisi bahan. Variabel: $details, $totalPercentage (dan $fmt dari halaman induk) --}}
@if($details->count() > 0)
    <div class="table-responsive">
        <table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Bahan Baku</th>
                    <th>Supplier</th>
                    <th>Fungsi</th>
                    <th>Persentase (%)</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($details->sortBy('phase') as $index => $detail)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $detail->ingredientMaster->name ?? '-' }}</td>
                        <td>{{ $detail->supplier->full_name ?? '-' }}</td>
                        <td>{{ $detail->function->function_name ?? '-' }}</td>
                        <td class="text-right">{{ $fmt($detail->percentage) }}%</td>
                        <td>{{ $detail->note_change ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th colspan="4">Total</th>
                    <th class="text-right">{{ $fmt($totalPercentage) }}%</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
@else
    <div class="alert alert-warning">
        <i class="fa fa-exclamation-triangle"></i> Belum ada komposisi bahan.
    </div>
@endif
