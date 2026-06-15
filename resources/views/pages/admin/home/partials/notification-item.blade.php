<div class="inbox-item" onclick="handleNotificationClick('{{ $notification->redirect_url }}')">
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
                {!! $notification->message !!}
            </p>
        </div>
        <div class="col-xs-2 text-right">
            <span class="inbox-time">{{ $notification->time_ago }}</span>
        </div>
    </div>
</div>
