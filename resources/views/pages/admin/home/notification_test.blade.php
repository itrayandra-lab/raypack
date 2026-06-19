@extends('layouts.admin.app')
@section('title', 'Notification Test')

@push('styles')
<style>
    .test-card {
        background: #fff;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        padding: 20px;
        margin-bottom: 20px;
    }
    .status-dot {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin-right: 6px;
    }
    .status-dot.connected { background: #28a745; }
    .status-dot.disconnected { background: #dc3545; }
    .status-dot.connecting { background: #ffc107; }
    #log {
        background: #1e1e1e;
        color: #d4d4d4;
        font-family: 'Consolas', monospace;
        font-size: 12px;
        padding: 15px;
        border-radius: 6px;
        max-height: 300px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-all;
    }
    #log .info { color: #6c757d; }
    #log .success { color: #28a745; }
    #log .error { color: #dc3545; }
    #log .warn { color: #ffc107; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-bullhorn"></i> Real-time Notification Test</h3>
            </div>
            <div class="panel-body">
                {{-- Connection Status --}}
                <div class="test-card">
                    <h4><i class="fa fa-plug"></i> Connection Status</h4>
                    <hr style="margin:10px 0;">
                    <p>
                        <span class="status-dot" id="echo-status-dot"></span>
                        <strong>Echo:</strong> <span id="echo-status">Checking...</span>
                    </p>
                    <p>
                        <span class="status-dot" id="ws-status-dot"></span>
                        <strong>WebSocket:</strong> <span id="ws-status">Checking...</span>
                    </p>
                    <p><strong>Host:</strong> <code id="ws-host">-</code></p>
                    <p><strong>Port:</strong> <code id="ws-port">-</code></p>
                    <p><strong>User ID:</strong> <code>{{ $user->id }}</code></p>
                    <p><strong>Division ID:</strong> <code>{{ $divisionId ?? '-' }}</code></p>
                </div>

                {{-- Send Test --}}
                <div class="test-card">
                    <h4><i class="fa fa-paper-plane"></i> Send Test Notification</h4>
                    <hr style="margin:10px 0;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" id="notif-title" class="form-control" value="Test Notifikasi Real-time">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Type</label>
                                <select id="notif-type" class="form-control">
                                    <option value="info">Info</option>
                                    <option value="success">Success</option>
                                    <option value="warning">Warning</option>
                                    <option value="error">Error</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea id="notif-message" class="form-control" rows="2">Ini adalah notifikasi uji coba. Jika Anda melihat toast ini, Reverb berjalan dengan baik!</textarea>
                    </div>
                    <div class="form-group">
                        <label>Send to</label>
                        <div class="radio">
                            <label><input type="radio" name="target" value="me" checked> Me (User ID: {{ $user->id }})</label>
                        </div>
                        <div class="radio">
                            <label><input type="radio" name="target" value="division"> My Division (ID: {{ $divisionId ?? '-' }})</label>
                        </div>
                        <div class="radio">
                            <label><input type="radio" name="target" value="user1"> User ID 1</label>
                        </div>
                        <div class="radio">
                            <label><input type="radio" name="target" value="global"> Global (all users)</label>
                        </div>
                    </div>
                    <button type="button" class="btn btn-success" id="btn-send">
                        <i class="fa fa-paper-plane"></i> Send & Broadcast
                    </button>
                    <button type="button" class="btn btn-info" id="btn-send-user1" style="margin-left:5px;">
                        <i class="fa fa-user"></i> Kirim ke User ID 1
                    </button>
                </div>

                {{-- Log --}}
                <div class="test-card">
                    <h4><i class="fa fa-list"></i> Event Log</h4>
                    <hr style="margin:10px 0;">
                    <div id="log"><span class="info">[SYSTEM] Monitoring WebSocket connection...</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function log(msg, type) {
        var cls = type || 'info';
        var time = new Date().toLocaleTimeString();
        $('#log').append('<span class="' + cls + '">[' + time + '] ' + msg + '</span>\n');
        $('#log').scrollTop($('#log')[0].scrollHeight);
    }

    var userId = $('meta[name="user-id"]').attr('content');
    var divisionId = $('meta[name="division-id"]').attr('content');

    // Display Echo config
    if (window.Echo) {
        var connector = window.Echo.connector;
        var pusher = connector.pusher;
        $('#ws-host').text(pusher.config.wsHost);
        $('#ws-port').text(pusher.config.wsPort);
        log('Echo initialized: ' + pusher.config.wsHost + ':' + pusher.config.wsPort, 'info');
    }

    // Monitor connection state
    function updateStatus() {
        if (window.Echo) {
            var connector = window.Echo.connector;
            var pusher = connector.pusher;
            var state = pusher.connection.state;

            if (state === 'connected') {
                $('#echo-status-dot').removeClass('disconnected connecting').addClass('connected');
                $('#echo-status').text('Connected').css('color', '#28a745');
                $('#ws-status-dot').removeClass('disconnected connecting').addClass('connected');
                $('#ws-status').text('Connected').css('color', '#28a745');
                log('WebSocket connected successfully!', 'success');
            } else if (state === 'connecting') {
                $('#echo-status-dot').removeClass('connected disconnected').addClass('connecting');
                $('#echo-status').text('Connecting...').css('color', '#ffc107');
                $('#ws-status-dot').removeClass('connected disconnected').addClass('connecting');
                $('#ws-status').text('Connecting...').css('color', '#ffc107');
            } else if (state === 'disconnected' || state === 'failed') {
                $('#echo-status-dot').removeClass('connected connecting').addClass('disconnected');
                $('#echo-status').text('Disconnected').css('color', '#dc3545');
                $('#ws-status-dot').removeClass('connected connecting').addClass('disconnected');
                $('#ws-status').text('Disconnected').css('color', '#dc3545');
                log('WebSocket disconnected: ' + state, 'error');
            }
        } else {
            $('#echo-status').text('Echo not loaded').css('color', '#dc3545');
            log('Echo is not available on this page', 'error');
        }
    }

    // Initial check
    setTimeout(updateStatus, 1000);

    // Listen for state changes
    if (window.Echo) {
        var pusher = window.Echo.connector.pusher;
        pusher.connection.bind('state_change', function(states) {
            updateStatus();
            log('State change: ' + states.previous + ' -> ' + states.current, 'info');
        });

        // Subscribe to user channel
        if (userId) {
            log('Subscribing to: notification.user.' + userId, 'info');
            Echo.private('notification.user.' + userId)
                .notification(function(data) {
                    log('Received notification: ' + data.title, 'success');
                })
                .listen('.notification.created', function(data) {
                    log('Real-time event received on user channel! Title: ' + (data.title || data.message), 'success');
                });
        }

        // Subscribe to division channel
        if (divisionId) {
            log('Subscribing to: notification.division.' + divisionId, 'info');
            Echo.private('notification.division.' + divisionId)
                .listen('.notification.created', function(data) {
                    log('Real-time event received on division channel!', 'success');
                });
        }

        // Subscribe to global channel
        log('Subscribing to: notification.global', 'info');
        Echo.private('notification.global')
            .listen('.notification.created', function(data) {
                log('Real-time event received on global channel!', 'success');
            });
    }

    // Send to User ID 1
    $('#btn-send-user1').on('click', function() {
        var data = {
            _token: '{{ csrf_token() }}',
            title: 'Pemberitahuan Sistem',
            type: 'info',
            message: 'Halo! Ini adalah notifikasi uji coba dari halaman testing. Sistem berjalan dengan baik.',
            to_user_id: 1
        };

        log('Mengirim notifikasi ke User ID 1...', 'warn');

        $.post('{{ route("notifications.test-broadcast") }}', data)
            .done(function(res) {
                if (res.success) {
                    log('Notifikasi terkirim ke User ID 1! ID: ' + res.notification.id, 'success');
                }
            })
            .fail(function(xhr) {
                log('Error: ' + (xhr.responseJSON?.message || xhr.statusText), 'error');
            });
    });

    // Send test notification
    $('#btn-send').on('click', function() {
        var title = $('#notif-title').val();
        var type = $('#notif-type').val();
        var message = $('#notif-message').val();
        var target = $('input[name="target"]:checked').val();

        var data = {
            _token: '{{ csrf_token() }}',
            title: title,
            type: type,
            message: message
        };

        if (target === 'me') {
            data.to_user_id = userId;
        } else if (target === 'user1') {
            data.to_user_id = 1;
        } else if (target === 'division') {
            data.to_division_id = divisionId;
        }

        $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Sending...');

        log('Sending notification to ' + target + '...', 'warn');

        $.post('{{ route("notifications.test-broadcast") }}', data)
            .done(function(res) {
                if (res.success) {
                    log('Notification created! ID: ' + res.notification.id, 'success');
                    log('Channels: ' + JSON.stringify(res.broadcast_channels), 'info');
                    log('Waiting for real-time event...', 'info');
                }
            })
            .fail(function(xhr) {
                log('Error: ' + (xhr.responseJSON?.message || xhr.statusText), 'error');
            })
            .always(function() {
                $('#btn-send').prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Send & Broadcast');
            });
    });

    // Also detect toast from the main layout
    $(document).on('click', '.notification-toast', function() {
        log('Notification toast clicked!', 'info');
    });
});
</script>
@endpush
