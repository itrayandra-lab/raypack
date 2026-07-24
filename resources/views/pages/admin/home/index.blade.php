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
{{-- Modal: New feature Discussion --}}
<div id="feature-discussion-modal" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content" style="border-radius:12px;text-align:center;padding:30px 20px 20px;">
            <div style="width:60px;height:60px;border-radius:50%;background:#3498db;display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;margin:0 auto 15px;"><i class="fa fa-comments"></i></div>
            <h4 style="font-weight:700;margin:0 0 8px;">Fitur Baru: Diskusi</h4>
            <p style="color:#666;font-size:13px;margin:0 0 20px;line-height:1.5;">Sekarang kamu bisa chat dengan pengguna lain secara real-time langsung dari ERP. Klik tombol di bawah untuk mulai.</p>
            <a href="{{ route('discussion.index') }}" class="btn btn-primary" style="border-radius:20px;padding:8px 24px;width:100%;">Mulai Sekarang <i class="fa fa-arrow-right" style="margin-left:4px;"></i></a>
            <button type="button" class="btn btn-link" id="dismiss-feature-modal" style="margin-top:8px;color:#999;font-size:12px;width:100%;">Nanti Saja</button>
        </div>
    </div>
</div>

<script>
(function() {
    var key = 'feature_discussion_seen';
    if (localStorage.getItem(key)) return;
    var el = document.getElementById('feature-discussion-modal');
    if (!el) return;
    el.style.display = 'block';
    var dialog = el.querySelector('.modal-dialog');
    if (dialog) dialog.style.marginTop = Math.max(0, (window.innerHeight - dialog.offsetHeight) / 2 - 40) + 'px';
    el.classList.add('in');
    document.body.classList.add('modal-open');
    var backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade in';
    document.body.appendChild(backdrop);
    document.getElementById('dismiss-feature-modal').addEventListener('click', function() {
        el.style.display = 'none';
        el.classList.remove('in');
        document.body.classList.remove('modal-open');
        if (backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
        localStorage.setItem(key, '1');
    });
})();
</script>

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
                    
                    @can('view procurement orders')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('procurement-orders.index') }}" style="text-decoration: none;">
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


</script>
@endpush