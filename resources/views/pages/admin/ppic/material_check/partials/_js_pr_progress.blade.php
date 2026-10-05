@push('scripts')
<script>
    // ===== PR PROGRESS TREE =====
    $(document).on('click', '.btn-pr-progress', function() {
        var prItemId = $(this).data('pr-item-id');
        var nama = $(this).data('nama');

        $('#pr-progress-item-name').text('— ' + nama);
        $('#pr-progress-body').html(
            '<div class="text-center" style="padding:30px;">' +
            '<i class="fa fa-spinner fa-spin fa-2x text-muted"></i>' +
            '<p class="text-muted" style="margin-top:10px;">Memuat data...</p>' +
            '</div>'
        );
        $('#modal-pr-progress').modal('show');

        $.ajax({
            url: '{{ route('ppic.material-check.get-pr-progress') }}',
            type: 'GET',
            data: {
                pr_item_id: prItemId
            },
            dataType: 'json',
            success: function(response) {
                if (!response.success) {
                    $('#pr-progress-body').html(
                        '<div class="alert alert-danger">Gagal memuat data.</div>');
                    return;
                }

                var html = '<div class="pr-progress-tree">';
                $.each(response.steps, function(i, step) {
                    var statusClass = step.status || 'pending';
                    html += '<div class="pr-progress-step ' + statusClass + '">';
                    html += '<div class="pr-step-icon"><i class="fa ' + step.icon +
                        '"></i></div>';
                    html += '<div class="pr-step-content">';
                    html += '<p class="step-title">' + step.title + '</p>';
                    html += '<p class="step-subtitle">' + step.subtitle + '</p>';
                    html += '<p class="step-detail">' + step.detail + '</p>';

                    if (step.batches && step.batches.length > 0) {
                        html += '<div class="pr-step-batches">';
                        $.each(step.batches, function(j, batch) {
                            var cls = batch.status.replace(' ', '-');
                            html += '<span class="batch-item ' + cls + '">';
                            html += '<strong>' + batch.batch + '</strong> — ' +
                                batch.qty;
                            if (batch.expiry !== '-') html +=
                                ' &nbsp;·&nbsp; Kadaluarsa: ' + batch.expiry;
                            html +=
                                ' &nbsp;<span style="font-size:10px;font-weight:600;">' +
                                (batch.label || batch.status) + '</span>';
                            html += '</span>';
                        });
                        html += '</div>';
                    }

                    html += '</div></div>';
                });
                html += '</div>';
                $('#pr-progress-body').html(html);
            },
            error: function() {
                $('#pr-progress-body').html(
                    '<div class="alert alert-danger">Gagal memuat data progress.</div>');
            }
        });
    });
</script>
@endpush
