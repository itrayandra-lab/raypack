@extends('layouts.admin.app')
@section('title', $page)
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="row">
            <!-- KIRI: MENU (col-md-3) -->
            <div class="col-md-3">
                <div class="sidebar-menu" id="halal-menu">
                    <div class="sidebar-menu-title">Halal Produk &amp; BB</div>
                    <a href="javascript:void(0)" class="sidebar-menu-item st-selected" data-step="produk">
                        <i class="fa fa-cube sidebar-menu-icon"></i>
                        <span class="sidebar-menu-label">Produk</span>
                    </a>
                    <a href="javascript:void(0)" class="sidebar-menu-item" data-step="bb">
                        <i class="fa fa-flask sidebar-menu-icon"></i>
                        <span class="sidebar-menu-label">Bahan Baku</span>
                    </a>
                    <a href="javascript:void(0)" class="sidebar-menu-item" data-step="formulasi">
                        <i class="fa fa-code-fork sidebar-menu-icon"></i>
                        <span class="sidebar-menu-label">Formulasi Bahan Produk</span>
                    </a>
                </div>
            </div>

            <!-- KANAN: DETAIL (col-md-9) -->
            <div class="col-md-9">
                <div id="halal-detail">
                    <div class="halal-detail-header">
                        <i class="fa fa-cube" id="halal-detail-icon"></i>
                        <span id="halal-detail-title">Halal Produk</span>
                    </div>
                    <div id="halal-detail-body">
                        <div class="halal-panel" id="halal-panel-produk">
                            @include('pages.admin.halal.partials.products-table')
                        </div>
                        <div class="halal-panel" id="halal-panel-bb" style="display:none;">
                            @include('pages.admin.halal.partials.bahan-baku-table')
                        </div>
                        <div class="halal-panel" id="halal-panel-formulasi" style="display:none;">
                            @include('pages.admin.halal.partials.formulasi-table')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 2px;
    background: #424341;
    border-radius: 8px;
    padding: 10px;
    min-height: 100%;
}

.sidebar-menu-title {
    padding: 4px 10px 10px;
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    margin-bottom: 8px;
}

.sidebar-menu-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 6px;
    text-decoration: none;
    color: #cbd5e1;
    transition: all 0.15s;
    position: relative;
}

.sidebar-menu-item:hover {
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    text-decoration: none;
}

.sidebar-menu-icon {
    width: 16px;
    text-align: center;
    font-size: 13px;
    color: #94a3b8;
    flex-shrink: 0;
}

.sidebar-menu-label {
    flex: 1;
    font-size: 12px;
    font-weight: 500;
}

.sidebar-menu-item.st-selected {
    background: #fff;
    color: #424341;
    font-weight: 600;
}
.sidebar-menu-item.st-selected .sidebar-menu-icon {
    color: #424341;
}

#halal-detail {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 16px;
    min-height: 300px;
}

.halal-detail-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 12px;
    margin-bottom: 14px;
    border-bottom: 1px solid #e9ecef;
    font-size: 16px;
    font-weight: 700;
    color: #424341;
}
.halal-detail-header i {
    color: #424341;
}

.halal-placeholder {
    text-align: center;
    padding: 60px 20px;
    color: #adb5bd;
}
.halal-placeholder i {
    font-size: 40px;
    display: block;
    margin-bottom: 12px;
}
.halal-placeholder p {
    font-size: 14px;
    margin: 0;
}
</style>
@endpush

@push('scripts')
<script>
$(function() {
    function getSb() {
        const params = new URLSearchParams(window.location.search);
        const sb = params.get('sb');
        return (sb === 'bb' || sb === 'produk' || sb === 'formulasi') ? sb : 'produk';
    }

    function activateStep(step, updateUrl) {
        $('.sidebar-menu-item').removeClass('st-selected');
        $('.sidebar-menu-item[data-step="' + step + '"]').addClass('st-selected');

        $('#halal-detail-body .halal-panel').hide();
        $('#halal-panel-' + step).show();

        const $item = $('.sidebar-menu-item[data-step="' + step + '"]');
        const iconClass = $item.find('.sidebar-menu-icon').attr('class').replace('sidebar-menu-icon', '').trim();
        const title = $item.find('.sidebar-menu-label').text().trim();
        $('#halal-detail-icon').attr('class', 'fa ' + iconClass);
        $('#halal-detail-title').text('Halal ' + title);

        if (updateUrl) {
            history.pushState({}, '', window.location.pathname + '?sb=' + step);
        }
    }

    activateStep(getSb(), false);

    $('.sidebar-menu-item').on('click', function() {
        const step = $(this).data('step');
        activateStep(step, true);
    });

    $(window).on('popstate', function() {
        activateStep(getSb(), false);
    });
});
</script>
@endpush