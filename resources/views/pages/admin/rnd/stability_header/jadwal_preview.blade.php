<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page }}</title>
    <style>
        html, body { margin: 0; height: 100%; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; background: #525659; }
        .preview-wrap { display: flex; flex-direction: column; height: 100vh; }
        .preview-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding: 8px 14px; background: #323639; color: #fff; }
        .preview-title { font-size: 14px; font-weight: 600; }
        .preview-actions { display: flex; gap: 8px; }
        .pv-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border: 0; border-radius: 3px; font-size: 13px; color: #fff; text-decoration: none; cursor: pointer; background: #6c757d; }
        .pv-btn:hover { filter: brightness(1.1); color: #fff; }
        .pv-btn:disabled { opacity: .5; cursor: not-allowed; }
        .pv-print { background: #337ab7; }
        .pv-download { background: #28a745; }
        #pdfFrame { flex: 1; width: 100%; border: 0; background: #525659; }
    </style>
</head>
<body>
    <div class="preview-wrap">
        <div class="preview-bar">
            <a href="{{ route('stability-headers.jadwal') }}" class="pv-btn">&larr; Kembali</a>
            <span class="preview-title">Preview PDF Jadwal Stabtest</span>
            <div class="preview-actions">
                <button type="button" class="pv-btn pv-print" id="btnPrintPdf" disabled>Print</button>
                <a href="{{ $downloadUrl }}" class="pv-btn pv-download" id="btnDownloadPdf">Download</a>
            </div>
        </div>

        <iframe id="pdfFrame" src="{{ $pdfUrl }}" title="Preview PDF Jadwal Stabtest"></iframe>
    </div>

    @include('components.confrm_session_swal')
    <script>
        (function () {
            var frame = document.getElementById('pdfFrame');
            var btnPrint = document.getElementById('btnPrintPdf');

            // Tombol Print aktif setelah PDF selesai dimuat di preview.
            frame.addEventListener('load', function () { btnPrint.disabled = false; });

            btnPrint.addEventListener('click', function () {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (e) {
                    Swal.fire('Gagal!', 'Print tidak dapat dibuka dari preview. Gunakan tombol Download lalu cetak file PDF-nya.', 'error');
                }
            });
        })();
    </script>
</body>
</html>
