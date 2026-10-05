{{-- ===== MODAL CAPTURE RESULT ===== --}}
<div class="modal fade" id="modal-capture" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-camera"></i> Hasil Capture Kalkulator</h4>
            </div>
            <div class="modal-body text-center" style="max-height:70vh;overflow-y:auto;">
                <div id="capture-loading" class="text-center" style="padding:40px;">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                    <p>Memproses...</p>
                </div>
                <div id="capture-result" style="display:none;">
                    <img id="capture-image" src="" alt="Capture Result"
                        style="max-width:100%;border:1px solid #ddd;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.1);">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="btn-capture-download">
                    <i class="fa fa-download"></i> Download
                </button>
                <button type="button" class="btn btn-info" id="btn-capture-copy">
                    <i class="fa fa-copy"></i> Copy Image
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    var capturedCanvas = null;

    $('#btn-calc-print').on('click', function() {
        window.open('{!! $mcPrintUrl !!}', '_blank');
    });

    $('#btn-capture').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Capturing...');
        $('#capture-image').attr('src', '');
        $('#modal-capture').modal('show');
        $('#capture-loading').show();
        $('#capture-result').hide();

        setTimeout(function() {
            var productName = btn.data('produk') || '-';
            var nettoText = btn.data('netto') || '0';
            var formulaNo = btn.data('formula') || '-';
            var qtyText = btn.data('qty') || '0';
            var poNumber = btn.data('ponumber') || '-';

            var calcTable = $('#tbl-detail-mc').clone(true, true);
            calcTable.find('.btn, button').remove();
            calcTable.find('.fa-building').remove();
            calcTable.find('th.col-aksi').remove();
            calcTable.find('td.col-aksi').remove();
            calcTable.find('input').each(function() {
                var val = $(this).val() || '0';
                $(this).replaceWith('<span style="font-weight:600;">' + val +
                    '</span>');
            });

            var temp = $('<div>').css({
                'width': '800px',
                'padding': '20px',
                'background': '#fff',
                'font-family': 'Arial, sans-serif',
                'font-size': '12px',
                'color': '#333',
                'position': 'absolute',
                'left': '-9999px',
                'top': '0'
            }).appendTo('body');

            temp.append(
                '<h2 style="margin:0 0 4px 0;font-size:16px;">Kalkulator Kebutuhan Bahan Baku</h2>'
                );
            temp.append(
                '<div style="font-size:11px;color:#666;margin-bottom:12px;border-bottom:2px solid #333;padding-bottom:8px;">Formula: ' +
                formulaNo + '</div>');

            var infoHtml =
                '<table style="width:100%;border-collapse:collapse;margin-bottom:12px;font-size:12px;">' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;width:120px;">Nomor PO</td><td style="padding:4px 8px;border:1px solid #ddd;">' +
                poNumber + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Nama Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' +
                productName + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Qty Produksi</td><td style="padding:4px 8px;border:1px solid #ddd;">' +
                qtyText + '</td></tr>' +
                '<tr><td style="padding:4px 8px;border:1px solid #ddd;background:#f5f5f5;font-weight:bold;">Netto Produk</td><td style="padding:4px 8px;border:1px solid #ddd;">' +
                nettoText + '</td></tr>' +
                '</table>';
            temp.append(infoHtml);
            temp.append(calcTable);

            html2canvas(temp[0], {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false
            }).then(function(canvas) {
                capturedCanvas = canvas;
                $('#capture-image').attr('src', canvas.toDataURL('image/png'));
                $('#capture-loading').hide();
                $('#capture-result').show();
            }).catch(function(err) {
                $('#modal-capture').modal('hide');
                alert('Gagal mengambil screenshot: ' + err.message);
            }).finally(function() {
                temp.remove();
                btn.prop('disabled', false).html(
                    '<i class="fa fa-camera"></i> Capture');
            });
        }, 100);
    });

    $('#btn-capture-download').on('click', function() {
        if (!capturedCanvas) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Download...');

        setTimeout(function() {
            var link = document.createElement('a');
            link.download =
                'Kalkulator_Kebutuhan_{{ str_replace('/', '_', $formula?->formula_no ?? 'formula') }}_' +
                new Date().toISOString().slice(0, 10) + '.png';
            link.href = capturedCanvas.toDataURL('image/png');
            link.click();
            btn.prop('disabled', false).html('<i class="fa fa-download"></i> Download');
        }, 100);
    });

    $('#btn-capture-copy').on('click', function() {
        if (!capturedCanvas) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Copy...');

        setTimeout(function() {
            capturedCanvas.toBlob(function(blob) {
                try {
                    navigator.clipboard.write([
                        new ClipboardItem({
                            'image/png': blob
                        })
                    ]).then(function() {
                        btn.prop('disabled', false).html(
                            '<i class="fa fa-copy"></i> Copy Image');
                        alert('Gambar berhasil disalin ke clipboard.');
                    }).catch(function() {
                        btn.prop('disabled', false).html(
                            '<i class="fa fa-copy"></i> Copy Image');
                        alert(
                            'Gagal menyalin gambar. Coba gunakan tombol Download.');
                    });
                } catch (e) {
                    btn.prop('disabled', false).html(
                        '<i class="fa fa-copy"></i> Copy Image');
                    alert(
                        'Browser tidak mendukung copy image. Gunakan tombol Download.');
                }
            });
        }, 100);
    });
</script>
@endpush
