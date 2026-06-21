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
    function escHtml(str) {
        if (!str) return '';
        return $('<span>').text(str).html();
    }

    function handleRealTimeNotif(e) {
        window.showNotification({
            title: e.title,
            message: e.message,
            type: e.type || 'info',
            redirect_url: e.redirect_url,
            sound: true
        });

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

</body>
</html>