<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penawaran Harga {{ $quotation->label() }}</title>
    <style>
        body { font-family: "Times New Roman", Times, serif; font-size: 14px; color: #111; background: #e9edf1; margin: 0; padding: 16px; }
        .wrap { max-width: 980px; margin: 0 auto; }
        .sheet { background: #fff; margin: 0 auto; }
        .sheet-header img { display: block; width: 100%; height: auto; }
        .sheet-title { position: absolute; right: 6%; top: 42%; transform: translateY(-50%); font-family: Arial, Helvetica, sans-serif; font-weight: bold; font-size: 34px; letter-spacing: .5px; }
        @media (max-width: 640px) { .sheet-title { font-size: 20px; } }
        .sheet-body { padding: 6px 20px 16px; }
        .row-between { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
        .letter p { margin: 0 0 10px; line-height: 1.5; }
        .bold { font-weight: bold; }
        .alert { padding: 10px 14px; border-radius: 4px; margin-bottom: 12px; font-family: Arial, Helvetica, sans-serif; font-size: 13px; }
        .alert-ok { background: #d4edda; color: #155724; }
        .alert-err { background: #f8d7da; color: #721c24; }
        .card { border: 1px solid #d7dde3; border-radius: 4px; margin-bottom: 14px; font-family: Arial, Helvetica, sans-serif; }
        .card-head { padding: 10px 14px; border-bottom: 1px solid #eef1f4; display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .card-title { flex: 1; min-width: 0; word-break: break-word; }
        .card-side { flex: 0 0 auto; max-width: 44%; display: flex; flex-direction: column; align-items: flex-end; gap: 4px; text-align: right; }
        .status-note { font-size: 11px; line-height: 1.35; }
        .card-body { padding: 10px 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #d7dde3; padding: 6px 8px; vertical-align: top; }
        th { background: #f5f7fa; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .b-draft { background: #fff3cd; color: #7a5b00; }
        .b-ok { background: #d4edda; color: #155724; }
        .b-revisi { background: #f8d7da; color: #721c24; }
        .btn { border: 0; border-radius: 4px; padding: 8px 16px; cursor: pointer; font-size: 13px; font-family: Arial, Helvetica, sans-serif; }
        .btn-primary { background: #00a95a; color: #fff; }
        .btn-outline { background: #00a95a; border: 1px solid #00a95a; color: #fff; }
        .btn-light { background: #eef1f4; color: #333; }
        .muted { color: #6b7785; font-size: 12px; font-family: Arial, Helvetica, sans-serif; }
        .notes { margin: 14px 0; line-height: 1.6; }
        .signature img { height: 70px; display: block; margin: 4px 0; }
        .signature .name { text-decoration: underline; }
        /* Modal */
        .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; padding: 16px; }
        .modal-backdrop.open { display: flex; }
        .modal { background: #fff; border-radius: 8px; width: 100%; max-width: 460px; box-shadow: 0 8px 30px rgba(0,0,0,.25); font-family: Arial, Helvetica, sans-serif; }
        .modal-head { padding: 14px 18px; border-bottom: 1px solid #eef1f4; display: flex; justify-content: space-between; align-items: center; }
        .modal-head h2 { font-size: 16px; margin: 0; }
        .modal-close { background: none; border: 0; font-size: 22px; cursor: pointer; color: #6b7785; line-height: 1; }
        .modal-body { padding: 16px 18px; font-size: 13px; }
        .modal-foot { padding: 12px 18px; border-top: 1px solid #eef1f4; text-align: right; }
        .field { margin-bottom: 12px; }
        .field label { display: block; font-weight: bold; margin-bottom: 4px; }
        .field input[type=text], .field textarea { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #c7ced6; border-radius: 4px; font-size: 13px; }
        .radios label { display: inline-block; margin-right: 18px; cursor: pointer; font-weight: normal; }
        @media (min-width: 900px) {
            .sheet { width: 210mm; box-shadow: 0 2px 10px rgba(0,0,0,.12); }
            .wrap { max-width: none; }
            .sheet-body { padding: 4mm 14mm 10mm; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; width: 210mm; }
            .no-print, .modal-backdrop, .btn { display: none !important; }
            @page { size: A4; margin: 0; }
        }
        .table-scroll { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .table-scroll table { min-width: 480px; }

        /* Tablet */
        @media (min-width: 641px) and (max-width: 899px) {
            body { padding: 10px; }
            .sheet-body { padding: 16px 18px 20px; }
            .sheet-title { font-size: 26px; }
            table { font-size: 13px; }
            .card-head { padding: 10px 12px; }
            .card-body { padding: 10px 12px; }
        }

        /* Mobile */
        @media (max-width: 640px) {
            .table-scroll { overflow: visible; }
            .table-scroll table, .table-scroll thead, .table-scroll tbody, .table-scroll tr, .table-scroll td { display: block; width: 100%; }
            .table-scroll table { min-width: 0; }
            .table-scroll thead { display: none; }
            .table-scroll tbody tr { border: 1px solid #d7dde3; border-radius: 6px; margin-bottom: 8px; background: #fff; }
            .table-scroll td { border: 0; border-bottom: 1px solid #eef1f4; display: flex; align-items: flex-start; gap: 8px; padding: 6px 10px; text-align: left; white-space: normal; word-break: break-word; }
            .table-scroll td:last-child { border-bottom: 0; }
            .table-scroll td::before { content: attr(data-label); display: block; flex: 0 0 42%; max-width: 42%; font-weight: bold; color: #555; }
            .sheet-title { right: 4%; font-size: 15px; letter-spacing: 0; }
            body { padding: 0; background: #fff; }
            .wrap { max-width: 100%; }
            .sheet { box-shadow: none; }
            .sheet-body { padding: 12px 12px 18px; }
            .sheet-title { font-size: 18px; right: 4%; }
            .letter p { font-size: 14px; }
            .row-between { flex-direction: column; align-items: flex-start; gap: 4px; }
            .card { margin-bottom: 12px; }
            .card-head { padding: 10px 12px; }
            .card-side .btn { padding: 6px 12px; font-size: 12px; }
            .badge { font-size: 11px; }
            table { font-size: 12px; }
            th, td { padding: 4px 6px; }
            .muted { font-size: 11px; }
            .notes { font-size: 13px; }
            .signature img { height: 56px; }
            .modal-backdrop { align-items: flex-end; padding: 0; }
            .modal { max-width: 100%; border-radius: 12px 12px 0 0; }
            .modal-foot .btn { width: 100%; margin-top: 6px; }
            .modal-foot { display: flex; flex-direction: column; }
            .radios label { display: block; margin: 6px 0; }
        }
    </style>
</head>
<body>
<div class="wrap">
<div class="sheet">
    @if($letterheadHeader)
        <div class="sheet-header" style="position:relative;"><img src="{{ $letterheadHeader }}" alt=""><div class="sheet-title" style="color:{{ $companyColor }};">PENAWARAN HARGA</div></div>
    @endif

    <div class="sheet-body">
        <div class="no-print">
            @if(session('success'))
                <div class="alert alert-ok">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-err">{{ session('error') }}</div>
            @endif
            @if($quotation->isApproved())
                <div class="alert alert-ok">Quotation ini sudah dikonfirmasi dan tidak bisa diubah lagi.</div>
            @endif
        </div>

        <div class="letter">
            <div class="row-between">
                <p><span class="bold">Quotation No :</span> &nbsp; {{ $quotation->label() }}</p>
                <p class="bold">{{ $cityDate }}</p>
            </div>

            <p class="bold" style="margin-top:14px;">Hal : Penawaran Harga Produk</p>

            <p style="margin-top:14px;">Kepada<br>Yth {{ $customerName ?: '-' }}<br>di Tempat</p>

            <p style="margin-top:14px;">Dengan Hormat,</p>

            <p>Bersama surat ini kami lampirkan biaya manufaktur produk di {{ $companyName }}:</p>
        </div>

        <div style="margin-top:12px;">
        @foreach($quotation->items as $item)
            @php
                $statusClass = $item->status === 'disetujui' ? 'b-ok' : ($item->status === 'revisi' ? 'b-revisi' : 'b-draft');
                $canFeedback = ! $quotation->isApproved() && $item->status !== 'disetujui';
            @endphp
            <div class="card">
                <div class="card-head">
                    <div class="card-title">
                        <strong>{{ $loop->iteration }}. {{ $quotation->isJasa() ? ($item->item_name ?: '-') : ($item->hpp?->formula?->product_name ?? '-') }}</strong>
                        <div class="muted">{{ $quotation->isJasa() ? 'Jasa' : (($item->hpp?->hpp_no ?? '-') . ' · ' . ($item->hpp?->formula_number ?? '-')) }}</div>
                    </div>
                    <div class="card-side">
                        @if($canFeedback)
                            <button type="button" class="btn btn-outline no-print" data-open-feedback
                                data-action="{{ route('public.quotation.feedback', [$quotation->share_token, $item->id]) }}"
                                data-product="{{ $quotation->isJasa() ? ($item->item_name ?: '-') : ($item->hpp?->formula?->product_name ?? '-') }}">Feedback</button>
                        @endif
                        <span class="badge {{ $statusClass }}">{{ $item->statusLabel() }}</span>
                        @if($item->status === 'disetujui')
                            <div class="muted status-note">Disetujui oleh {{ $item->feedback_name }} pada {{ $item->feedback_at?->format('d/m/Y H:i') }}</div>
                        @elseif($item->status === 'revisi')
                            <div class="muted status-note">Revisi dari {{ $item->feedback_name }} ({{ $item->feedback_at?->format('d/m/Y H:i') }}): {{ $item->feedback_note }}</div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if($quotation->isJasa())
                    <div class="table-scroll"><table>
                        <thead>
                            <tr>
                                <th style="width:40px">No</th>
                                <th>Nama Item</th>
                                <th style="width:150px">Harga (Rp)</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="num" data-label="No">{{ $loop->iteration }}</td>
                                <td data-label="Nama Item">{{ $item->item_name ?: '-' }}</td>
                                <td class="num" data-label="Harga (Rp)"><strong>{{ number_format((float) $item->price, 0, ',', '.') }}</strong></td>
                                <td data-label="Keterangan">{{ $item->keterangan ?: '-' }}</td>
                            </tr>
                        </tbody>
                    </table></div>
                    @else
                    <div class="table-scroll"><table>
                        <thead>
                            <tr>
                                <th style="width:40px">No</th>
                                <th style="width:90px">MoQ (Pcs)</th>
                                <th style="width:90px">Netto (g/ml)</th>
                                <th style="width:150px">Penawaran Harga/Pcs</th>
                                <th>Ket</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($item->hpp?->quotationRows ?? [] as $row)
                            <tr>
                                <td class="num" data-label="No">{{ $loop->iteration }}</td>
                                <td class="num" data-label="MoQ (Pcs)">{{ number_format((float) $row->moq, 0, ',', '.') }}</td>
                                <td class="num" data-label="Netto (g/ml)">{{ rtrim(rtrim(number_format((float) $row->netto_ml, 3, ',', '.'), '0'), ',') }}</td>
                                <td class="num" data-label="Penawaran Harga/Pcs"><strong>{{ number_format((float) $row->offer_price, 0, ',', '.') }}</strong></td>
                                <td data-label="Ket">{{ $row->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">Belum ada harga untuk produk ini.</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                    @endif
                </div>
            </div>
        @endforeach
        </div>

        @php $quotationNotes = $quotation->notes; @endphp
        @if($quotationNotes->count())
        <div class="notes">
            <p><strong>Note :</strong><br>
            @foreach($quotationNotes as $note)
                <strong>*{{ $note->name }}</strong><br>
            @endforeach
            </p>
        </div>
        @endif

        <p>Demikian penawaran harga dari kami, atas perhatian dan kerjasamanya kami ucapkan terima kasih.</p>

        <div class="signature" style="margin-top:18px;">
            <p>Hormat Saya</p>
            @if($signatureUrl)
                <img src="{{ $signatureUrl }}" alt="">
            @else
                <div style="height:70px;"></div>
            @endif
            <p class="name">{{ $signerName }}</p>
        </div>
    </div>
</div>
</div>

@unless($quotation->isApproved())
<div class="modal-backdrop" id="feedback-modal" role="dialog" aria-modal="true">
    <div class="modal">
        <form method="POST" id="feedback-form" action="">
            @csrf
            <div class="modal-head">
                <h2>Feedback: <span id="feedback-product"></span></h2>
                <button type="button" class="modal-close" data-close-feedback aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="field radios">
                    <label><input type="radio" name="decision" value="setuju" checked> Setuju</label>
                    <label><input type="radio" name="decision" value="revisi"> Revisi</label>
                </div>
                <div class="field">
                    <label for="feedback-name">Nama Yang Menyetujui</label>
                    <input type="text" id="feedback-name" name="feedback_name" value="{{ $customerName }}" maxlength="100" required>
                    <div class="muted">Pastikan nama sudah benar.</div>
                </div>
                <div class="field" id="feedback-note-wrap" style="display:none;">
                    <label for="feedback-note">Keterangan revisi <span style="color:#c00">*</span></label>
                    <textarea id="feedback-note" name="feedback_note" rows="3" maxlength="1000" placeholder="Tuliskan bagian yang perlu direvisi"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-light" data-close-feedback>Batal</button>
                <button type="submit" class="btn btn-primary">Kirim</button>
            </div>
        </form>
    </div>
</div>
@endunless

<script>
(function () {
    var modal = document.getElementById('feedback-modal');
    if (!modal) return;

    var form = document.getElementById('feedback-form');
    var product = document.getElementById('feedback-product');
    var noteWrap = document.getElementById('feedback-note-wrap');
    var noteInput = document.getElementById('feedback-note');
    var nameInput = document.getElementById('feedback-name');
    var customerName = @json($customerName);

    function setDecisionUi() {
        var revisi = form.querySelector('input[name="decision"][value="revisi"]').checked;
        noteWrap.style.display = revisi ? 'block' : 'none';
        noteInput.required = revisi;
    }

    function openModal(action, productName) {
        form.action = action;
        product.textContent = productName;
        nameInput.value = customerName;
        noteInput.value = '';
        form.querySelector('input[name="decision"][value="setuju"]').checked = true;
        setDecisionUi();
        modal.classList.add('open');
        nameInput.focus();
    }

    function closeModal() {
        modal.classList.remove('open');
    }

    document.querySelectorAll('[data-open-feedback]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(btn.getAttribute('data-action'), btn.getAttribute('data-product'));
        });
    });

    document.querySelectorAll('[data-close-feedback]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    form.querySelectorAll('input[name="decision"]').forEach(function (radio) {
        radio.addEventListener('change', setDecisionUi);
    });
})();
</script>
</body>
</html>
