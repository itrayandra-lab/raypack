@if($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="form-group">
    <label>Modul <span class="text-danger">*</span></label>
    <input type="text"
           name="modul"
           class="form-control"
           placeholder="contoh: formulasi-rnd, invoice, sample-request"
           value="{{ old('modul', $customAi->modul ?? '') }}"
           required>
    <small class="text-muted">Nama unik untuk identifikasi modul AI ini.</small>
</div>

<div class="form-group">
    <label>Prompt <span class="text-danger">*</span></label>
    <textarea name="prompt"
              id="prompt-editor"
              class="form-control"
              rows="20"
              placeholder="Tulis system prompt di sini..."
              required>{{ old('prompt', $customAi->prompt ?? '') }}</textarea>
    <small class="text-muted">
        Prompt bisa sangat panjang. Gunakan teks biasa tanpa tanda petik ganda di dalam JSON.
        <span id="char-count" class="pull-right text-muted"></span>
    </small>
</div>

<div class="form-group">
    <label>Brain — URL Webhook n8n <small class="text-muted">(Otak AI)</small></label>
    <div class="input-group">
        <span class="input-group-addon"><i class="fa fa-link"></i></span>
        <input type="url"
               name="brain"
               class="form-control"
               placeholder="https://n8n.yourdomain.com/webhook/xxxx-xxxx"
               value="{{ old('brain', $customAi->brain ?? '') }}">
    </div>
    <small class="text-muted">
        URL webhook n8n yang akan dipanggil saat AI membutuhkan data. Kosongkan jika belum ada.
    </small>
</div>

<div class="form-group">
    <label>Status</label>
    <div>
        <label class="radio-inline">
            <input type="radio" name="is_active" value="1"
                {{ old('is_active', isset($customAi) ? ($customAi->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}>
            Aktif
        </label>
        <label class="radio-inline">
            <input type="radio" name="is_active" value="0"
                {{ old('is_active', isset($customAi) ? ($customAi->is_active ? '1' : '0') : '1') == '0' ? 'checked' : '' }}>
            Nonaktif
        </label>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    var $ta = $('#prompt-editor');
    var $count = $('#char-count');

    function updateCount() {
        var len = $ta.val().length;
        $count.text(len.toLocaleString() + ' karakter');
    }

    $ta.on('input', updateCount);
    updateCount();
});
</script>
@endpush
