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

    <!-- Vite Assets -->
    @vite(['resources/css/styles.css', 'resources/js/script.js'])
     
    <!-- Additional Styles -->
    @stack('styles')
    <link href="{{ asset('dist/css/ai-sidebar.css') }}?v={{ filemtime(public_path('dist/css/ai-sidebar.css')) }}" rel="stylesheet" type="text/css">
    
    <style>
        /* ===== TOPBAR MODERN ===== */
                .topbar {
            background: #ffffff !important;
            box-shadow: none !important;
            border-bottom: 1px solid #f0f2f5 !important;
            height: 70px !important;
        }
        .topbar .topbar-left {
            background: #ffffff !important;
            border-right: 1px solid #f0f2f5 !important;
        }
        .topbar .topbar-left .logo,
        .topbar .topbar-left .logo-sm {
            color: #1e2a3a !important;
        }
        .navbar-default {
            background-color: #ffffff !important;
        }
        .navbar-default .navbar-nav > .open > a,
        .navbar-default .navbar-nav > .open > a:focus,
        .navbar-default .navbar-nav > .open > a:hover {
            background-color: rgba(0,0,0,0.03) !important;
        }
        .nav > li > a {
            color: #000000 !important;
            transition: all 0.3s ease !important;
        }
        .nav > li > a .icon-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 36px !important;
            height: 36px !important;
            background: #f0f2f5 !important;
            border-radius: 10px !important;
            transition: all 0.3s ease !important;
            vertical-align: middle !important;
            margin-top: -3px !important;
        }
        .nav > li > a:hover .icon-btn {
            background: #e0e5ea !important;
        }
        .nav > li > a .hidden-sm {
            line-height: normal !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            letter-spacing: 0.5px !important;
            vertical-align: middle !important;
        }
        .button-menu-mobile .icon-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 36px !important;
            height: 36px !important;
            background: #f0f2f5 !important;
            border-radius: 10px !important;
            transition: all 0.3s ease !important;
        }
        .button-menu-mobile:hover .icon-btn {
            background: #e0e5ea !important;
        }
        .nav > li > a:hover {
            color: #4f9ef8 !important;
            background-color: rgba(79,158,248,0.05) !important;
        }
        .button-menu-mobile {
            background: transparent !important;
            border: none !important;
            color: #5a6a7a !important;
            font-size: 28px !important;
            transition: all 0.3s ease !important;
        }
        .button-menu-mobile:hover {
            color: #4f9ef8 !important;
        }
        .profile img {
            border: 2px solid #e8ecf1 !important;
            height: 38px !important;
            width: 38px !important;
            transition: all 0.3s ease !important;
        }
        .profile img:hover {
            border-color: #4f9ef8 !important;
        }
        .notifi-title {
            background: linear-gradient(135deg, #1e2a3a, #2c3e50) !important;
            font-size: 15px !important;
            font-weight: 500 !important;
        }

        /* ===== SIDEBAR WHITE MODERN ===== */
        .left.side-menu {
            background: #ffffff !important;
            box-shadow: 4px 0 25px rgba(0,0,0,0.08) !important;
            border-right: 1px solid #f0f2f5 !important;
        }
        #sidebar-menu {
            background-color: transparent !important;
        }
        #sidebar-menu > ul > li > a {
            color: #5a6a7a !important;
            background-color: transparent !important;
            border-left: 3px solid transparent !important;
            padding: 12px 20px !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            transition: all 0.3s ease !important;
        }
        #sidebar-menu > ul > li > a > i:first-child,
        #sidebar-menu > ul > li > a > svg:first-child {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 32px !important;
            height: 32px !important;
            background: #f0f2f5 !important;
            border-radius: 9px !important;
            font-size: 15px !important;
            flex-shrink: 0 !important;
            transition: all 0.3s ease !important;
            vertical-align: middle !important;
            margin-right: 10px !important;
        }
        #sidebar-menu > ul > li > a:hover > i:first-child,
        #sidebar-menu > ul > li > a:hover > svg:first-child {
            background: #e0e5ea !important;
        }
        #sidebar-menu > ul > li > a.active > i:first-child,
        #sidebar-menu > ul > li > a.active > svg:first-child {
            background: rgba(79,158,248,0.2) !important;
            color: #4f9ef8 !important;
        }
        #sidebar-menu > ul > li > a.subdrop > i:first-child,
        #sidebar-menu > ul > li > a.subdrop > svg:first-child {
            background: #e0e5ea !important;
        }
        #sidebar-menu > ul > li > a:hover {
            background-color: #f8f9fb !important;
            color: #1e2a3a !important;
            border-left-color: rgba(79,158,248,0.3) !important;
        }
        #sidebar-menu > ul > li > a.active {
            background: linear-gradient(135deg, rgba(79,158,248,0.12), rgba(79,158,248,0.06)) !important;
            color: #4f9ef8 !important;
            border-left-color: #4f9ef8 !important;
            border-left-width: 4px !important;
            font-weight: 600 !important;
            box-shadow: inset 0 1px 3px rgba(79,158,248,0.05) !important;
        }
        #sidebar-menu > ul > li > a.subdrop {
            background: #f8f9fb !important;
            color: #1e2a3a !important;
            border-left-color: rgba(79,158,248,0.4) !important;
            font-weight: 600 !important;
        }
        #sidebar-menu ul ul a i,
        #sidebar-menu ul ul a svg {
            width: auto !important;
            height: auto !important;
            background: none !important;
            border-radius: 0 !important;
            font-size: 14px !important;
            margin-right: 6px !important;
        }
        #sidebar-menu ul ul a {
            color: #6a7a8a !important;
            padding: 10px 25px 10px 65px !important;
            font-size: 13px !important;
            font-weight: 400 !important;
            transition: all 0.3s ease !important;
        }
        #sidebar-menu ul ul a:hover {
            color: #4f9ef8 !important;
            background-color: #f8f9fb !important;
            padding-left: 70px !important;
        }
        #sidebar-menu ul ul li.active a {
            color: #4f9ef8 !important;
            font-weight: 700 !important;
            background: linear-gradient(135deg, rgba(79,158,248,0.08), rgba(79,158,248,0.02)) !important;
            border-radius: 0 8px 8px 0 !important;
            margin-right: 10px !important;
        }
        .user-details {
            background: #f8f9fb !important;
            border-bottom: 1px solid #f0f2f5 !important;
            padding: 25px 20px !important;
        }
        .user-details img {
            border: 3px solid #e8ecf1 !important;
        }
        .user-details .user-info a.dropdown-toggle {
            color: #1e2a3a !important;
            font-weight: 600 !important;
            padding-top: 8px !important;
        }
        .user-details .user-info p.text-muted {
            color: #8a9aa8 !important;
        }

        /* ===== ENLARGED SIDEBAR (COLLAPSED) HOVER ===== */
        #wrapper.enlarged .left.side-menu #sidebar-menu ul > li:hover > a {
            background: #ffffff !important;
            box-shadow: 2px 0 15px rgba(0,0,0,0.06) !important;
        }
        #wrapper.enlarged .left.side-menu #sidebar-menu ul > li:hover > ul {
            box-shadow: 4px 8px 25px rgba(0,0,0,0.1) !important;
            border: 1px solid #f0f2f5 !important;
            border-radius: 0 8px 8px 0 !important;
        }
        #wrapper.enlarged .left.side-menu #sidebar-menu ul > li:hover > ul a {
            background: #ffffff !important;
            color: #5a6a7a !important;
            padding: 11px 20px !important;
        }
        #wrapper.enlarged .left.side-menu #sidebar-menu ul > li:hover > ul a:hover {
            background: #f8f9fb !important;
            color: #4f9ef8 !important;
        }
        #wrapper.enlarged .left.side-menu #sidebar-menu ul ul li.active a {
            color: #4f9ef8 !important;
            font-weight: 600 !important;
        }
        #wrapper.enlarged .left.side-menu #sidebar-menu a.subdrop {
            color: #4f9ef8 !important;
        }
    </style>

</head>


<body class="widescreen fixed-left-void">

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
    
    @stack('scripts')

</body>

</html>
