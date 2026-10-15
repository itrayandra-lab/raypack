<!-- Modal Pilih Minggu untuk Lampiran Gambar -->
<div class="modal fade" id="pickWeekModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-image"></i> Tambah Lampiran Gambar</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted" style="margin-bottom:10px;">Pilih minggu (titik stabtest) yang mau dilampiri gambar:</p>
                <div class="list-group" id="pickWeekList">
                    @forelse($fileWeeks as $w)
                    <button type="button" class="list-group-item btn-pick-week"
                        data-week-key="{{ $w['point_type_weeks'] }}"
                        data-point="{{ $w['point_type'] }}"
                        data-week="{{ $w['week'] }}"
                        style="display:flex;justify-content:space-between;align-items:center;text-align:left;">
                        <span>
                            <strong>{{ $w['point_type'] ?: '-' }}</strong>
                            <span class="text-muted"> &middot; {{ $w['actual_date'] ? $w['actual_date']->translatedFormat('d M Y') : '-' }}</span>
                        </span>
                        <span class="badge stab-week-count" style="background:#00c0ef;">{{ $w['count'] }}</span>
                    </button>
                    @empty
                    <div class="text-muted">Belum ada minggu/titik stabtest.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
