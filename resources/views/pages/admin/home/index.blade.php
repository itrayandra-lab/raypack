@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<style>
    .inbox-item {
        border-bottom: 1px solid #e9ecef;
        padding: 15px;
        transition: background-color 0.2s;
        cursor: pointer;
    }
    .inbox-item:hover {
        background-color: #f8f9fa;
    }
    .inbox-item.unread {
        background-color: #f0f8ff;
        font-weight: 500;
    }
    .inbox-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #4472C4;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 16px;
    }
    .inbox-time {
        font-size: 12px;
        color: #6c757d;
    }
    .inbox-badge {
        font-size: 10px;
        padding: 2px 6px;
        border-radius: 3px;
    }
    #clear-all-btn, #delete-all-btn {
        transition: all 0.2s ease;
    }
    #clear-all-btn:hover {
        background: #e9ecef !important;
        color: #495057 !important;
        border-color: #adb5bd !important;
        transform: scale(1.05);
    }
    #clear-all-btn:active {
        transform: scale(0.98);
    }
    #delete-all-btn:hover {
        background: #c82333 !important;
        border-color: #bd2130 !important;
        transform: scale(1.05);
    }
    #delete-all-btn:active {
        transform: scale(0.98);
    }
    .quick-action-card {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
        transition: all 0.3s;
        cursor: pointer;
        height: 100%;
    }
    .quick-action-card:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    .quick-action-icon {
        font-size: 32px;
        margin-bottom: 10px;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-bolt"></i> {{ __('dashboard.quick_actions') }}</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    @can('create marketing sample requests')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('marketing.sample-requests.create') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-primary">
                                        <i class="fa fa-flask"></i>
                                    </div>
                                    <small>{{ __('dashboard.new_sample_request') }}</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('view pending requests')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('formulas.pending-requests') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-warning">
                                        <i class="fa fa-clock-o"></i>
                                    </div>
                                    <small>{{ __('dashboard.pending_formulas') }}</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('create delivery notes')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('delivery-note.create') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-success">
                                        <i class="fa fa-truck"></i>
                                    </div>
                                    <small>{{ __('dashboard.delivery_note') }}</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('view sample feedback')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('delivery-note.feedback.index') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-purple" style="color: #9c27b0;">
                                        <i class="fa fa-comments"></i>
                                    </div>
                                    <small>{{ __('dashboard.sample_feedback') }}</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    {{-- PEMISAHAN PO IN DAN PO OUT --}}
                    
                    @can('view purchase orders in')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('purchase-orders-in.index') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-info">
                                        <i class="fa fa-arrow-circle-down"></i>
                                    </div>
                                    <small>{{ __('dashboard.po_in_list') }}</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('view purchase orders out')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('purchase-orders-out.index') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-primary">
                                        <i class="fa fa-arrow-circle-up"></i>
                                    </div>
                                    <small>{{ __('dashboard.po_out_list') }}</small>
                                </div>
                            </a>
                        </div>
                    @endcan
                </div>
                <hr style="margin:10px 0;">
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <div class="panel panel-primary">
            <div class="panel-heading" style="position: relative;">
                <h3 class="panel-title">
                    <i class="fa fa-inbox"></i> {{ __('dashboard.notifications') }}
                    @if($unreadCount > 0)
                        <span class="badge badge-light" style="background: white; color: #4472C4; margin-left: 10px;">{{ $unreadCount }} {{ __('dashboard.new') }}</span>
                    @endif
                </h3>
                @if($unreadCount > 0)
                    <div style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%);">
                        <button id="clear-all-btn" class="btn btn-sm" style="background: #f8f9fa; border: 1px solid #dee2e6; color: #6c757d; padding: 4px 12px; font-size: 12px; border-radius: 4px; margin-right: 5px;">
                            <i class="fa fa-check-circle"></i> {{ __('dashboard.clear_all') }}
                        </button>
                        <button id="delete-all-btn" class="btn btn-sm" style="background: #dc3545; border: 1px solid #dc3545; color: white; padding: 4px 12px; font-size: 12px; border-radius: 4px;">
                            <i class="fa fa-trash"></i> {{ __('dashboard.delete_all') }}
                        </button>
                    </div>
                @endif
            </div>
            <div class="panel-body" style="padding: 0; max-height: 600px; overflow-y: auto;">
                <div id="notifications-container">
                    @forelse($notifications as $notification)
                        @include('pages.admin.home.partials.notification-item', ['notification' => $notification])
                    @empty
                        <div class="text-center" style="padding: 50px;">
                            <i class="fa fa-inbox fa-3x text-muted"></i>
                            <p class="text-muted m-t-20">{{ __('dashboard.no_notifications') }}</p>
                        </div>
                    @endforelse
                </div>

                @if($notifications->count() > 0)
                    <div id="load-more-container" class="text-center" style="padding: 15px; border-top: 1px solid #e9ecef;">
                        <a href="javascript:void(0)" id="load-more-btn" class="text-primary" data-offset="{{ $notifications->count() }}">
                            <i class="fa fa-refresh"></i> {{ __('dashboard.load_more') }}
                        </a>
                        <div id="loading-spinner" style="display: none;">
                            <i class="fa fa-spinner fa-spin"></i> {{ __('dashboard.loading') }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function handleNotificationClick(url) {
        if (url) {
            window.location.href = url;
        }
    }

    $('#clear-all-btn').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        Swal.fire({
            title: '{{ __("dashboard.clear_all_confirm") }}',
            text: '{{ __("dashboard.clear_all_text") }}',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __("dashboard.yes_clear") }}',
            cancelButtonText: '{{ __("dashboard.cancel") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("notifications.clear-all") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '{{ __("dashboard.success") }}',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __("dashboard.error") }}',
                            text: '{{ __("dashboard.clear_failed") }}'
                        });
                    }
                });
            }
        });
    });

    $('#delete-all-btn').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        Swal.fire({
            title: '{{ __("dashboard.delete_all_confirm") }}',
            text: '{{ __("dashboard.delete_all_text") }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '{{ __("dashboard.yes_delete") }}',
            cancelButtonText: '{{ __("dashboard.cancel") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("notifications.delete-all") }}',
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '{{ __("dashboard.success") }}',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: '{{ __("dashboard.error") }}',
                            text: '{{ __("dashboard.delete_failed") }}'
                        });
                    }
                });
            }
        });
    });

    $('#load-more-btn').on('click', function(e) {
        e.preventDefault();
        
        const btn = $(this);
        const offset = btn.data('offset');
        const spinner = $('#loading-spinner');
        
        btn.hide();
        spinner.show();
        
        $.ajax({
            url: '{{ route("notifications.load-more") }}',
            type: 'GET',
            data: {
                offset: offset
            },
            success: function(response) {
                if (response.success) {
                    $('#notifications-container').append(response.html);
                    
                    if (response.hasMore) {
                        btn.data('offset', response.nextOffset);
                        btn.show();
                    } else {
                        $('#load-more-container').html('<p class="text-muted" style="margin: 0;">{{ __("dashboard.no_more") }}</p>');
                    }
                }
                spinner.hide();
            },
            error: function(xhr) {
                spinner.hide();
                btn.show();
                Swal.fire({
                    icon: 'error',
                    title: '{{ __("dashboard.error") }}',
                    text: '{{ __("dashboard.load_failed") }}'
                });
            }
        });
    });

    // ── Welcome update alert (once per browser session) ──
    (function() {
        if (!sessionStorage.getItem('sytem_update_shown')) {
            sessionStorage.setItem('sytem_update_shown', '1');

            Swal.fire({
                icon: 'success',
                title: 'Pembaruan Sistem ERP Telah Tersedia',
                width: 700,
                html: '<div style="text-align:left;font-size:14px;line-height:1.8;">' +
                    'Kami dengan senang hati menginformasikan bahwa Sistem ERP telah mendapatkan pembaruan besar ' +
                    'untuk meningkatkan produktivitas, efisiensi operasional, dan pengalaman pengguna.' +
                    '<br><br>' +
                    '<strong style="font-size:15px;">Fitur & Peningkatan Terbaru:</strong>' +
                    '<div style="display:flex;flex-wrap:wrap;margin-top:8px;">' +
                    '<div style="flex:1;min-width:240px;">' +
                    '<ul style="list-style:none;padding:0;">' +
                    '<li style="padding:3px 0;"><i class="fa fa-bell text-success" style="width:20px;"></i> Notifikasi real-time dilengkapi suara untuk respons yang lebih cepat</li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-desktop text-primary" style="width:20px;"></i> Tampilan antarmuka (UI) yang lebih modern, interaktif, dan terstruktur</li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-database text-info" style="width:20px;"></i> Pengelolaan data terpusat</li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-industry text-warning" style="width:20px;"></i> Modul <strong>PPIC (Production Planning & Inventory Control)</strong> yang lebih lengkap</li>' +
                    '</ul></div>' +
                    '<div style="flex:1;min-width:240px;">' +
                    '<ul style="list-style:none;padding:0;">' +
                    '<li style="padding:3px 0;"><i class="fa fa-warehouse text-secondary" style="width:20px;"></i> Modul <strong>Gudang</strong> untuk pengelolaan Bahan Baku (BB), Barang Kemas (BK), dan Produk Jadi (PJ)</li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-flask" style="width:20px;color:#9b59b6;"></i> Modul <strong>Quality Control (QC) & Verifikasi Formulasi Research & Development (R&D)</strong></li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-shopping-cart text-danger" style="width:20px;"></i> Modul <strong>Purchasing & Request Management</strong></li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-shield" style="width:20px;color:#6c757d;"></i> Peningkatan keamanan sistem dan kontrol akses pengguna</li>' +
                    '<li style="padding:3px 0;"><i class="fa fa-wrench text-muted" style="width:20px;"></i> Berbagai perbaikan bug, optimasi performa, dan peningkatan stabilitas sistem</li>' +
                    '</ul></div></div>' +
                    '<hr style="margin:12px 0;">' +
                    '<em style="color:#6c757d;">Kami terus berkomitmen menghadirkan sistem yang lebih andal untuk mendukung proses bisnis perusahaan secara optimal.</em>' +
                    '<br>' +
                    '<em style="color:#6c757d;">Terima kasih atas kepercayaan dan dukungan Anda.</em>' +
                    '</div>',
                confirmButtonText: '<i class="fa fa-rocket"></i> Mulai Jelajahi',
                confirmButtonColor: '#28a745',
                allowOutsideClick: false,
            });
        }
    })();
</script>
@endpush