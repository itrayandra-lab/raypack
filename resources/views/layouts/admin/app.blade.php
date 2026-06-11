<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'erp')</title>

    <!-- Meta Tags -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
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


<body class="widescreen fixed-left-void" style="background: rgb(239, 239, 239);">

    <div id="wrapper" class="forced enlarged">
        @include('widget.admin.topbar')
        @include('widget.admin.sidebar')
        <div class="content-page">
            <div class="content">
                <div class="container">
                    @include('widget.admin.page-header-title')
                    @yield('content')
                </div>
            </div>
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
    $(function () {
        initNotifSound();

        @auth
        console.log('[Notif] initNotifSound ready, user_id = {{ auth()->id() }}');
        var currentUserId = {{ auth()->id() }};

        if (typeof Echo !== 'undefined') {
            console.log('[Notif] Echo found, subscribing channels...');

            Echo.private('notifications.user.' + currentUserId)
                .listen('.NotificationBroadcast', function (e) {
                    console.log('[Notif] RECEIVED user channel', e);
                    showNotification({
                        title: e.title,
                        message: e.message,
                        type: e.type || 'info',
                        redirect_url: e.redirect_url,
                    });
                });

            var divisionId = {{ auth()->user()->employee->division_id ?? 'null' }};
            if (divisionId) {
                Echo.private('notifications.division.' + divisionId)
                    .listen('.NotificationBroadcast', function (e) {
                        console.log('[Notif] RECEIVED division channel', e);
                        showNotification({
                            title: e.title,
                            message: e.message,
                            type: e.type || 'info',
                            redirect_url: e.redirect_url,
                        });
                    });
            }

            Echo.channel('notifications.global')
                .listen('.NotificationBroadcast', function (e) {
                    console.log('[Notif] RECEIVED global channel', e);
                    showNotification({
                        title: e.title,
                        message: e.message,
                        type: e.type || 'info',
                        redirect_url: e.redirect_url,
                    });
                });
        } else {
            console.warn('[Notif] Echo not found');
        }
        @endauth
    });
    </script>

    @stack('scripts')

</body>

</html>
