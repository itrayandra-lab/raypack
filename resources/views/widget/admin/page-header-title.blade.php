<!-- Page-Title -->
<style>
    .page-header-title {
        background: #ffffff !important;
        margin: 0 0 20px 0 !important;
        padding: 16px 24px !important;
        box-shadow: 0 2px 12px rgba(0,0,0,0.04) !important;
        border: 1px solid #f0f2f5 !important;
        border-radius: 6px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        min-height: 62px !important;
    }
    .page-header-title .page-title {
        margin: 0 !important;
        font-size: 18px !important;
        font-weight: 700 !important;
        color: #1e2a3a !important;
        letter-spacing: -0.3px !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        float: none !important;
    }
    .page-header-title .page-title a {
        color: #1e2a3a !important;
        text-decoration: none !important;
    }
    .page-header-title .btn-back {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 32px !important;
        height: 32px !important;
        background: #f0f2f5 !important;
        border-radius: 8px !important;
        transition: all 0.3s ease !important;
        color: #5a6a7a !important;
        flex-shrink: 0 !important;
    }
    .page-header-title .btn-back:hover {
        background: #e0e5ea !important;
        color: #4f9ef8 !important;
    }
    .page-header-title .breadcrumb {
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
        float: none !important;
        display: flex !important;
        align-items: center !important;
        gap: 4px !important;
        font-size: 13px !important;
    }
    .page-header-title .breadcrumb > li {
        display: flex !important;
        align-items: center !important;
        gap: 4px !important;
        color: #8a9aa8 !important;
    }
    .page-header-title .breadcrumb > li + li:before {
        content: "›" !important;
        color: #c0c8d0 !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        padding: 0 2px !important;
    }
    .page-header-title .breadcrumb > li a {
        color: #5a6a7a !important;
        text-decoration: none !important;
        transition: color 0.2s ease !important;
    }
    .page-header-title .breadcrumb > li a:hover {
        color: #4f9ef8 !important;
    }
    .page-header-title .breadcrumb > li.active {
        color: #1e2a3a !important;
        font-weight: 600 !important;
    }
    .page-header-title .breadcrumb > li:first-child a {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 30px !important;
        height: 30px !important;
        background: #f0f2f5 !important;
        border-radius: 8px !important;
        transition: all 0.3s ease !important;
    }
    .page-header-title .breadcrumb > li:first-child a:hover {
        background: #e0e5ea !important;
        color: #4f9ef8 !important;
    }
    .page-header-title .breadcrumb > li:first-child a i {
        font-size: 14px !important;
    }
</style>

<div class="page-header-title">
    <h4 class="page-title">
        @if (count(Request::segments()) >= 3)
            <a href="@yield('back-url', 'javascript:history.back()')" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
            </a>
        @else
            <span class="btn-back" style="cursor:default; opacity:0.5;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/>
                    <rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/>
                    <rect x="3" y="14" width="7" height="7"/>
                </svg>
            </span>
        @endif
        {{ $page ?? ucwords(str_replace('-', ' ', Request::segment(2))) }}
    </h4>
    <ol class="breadcrumb">
        <li><a href="{{ url('/portal/home') }}"><i class="fa fa-home"></i></a></li>
        @for($i = 2; $i <= count(Request::segments()); $i++)
            <li {{ $i === count(Request::segments()) ? 'class=active' : '' }}>
                @if($i === count(Request::segments()))
                    {{ ucwords(str_replace('-', ' ', Request::segment($i))) }}
                @else
                    <a href="{{ url(implode('/', array_slice(Request::segments(), 0, $i + 1))) }}">
                        {{ ucwords(str_replace('-', ' ', Request::segment($i))) }}
                    </a>
                @endif
            </li>
        @endfor
    </ol>
</div>
