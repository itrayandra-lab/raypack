<!-- Top Bar Start -->
<div class="topbar">
    <!-- LOGO -->
    <div class="topbar-left">
        <div class="text-center">
            <a class="logo">PORTAL ERP</a>
            <a class="logo-sm">ERP</a>
        </div>
    </div>
    <!-- Button mobile view to collapse sidebar menu -->
    <div class="navbar navbar-default" role="navigation">
        <div class="container">
            <div class="">
                <div class="pull-left">
                    <button type="button" class="button-menu-mobile open-left waves-effect waves-light">
                        <i class="ion-navicon"></i>
                    </button>
                    <span class="clearfix"></span>
                </div>


                <ul class="nav navbar-nav navbar-right pull-right">
                    <li class="dropdown hidden-xs">
                        @php
                            $unreadNotifications = \App\Models\Notification::getUnreadForUser(auth()->id());
                            $unreadCount = $unreadNotifications->count();
                        @endphp
                        <a href="#" data-target="#" class="dropdown-toggle waves-effect waves-light" data-toggle="dropdown" aria-expanded="true">
                            <i class="fa fa-bell"></i> 
                            @if($unreadCount > 0)
                                <span class="badge badge-xs badge-danger">{{ $unreadCount }}</span>
                            @endif
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg">
                            <li class="text-center notifi-title">
                                Notifikasi 
                                @if($unreadCount > 0)
                                    <span class="badge badge-xs badge-success">{{ $unreadCount }}</span>
                                @endif
                            </li>
                            <li class="list-group" style="max-height: 400px; overflow-y: auto;">
                                @forelse($unreadNotifications as $notification)
                                    <a href="{{ $notification->redirect_url ?? 'javascript:void(0);' }}" 
                                       class="list-group-item notification-item" 
                                       data-id="{{ $notification->id }}">
                                        <div class="media">
                                            <div class="media-heading">
                                                <strong>{{ $notification->title }}</strong>
                                                @if($notification->fromUser)
                                                    <br><small class="text-muted">dari {{ $notification->fromUser->name }}</small>
                                                @endif
                                            </div>
                                            <p class="m-0">
                                                <small>{{ Str::limit($notification->message, 80) }}</small>
                                            </p>
                                            <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                                        </div>
                                    </a>
                                @empty
                                    <a href="javascript:void(0);" class="list-group-item text-center">
                                        <small class="text-muted">Tidak ada notifikasi baru</small>
                                    </a>
                                @endforelse
                            </li>
                        </ul>
                    </li>
                    <li class="hidden-xs">
                        <a href="#" id="btn-fullscreen" class="waves-effect waves-light"><i
                                class="fa fa-crosshairs"></i></a>
                    </li>
                    <li class="dropdown hidden-xs">
                        <a href="#" class="dropdown-toggle waves-effect waves-light" data-toggle="dropdown" aria-expanded="false">
                            <i class="fa fa-globe"></i> <span class="hidden-sm">{{ strtoupper(app()->getLocale()) }}</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li class="{{ app()->getLocale() == 'id' ? 'active' : '' }}">
                                <a href="{{ route('language.switch', 'id') }}">
                                    <i class="fa fa-check {{ app()->getLocale() == 'id' ? '' : 'invisible' }}"></i> Bahasa Indonesia
                                </a>
                            </li>
                            <li class="{{ app()->getLocale() == 'en' ? 'active' : '' }}">
                                <a href="{{ route('language.switch', 'en') }}">
                                    <i class="fa fa-check {{ app()->getLocale() == 'en' ? '' : 'invisible' }}"></i> English
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="dropdown">
                        <a href="" class="dropdown-toggle profile waves-effect waves-light"
                            data-toggle="dropdown" aria-expanded="true"><img
                                src="{{ Auth::user()->avatar ? Auth::user()->avatar : asset('dist/images/users/avatar-1.jpg') }}"
                                alt="user-img" class="img-circle">
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('users.profil') }}">Profile</a></li>
                            <li class="divider"></li>
                            <li><a href="#" id="logout-link">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
            <!--/.nav-collapse -->
        </div>
    </div>
</div>
