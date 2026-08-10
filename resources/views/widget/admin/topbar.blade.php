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
                            <svg class="menu-toggle-icon lucide lucide-chevrons-right-icon lucide-chevrons-right" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 17 5-5-5-5"/><path d="m13 17 5-5-5-5"/></svg>
                            <svg class="menu-toggle-icon lucide lucide-chevrons-left-icon lucide-chevrons-left" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>
                        </span>
                    </button>
                    <script>
                        (function() {
                            var icons = document.querySelectorAll('.menu-toggle-icon');
                            var wrapper = document.getElementById('wrapper');
                            function updateIcon() {
                                var isEnlarged = wrapper.classList.contains('enlarged');
                                icons[0].style.display = isEnlarged ? '' : 'none';
                                icons[1].style.display = isEnlarged ? 'none' : '';
                            }
                            updateIcon();
                            document.querySelector('.button-menu-mobile').addEventListener('click', function() {
                                setTimeout(updateIcon, 50);
                            });
                        })();
                    </script>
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
                            <div class="btn-group company-selector" style="margin-left: 10px;">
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
                            <div class="company-selector-static" style="margin-left: 10px; display: inline-block;">
                                <span style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 3px; background: #fff; display: inline-block;">
                                    <i class="fa fa-building text-primary"></i> 
                                    <span class="company-selector-static-name" style="font-weight: 500;">{{ $activeCompanyName }}</span>
                                </span>
                            </div>
                        @endif
                    @endif
                    <span class="clearfix"></span>
                </div>


                <ul class="nav navbar-nav navbar-right pull-right">
                    <li class="hidden-xs">
                        <a href="#" id="btn-search" class="waves-effect waves-light">
                            <span class="icon-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"/>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                            </span>
                        </a>
                    </li>
                    <li class="dropdown hidden-xs">
                        @php
                            $unreadNotifications = \App\Models\Notification::getUnreadForUser(auth()->id());
                            $unreadCount = $unreadNotifications->count();
                        @endphp
                        <a href="#" data-target="#" class="dropdown-toggle waves-effect waves-light" data-toggle="dropdown" aria-expanded="true">
                            <span class="icon-btn" style="position:relative;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                                </svg>
                                <span id="echo-status-dot" class="echo-status-dot" title="Realtime Terhubung"></span>
                            </span>
                                <span class="badge badge-xs badge-danger" id="notif-badge" style="{{ $unreadCount > 0 ? '' : 'display:none' }}">{{ $unreadCount }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg">
                            <li class="text-center notifi-title">
                                Notifikasi 
                                @if($unreadCount > 0)
                                    <span class="badge badge-xs badge-success" id="notif-badge-header">{{ $unreadCount }}</span>
                                @else
                                    <span class="badge badge-xs badge-success" id="notif-badge-header" style="display:none">0</span>
                                @endif
                            </li>
                            <li class="list-group" style="max-height: 360px; overflow-y: auto;">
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
                            @if($unreadCount > 0)
                                <li class="text-center" style="border-top:1px solid #eee;">
                                    <div style="display:flex;">
                                        <a href="javascript:void(0)" id="clear-notif-topbar" style="flex:1;padding:8px;font-size:12px;color:#e74c3c;border-right:1px solid #eee;">
                                            <i class="fa fa-check-circle"></i> Clear All
                                        </a>
                                        <a href="{{ url('portal/home') }}" style="flex:1;padding:8px;font-size:12px;color:#337ab7;">
                                            <i class="fa fa-eye"></i> Lihat Semua
                                        </a>
                                    </div>
                                </li>
                            @endif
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

<div id="search-modal" class="search-modal" style="display:none;">
    <div class="search-modal-backdrop"></div>
    <div class="search-modal-content">
        <div class="search-modal-header">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="search-input" class="search-input" placeholder="Cari menu..." autocomplete="off" autofocus>
        </div>
        <div id="search-results" class="search-results">
            <div class="search-no-result">Ketik nama menu yang ingin dicari...</div>
        </div>
        <div class="search-modal-footer">
            <span class="footer-item"><kbd>↑</kbd><kbd>↓</kbd> Navigasi</span>
            <span class="footer-item"><kbd>Enter</kbd> Pilih</span>
            <span class="footer-item"><kbd>Esc</kbd> Tutup</span>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    var btnSearch = document.getElementById('btn-search');
    var modal = document.getElementById('search-modal');
    if (!btnSearch || !modal) return;
    var backdrop = modal.querySelector('.search-modal-backdrop');
    var input = document.getElementById('search-input');
    var results = document.getElementById('search-results');

    var menuItems = [];
    var allLinks = document.querySelectorAll('#sidebar-menu a');
    allLinks.forEach(function(link) {
        var text = link.textContent.trim();
        if (!text) return;
        var href = link.getAttribute('href');
        if (!href || href === '#' || href === 'javascript:void(0);') return;

        var parent = link.closest('.has_sub');
        var parentName = '';
        if (parent) {
            var parentLink = parent.children[0].tagName === 'A' ? parent.children[0] : parent.querySelector('a');
            if (parentLink) {
                parentName = parentLink.textContent.trim().replace(/\+|\-/g, '').trim();
            }
        }

        menuItems.push({
            text: text,
            href: href,
            parent: parentName
        });
    });

    function openModal() {
        modal.style.display = 'flex';
        input.value = '';
        results.innerHTML = '<div class="search-no-result">Ketik nama menu yang ingin dicari...</div>';
        setTimeout(function() { input.focus(); }, 100);
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    btnSearch.addEventListener('click', function(e) {
        e.preventDefault();
        openModal();
    });

    backdrop.addEventListener('click', closeModal);

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            if (modal.style.display === 'none' || !modal.style.display) {
                openModal();
            } else {
                closeModal();
            }
        }
    });

    var selectedIndex = -1;

    function highlightMatch(str, query) {
        if (!query) return str;
        var idx = str.toLowerCase().indexOf(query);
        if (idx === -1) return str;
        return str.slice(0, idx) + '<mark>' + str.slice(idx, idx + query.length) + '</mark>' + str.slice(idx + query.length);
    }

    function renderResults(query) {
        var q = query.toLowerCase().trim();
        results.innerHTML = '';
        selectedIndex = -1;

        if (!q) {
            results.innerHTML = '<div class="search-no-result">Ketik nama menu yang ingin dicari...</div>';
            return;
        }

        var filtered = menuItems.filter(function(item) {
            return item.text.toLowerCase().includes(q) || item.parent.toLowerCase().includes(q);
        });

        if (filtered.length === 0) {
            results.innerHTML = '<div class="search-no-result">Menu tidak ditemukan</div>';
            return;
        }

        filtered.forEach(function(item, index) {
            var div = document.createElement('a');
            div.className = 'search-result-item';
            div.href = item.href;

            var iconDiv = document.createElement('div');
            iconDiv.className = 'result-icon';
            iconDiv.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';

            var textDiv = document.createElement('div');
            textDiv.className = 'result-text';
            textDiv.innerHTML = highlightMatch(item.text, q);

            var metaDiv = document.createElement('div');
            if (item.parent) {
                metaDiv.className = 'result-path';
                metaDiv.innerHTML = highlightMatch(item.parent, q);
            } else {
                metaDiv.className = 'result-badge';
                metaDiv.textContent = 'Halaman';
            }

            var wrapper = document.createElement('div');
            wrapper.style.cssText = 'flex:1';
            wrapper.appendChild(textDiv);
            wrapper.appendChild(metaDiv);

            div.appendChild(iconDiv);
            div.appendChild(wrapper);

            div.addEventListener('click', function(e) {
                closeModal();
            });

            results.appendChild(div);
        });
    }

    input.addEventListener('input', function() {
        renderResults(this.value);
    });

    input.addEventListener('keydown', function(e) {
        var items = results.querySelectorAll('.search-result-item');
        if (items.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (selectedIndex < items.length - 1) selectedIndex++;
            if (selectedIndex >= 0) {
                items.forEach(function(item) { item.classList.remove('active'); });
                items[selectedIndex].classList.add('active');
                items[selectedIndex].scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (selectedIndex > 0) selectedIndex--;
            if (selectedIndex >= 0) {
                items.forEach(function(item) { item.classList.remove('active'); });
                items[selectedIndex].classList.add('active');
                items[selectedIndex].scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            var selected = items[selectedIndex];
            if (selected && selected.href) {
                closeModal();
                window.location.href = selected.href;
            }
        }
    });
});
</script>

<style>
.echo-status-dot {
    position: absolute;
    top: -3px;
    right: -3px;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}
.echo-status-dot.connected {
    background: #22c55e;
    border: 2px solid #fff;
    box-shadow: 0 0 4px rgba(34,197,94,0.6);
    animation: echo-blink 1.5s ease-in-out infinite;
}
.echo-status-dot.disconnected {
    background: #ef4444;
    border: 2px solid #fff;
    box-shadow: 0 0 4px rgba(239,68,68,0.6);
}
@keyframes echo-blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}

/* Responsive topbar: jaga company selector tetap satu baris di HP */
@media (max-width: 767.98px) {
    .topbar .navbar .container {
        padding: 0 10px;
    }

    .topbar .navbar .container > div {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: nowrap;
    }

    .topbar .navbar .container > div > .pull-left {
        float: none;
        display: flex;
        align-items: center;
        min-width: 0;
    }

    .topbar .navbar .container > div > .navbar-right {
        float: none;
        display: flex;
        align-items: center;
        margin: 0;
        flex: 0 0 auto;
    }

    .topbar .company-selector,
    .topbar .company-selector-static {
        margin-left: 4px !important;
        max-width: 44vw;
        min-width: 0;
    }

    .topbar .company-selector .dropdown-toggle {
        max-width: 100%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding: 6px 8px !important;
    }

    .topbar .company-selector .dropdown-menu {
        left: 0;
        right: auto;
        max-width: calc(100vw - 24px);
    }

    .topbar .company-selector-static > span {
        max-width: 100%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        vertical-align: middle;
    }

    .topbar .company-selector-static-name {
        display: inline-block;
        max-width: calc(44vw - 36px);
        overflow: hidden;
        text-overflow: ellipsis;
        vertical-align: middle;
    }
}
</style>
