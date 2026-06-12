{{--
    Contextual Chat Widget
    Props:
      $chatContextType  — fully-qualified model class, e.g. App\Models\SampleDeliveryItem
      $chatContextId    — integer ID
      $chatTitle        — label shown in panel header (optional, default "Komentar")
      $chatHeight       — CSS height of chat box (optional, default "400px")
--}}
@php
    $chatTitle  = $chatTitle  ?? 'Komentar';
    $chatHeight = $chatHeight ?? '400px';
    $uid        = 'chat_' . Str::random(6); // unique per widget on page
@endphp

<div class="panel panel-default contextual-chat-panel" style="margin-top:12px;">
    <div class="panel-heading" style="background:#f8f9fa;padding:10px 15px;display:flex;align-items:center;justify-content:space-between;">
        <h4 class="panel-title" style="margin:0;font-size:14px;font-weight:600;">
            <i class="fa fa-comments text-primary"></i> {{ $chatTitle }}
        </h4>
        <button class="btn-expand-chat-{{ $uid }}" title="Perbesar" style="background:none;border:none;cursor:pointer;color:#3498db;font-size:15px;padding:0;line-height:1;">
            <i class="fa fa-expand"></i>
        </button>
    </div>
    <div class="panel-body" style="padding:12px;">
        <div id="chat-box-{{ $uid }}" style="height:{{ $chatHeight }};overflow-y:auto;background:#e5ddd5;border:1px solid #dee2e6;border-radius:8px;padding:12px;margin-bottom:8px;">
            <div id="chat-loading-{{ $uid }}" class="text-center text-muted" style="padding:20px;">
                <i class="fa fa-spinner fa-spin"></i> Memuat...
            </div>
            <div id="chat-messages-{{ $uid }}"></div>
        </div>

        {{-- Reply preview --}}
        <div id="reply-preview-{{ $uid }}" style="display:none;background:#e3f2fd;border-left:3px solid #3498db;padding:5px 8px;border-radius:4px;margin-bottom:6px;font-size:12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <strong id="reply-sender-{{ $uid }}" style="color:#1565c0;"></strong>
                    <div id="reply-body-{{ $uid }}" style="color:#555;margin-top:2px;"></div>
                </div>
                <button id="cancel-reply-{{ $uid }}" style="background:none;border:none;cursor:pointer;color:#e74c3c;font-size:16px;padding:0 4px;">&times;</button>
            </div>
        </div>

        {{-- Input --}}
        <div style="display:flex;gap:6px;align-items:flex-end;">
            <textarea id="chat-input-{{ $uid }}" class="form-control" rows="2"
                placeholder="Tulis komentar... (Enter kirim, Shift+Enter baris baru)"
                style="resize:none;border-radius:8px;font-size:13px;flex:1;"></textarea>
            <button id="chat-send-{{ $uid }}" class="btn btn-primary btn-sm" style="border-radius:8px;padding:8px 14px;height:fit-content;">
                <i class="fa fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

{{-- Fullscreen overlay --}}
<div id="chat-overlay-{{ $uid }}" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:9998;"></div>
<div id="chat-fullscreen-{{ $uid }}" style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);width:92%;max-width:900px;height:88vh;background:#fff;border-radius:12px;box-shadow:0 24px 64px rgba(0,0,0,0.35);z-index:9999;flex-direction:column;">
    <div style="padding:14px 18px;border-bottom:1px solid #dee2e6;display:flex;align-items:center;justify-content:space-between;background:#f8f9fa;border-radius:12px 12px 0 0;">
        <h4 style="margin:0;font-size:16px;font-weight:600;"><i class="fa fa-comments text-primary"></i> {{ $chatTitle }}</h4>
        <button class="btn-collapse-chat-{{ $uid }}" style="background:none;border:none;cursor:pointer;color:#e74c3c;font-size:18px;padding:0;" title="Tutup">
            <i class="fa fa-compress"></i>
        </button>
    </div>
    <div id="chat-box-fs-{{ $uid }}" style="flex:1;overflow-y:auto;padding:14px;background:#e5ddd5;">
        <div id="chat-messages-fs-{{ $uid }}"></div>
    </div>
    <div style="padding:12px 16px;border-top:1px solid #dee2e6;background:#fff;border-radius:0 0 12px 12px;">
        <div id="reply-preview-fs-{{ $uid }}" style="display:none;background:#e3f2fd;border-left:3px solid #3498db;padding:5px 8px;border-radius:4px;margin-bottom:6px;font-size:12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <strong id="reply-sender-fs-{{ $uid }}" style="color:#1565c0;"></strong>
                    <div id="reply-body-fs-{{ $uid }}" style="color:#555;margin-top:2px;"></div>
                </div>
                <button id="cancel-reply-fs-{{ $uid }}" style="background:none;border:none;cursor:pointer;color:#e74c3c;font-size:16px;padding:0 4px;">&times;</button>
            </div>
        </div>
        <div style="display:flex;gap:6px;align-items:flex-end;">
            <textarea id="chat-input-fs-{{ $uid }}" class="form-control" rows="2"
                placeholder="Tulis komentar..."
                style="resize:none;border-radius:8px;font-size:13px;flex:1;"></textarea>
            <button id="chat-send-fs-{{ $uid }}" class="btn btn-primary btn-sm" style="border-radius:8px;padding:8px 14px;height:fit-content;">
                <i class="fa fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    var UID          = '{{ $uid }}';
    var CTX_TYPE     = '{{ addslashes($chatContextType) }}';
    var CTX_ID       = {{ (int)$chatContextId }};
    var CSRF         = '{{ csrf_token() }}';
    var GET_URL      = '{{ route("messaging.context.messages") }}';
    var SEND_URL     = '{{ route("messaging.context.send") }}';
    var DEL_URL      = '{{ url("portal/messaging/context/messages") }}';
    var replyToId    = null;
    var fsReplyToId  = null;
    var conversationId = null;
    var echoChannel = null;

    function subscribeToConversation() {
        if (!window.Echo || !conversationId) return;
        if (echoChannel) echoChannel.stopListening('.message.sent');
        echoChannel = Echo.private('conversation.' + conversationId);
        echoChannel.listen('.message.sent', function(e) {
            loadMessages();
            var $chatBox = $('#chat-box-' + UID);
            $chatBox.scrollTop($chatBox[0].scrollHeight);
        });
    }

    function esc(str) { return $('<div>').text(str || '').html(); }

    function renderMessages(messages, boxId) {
        var $box = $('#' + boxId);
        $box.empty();
        if (!messages.length) {
            $box.html('<div style="text-align:center;padding:40px 20px;color:#aaa;"><i class="fa fa-comments" style="font-size:32px;display:block;margin-bottom:8px;opacity:0.3;"></i><span style="font-size:13px;">Belum ada komentar.</span></div>');
            return;
        }
        var prevDate = '';
        messages.forEach(function(m) {
            var mine  = m.is_mine;
            var parts = m.created_at.split(' ');
            var msgDate = parts[0], msgTime = parts[1];
            if (msgDate !== prevDate) {
                $box.append('<div style="text-align:center;margin:12px 0 8px;"><span style="background:rgba(0,0,0,0.12);color:#555;font-size:11px;padding:3px 12px;border-radius:20px;">' + msgDate + '</span></div>');
                prevDate = msgDate;
            }
            var replyHtml = '';
            if (m.reply_to) {
                replyHtml = '<div style="background:' + (mine ? 'rgba(0,0,0,0.1)' : 'rgba(0,0,0,0.06)') + ';border-left:3px solid #128c7e;padding:4px 7px;border-radius:4px;margin-bottom:5px;font-size:11px;cursor:pointer;" onclick="var el=document.querySelector(\'.chat-msg-' + UID + '[data-id=\\\'' + m.reply_to.id + '\\\']\');if(el)el.scrollIntoView({behavior:\'smooth\'})"><div style="font-weight:700;color:#128c7e;margin-bottom:1px;">' + esc(m.reply_to.sender) + '</div><div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(m.reply_to.body.substring(0,60)) + (m.reply_to.body.length>60?'...':'') + '</div></div>';
            }
            var reads = m.reads || [];
            var readIcon = '';
            if (mine) {
                var dbl = reads.length > 1;
                readIcon = '<span class="msg-reads-info-' + UID + '" data-id="' + m.id + '" style="cursor:pointer;margin-left:3px;vertical-align:middle;" title="' + reads.length + ' orang membaca"><svg width="15" height="10" viewBox="0 0 18 12"><polyline points="17,1 7,11 1,5" fill="none" stroke="' + (dbl?'#53bdeb':'rgba(0,0,0,0.35)') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' + (dbl?'<polyline points="13,1 7,7" fill="none" stroke="#53bdeb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>':'') + '</svg></span>';
            }
            var replyBtn = '<a href="#" class="msg-reply-' + UID + '" data-id="' + m.id + '" data-body="' + esc(m.body) + '" data-sender="' + esc(mine?'Saya':m.sender.name) + '"><i class="fa fa-reply"></i> Balas</a>';
            var deleteBtn = mine ? '<a href="#" class="msg-delete-' + UID + '" data-id="' + m.id + '" style="color:#e74c3c;"><i class="fa fa-trash"></i> Hapus</a>' : '';
            var actionBar = '<button class="bubble-chevron-' + UID + '" title="Opsi" style="display:none;position:absolute;top:2px;' + (mine?'left:-22px':'right:-22px') + ';background:rgba(0,0,0,0.08);border:none;border-radius:50%;width:20px;height:20px;cursor:pointer;align-items:center;justify-content:center;font-size:11px;"><i class="fa fa-ellipsis-v"></i></button>'
                + '<div class="bubble-dropdown-' + UID + '" style="display:none;position:absolute;top:20px;right:0;background:#fff;border:1px solid #ddd;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,0.15);z-index:100;min-width:120px;padding:4px 0;font-size:12px;">'
                + '<div style="padding:6px 12px;">' + replyBtn + '</div>'
                + (deleteBtn ? '<div style="padding:6px 12px;">' + deleteBtn + '</div>' : '')
                + '</div>';
            var nameHtml = !mine ? '<div style="font-size:11px;font-weight:700;color:#128c7e;margin-bottom:2px;">' + esc(m.sender.name) + '</div>' : '';
            var footer = '<div style="display:flex;align-items:center;justify-content:flex-end;gap:3px;margin-top:2px;float:right;clear:both;padding-left:8px;"><span style="font-size:11px;color:' + (mine?'rgba(0,0,0,0.45)':'#999') + ';">' + msgTime + '</span>' + readIcon + '</div>';
            var $row = $('<div class="chat-msg-' + UID + '" data-id="' + m.id + '" style="display:flex;justify-content:' + (mine?'flex-end':'flex-start') + ';margin-bottom:2px;padding:1px ' + (mine?'8px 1px 50px':'50px 1px 1px 8px') + ';"></div>');
            var $wrap = $('<div class="bubble-wrap-' + UID + '" style="position:relative;max-width:75%;"></div>');
            $wrap.append(actionBar);
            $wrap.append('<div style="background:' + (mine?'#dcf8c6':'#fff') + ';border-radius:' + (mine?'8px 0 8px 8px':'0 8px 8px 8px') + ';padding:6px 9px 4px;box-shadow:0 1px 2px rgba(0,0,0,0.12);word-break:break-word;">' + nameHtml + replyHtml + '<div style="font-size:13px;line-height:1.45;white-space:pre-wrap;">' + esc(m.body) + '</div>' + footer + '</div>');
            $row.append($wrap);
            $box.append($row);
            if (reads.length) $row.find('.msg-reads-info-' + UID).data('reads-data', reads);
        });
        var $chatBox = $('#chat-box-' + UID);
        $chatBox.scrollTop($chatBox[0].scrollHeight);
    }

    function loadMessages() {
        $.get(GET_URL, { context_type: CTX_TYPE, context_id: CTX_ID })
            .done(function(res) {
                $('#chat-loading-' + UID).hide();
                renderMessages(res.messages, 'chat-messages-' + UID);
                if (res.conversation_id && !conversationId) {
                    conversationId = res.conversation_id;
                    subscribeToConversation();
                }
            })
            .fail(function() {
                $('#chat-loading-' + UID).html('<span class="text-danger">Gagal memuat.</span>');
            });
    }

    function doSend(body, replyId, inputId, previewId) {
        if (!body) return;
        var payload = { _token: CSRF, context_type: CTX_TYPE, context_id: CTX_ID, body: body };
        if (replyId) payload.reply_to_id = replyId;
        $('#chat-send-' + UID + ', #chat-send-fs-' + UID).prop('disabled', true);
        $.post(SEND_URL, payload)
            .done(function() {
                $('#' + inputId).val('');
                $('#' + previewId).hide();
                replyToId = null; fsReplyToId = null;
                setTimeout(function() {
                    $('#chat-messages-fs-' + UID).html($('#chat-messages-' + UID).html());
                    var $fs = $('#chat-box-fs-' + UID);
                    $fs.scrollTop($fs[0].scrollHeight);
                }, 350);
            })
            .fail(function(xhr) { alert(xhr.responseJSON?.message || 'Gagal mengirim'); })
            .always(function() { $('#chat-send-' + UID + ', #chat-send-fs-' + UID).prop('disabled', false); });
    }

    // Send buttons
    $('#chat-send-' + UID).on('click', function() {
        doSend($('#chat-input-' + UID).val().trim(), replyToId, 'chat-input-' + UID, 'reply-preview-' + UID);
    });
    $('#chat-input-' + UID).on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); doSend($(this).val().trim(), replyToId, 'chat-input-' + UID, 'reply-preview-' + UID); }
    });
    $('#chat-send-fs-' + UID).on('click', function() {
        doSend($('#chat-input-fs-' + UID).val().trim(), fsReplyToId, 'chat-input-fs-' + UID, 'reply-preview-fs-' + UID);
    });
    $('#chat-input-fs-' + UID).on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); doSend($(this).val().trim(), fsReplyToId, 'chat-input-fs-' + UID, 'reply-preview-fs-' + UID); }
    });

    // Cancel reply
    $('#cancel-reply-' + UID).on('click', function() { replyToId = null; $('#reply-preview-' + UID).hide(); });
    $('#cancel-reply-fs-' + UID).on('click', function() { fsReplyToId = null; $('#reply-preview-fs-' + UID).hide(); });

    // Fullscreen
    function openFs() {
        $('#chat-messages-fs-' + UID).html($('#chat-messages-' + UID).html());
        $('#chat-overlay-' + UID).show();
        $('#chat-fullscreen-' + UID).css('display', 'flex');
        var $fs = $('#chat-box-fs-' + UID);
        $fs.scrollTop($fs[0].scrollHeight);
        $('body').css('overflow', 'hidden');
    }
    function closeFs() {
        $('#chat-overlay-' + UID).hide();
        $('#chat-fullscreen-' + UID).hide();
        $('body').css('overflow', '');
        fsReplyToId = null;
        $('#reply-preview-fs-' + UID).hide();
    }
    $('.btn-expand-chat-' + UID).on('click', openFs);
    $('.btn-collapse-chat-' + UID).on('click', closeFs);
    $('#chat-overlay-' + UID).on('click', closeFs);
    $(document).on('keydown', function(e) { if (e.key === 'Escape') closeFs(); });

    // Chevron dropdown
    $(document).on('mouseenter', '.bubble-wrap-' + UID, function() { $(this).find('.bubble-chevron-' + UID).css('display','flex'); });
    $(document).on('mouseleave', '.bubble-wrap-' + UID, function() { $(this).find('.bubble-chevron-' + UID).hide(); $('.bubble-dropdown-' + UID).hide(); });
    $(document).on('click', '.bubble-chevron-' + UID, function(e) {
        e.stopPropagation();
        var $dd = $(this).closest('.bubble-wrap-' + UID).find('.bubble-dropdown-' + UID);
        $('.bubble-dropdown-' + UID).not($dd).hide();
        $dd.toggle();
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.bubble-wrap-' + UID).length) $('.bubble-dropdown-' + UID).hide();
    });

    // Reply
    $(document).on('click', '.msg-reply-' + UID, function(e) {
        e.preventDefault();
        $('.bubble-dropdown-' + UID).hide();
        replyToId = $(this).data('id');
        $('#reply-sender-' + UID).text($(this).data('sender'));
        $('#reply-body-' + UID).text(String($(this).data('body')).substring(0, 80));
        $('#reply-preview-' + UID).show();
        $('#chat-input-' + UID).focus();
    });
    $(document).on('click', '#chat-messages-fs-' + UID + ' .msg-reply-' + UID, function(e) {
        e.preventDefault();
        fsReplyToId = $(this).data('id');
        $('#reply-sender-fs-' + UID).text($(this).data('sender'));
        $('#reply-body-fs-' + UID).text(String($(this).data('body')).substring(0, 80));
        $('#reply-preview-fs-' + UID).show();
        $('#chat-input-fs-' + UID).focus();
    });

    // Delete
    $(document).on('click', '.msg-delete-' + UID, function(e) {
        e.preventDefault();
        $('.bubble-dropdown-' + UID).hide();
        var id = $(this).data('id');
        if (!confirm('Hapus pesan ini?')) return;
        $.ajax({ url: DEL_URL + '/' + id, type: 'DELETE', data: { _token: CSRF } })
            .done(function() { loadMessages(); });
    });

    loadMessages();
})();
</script>
@endpush
