@props([])
<div class="modal fade" id="modal-riwayat" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">
                    <i class="fa fa-history"></i> Riwayat Perubahan
                    <small class="text-muted">Cek Bahan Baku</small>
                </h4>
            </div>
            <div class="modal-body" id="riwayat-body">
                <div class="text-center" style="padding:30px;">
                    <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                    <p class="text-muted" style="margin-top:10px;">Memuat data...</p>
                </div>
                @push('scripts')
                    <script>
                        $('#btn-lihat-riwayat').on('click', function() {
                            $('#riwayat-body').html(
                                '<div class="text-center" style="padding:30px;"><i class="fa fa-spinner fa-spin fa-2x text-muted"></i><p class="text-muted" style="margin-top:10px;">Memuat data...</p></div>'
                            );
                            $('#modal-riwayat').modal('show');
                            $.get('{{ route('ppic.material-check.detail-history', $data->id) }}', function(data) {
                                if (!data || data.length === 0) {
                                    $('#riwayat-body').html(
                                        '<div class="alert alert-info" style="margin:0;">Belum ada riwayat perubahan.</div>'
                                    );
                                    return;
                                }
                                var html =
                                    '<table class="table table-condensed table-hover" style="margin:0;"><thead><tr><th>#</th><th>Perubahan</th><th>User</th><th>Waktu</th></tr></thead><tbody>';
                                $.each(data, function(i, r) {
                                    html += '<tr>' +
                                        '<td>' + (i + 1) + '</td>' +
                                        '<td>' + r.deskripsi + '</td>' +
                                        '<td>' + r.user + '</td>' +
                                        '<td style="white-space:nowrap;">' + r.waktu + '</td>' +
                                        '</tr>';
                                });
                                html += '</tbody></table>';
                                $('#riwayat-body').html(html);
                            }).fail(function() {
                                $('#riwayat-body').html(
                                    '<div class="alert alert-danger" style="margin:0;">Gagal memuat riwayat.</div>'
                                );
                            });
                        });
                    </script>
                @endpush
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
