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
                        <span class="icon-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="3" y1="6" x2="21" y2="6"/>
                                <line x1="3" y1="12" x2="21" y2="12"/>
                                <line x1="3" y1="18" x2="21" y2="18"/>
                            </svg>
                        </span>
                    </button>
                    @php
                        $user = auth()->user();
                        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
                        
                        if ($isExcludedRole) {
                            $userCompanies = \App\Models\Company::all();
                        } else {
                            $userCompanies = $user->companies()->get();
                            
                            if ($userCompanies->isEmpty() && $user->employee && $user->employee->company) {
                                $userCompanies = collect([$user->employee->company]);
                            }
                        }
                        
                        $hasMultipleCompanies = $userCompanies->count() > 1;
                        $activeCompanyId = session('active_company_id');
                        
                        if (!$activeCompanyId && $userCompanies->isNotEmpty()) {
                            if ($hasMultipleCompanies) {
                                $activeCompanyId = 'all';
                            } else {
                                $activeCompanyId = $userCompanies->first()->id;
                            }
                            session(['active_company_id' => $activeCompanyId]);
                        }
                        
                        if ($activeCompanyId === 'all') {
                            $activeCompanyName = 'All Company';
                        } else {
                            $activeCompany = $userCompanies->firstWhere('id', $activeCompanyId);
                            $activeCompanyName = $activeCompany ? $activeCompany->nama : 'Pilih Company';
                        }
                    @endphp
                    
                    @if($userCompanies->isNotEmpty())
                        @if($hasMultipleCompanies)
                            <div class="btn-group" style="margin-left: 10px;">
                                <button type="button" class="btn btn-white btn-sm dropdown-toggle waves-effect" data-toggle="dropdown" aria-expanded="false" style="border: 1px solid #ddd; padding: 6px 12px;">
                                    <i class="fa fa-building text-primary"></i> 
                                    <span id="active-company-name" style="font-weight: 500;">{{ $activeCompanyName }}</span>
                                    <i class="fa fa-angle-down" style="margin-left: 5px;"></i>
                                </button>
                                <ul class="dropdown-menu" style="min-width: 250px; max-height: 400px; overflow-y: auto;">
                                    <li class="dropdown-header" style="padding: 8px 15px; font-weight: 600; color: #333;">
                                        <i class="fa fa-building"></i> Pilih Company
                                        @if($isExcludedRole)
                                            <span class="label label-danger pull-right" style="font-size: 9px;">ALL ACCESS</span>
                                        @endif
                                    </li>
                                    <li class="divider"></li>
                                    @if($hasMultipleCompanies)
                                        <li class="{{ $activeCompanyId === 'all' ? 'active' : '' }}">
                                            <a href="#" class="switch-company" data-company-id="all" data-company-name="All Company" style="padding: 8px 15px; display: flex; align-items: center; justify-content: space-between;">
                                                <span>
                                                    <i class="fa fa-check text-success" style="margin-right: 8px; {{ $activeCompanyId === 'all' ? '' : 'visibility: hidden;' }}"></i>
                                                    <strong>All Company</strong>
                                                </span>
                                                <span class="label label-info" style="font-size: 10px;">Semua</span>
                                            </a>
                                        </li>
                                        <li class="divider"></li>
                                    @endif
                                    @foreach($userCompanies as $company)
                                        <li class="{{ $company->id == $activeCompanyId ? 'active' : '' }}">
                                            <a href="#" class="switch-company" data-company-id="{{ $company->id }}" data-company-name="{{ $company->nama }}" style="padding: 8px 15px; display: flex; align-items: center; justify-content: space-between;">
                                                <span>
                                                    <i class="fa fa-check text-success" style="margin-right: 8px; {{ $company->id == $activeCompanyId ? '' : 'visibility: hidden;' }}"></i>
                                                    {{ $company->nama }}
                                                </span>
                                                @if(!$isExcludedRole && isset($company->pivot) && $company->pivot->is_primary)
                                                    <span class="label label-primary" style="font-size: 10px;">Primary</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <div style="margin-left: 10px; display: inline-block;">
                                <span style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 3px; background: #fff; display: inline-block;">
                                    <i class="fa fa-building text-primary"></i> 
                                    <span style="font-weight: 500;">{{ $activeCompanyName }}</span>
                                </span>
                            </div>
                        @endif
                    @endif
                    <span class="clearfix"></span>
                </div>


                <ul class="nav navbar-nav navbar-right pull-right">
                    <li class="dropdown hidden-xs">
                        @php
                            $unreadNotifications = \App\Models\Notification::getUnreadForUser(auth()->id());
                            $unreadCount = $unreadNotifications->count();
                        @endphp
                        <a href="#" data-target="#" class="dropdown-toggle waves-effect waves-light" data-toggle="dropdown" aria-expanded="true">
                            <span class="icon-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                                </svg>
                            </span>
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
                        <a href="#" id="btn-fullscreen" class="waves-effect waves-light">
                            <span class="icon-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="15 3 21 3 21 9"/>
                                    <polyline points="9 21 3 21 3 15"/>
                                    <line x1="21" y1="3" x2="14" y2="10"/>
                                    <line x1="3" y1="21" x2="10" y2="14"/>
                                </svg>
                            </span>
                        </a>
                    </li>
                    <li class="dropdown hidden-xs">
                        <a href="#" class="dropdown-toggle waves-effect waves-light" data-toggle="dropdown" aria-expanded="false">
                            <span class="icon-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="2" y1="12" x2="22" y2="12"/>
                                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                                </svg>
                            </span>
                            <span class="hidden-sm">{{ strtoupper(app()->getLocale()) }}</span>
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
                            data-toggle="dropdown" aria-expanded="true">
                            @if(Auth::user()->employee && Auth::user()->employee->avatar)
                                <img src="{{ getFile(Auth::user()->employee->avatar) }}" alt="user-img" class="img-circle">
                            @else
                                <img src="{{ asset('dist/images/users/avatar-1.jpg') }}" alt="user-img" class="img-circle">
                            @endif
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
