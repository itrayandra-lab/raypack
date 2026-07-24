<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'erp')</title>

    <!-- Meta Tags -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <meta name="division-id" content="{{ auth()->user()->employee->division_id ?? '' }}">
    <!-- Stylesheets -->
    <link href="{{ asset('dist/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('dist/css/icons.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('dist/css/style.css') }}" rel="stylesheet" type="text/css">

    <!-- DataTables -->
    <link href="{{ asset('dist/plugins/datatables/jquery.dataTables.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('dist/plugins/datatables/responsive.bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('dist/plugins/datatables/dataTables.bootstrap.min.css') }}" rel="stylesheet" type="text/css" />

    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-theme@0.1.0-beta.10/dist/select2-bootstrap.min.css" rel="stylesheet" />

    <!-- Vite Assets -->
    @vite(['resources/css/styles.css', 'resources/js/app.js'])
    
     
    <!-- Additional Styles -->
    @stack('styles')
    <link href="{{ asset('dist/css/ai-sidebar.css') }}?v={{ filemtime(public_path('dist/css/ai-sidebar.css')) }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('dist/css/custom.css') }}?v={{ filemtime(public_path('dist/css/custom.css')) }}" rel="stylesheet" type="text/css">
    <style>
    #chat-bubbles { position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column-reverse;align-items:flex-end;gap:8px;pointer-events:none; }
    #chat-bubbles .floating-bubble { pointer-events:auto;width:44px;height:44px;border-radius:50%;box-shadow:0 3px 14px rgba(0,0,0,0.25);cursor:pointer;position:relative;animation:bubbleIn 0.25s ease-out;transition:0.2s; }
    #chat-bubbles .floating-bubble:hover { transform:scale(1.08);box-shadow:0 5px 20px rgba(0,0,0,0.35); }
    #chat-bubbles .floating-bubble .bub-avatar { width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:bold;font-size:15px;overflow:hidden; }
    #chat-bubbles .floating-bubble .bub-avatar img { width:44px;height:44px;border-radius:50%;object-fit:cover; }
    #chat-bubbles .floating-bubble .bub-close { position:absolute;top:-4px;right:-4px;width:18px;height:18px;border-radius:50%;background:#e74c3c;border:2px solid #fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:10px;color:#fff;padding:0;line-height:1;opacity:0;transition:0.15s;z-index:2; }
    #chat-bubbles .floating-bubble:hover .bub-close { opacity:1; }
    #chat-bubbles .floating-bubble .bub-tooltip { position:absolute;right:52px;top:50%;transform:translateY(-50%);background:#fff;border-radius:8px;box-shadow:0 3px 14px rgba(0,0,0,0.2);padding:6px 10px;white-space:nowrap;max-width:260px;pointer-events:none;opacity:0;transition:0.15s; }
    #chat-bubbles .floating-bubble:hover .bub-tooltip { opacity:1; }
    #chat-bubbles .floating-bubble .bub-tooltip .tt-name { font-size:12px;font-weight:700;color:#333;overflow:hidden;text-overflow:ellipsis; }
    #chat-bubbles .floating-bubble .bub-tooltip .tt-preview { font-size:11px;color:#888;overflow:hidden;text-overflow:ellipsis; }
    @keyframes bubbleIn { from { opacity:0;transform:translateY(20px) scale(0.5); } to { opacity:1;transform:translateY(0) scale(1); } }

    /* Chat popup - appears when bubble is clicked */
    .chat-popup { position:fixed;bottom:72px;right:20px;width:320px;max-height:420px;background:#fff;border-radius:12px;box-shadow:0 8px 40px rgba(0,0,0,0.25);display:flex;flex-direction:column;z-index:9998;animation:popupIn 0.2s ease-out;overflow:hidden; }
    .chat-popup .popup-header { display:flex;align-items:center;gap:8px;padding:10px 12px;background:#fff;color:#333;font-size:13px;font-weight:700;flex-shrink:0;border-bottom:1px solid #eee; }
    .chat-popup .popup-header .popup-avatar { width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:bold;font-size:11px;flex-shrink:0;overflow:hidden; }
    .chat-popup .popup-header .popup-avatar img { width:28px;height:28px;border-radius:50%;object-fit:cover; }
    .chat-popup .popup-header .popup-name { flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    .chat-popup .popup-header .popup-close { cursor:pointer;font-size:18px;line-height:1;opacity:0.8; }
    .chat-popup .popup-header .popup-close:hover { opacity:1; }
    .chat-popup .popup-body { flex:1;overflow-y:auto;padding:10px 12px;font-size:12px;min-height:100px;display:flex;flex-direction:column;gap:6px; }
    .chat-popup .popup-body .pm { padding:6px 10px;border-radius:10px;max-width:85%;word-break:break-word; }
    .chat-popup .popup-body .pm.mine { align-self:flex-end;background:#3498db;color:#fff;border-bottom-right-radius:2px; }
    .chat-popup .popup-body .pm.theirs { align-self:flex-start;background:#f1f1f1;color:#333;border-bottom-left-radius:2px; }
    .chat-popup .popup-body .pm .pm-time { font-size:9px;opacity:0.7;margin-top:2px; }
    .chat-popup .popup-body .pm.mine .pm-time { text-align:right; }
    .chat-popup .popup-input-area { display:flex;gap:6px;padding:8px 12px;border-top:1px solid #eee;flex-shrink:0; }
    .chat-popup .popup-input-area textarea { flex:1;border:1px solid #ddd;border-radius:18px;padding:6px 12px;font-size:12px;resize:none;max-height:60px;outline:none; }
    .chat-popup .popup-input-area textarea:focus { border-color:#3498db; }
    .chat-popup .popup-input-area button { border-radius:50%;width:32px;height:32px;padding:0;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px; }
    @keyframes popupIn { from { opacity:0;transform:translateY(20px) scale(0.95); } to { opacity:1;transform:translateY(0) scale(1); } }
    </style>

</head>


<body class="widescreen fixed-left" style="background: rgb(239, 239, 239);">

    <div id="wrapper" class="forced">
        @include('widget.admin.topbar')
        @include('widget.admin.sidebar')
        <div class="content-page">
            <div class="content">
                <div class="container">
                    @include('widget.admin.page-header-title')
                    @yield('content')
                </div>
            </div>
            <footer class="footer">
                <div class="row">
                    <div class="col-sm-6">
                        <strong>AI ERP</strong> - v2.0.0 &copy; {{ date('Y') }} PT Lunaray Beauty Factory. All rights reserved.
                    </div>
                    <div class="col-sm-6 text-right">
                        <span class="text-muted">Powered By AI Employee</span>
                    </div>
                </div>
            </footer>
        </div>
        @include('widget.admin.right-sidebar')
        
    </div>

    <!-- jQuery  -->
    <script src="{{ asset('dist/js/jquery.min.js') }}"></script>
    <script src="{{ asset('dist/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('dist/js/modernizr.min.js') }}"></script>
    <script src="{{ asset('dist/js/detect.js') }}"></script>
    <script src="{{ asset('dist/js/fastclick.js') }}"></script>
    <script src="{{ asset('dist/js/jquery.slimscroll.js') }}"></script>
    <script src="{{ asset('dist/js/jquery.blockUI.js') }}"></script>
    <script src="{{ asset('dist/js/waves.js') }}"></script>
    <script src="{{ asset('dist/js/wow.min.js') }}"></script>
    <script src="{{ asset('dist/js/jquery.nicescroll.js') }}"></script>
    <script src="{{ asset('dist/js/jquery.scrollTo.min.js') }}"></script>
    <script src="{{ asset('dist/plugins/jquery-sparkline/jquery.sparkline.min.js') }}"></script>
    <script src="{{ asset('dist/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('dist/plugins/datatables/dataTables.bootstrap.js') }}"></script>
    <script src="{{ asset('dist/plugins/datatables/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('dist/plugins/datatables/responsive.bootstrap.min.js') }}"></script>
    <script src="{{ asset('dist/pages/dashborad.js') }}"></script>
    <script src="{{ asset('dist/plugins/parsleyjs/parsley.min.js') }}"></script>
    <script src="{{ asset('dist/js/app.js') }}"></script>

    @include('components.confrm_session_swal')

    <script src="{{ asset('dist/js/ai-sidebar.js') }}?v={{ filemtime(public_path('dist/js/ai-sidebar.js')) }}"></script>

    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).on('click', '.notification-item', function(e) {
            e.preventDefault();
            const notificationId = $(this).data('id');
            const redirectUrl = $(this).attr('href');
            
            $.ajax({
                url: "{{ route('notifications.mark-as-read', ':id') }}".replace(':id', notificationId),
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function() {
                    if (redirectUrl && redirectUrl !== 'javascript:void(0);') {
                        window.location.href = redirectUrl;
                    }
                }
            });
        });

        $(document).on('click', '#clear-notif-topbar', function(e) {
            e.preventDefault();
            $.ajax({
                url: '{{ route("notifications.clear-all") }}',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function() {
                    $('#notif-badge').text('0').hide();
                    $('#notif-badge-header').text('0').hide();
                    $('#clear-notif-topbar').closest('li').remove();
                    $('.list-group').html(
                        '<a href="javascript:void(0);" class="list-group-item text-center">' +
                        '<small class="text-muted">Tidak ada notifikasi baru</small></a>'
                    );
                }
            });
        });

        $('.switch-company').on('click', function(e) {
            e.preventDefault();
            
            const companyId = $(this).data('company-id');
            const companyName = $(this).data('company-name');
            const $btn = $(this).closest('.btn-group').find('button');
            
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengubah...');
            
            $.ajax({
                url: "{{ route('users.switch.company') }}",
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    company_id: companyId
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html('<i class="fa fa-building text-primary"></i> <span id="active-company-name" style="font-weight: 500;">' + companyName + '</span> <i class="fa fa-angle-down" style="margin-left: 5px;"></i>');
                    alert('Gagal mengubah company: ' + (xhr.responseJSON?.message || 'Terjadi kesalahan'));
                }
            });
        });
    </script>

    <script>
    $(document).on('wheel', 'input[type=number]', function () { $(this).blur(); });
    </script>

    <script>
    var chatBubbleColors = ['#3498db','#e74c3c','#2ecc71','#f39c12','#9b59b6','#1abc9c','#e67e22','#8e44ad','#16a085','#c0392b','#2980b9','#27ae60','#d35400','#7f8c8d','#2c3e50'];

    function escHtml(str) {
        if (!str) return '';
        return $('<span>').text(str).html();
    }

    function getQueryParam(url, name) {
        var match = url.match(new RegExp('[?&]' + name + '=(\\d+)'));
        return match ? match[1] : null;
    }

    function showFloatingBubble(convId, senderName, body, otherUserId, avatar, initials) {
        var $existing = $('#chat-bubbles .floating-bubble[data-conv="' + convId + '"]');
        if ($existing.length) {
            $existing.find('.tt-preview').text((body||'').length > 50 ? body.substring(0,50)+'...' : body);
            $existing.find('.tt-name').text(senderName);
            return;
        }
        var colorIdx = otherUserId ? otherUserId % chatBubbleColors.length : 0;
        var initials2 = initials || (senderName||'?').charAt(0).toUpperCase();
        var avatarHtml = avatar ? '<img src="' + avatar + '">' : escHtml(initials2);
        var preview = (body||'').substring(0,50) + ((body||'').length > 50 ? '...' : '');
        var $bubble = $(
            '<div class="floating-bubble" data-conv="' + convId + '">' +
            '<button class="bub-close">&times;</button>' +
            '<div class="bub-avatar" style="background:' + chatBubbleColors[colorIdx] + ';">' + avatarHtml + '</div>' +
            '<div class="bub-tooltip"><div class="tt-name">' + escHtml(senderName) + '</div><div class="tt-preview">' + escHtml(preview) + '</div></div>' +
            '</div>'
        );
        $bubble.on('click', function () { openChatPopup(convId, senderName, avatar, initials2, chatBubbleColors[colorIdx]); });
        $bubble.find('.bub-close').on('click', function (e) { e.stopPropagation(); $bubble.remove(); });
        $('#chat-bubbles').append($bubble);
    }

    function openChatPopup(convId, senderName, avatar, initials, color) {
        // Remove any existing popup
        $('.chat-popup').remove();
        var avatarHtml = avatar ? '<img src="' + avatar + '">' : escHtml(initials);
        $('body').append(
            '<div class="chat-popup" data-conv="' + convId + '">' +
            '<div class="popup-header">' +
            '<div class="popup-avatar" style="background:' + color + ';">' + avatarHtml + '</div>' +
            '<div class="popup-name">' + escHtml(senderName) + '</div>' +
            '<div class="popup-close">&times;</div>' +
            '</div>' +
            '<div class="popup-body"><div style="text-align:center;color:#999;padding:20px 0;">Memuat pesan...</div></div>' +
            '<div class="popup-input-area">' +
            '<textarea rows="1" placeholder="Tulis balasan..."></textarea>' +
            '<button class="btn btn-primary"><i class="fa fa-paper-plane"></i></button>' +
            '</div>' +
            '</div>'
        );
        var $popup = $('.chat-popup');
        $popup.find('.popup-close').on('click', function () { $popup.remove(); });
        // Load messages
        $.get('{{ url("portal/discussion/conversations") }}/' + convId, function (res) {
            var html = '';
            $.each((res.messages||[]), function (i, m) {
                var isMine = m.is_mine || (m.sender && m.sender.id == $('meta[name="user-id"]').attr('content'));
                html += '<div class="pm ' + (isMine ? 'mine' : 'theirs') + '">' +
                    escHtml(m.body) +
                    '<div class="pm-time">' + (m.created_at || '') + '</div>' +
                    '</div>';
            });
            if (!html) html = '<div style="text-align:center;color:#999;padding:20px 0;">Belum ada pesan</div>';
            $popup.find('.popup-body').html(html).scrollTop(9999);
        });
        // Send reply
        $popup.find('button').on('click', function () { sendPopupReply($popup, convId); });
        $popup.find('textarea').on('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendPopupReply($popup, convId); }
        });
        $popup.find('textarea').focus();
    }

    function sendPopupReply($popup, convId) {
        var $input = $popup.find('textarea');
        var body = $input.val().trim();
        if (!body) return;
        $input.val('').prop('disabled', true);
        $.post('{{ url("portal/discussion/conversations") }}/' + convId + '/messages', {
            _token: '{{ csrf_token() }}',
            body: body
        }, function (msg) {
            $input.prop('disabled', false).focus();
            var html = '<div class="pm mine">' + escHtml(msg.body) +
                '<div class="pm-time">' + (msg.created_at || 'Baru saja') + '</div></div>';
            $popup.find('.popup-body').append(html).scrollTop(9999);
            // Tutup bubble dan popup
            $('#chat-bubbles .floating-bubble[data-conv="' + convId + '"]').remove();
            $popup.remove();
        }).fail(function () {
            $input.prop('disabled', false);
            alert('Gagal mengirim pesan');
        });
    }

    function handleRealTimeNotif(e) {
        window.showNotification({
            title: e.title,
            message: e.message,
            type: e.type || 'info',
            redirect_url: e.redirect_url,
            sound: true
        });

        // Show floating chat bubble if this is a chat message
        var convId = getQueryParam(e.redirect_url || '', 'conv');
        if (convId && e.from_user_id != $('meta[name="user-id"]').attr('content')) {
            showFloatingBubble(convId, e.from_user_name || 'User', e.message, e.from_user_id, e.from_user_avatar);
        }

        var badge = $('#notif-badge');
        var count = parseInt(badge.text()) || 0;
        count++;
        badge.text(count).show();

        var headerBadge = $('#notif-badge-header');
        var headerCount = parseInt(headerBadge.text()) || 0;
        headerCount++;
        headerBadge.text(headerCount).show();

        var list = $('.list-group').first();
        var emptyItem = list.find('a:contains("Tidak ada")');
        if (emptyItem.length) emptyItem.remove();

        var item = '<a href="' + (e.redirect_url || 'javascript:void(0);') + '" ' +
            'class="list-group-item notification-item" data-id="' + e.id + '">' +
            '<div class="media">' +
            '<div class="media-heading">' +
            '<strong>' + escHtml(e.title) + '</strong>' +
            (e.from_user_name ? '<br><small class="text-muted">dari ' + escHtml(e.from_user_name) + '</small>' : '') +
            '</div>' +
            '<p class="m-0"><small>' + escHtml((e.message || '').substring(0, 80)) + '</small></p>' +
            '<small class="text-muted">' + (e.time_ago || 'Baru saja') + '</small>' +
            '</div></a>';

        list.prepend(item);

        if ($('#notifications-container').length) {
            var dashEmpty = $('#notifications-container').find('.text-center:has(.fa-inbox)');
            if (dashEmpty.length) {
                $('#notifications-container').empty();
            }
            var dashBadge = $('.panel-heading .badge-light');
            if (dashBadge.length) {
                var dashCount = parseInt(dashBadge.text()) || 0;
                dashBadge.text(dashCount + 1 + ' New');
            }
        }
    }

    function updateEchoStatusDot() {
        var $dot = $('#echo-status-dot');
        if (!window.Echo || !Echo.connector) {
            $dot.removeClass('connected disconnected').attr('title', 'Realtime tidak tersedia');
            return;
        }
        var state = Echo.connector.pusher.connection.state;
        if (state === 'connected') {
            $dot.removeClass('disconnected').addClass('connected').attr('title', 'Realtime Terhubung');
        } else {
            $dot.removeClass('connected').addClass('disconnected').attr('title', 'Realtime ' + state);
        }
    }

    $(function () {
        if (typeof window.initNotifSound === 'function') {
            initNotifSound();
        }

        var userId = $('meta[name="user-id"]').attr('content');
        var divisionId = $('meta[name="division-id"]').attr('content');

        if (window.Echo && userId) {
            Echo.private('notification.user.' + userId)
                .listen('.notification.created', handleRealTimeNotif);

            if (divisionId) {
                Echo.private('notification.division.' + divisionId)
                    .listen('.notification.created', handleRealTimeNotif);
            }

            Echo.private('notification.global')
                .listen('.notification.created', handleRealTimeNotif);
        }

        // Load unread conversations for floating bubbles
        $.get('{{ route("discussion.conversations") }}', function (data) {
            $.each(data, function (i, conv) {
                if (conv.unread > 0 && conv.id != (window.activeConvId || 0)) {
                    showFloatingBubble(conv.id, conv.name, conv.last_message || 'Pesan baru', conv.other_user_id, conv.avatar, conv.initials);
                }
            });
        });

        // Monitor Echo/Pusher connection state
        if (window.Echo && Echo.connector) {
            Echo.connector.pusher.connection.bind('state_change', function(states) {
                updateEchoStatusDot();
            });
        }
        updateEchoStatusDot();

        // Sidebar state persistence
        if (localStorage.getItem('sidebar_state') === 'collapsed') {
            $('#wrapper').addClass('enlarged');
            $('body').removeClass('fixed-left').addClass('fixed-left-void');
            $('.left ul').removeAttr('style');
            toggle_slimscroll('.slimscrollleft');
            var $icons = $('.menu-toggle-icon');
            if ($icons.length) {
                $icons[0].style.display = '';
                $icons[1].style.display = 'none';
            }
            $(window).trigger('resize');
        }
        $('.open-left').on('click', function() {
            setTimeout(function() {
                localStorage.setItem('sidebar_state', $('#wrapper').hasClass('enlarged') ? 'collapsed' : 'expanded');
            }, 0);
        });
    });
    </script>

    @stack('scripts')

    <div id="chat-bubbles"></div>

</body>
</html>