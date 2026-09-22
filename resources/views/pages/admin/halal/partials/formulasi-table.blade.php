<div class="row" style="margin-bottom:10px;">
    <div class="col-md-6">
        <label class="control-label">Cari Produk</label>
        <select class="form-control" id="halal-formulasi-select-product">
            <option value=""></option>
        </select>
        <small class="text-muted"><i class="fa fa-info-circle"></i> Ketik &amp; pilih 1 produk untuk melihat komposisi bahan bakunya.</small>
    </div>
</div>

<div id="halal-formulasi-summary" style="margin-bottom:10px;"></div>

<table class="table table-bordered table-hover" id="halal-formulasi-table" style="display:none;">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Bahan</th>
            <th>Fungsi</th>
            <th>%</th>
            <th>Supplier</th>
            <th>No. Sertifikat</th>
            <th>Status Halal</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

@push('scripts')
<script>
$(function() {
    $('#halal-formulasi-select-product').select2({
        placeholder: 'Ketik nama produk...',
        allowClear: true,
        minimumInputLength: 2,
        width: '100%',
        ajax: {
            url: '{{ route("products.search-existing") }}',
            dataType: 'json',
            delay: 400,
            data: function(params) {
                return { name: params.term };
            },
            processResults: function(data) {
                return {
                    results: data.map(function(item) {
                        return {
                            id: item.id,
                            text: item.name + (item.brand_name ? ' (' + item.brand_name + ')' : '')
                        };
                    })
                };
            },
            cache: true
        }
    });

    $('#halal-formulasi-select-product').on('select2:select', function(e) {
        const productId = e.params.data.id;
        $('#halal-formulasi-summary').html('<div class="text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat komposisi...</div>');
        $('#halal-formulasi-table tbody').html('');
        $('#halal-formulasi-table').hide();
        $('#halal-formulasi-summary').show();

        $.get('{{ route("halal.formulasi-detail", 0) }}'.replace('/0', '/' + productId))
            .done(function(res) {
                if (!res.success) {
                    $('#halal-formulasi-summary').html('<div class="alert alert-danger">Gagal memuat data.</div>');
                    return;
                }

                const summaryBadge = res.all_halal
                    ? '<span class="label label-success"><i class="fa fa-check-circle"></i> Semua Bahan Halal</span>'
                    : (res.any_belum ? '<span class="label label-danger"><i class="fa fa-times-circle"></i> Ada Bahan Belum Halal</span>' : '');

                $('#halal-formulasi-summary').html(
                    '<div class="well well-sm" style="margin-bottom:0;">' +
                        '<i class="fa fa-code-fork"></i> <strong>' + $('<div>').text(res.product).html() + '</strong>' +
                        ('<br><small class="text-muted"><i class="fa fa-tags"></i> ' + $('<div>').text(res.brand).html() + ' · ' + $('<div>').text(res.formula_no).html() + '</small>') +
                        ' <span class="pull-right">' + summaryBadge + '</span>' +
                    '</div>'
                );

                let rows = '';
                if (res.composition.length > 0) {
                    res.composition.forEach(function(c, i) {
                        const badge = c.is_halal === true
                            ? '<span class="label label-success"><i class="fa fa-check-circle"></i> Halal</span>'
                            : (c.is_halal === false ? '<span class="label label-danger"><i class="fa fa-times-circle"></i> Belum Halal</span>'
                                                     : '<span class="label label-default">Belum Ada Data</span>');
                        rows += '<tr>' +
                            '<td>' + (i + 1) + '</td>' +
                            '<td>' + $('<div>').text(c.name).html() + '</td>' +
                            '<td>' + (c.function ? $('<div>').text(c.function).html() : '-') + '</td>' +
                            '<td>' + (c.percentage != null ? Number(c.percentage) + '%' : '-') + '</td>' +
                            '<td>' + (c.supplier ? $('<div>').text(c.supplier).html() : '-') + '</td>' +
                            '<td>' + (c.cert_number ? $('<div>').text(c.cert_number).html() : '-') + '</td>' +
                            '<td>' + badge + '</td>' +
                        '</tr>';
                    });
                } else {
                    rows = '<tr><td colspan="7" class="text-center text-muted">Produk ini tidak memiliki data komposisi bahan baku.</td></tr>';
                }

                $('#halal-formulasi-table tbody').html(rows);
                $('#halal-formulasi-table').show();
            })
            .fail(function() {
                $('#halal-formulasi-summary').html('<div class="alert alert-danger">Terjadi kesalahan saat memuat data.</div>');
            });
    });

    $('#halal-formulasi-select-product').on('select2:clear', function() {
        $('#halal-formulasi-summary').hide().html('');
        $('#halal-formulasi-table').hide();
        $('#halal-formulasi-table tbody').html('');
    });
});
</script>
@endpush
