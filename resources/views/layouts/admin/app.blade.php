<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'erp')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon-lunaray.png') }}">

    <!-- Meta Tags -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <meta name="user-name" content="{{ auth()->user()->name }}">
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
    <link href="{{ asset('dist/css/chat-widget.css') }}?v={{ filemtime(public_path('dist/css/chat-widget.css')) }}" rel="stylesheet" type="text/css">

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

    <script src="{{ asset('js/chat-actions.js') }}?v=140828"></script>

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

    function formatMsg(text) {
        var html = escHtml(text);
        html = html.replace(/\*(.+?)\*/g, '<b>$1</b>');
        if (typeof linkifyUrls === 'function') html = linkifyUrls(html);
        html = html.replace(/\n/g, '<br>');
        return html;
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
        var discussionUrl = '{{ url("portal/discussion") }}?conv=' + convId;
        $('body').append(
            '<div class="chat-popup" data-conv="' + convId + '">' +
            '<div class="popup-header">' +
            '<a href="' + discussionUrl + '" style="display:flex;align-items:center;gap:8px;color:inherit;text-decoration:none;flex:1;overflow:hidden;">' +
            '<div class="popup-avatar" style="background:' + color + ';">' + avatarHtml + '</div>' +
            '<div class="popup-name">' + escHtml(senderName) + '</div>' +
            '</a>' +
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
        // Load messages (action_request embedded per message)
        $.get('{{ url("portal/discussion/conversations") }}/' + convId, function (res) {
            var html = '';
            $.each((res.messages||[]), function (i, m) {
                var isMine = m.is_mine || (m.sender && m.sender.id == $('meta[name="user-id"]').attr('content'));
                var msgHtml = formatMsg(m.body);
                // Action reply block (quote/reply style) — dipindah ke js/chat-actions.js
                msgHtml += ChatActionResolve.popupActionBlockHtml(m);
                html += '<div class="pm ' + (isMine ? 'mine' : 'theirs') + '">' +
                    msgHtml +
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
            var html = '<div class="pm mine">' + formatMsg(msg.body) +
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

        // Auto-scroll sidebar so the active menu item is visible at the middle
        setTimeout(function () {
            if ($('#wrapper').hasClass('enlarged')) return;
            var $active = $('#sidebar-menu a.active').last();
            if (!$active.length) return;
            var $scroll = $('.slimscrollleft');
            if (!$scroll.length) return;
            var target = $active.offset().top - $scroll.offset().top + $scroll.scrollTop() - ($scroll.height() / 2);
            target = Math.max(0, target);
            var $bar = $scroll.siblings('.slimScrollBar');
            var maxScroll = $scroll[0].scrollHeight - $scroll.outerHeight();
            var maxTop = $scroll.outerHeight() - $bar.outerHeight();
            $({ t: 0 }).animate({ t: 1 }, {
                duration: 400,
                easing: 'swing',
                step: function (now) {
                    var delta = target * now;
                    $scroll.scrollTop(delta);
                    if (maxScroll > 0) {
                        $bar.css('top', (delta / maxScroll) * maxTop + 'px');
                    }
                },
                complete: function () {
                    $scroll.scrollTop(target);
                    if (maxScroll > 0) {
                        $bar.css('top', (target / maxScroll) * maxTop + 'px');
                    }
                }
            });
        }, 450);
    });
    </script>

    @stack('scripts')

    <div id="chat-bubbles"></div>

    @include('components.chat-action-modal-pr')
    @include('components.chat-action-keterangan')

    <!-- Fitur Baru: Guidance -->
    @if(auth()->user()->can('view guidance'))
    <div class="modal fade" id="modal-feature-guidance" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius:10px; overflow:hidden;">
                <div class="modal-body text-center" style="padding:35px 30px 40px;">
                    <div style="font-size:60px; color:#f0ad4e; margin-bottom:10px;">
                        <i class="fa fa-clipboard" style="border:3px solid #f0ad4e; border-radius:50%; padding:15px; width:90px; height:90px; line-height:56px;"></i>
                    </div>
                    <h4 style="font-weight:800; margin:10px 0 5px;">Fitur Baru: Guidance</h4>
                    <p class="text-muted" style="font-size:13px; line-height:1.6;">
                        Sekarang kamu bisa mengelola data guidance kemasan secara mudah dan cepat langsung dari ERP. Klik tombol di bawah untuk mulai.
                    </p>
                    <div style="margin-top:25px;">
                        <a href="{{ route('marketing.guidance.index') }}" class="btn btn-warning" style="min-width:160px; border-radius:30px;">
                            <i class="fa fa-arrow-right"></i> Mulai Sekarang
                        </a>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" style="position:absolute; top:10px; right:14px; opacity:.5; font-size:22px;" aria-label="Tutup">
                    <span>&times;</span>
                </button>
            </div>
        </div>
    </div>
    <script>
    $(function() {
        var key = 'erp_feature_banner_guidance_v1';
        if (!localStorage.getItem(key)) {
            $('#modal-feature-guidance').modal('show');
            localStorage.setItem(key, '1');
        }
    });
    </script>
    @endif

    <!-- Fitur Baru: Permintaan Harga (role Marketing & RnD, Product Development, Marketing) -->
    @php
        $showPriceRequestBanner = auth()->user()->can('view price requests')
            && auth()->user()->hasAnyRole(['Marketing & RnD', 'Product Development', 'Marketing']);
        $priceRequestUrl = route('costing.price-requests.index');
    @endphp
    @if($showPriceRequestBanner)
    <script>
    $(function() {
        var key = 'erp_feature_banner_price_request_v1_{{ auth()->id() }}';
        if (localStorage.getItem(key)) return;
        localStorage.setItem(key, '1');
        Swal.fire({
            icon: 'info',
            title: 'Fitur Baru: Permintaan Harga',
            html: 'Sekarang Anda bisa mengajukan permintaan harga langsung dari menu <b>Manajemen Biaya → Permintaan Harga</b>.<br><br>' +
                'Pilih customer, tambahkan item dengan deskripsi brief dan nomor formulasi (opsional), lalu klik <b>Ajukan</b>. ' +
                'Tim HPP akan menindaklanjuti dan menghubungkannya dengan penawaran harga.',
            showCancelButton: true,
            confirmButtonText: 'Mulai',
            cancelButtonText: 'Nanti saja'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = @json($priceRequestUrl);
            }
        });
    });
    </script>
    @endif

</body>
</html>