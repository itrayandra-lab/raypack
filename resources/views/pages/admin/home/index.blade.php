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
                <h3 class="panel-title"><i class="fa fa-bolt"></i> Quick Actions</h3>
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
                                    <small>New Sample Request</small>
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
                                    <small>Formulasi Pending</small>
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
                                    <small>Surat Jalan</small>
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
                                    <small>Feedback Sample</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('create purchase orders internal')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('purchase-orders.internal.create') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-info">
                                        <i class="fa fa-shopping-cart"></i>
                                    </div>
                                    <small>PO Internal</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('view purchase orders internal')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('purchase-orders.internal.index') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-primary">
                                        <i class="fa fa-list"></i>
                                    </div>
                                    <small>List PO Internal</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('create purchase orders external')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('purchase-orders.external.create') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-danger">
                                        <i class="fa fa-shopping-bag"></i>
                                    </div>
                                    <small>PO External</small>
                                </div>
                            </a>
                        </div>
                    @endcan

                    @can('view purchase orders external')
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <a href="{{ route('purchase-orders.external.index') }}" style="text-decoration: none;">
                                <div class="quick-action-card">
                                    <div class="quick-action-icon text-warning">
                                        <i class="fa fa-list-alt"></i>
                                    </div>
                                    <small>List PO External</small>
                                </div>
                            </a>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-inbox"></i> Notifications & Activities
                    @if($unreadCount > 0)
                        <span class="badge badge-light pull-right" style="background: white; color: #4472C4;">{{ $unreadCount }} New</span>
                    @endif
                </h3>
            </div>
            <div class="panel-body" style="padding: 0; max-height: 600px; overflow-y: auto;">
                @forelse($notifications as $notification)
                    <div class="inbox-item {{ $loop->index < 2 ? 'unread' : '' }}" onclick="handleNotificationClick('{{ $notification->redirect_url }}')">
                        <div class="row">
                            <div class="col-xs-1">
                                <div class="inbox-avatar" style="background: {{ $notification->avatar_color }};">
                                    {{ $notification->initials }}
                                </div>
                            </div>
                            <div class="col-xs-9">
                                <strong>{{ $notification->fromUser ? $notification->fromUser->name : 'System' }}</strong>
                                <span class="inbox-badge {{ $notification->badge_class }} text-white">{{ ucfirst($notification->type) }}</span>
                                <p class="m-b-0 text-muted" style="font-size: 13px;">
                                    {{ $notification->message }}
                                </p>
                            </div>
                            <div class="col-xs-2 text-right">
                                <span class="inbox-time">{{ $notification->time_ago }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center" style="padding: 50px;">
                        <i class="fa fa-inbox fa-3x text-muted"></i>
                        <p class="text-muted m-t-20">Tidak ada notifikasi</p>
                    </div>
                @endforelse

                @if($notifications->count() > 0)
                    <div class="text-center" style="padding: 15px; border-top: 1px solid #e9ecef;">
                        <a href="#" class="text-primary">
                            <i class="fa fa-refresh"></i> Load More Activities
                        </a>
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
</script>
@endpush