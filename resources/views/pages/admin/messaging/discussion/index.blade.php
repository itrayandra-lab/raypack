@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
.discussion-layout { display: flex; height: calc(100vh - 180px); background: #fff; border: 1px solid #ddd; border-radius: 4px; overflow: hidden; min-height: 0; }

/* Left sidebar */
.discussion-sidebar { width: 320px; min-width: 320px; border-right: 1px solid #ddd; display: flex; flex-direction: column; background: #f8f9fa; }
.discussion-sidebar-header { padding: 12px 15px; border-bottom: 1px solid #ddd; background: #fff; }
.discussion-sidebar-header input { border-radius: 20px; font-size: 13px; }
.discussion-sidebar-tabs { display: flex; border-bottom: 1px solid #ddd; background: #fff; }
.discussion-sidebar-tabs a { flex: 1; text-align: center; padding: 8px; font-size: 12px; font-weight: 600; color: #888; text-decoration: none; border-bottom: 2px solid transparent; transition: 0.15s; cursor: pointer; }
.discussion-sidebar-tabs a:hover { color: #555; }
.discussion-sidebar-tabs a.active { color: #3498db; border-bottom-color: #3498db; }
.discussion-list, .contact-list { flex: 1; overflow-y: auto; display: none; min-height: 0; }
.discussion-list.show, .contact-list.show { display: block; }
.contact-list .avatar img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
.discussion-item { padding: 12px 15px; border-bottom: 1px solid #eee; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: background 0.15s; }
.discussion-item:hover { background: #e9ecef; }
.discussion-item.active { background: #d4edda; }
.discussion-item .avatar { width: 40px; height: 40px; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; flex-shrink: 0; }
.discussion-item .info { flex: 1; min-width: 0; }
.discussion-item .info .name { font-size: 13px; font-weight: 600; color: #333; }
.discussion-item .info .preview { font-size: 12px; color: #888; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.discussion-item .time { font-size: 11px; color: #aaa; white-space: nowrap; }
.discussion-item .badge-unread { background: #e74c3c; color: #fff; border-radius: 50%; min-width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center; }
.contact-item .info .divisi { font-size: 11px; color: #aaa; }

/* Right panel */
.discussion-main { flex: 1; display: flex; flex-direction: column; background: #e5ddd5; position: relative; min-height: 0; }
.discussion-main-header { padding: 10px 15px; background: #fff; border-bottom: 1px solid #ddd; display: flex; align-items: center; gap: 10px; }
.discussion-main-header .avatar { width: 36px; height: 36px; border-radius: 50%; background: #3498db; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 13px; flex-shrink: 0; }
.discussion-main-header .name { font-weight: 600; font-size: 14px; }
.discussion-main-header .meta { font-size: 11px; color: #888; }

.discussion-messages { flex: 1; overflow-y: auto; padding: 15px; min-height: 0; }
.discussion-messages .empty { text-align: center; color: #999; padding: 60px 20px; font-size: 14px; }
.discussion-messages .empty i { font-size: 48px; color: #ccc; margin-bottom: 10px; display: block; }

.discussion-input { padding: 10px 15px; background: #fff; border-top: 1px solid #ddd; display: flex; gap: 8px; align-items: flex-end; }

/* Bubble action bar */
.discussion-messages .bubble-wrap:hover .bubble-chevron { display: flex !important; }
.discussion-messages .bubble-chevron { display:none;position:absolute;top:-8px;right:-8px;width:22px;height:22px;border-radius:50%;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,0.25);align-items:center;justify-content:center;cursor:pointer;z-index:10;font-size:12px;color:#555;border:none;padding:0;line-height:1; }
.discussion-messages .bubble-dropdown { position:absolute;top:26px;background:#fff;border-radius:6px;box-shadow:0 4px 16px rgba(0,0,0,0.18);min-width:130px;z-index:100;overflow:hidden; }
.discussion-messages .bubble-dropdown a { display:flex;align-items:center;gap:10px;padding:9px 14px;font-size:13px;color:#333;text-decoration:none; }
.discussion-messages .bubble-dropdown a:hover { background:#f5f5f5; }

/* Scroll to bottom button */
#scroll-bottom-btn { position: absolute; bottom: 95px; right: 20px; width: 38px; height: 38px; border-radius: 50%; background: #3498db; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.2); display: none; align-items: center; justify-content: center; cursor: pointer; z-index: 10; color: #fff; font-size: 16px; transition: 0.15s; padding: 0; line-height: 1; }
#scroll-bottom-btn:hover { background: #2980b9; box-shadow: 0 4px 12px rgba(0,0,0,0.3); }

.discussion-input textarea { flex: 1; border-radius: 20px; resize: none; font-size: 13px; padding: 8px 14px; border: 1px solid #ccc; }
.discussion-input textarea:focus { border-color: #3498db; box-shadow: none; }
.discussion-input button { border-radius: 50%; width: 38px; height: 38px; padding: 0; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

/* Mobile responsive */
.discussion-back-btn { display: none; align-items:center; justify-content:center; width:30px; height:30px; border-radius:50%; background:none; border:none; cursor:pointer; color:#555; font-size:16px; margin-right:4px; flex-shrink:0; }
.discussion-back-btn:hover { background:#f0f0f0; }
@media (max-width: 767px) {
    .discussion-back-btn { display: inline-flex; }
    .discussion-layout { height: calc(var(--vh, 1vh) * 100 - 60px); }
    .discussion-sidebar { width: 100%; min-width: 0; }
    .discussion-main { display: none !important; }
    .discussion-main.show-mobile { display: flex !important; }
    .discussion-sidebar.hide-mobile { display: none !important; }
    #msg-search { width: 100px !important; }
}

/* Messages bubbles */
.msg { margin-bottom: 10px; display: flex; }
.msg.outgoing { justify-content: flex-end; }
.msg .bubble { max-width: 70%; padding: 8px 12px; border-radius: 12px; font-size: 13px; line-height: 1.4; position: relative; }
.msg.incoming .bubble { background: #fff; border-bottom-left-radius: 4px; }
.msg.outgoing .bubble { background: #dcf8c6; border-bottom-right-radius: 4px; }
.msg .bubble .time { font-size: 10px; color: #999; text-align: right; margin-top: 3px; }

/* Toast notification */
#discussion-toast { position: fixed; bottom: 20px; right: 20px; z-index: 9999; background: #333; color: #fff; padding: 12px 18px; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.3); display: none; max-width: 320px; font-size: 13px; cursor: pointer; }
#discussion-toast .toast-title { font-weight: 700; margin-bottom: 2px; }
#discussion-toast .toast-body { opacity: 0.9; }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="discussion-layout">

            {{-- Left: Conversation List --}}
            <div class="discussion-sidebar">
                <div class="discussion-sidebar-tabs">
                    <a class="active" data-tab="percakapan"><i class="fa fa-comments"></i> Percakapan</a>
                    <a data-tab="kontak"><i class="fa fa-users"></i> Kontak</a>
                </div>
                <div class="discussion-sidebar-header">
                    <input type="text" class="form-control input-sm" id="sidebar-search" placeholder="Cari percakapan...">
                </div>

                <div class="discussion-list show" id="tab-percakapan">
                    <div id="conv-loading" class="text-center text-muted" style="padding:20px;">
                        <i class="fa fa-spinner fa-spin"></i> Memuat...
                    </div>
                    <div id="conv-empty" class="text-center text-muted" style="padding:40px;display:none;">
                        <i class="fa fa-comments" style="font-size:48px;color:#ccc;display:block;margin-bottom:8px;"></i>
                        Belum ada percakapan
                    </div>
                    <div id="conv-list-inner"></div>
                </div>

                <div class="contact-list" id="tab-kontak">
                    <div id="contact-loading" class="text-center text-muted" style="padding:20px;">
                        <i class="fa fa-spinner fa-spin"></i> Memuat kontak...
                    </div>
                    <div id="contact-empty" class="text-center text-muted" style="padding:40px;display:none;">
                        <i class="fa fa-users" style="font-size:48px;color:#ccc;display:block;margin-bottom:8px;"></i>
                        Tidak ada kontak ditemukan
                    </div>
                    <div id="contact-list-inner"></div>
                </div>
            </div>

            {{-- Right: Chat Area --}}
            <div class="discussion-main">
                <div class="discussion-main-header" id="chat-header-placeholder">
                    <div class="avatar" style="background:#bbb;"><i class="fa fa-comments"></i></div>
                    <div>
                        <div class="name" style="color:#999;">Pilih percakapan</div>
                        <div class="meta">&nbsp;</div>
                    </div>
                </div>
                <div class="discussion-main-header" id="chat-header-active" style="display:none;">
                    <button class="discussion-back-btn" onclick="showSidebar()" title="Kembali">&larr;</button>
                    <div class="avatar" id="chat-avatar" style="background:#3498db;"></div>
                    <div style="flex:1;min-width:0;">
                        <div class="name" id="chat-name"></div>
                        <div class="meta" id="chat-meta"></div>
                    </div>
                    <div style="position:relative;">
                        <input type="text" id="msg-search" placeholder="Cari pesan..." style="border:1px solid #ddd;border-radius:20px;padding:4px 12px;font-size:12px;width:160px;outline:none;">
                        <span id="search-clear" style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);cursor:pointer;color:#999;font-size:14px;">&times;</span>
                    </div>
                </div>

                <div class="discussion-messages" id="msg-container">
                    <div class="empty">
                        <i class="fa fa-comments"></i>
                        Pilih percakapan dari sidebar untuk mulai chat
                    </div>
                </div>

                <div id="scroll-bottom-btn" onclick="scrollToBottom()"><i class="fa fa-chevron-down"></i></div>

                <div class="discussion-input" id="chat-input-area" style="display:none;">
                    <div style="flex:1;position:relative;">
                        <div id="reply-preview" style="display:none;margin-bottom:4px;background:#e8f5e9;border-left:3px solid #128c7e;padding:6px 10px;border-radius:4px;font-size:12px;align-items:center;gap:8px;">
                            <div style="flex:1;min-width:0;">
                                <span class="text-muted">Membalas <strong id="reply-sender"></strong>:</span>
                                <span id="reply-body" style="color:#555;"></span>
                            </div>
                            <button id="cancel-reply" style="background:none;border:none;color:#e74c3c;cursor:pointer;font-size:16px;padding:0 2px;flex-shrink:0;">&times;</button>
                        </div>
                        <textarea class="form-control" rows="1" id="msg-input" placeholder="Tulis pesan..." style="max-height:80px;"></textarea>
                        <div style="position:absolute;right:12px;bottom:4px;font-size:10px;color:#bbb;pointer-events:none;user-select:none;">Enter kirim · Shift+Enter baris baru</div>
                    </div>
                    <button class="btn btn-primary" id="btn-send"><i class="fa fa-paper-plane"></i></button>
                </div>
            </div>

        </div>
    </div>
</div>

<div id="discussion-toast" onclick="window.location='{{ route("discussion.index") }}'">
    <div class="toast-title" id="toast-title">Pesan baru</div>
    <div class="toast-body" id="toast-body"></div>
</div>

<audio id="notif-sound" preload="none">
    <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACAf39/f4B/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AgH9/f3+AhICAgIGBgYGCgoKDg4ODhISEhYWFhYaGhoeHh4iIiImJiYqKioqLi4uMjIyNjY2Ojo6Pj4+QkJCRkZGSkpKTk5OUlJSVlZWWlpaXl5eYmJiZmZmampqbG5ubnJydnZ2enp6fn5+goKChoaGioqKjo6OkpKSlpaWmpqanp6eoqKipqamqqqqrq6usrKytra2urq6vr6+wsLCxsbGysrKzs7O0tLS1tbW2tra3t7e4uLi5ubm6urq7u7u8vLy9vb2+vr6/v7/AwMDBwcHCwsLDw8PExMTFxcXGxsbHx8fIyMjJycnKysrLy8vMzMzNzc3Ozs7Pz8/Q0NDR0dHS0tLT09PU1NTV1dXW1tbX19fY2NjZ2dna2trb29vc3Nzd3d3e3t7f39/g4ODh4eHi4uLj4+Pk5OTl5eXm5ubn5+fo6Ojp6enq6urr6+vs7Ozt7e3u7u7v7+/w8PDx8fHy8vLz8/P09PT19fX29vb39/f4+Pj5+fn6+vr7+/v8/Pz9/f3+/v7///8AAAAAv7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+/v7+">
</audio>

@endsection

@push('scripts')
<script>
var activeConvId = null;
var echoChannel = null;
var replyToId = null;
var convPage = 1;
var convHasMore = false;
var convLoading = false;
var searchActive = false;

var colors = ['#3498db','#e74c3c','#2ecc71','#f39c12','#9b59b6','#1abc9c','#e67e22','#8e44ad','#16a085','#c0392b','#2980b9','#27ae60','#d35400','#7f8c8d','#2c3e50'];

$(document).ready(function () {
    // Fix mobile viewport height
    var vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', vh + 'px');
    $(window).on('resize', function () {
        var vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', vh + 'px');
    });

    loadConversations();

    // Auto-open conversation from URL param
    var urlParams = new URLSearchParams(window.location.search);
    var convParam = urlParams.get('conv');
    if (convParam) {
        var $item = $('.discussion-item[data-id="' + convParam + '"]');
        if ($item.length) {
            setTimeout(function () { $item.click(); }, 300);
        } else {
            // Wait for list to load then try again
            var wait = setInterval(function () {
                var $el = $('.discussion-item[data-id="' + convParam + '"]');
                if ($el.length) {
                    clearInterval(wait);
                    $el.click();
                }
            }, 200);
            setTimeout(function () { clearInterval(wait); }, 5000);
        }
    }

    // Tab switch
    $('.discussion-sidebar-tabs a').on('click', function () {
        var tab = $(this).data('tab');
        $('.discussion-sidebar-tabs a').removeClass('active');
        $(this).addClass('active');
        $('.discussion-list, .contact-list').removeClass('show');
        $('#tab-' + tab).addClass('show');

        if (tab === 'percakapan') {
            $('#sidebar-search').attr('placeholder', 'Cari percakapan...');
            loadConversations();
        } else {
            $('#sidebar-search').attr('placeholder', 'Cari kontak...');
            if ($('#contact-list-inner').children().length === 0) {
                loadContacts();
            }
        }
    });

    // Send message on button click / Enter. Shift+Enter = new line
    $('#btn-send').on('click', sendMessage);
    $('#msg-input').on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Infinite scroll contacts
    $('#tab-kontak').on('scroll', function () {
        if (!contactLoading && contactHasMore && $(this).scrollTop() + $(this).innerHeight() >= this.scrollHeight - 50) {
            loadContacts();
        }
    });

    // Search conversations / contacts
    var searchTimer;
    $('#sidebar-search').on('keyup', function () {
        var val = $(this).val().toLowerCase();
        if ($('#tab-percakapan').hasClass('show')) {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                $('#conv-list-inner .discussion-item').each(function () {
                    var name = $(this).find('.name').text().toLowerCase();
                    $(this).toggle(name.indexOf(val) !== -1);
                });
                $('#conv-empty').toggle($('#conv-list-inner .discussion-item:visible').length === 0);
            }, 150);
        } else {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                contactSearch = val;
                contactPage = 1;
                contactHasMore = true;
                $('#contact-list-inner').empty();
                $('#contact-loading').show();
                $('#contact-empty').hide();
                loadContacts();
            }, 300);
        }
    });
});

// ── Conversations ────────────────────────────────────────

function loadConversations() {
    $('#conv-loading').show();
    $('#conv-empty').hide();
    $('#conv-list-inner').empty();

    $.get('{{ route("discussion.conversations") }}')
        .done(function (data) {
            $('#conv-loading').hide();
            if (!data.length) {
                $('#conv-empty').show();
                return;
            }
            var html = '';
            $.each(data, function (i, conv) {
                html += renderConvItem(conv);
            });
            $('#conv-list-inner').html(html);

            // Load floating bubbles for unread conversations not currently active
            $.each(data, function (i, conv) {
                if (conv.unread > 0 && conv.id != activeConvId) {
                    showFloatingBubble(conv.id, conv.name, conv.last_message || 'Pesan baru', conv.other_user_id, conv.avatar, conv.initials);
                }
            });
        })
        .fail(function () {
            $('#conv-loading').hide();
        });
}

function renderConvItem(conv) {
    var colorIdx = conv.other_user_id ? conv.other_user_id % colors.length : 0;
    var avatarHtml = conv.avatar
        ? '<img src="' + conv.avatar + '" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">'
        : esc(conv.initials);
    var unreadBadge = conv.unread > 0 ? '<div class="badge-unread">' + conv.unread + '</div>' : '';
    var activeClass = activeConvId == conv.id ? 'active' : '';
    
    var preview = conv.last_message
        ? '<span style="color:#666;">' + esc(conv.last_sender) + ':</span> ' + esc(conv.last_message)
        : '<span style="color:#ccc;">Belum ada pesan</span>';
    return '<div class="discussion-item ' + activeClass + '" data-id="' + conv.id + '" data-other="' + (conv.other_user_id || '') + '" onclick="openConversation(' + conv.id + ',this)">' +
        '<div class="avatar" style="background:' + colors[colorIdx] + ';">' + avatarHtml + '</div>' +
        '<div class="info">' +
            '<div class="name">' + esc(conv.name) + '</div>' +
            '<div class="preview">' + preview + '</div>' +
        '</div>' +
        '<div class="time">' + (conv.last_time || '') + '</div>' +
        unreadBadge +
    '</div>';
}

// ── Contacts ─────────────────────────────────────────────

var contactPage = 1;
var contactLoading = false;
var contactHasMore = true;
var contactSearch = '';

function loadContacts() {
    if (contactLoading || !contactHasMore) return;
    contactLoading = true;
    $('#contact-loading').show();

    $.get('{{ route("discussion.contacts") }}', {
        page: contactPage,
        search: contactSearch
    }, function (res) {
        $('#contact-loading').hide();
        contactLoading = false;

        if (res.data.length === 0 && contactPage === 1) {
            $('#contact-empty').show();
            return;
        }

        contactHasMore = res.current_page < res.last_page;
        contactPage++;

        var html = '';
        $.each(res.data, function (i, user) {
            var color = colors[i % colors.length];
            var avatarHtml = user.avatar
                ? '<img src="' + user.avatar + '" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">'
                : '<span>' + user.initials + '</span>';
            html += '<div class="discussion-item contact-item" data-id="' + user.id + '" onclick="startConversation(' + user.id + ',this)">' +
                '<div class="avatar" style="background:' + color + ';">' + avatarHtml + '</div>' +
                '<div class="info">' +
                    '<div class="name">' + esc(user.name) + '</div>' +
                    '<div class="divisi">' + esc(user.division) + '</div>' +
                '</div>' +
            '</div>';
        });
        $('#contact-list-inner').append(html);
    }).fail(function () {
        $('#contact-loading').hide();
        contactLoading = false;
    });
}

// ── Open / Start Conversation ────────────────────────────

function openConversation(convId, el) {
    // Unsubscribe old channel
    if (echoChannel) {
        echoChannel.stopListening('.message.sent');
        echoChannel = null;
    }

    activeConvId = convId;
    convPage = 1;
    convHasMore = false;
    convLoading = false;
    searchActive = false;
    $('#msg-search').val('');
    $('#search-clear').hide();

    $('.discussion-item').removeClass('active');
    $(el).addClass('active');
    history.replaceState(null, '', '?conv=' + convId);

    // Mobile: show chat, hide sidebar
    if ($(window).width() < 768) {
        $('.discussion-sidebar').addClass('hide-mobile');
        $('.discussion-main').addClass('show-mobile');
    }

    $('#msg-container').html('<div class="empty"><i class="fa fa-spinner fa-spin"></i> Memuat pesan...</div>');
    $('#chat-input-area').hide();
    $('#chat-header-placeholder').hide();
    $('#chat-header-active').hide();

    $.get('{{ url("portal/discussion/conversations") }}/' + convId)
        .done(function (res) {
            var c = res.conversation;
            var colorIdx = c.other_user_id ? c.other_user_id % colors.length : 0;
            $('#chat-avatar').css('background', colors[colorIdx]).html(c.avatar
                ? '<img src="' + c.avatar + '" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">'
                : esc(c.initials));
            $('#chat-name').text(c.name);
            $('#chat-meta').text('');
            $('#chat-header-active').show();

            convHasMore = res.has_more;
            renderMessages(res.messages);
            initMsgScroll();
            $('#chat-input-area').show();
            $('#msg-input').focus();

            // Subscribe to real-time
            subscribeToConversation(convId);

            // Update unread badge
            var badge = $(el).find('.badge-unread');
            if (badge.length) badge.remove();
            // Hapus bubble floating untuk percakapan ini
            $('#chat-bubbles .floating-bubble[data-conv="' + convId + '"]').remove();
        })
        .fail(function () {
            $('#msg-container').html('<div class="empty"><i class="fa fa-exclamation-triangle" style="color:#e74c3c;"></i> Gagal memuat pesan</div>');
        });
}

function startConversation(userId, el) {
    $.post('{{ route("discussion.conversations.store") }}', {
        _token: '{{ csrf_token() }}',
        user_id: userId
    }, function (res) {
        // Switch to Percakapan tab
        $('.discussion-sidebar-tabs a[data-tab="percakapan"]').click();
        // Reload conversations and open the new one
        loadConversations();
        // Small delay to let the list render
        setTimeout(function () {
            var $item = $('.discussion-item[data-id="' + res.id + '"]');
            if ($item.length) {
                $item.click();
            } else {
                openConversation(res.id, null);
            }
        }, 300);
    }).fail(function (xhr) {
        if (xhr.responseJSON && xhr.responseJSON.error) {
            alert(xhr.responseJSON.error);
        } else {
            alert('Gagal memulai percakapan');
        }
    });
}

// ── Messages ─────────────────────────────────────────────

function cancelReply() {
    replyToId = null;
    $('#reply-preview').hide();
}

function sendMessage() {
    var body = $('#msg-input').val().trim();
    if (!body || !activeConvId) return;

    var payload = { _token: '{{ csrf_token() }}', body: body };
    if (replyToId) payload.reply_to_id = replyToId;

    $('#msg-input').val('');
    $('#btn-send').prop('disabled', true);

    $.post('{{ url("portal/discussion/conversations") }}/' + activeConvId + '/messages', payload, function (msg) {
        $('#btn-send').prop('disabled', false);
        cancelReply();
        appendMessage(msg);
        scrollToBottom();
        updateConvPreview(activeConvId, msg.body);
        // Hapus bubble floating untuk percakapan ini (read by reply)
        $('#chat-bubbles .floating-bubble[data-conv="' + activeConvId + '"]').remove();
    }).fail(function () {
        $('#btn-send').prop('disabled', false);
        alert('Gagal mengirim pesan');
    });
}

// ── Event handlers: chevron, reply, delete, reads ─────────

$(document).on('click', '.bubble-chevron', function (e) {
    e.stopPropagation();
    var $dd = $(this).closest('.bubble-wrap').find('.bubble-dropdown');
    $('.bubble-dropdown').not($dd).hide();
    $dd.toggle();
});

$(document).on('click', function (e) {
    if (!$(e.target).closest('.bubble-wrap, .popover').length) {
        $('.bubble-dropdown').hide();
        $('.msg-reads-info').popover('hide');
    }
});

$(document).on('click', '.msg-reply', function (e) {
    e.preventDefault();
    $('.bubble-dropdown').hide();
    replyToId = $(this).data('id');
    $('#reply-sender').text($(this).data('sender'));
    $('#reply-body').text(($(this).data('body') || '').substring(0, 80));
    $('#reply-preview').css('display', 'flex');
    $('#msg-input').focus();
});

$(document).on('click', '.msg-delete', function (e) {
    e.preventDefault();
    $('.bubble-dropdown').hide();
    var id = $(this).data('id');
    if (!confirm('Hapus pesan ini?')) return;
    $.ajax({
        url: '{{ url("portal/discussion/messages") }}/' + id,
        type: 'DELETE',
        data: { _token: '{{ csrf_token() }}' }
    }).done(function () {
        openConversation(activeConvId, $('.discussion-item[data-id="' + activeConvId + '"]'));
    });
});

$(document).on('click', '.msg-reads-info', function (e) {
    e.preventDefault();
    var reads = $(this).data('reads-data') || [];
    if (!reads.length) return;
    var html = reads.map(function (r) {
        return '<div style="padding:4px 0;border-bottom:1px solid #f0f0f0;font-size:12px;"><i class="fa fa-eye text-info"></i> <strong>' + esc(r.name) + '</strong><span style="float:right;color:#aaa;font-size:11px;">' + (r.read_at || '') + '</span></div>';
    }).join('');
    var $btn = $(this);
    if ($btn.data('bs.popover')) { $btn.popover('toggle'); return; }
    $btn.popover({ html: true, content: html, placement: 'top', trigger: 'manual', container: 'body', title: 'Dilihat oleh' });
    $btn.popover('show');
});

$(document).on('click', '#cancel-reply', function () {
    cancelReply();
});

function renderMessages(messages) {
    var $container = $('#msg-container');
    $container.empty();

    if (!messages.length) {
        $container.html('<div class="empty"><i class="fa fa-comments"></i> Belum ada pesan. Mulai percakapan!</div>');
        return;
    }

    var prevDate = '';
    $.each(messages, function (i, m) {
        prevDate = appendDateSeparator($container, m.created_at, prevDate);
        var $el = $(buildMsgHtml(m));
        if (m.reads && m.reads.length) {
            $el.find('.msg-reads-info').data('reads-data', m.reads);
        }
    if (m.action_request) {
        $el.find('.bubble-wrap > div:last-child').append(buildActionReply(m));
        $el.attr('data-action-data', JSON.stringify(m.action_request));
    }
    $container.append($el);
    });
    scrollToBottom();
}

function appendMessage(msg) {
    var $container = $('#msg-container');
    var prevDate = '';
    var lastDateEl = $container.find('.date-separator:last');
    if (lastDateEl.length) {
        prevDate = lastDateEl.data('date');
    }
    appendDateSeparator($container, msg.created_at, prevDate);
    var $el = $(buildMsgHtml(msg));
    if (msg.reads && msg.reads.length) {
        $el.find('.msg-reads-info').data('reads-data', msg.reads);
    }
    if (msg.action_request) {
        $el.find('.bubble-wrap > div:last-child').append(buildActionReply(msg));
        $el.attr('data-action-data', JSON.stringify(msg.action_request));
    }
    $container.append($el);
}

function buildActionReply(m) {
    if (!m.action_request) return '';
    var ar = m.action_request;
    var notes = (ar.payload && ar.payload.notes) || '';
    var preview = notes.length > 70 ? notes.substring(0, 70) + '...' : notes;
    if (ar.status === 'pending') {
        if (ar.can_resolve && ar.buttons && ar.buttons.length) {
            var btnHtml = '';
            $.each(ar.buttons, function (j, b) {
                btnHtml += '<button type="button" class="btn btn-' + b.style + ' btn-xs btn-resolve-action" data-action-id="' + ar.id + '" data-response="' + b.key + '" style="margin:2px;min-width:70px;font-size:12px;">' + esc(b.label) + '</button>';
            });
            return '<div style="border-left:3px solid #f39c12;background:#fef9e7;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;" data-requester="' + esc(ar.requester_name || 'User') + '">' +
                '<div style="font-weight:700;color:#e67e22;margin-bottom:2px;">⚡ Aksi dari ' + esc(ar.requester_name || 'User') + '</div>' +
                '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(preview) + '</div>' +
                '<div style="display:flex;gap:6px;margin-top:6px;">' + btnHtml + '</div>' +
                '</div>';
        }
        return '<div style="border-left:3px solid #f39c12;background:#fef9e7;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;" data-requester="' + esc(ar.requester_name || 'User') + '">' +
            '<div style="font-weight:700;color:#e67e22;margin-bottom:2px;">⚡ Menunggu konfirmasi</div>' +
            '<div style="font-size:11px;font-style:italic;opacity:0.8;">' + esc(preview) + '</div>' +
            '</div>';
    }
    if (ar.status === 'approved') {
        var ketApproved = ar.payload && ar.payload.keterangan;
        return '<div style="border-left:3px solid #27ae60;background:#eafaf1;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
            '<div style="font-weight:700;color:#27ae60;margin-bottom:2px;">✅ Ada</div>' +
            '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(preview) + '</div>' +
            (ketApproved ? '<div style="font-size:10px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + esc(ketApproved) + '</div>' : '') +
            (ar.resolved_by_name ? '<div style="font-size:10px;color:#666;margin-top:2px;">oleh ' + esc(ar.resolved_by_name) + '</div>' : '') +
            '</div>';
    }
    if (ar.status === 'rejected') {
        var fnAction = ar.payload && ar.payload.function_action;
        var isPrSubmitted = ar.payload && ar.payload.pr_submitted;
        var ketRejected = ar.payload && ar.payload.keterangan;
        var arBtn = '';
        if (isPrSubmitted) {
            arBtn = '<div style="margin-top:4px;font-size:10px;color:#27ae60;"><i class="fa fa-check-circle"></i> Sudah diajukan (PR: ' + esc(ar.payload.pr_number || '') + ')</div>';
        } else if (fnAction && ChatAction.exists(fnAction)) {
            arBtn = '<div style="margin-top:5px;"><button type="button" class="btn btn-warning btn-xs btn-chat-action" data-action-id="' + ar.id + '"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian</button></div>';
        }
        return '<div style="border-left:3px solid #e74c3c;background:#fdedec;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
            '<div style="font-weight:700;color:#e74c3c;margin-bottom:2px;">❌ Tidak Ada</div>' +
            '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(preview) + '</div>' +
            (ketRejected ? '<div style="font-size:10px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + esc(ketRejected) + '</div>' : '') +
            (ar.resolved_by_name ? '<div style="font-size:10px;color:#666;margin-top:2px;">oleh ' + esc(ar.resolved_by_name) + '</div>' : '') +
            arBtn +
            '</div>';
    }
    return '<div style="border-left:3px solid #ccc;background:#f5f5f5;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
        '<div style="font-weight:700;color:#999;margin-bottom:2px;">🚫 Dibatalkan</div>' +
        '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(preview) + '</div>' +
        '</div>';
}

$(document).on('click', '.btn-resolve-action', function () {
    var btn = $(this);
    var actionId = btn.data('action-id');
    var response = btn.data('response');
    var $origMsg = btn.closest('.msg');
    var origMsgId = $origMsg.data('id');
    var $actionBlock = $origMsg.find('.bubble-wrap > div:last-child > div[style*="border-left"]');
    var requesterName = $actionBlock.data('requester') || 'User';

    openKonfirmasiKeterangan(actionId, response, function (resActionId, resResponse, keterangan) {
        btn.closest('.msg').find('.btn-resolve-action').remove();

        var label = resResponse === 'available' ? '✅ Ada' : '❌ Tidak Ada';
        var nowStr = '{{ now()->format("d/m/Y H:i") }}';
        var body = 'Status: ' + label + '\nDikonfirmasi oleh: {{ auth()->user()->name }}';
        if (keterangan && keterangan !== '') {
            body += '\nKeterangan: ' + keterangan;
        }
        var msgObj = {
            id: 'optimistic-' + Date.now(),
            body: body,
            created_at: nowStr,
            is_mine: true,
            sender: { id: {{ auth()->id() }}, name: '{{ auth()->user()->name }}' },
            reply_to: origMsgId ? { id: origMsgId, body: '', sender: requesterName } : null,
            reads: [],
        };
        appendMessage(msgObj);
        scrollToBottom();

        if ($actionBlock.length) {
            var preview = $actionBlock.find('div:nth-child(2)').text();
            var fnAction = null;
            try {
                var ad = JSON.parse($origMsg.attr('data-action-data') || 'null');
                if (ad && ad.payload) fnAction = ad.payload.function_action;
            } catch (e) {}
            var arBtn = (resResponse === 'unavailable' && fnAction && ChatAction.exists(fnAction))
                ? '<div style="margin-top:5px;"><button type="button" class="btn btn-warning btn-xs btn-chat-action" data-action-id="' + resActionId + '"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian</button></div>'
                : '';
            var ketHtml = (keterangan && keterangan !== '')
                ? '<div style="font-size:10px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + esc(keterangan) + '</div>'
                : '';
            var newBlock = '<div style="border-left:3px solid ' + (resResponse === 'available' ? '#27ae60' : '#e74c3c') + ';background:' + (resResponse === 'available' ? '#eafaf1' : '#fdedec') + ';padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
                '<div style="font-weight:700;color:' + (resResponse === 'available' ? '#27ae60' : '#e74c3c') + ';margin-bottom:2px;">' + label + '</div>' +
                '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + preview + '</div>' +
                '<div style="font-size:10px;color:#666;margin-top:2px;">oleh {{ auth()->user()->name }}</div>' +
                ketHtml +
                arBtn +
                '</div>';
            $actionBlock.replaceWith(newBlock);
        }
    });
});

function appendDateSeparator($container, createdAt, prevDate) {
    var sep = buildDateSeparator(prevDate, createdAt);
    if (sep) {
        $container.append(sep);
        return createdAt.split(' ')[0];
    }
    return prevDate;
}

function buildMsgHtml(m) {
    var isMine = m.is_mine;
    var parts = m.created_at.split(' ');
    var msgTime = parts[1] || m.created_at;

    var replyHtml = '';
    if (m.reply_to) {
        replyHtml = '<div style="background:' + (isMine ? 'rgba(0,0,0,0.1)' : 'rgba(0,0,0,0.06)') + ';border-left:3px solid #128c7e;padding:5px 8px;border-radius:4px;margin-bottom:6px;font-size:11px;cursor:pointer;" onclick="var el=document.querySelector(\'.chat-msg[data-id=\\\'' + m.reply_to.id + '\\\']\');if(el)el.scrollIntoView({behavior:\'smooth\'})"><div style="font-weight:700;color:#128c7e;margin-bottom:2px;">' + esc(m.reply_to.sender) + '</div><div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc((m.reply_to.body||'').substring(0,60)) + ((m.reply_to.body||'').length>60?'...':'') + '</div></div>';
    }

    var reads = m.reads || [];
    var readIcon = '';
    if (isMine) {
        var dbl = reads.length > 1;
        readIcon = '<span class="msg-reads-info" data-id="' + m.id + '" style="cursor:pointer;margin-left:3px;vertical-align:middle;" title="' + reads.length + ' orang membaca">'
            + '<svg width="15" height="10" viewBox="0 0 18 12"><polyline points="17,1 7,11 1,5" fill="none" stroke="' + (dbl?'#53bdeb':'rgba(0,0,0,0.35)') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' + (dbl?'<polyline points="13,1 7,7" fill="none" stroke="#53bdeb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>':'') + '</svg>'
            + '</span>';
    }

    var replyBtn = '<a href="#" class="msg-reply" data-id="' + m.id + '" data-body="' + esc(m.body) + '" data-sender="' + esc(isMine?'Saya':m.sender.name) + '"><i class="fa fa-reply"></i> Balas</a>';
    var deleteBtn = isMine ? '<a href="#" class="msg-delete" data-id="' + m.id + '" style="color:#e74c3c;"><i class="fa fa-trash"></i> Hapus</a>' : '';
    var actionBar = '<button class="bubble-chevron" title="Opsi"><i class="fa fa-ellipsis-v"></i></button>'
        + '<div class="bubble-dropdown" style="display:none;right:0;">'
        + replyBtn + deleteBtn
        + '</div>';
    var nameHtml = !isMine ? '<div style="font-size:12px;font-weight:700;color:#128c7e;margin-bottom:3px;">' + esc(m.sender.name) + '</div>' : '';
    var footer = '<div style="display:flex;align-items:center;justify-content:flex-end;gap:3px;margin-top:6px;float:right;clear:both;padding-left:8px;">'
        + '<span style="font-size:11px;color:' + (isMine?'rgba(0,0,0,0.45)':'#999') + ';">' + msgTime + '</span>'
        + readIcon + '</div>';
    var bubbleBg = isMine ? '#dcf8c6' : '#fff';

    return '<div class="chat-msg msg ' + (isMine ? 'outgoing' : 'incoming') + '" data-id="' + m.id + '" style="display:flex;justify-content:' + (isMine?'flex-end':'flex-start') + ';margin-bottom:2px;padding:1px ' + (isMine?'8px 1px 50px':'50px 1px 1px 8px') + ';">' +
        '<div class="bubble-wrap" style="position:relative;max-width:75%;">' +
            actionBar +
            '<div style="background:' + bubbleBg + ';border-radius:' + (isMine?'8px 0 8px 8px':'0 8px 8px 8px') + ';padding:6px 9px 4px;box-shadow:0 1px 2px rgba(0,0,0,0.12);word-break:break-word;">' +
                nameHtml + replyHtml +
                '<div style="font-size:13.5px;line-height:1.45;">' + formatMsg(m.body) + '</div>' +
                footer +
            '</div>' +
        '</div>' +
    '</div>';
}

// ── Real-time (Echo) ─────────────────────────────────────

function subscribeToConversation(convId) {
    if (!window.Echo) return;

    if (echoChannel) {
        echoChannel.stopListening('.message.sent');
    }

    echoChannel = Echo.private('conversation.' + convId);
    echoChannel.listen('.message.sent', function (e) {
        // Only append if it's not our own message
        if (e.sender_id !== undefined && e.sender_id != {{ auth()->id() }}) {
            var formatted = {
                id: e.id,
                body: e.body,
                created_at: e.created_at || formatServerDate(new Date().toISOString()),
                is_mine: false,
                sender: { id: e.sender_id, name: e.sender_name || 'User' },
                reply_to: e.reply_to ? { id: e.reply_to.id, body: e.reply_to.body, sender: e.reply_to.sender?.name || '-' } : null,
                reads: [],
                action_request: e.action_request || null,
            };

            if (activeConvId == (e.conversation_id)) {
                appendMessage(formatted);
                scrollToBottom();
                $.post('{{ url("portal/discussion/conversations") }}/' + activeConvId + '/read', {
                    _token: '{{ csrf_token() }}'
                });
            } else {
                showNotificationToast(e.sender_name || 'Pesan baru', e.body);
                playNotificationSound();
                var initials = (e.sender_name || '?').charAt(0).toUpperCase();
                showFloatingBubble(e.conversation_id, e.sender_name || 'User', e.body, e.sender_id, e.sender_avatar, initials);
            }

            refreshConversationSidebar();
        }
    });
}

function refreshConversationSidebar() {
    $.get('{{ route("discussion.conversations") }}')
        .done(function (data) {
            var html = '';
            $.each(data, function (i, conv) {
                html += renderConvItem(conv);
            });
            $('#conv-list-inner').html(html);

            // Refresh unread bubbles
            $.each(data, function (i, conv) {
                if (conv.unread > 0 && conv.id != activeConvId) {
                    showFloatingBubble(conv.id, conv.name, conv.last_message || 'Pesan baru', conv.other_user_id, conv.avatar, conv.initials);
                }
            });
        });
}

// ── Notification Toast ──────────────────────────────────

function showNotificationToast(title, body) {
    $('#toast-title').text(title);
    $('#toast-body').text(body.length > 100 ? body.substring(0, 100) + '...' : body);
    $('#discussion-toast').fadeIn(200);

    clearTimeout(window._toastTimer);
    window._toastTimer = setTimeout(function () {
        $('#discussion-toast').fadeOut(300);
    }, 4000);
}

function playNotificationSound() {
    var audio = document.getElementById('notif-sound');
    if (audio) {
        audio.currentTime = 0;
        audio.play().catch(function () {});
    }
}

// ── Floating Bubbles ─────────────────────────────────────

function showFloatingBubble(convId, senderName, body, otherUserId, avatar, initials) {
    var $existing = $('#chat-bubbles .floating-bubble[data-conv="' + convId + '"]');
    if ($existing.length) {
        $existing.find('.tt-preview').text((body||'').length > 50 ? body.substring(0,50)+'...' : body);
        $existing.find('.tt-name').text(senderName);
        return;
    }
    var colorIdx = otherUserId ? otherUserId % colors.length : 0;
    var init2 = initials || (senderName||'?').charAt(0).toUpperCase();
    var avatarHtml = avatar ? '<img src="' + avatar + '">' : esc(init2);
    var preview = (body||'').substring(0,50) + ((body||'').length > 50 ? '...' : '');
    var $bubble = $(
        '<div class="floating-bubble" data-conv="' + convId + '">' +
        '<button class="bub-close">&times;</button>' +
        '<div class="bub-avatar" style="background:' + colors[colorIdx] + ';">' + avatarHtml + '</div>' +
        '<div class="bub-tooltip"><div class="tt-name">' + esc(senderName) + '</div><div class="tt-preview">' + esc(preview) + '</div></div>' +
        '</div>'
    );
    $bubble.on('click', function () {
        var $item = $('.discussion-item[data-id="' + convId + '"]');
        openConversation(convId, $item.length ? $item : null);
        if ($(window).width() < 768) {
            $('.discussion-sidebar').removeClass('hide-mobile');
            $('.discussion-main').removeClass('show-mobile');
        }
    });
    $bubble.find('.bub-close').on('click', function (e) { e.stopPropagation(); $bubble.remove(); });
    $('#chat-bubbles').append($bubble);
}

// ── Helpers ──────────────────────────────────────────────

function updateConvPreview(convId, body) {
    var $item = $('.discussion-item[data-id="' + convId + '"]');
    if ($item.length) {
        $item.find('.preview').html('<span style="color:#666;">Anda:</span> ' + esc(body.substring(0,60)));
        $item.find('.time').text('Baru saja');
        // Move to top
        var $parent = $item.parent();
        $item.prependTo($parent);
    }
}

function scrollToBottom() {
    var $container = $('#msg-container');
    $container.scrollTop($container[0].scrollHeight);
    $('#scroll-bottom-btn').hide();
}

function initMsgScroll() {
    var $container = $('#msg-container');
    $container.off('scroll.msg');
    $container.on('scroll.msg', function () {
        var atBottom = $container.scrollTop() + $container.innerHeight() >= $container[0].scrollHeight - 60;
        if (atBottom) {
            $('#scroll-bottom-btn').hide();
        } else {
            $('#scroll-bottom-btn').css('display', 'flex');
        }

        // Load more when scrolled to top
        if ($container.scrollTop() < 50 && convHasMore && !convLoading) {
            loadMoreMessages();
        }
    });
}

function loadMoreMessages() {
    if (convLoading || !convHasMore || !activeConvId) return;
    convLoading = true;
    convPage++;

    $.get('{{ url("portal/discussion/conversations") }}/' + activeConvId, {
        page: convPage,
        per_page: 20
    }, function (res) {
        convHasMore = res.has_more;
        convLoading = false;

        if (!res.messages.length) return;

        var $container = $('#msg-container');
        var scrollTopBefore = $container.scrollTop();
        var existingIds = {};
        $container.find('.chat-msg').each(function () { existingIds[$(this).data('id')] = true; });

        // Prepend messages (skip duplicates)
        var prevDate = '';
        var html = '';
        $.each(res.messages, function (i, m) {
            if (existingIds[m.id]) return;
            var sep = buildDateSeparator(prevDate, m.created_at);
            if (sep) {
                html += sep;
                prevDate = m.created_at.split(' ')[0];
            }
            html += buildMsgHtml(m);
        });

        $container.prepend(html);

        // Store reads data
        $.each(res.messages, function (i, m) {
            if (m.reads && m.reads.length) {
                $container.find('.chat-msg[data-id="' + m.id + '"] .msg-reads-info').data('reads-data', m.reads);
            }
        });

        // Scroll to keep position after prepend
        var $firstOld = $container.find('.chat-msg:first');
        if ($firstOld.length) {
            $container.scrollTop($container.scrollTop() + $firstOld.outerHeight() * 2);
        }
    }).fail(function () {
        convLoading = false;
        convPage--;
    });
}

function buildDateSeparator(currentPrev, createdAt) {
    var parts = createdAt.split(' ');
    var msgDate = parts[0];
    if (msgDate !== currentPrev) {
        var displayDate = msgDate === getTodayDate() ? 'Hari ini' : (msgDate === getYesterdayDate() ? 'Kemarin' : msgDate);
        return '<div class="date-separator" data-date="' + msgDate + '" style="text-align:center;margin:12px 0 8px;"><span style="background:rgba(0,0,0,0.12);color:#555;font-size:11px;padding:3px 12px;border-radius:20px;">' + displayDate + '</span></div>';
    }
    return '';
}

// ── Search Messages ───────────────────────────────────────

var searchTimer;
$('#msg-search').on('keyup', function () {
    var val = $(this).val().trim();
    $('#search-clear').toggle(val.length > 0);

    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
        if (val) {
            searchMessages(val);
        } else {
            clearSearch();
        }
    }, 400);
});

$('#search-clear').on('click', function () {
    clearSearch();
    $('#msg-search').val('');
    $('#msg-input').focus();
});

function clearSearch() {
    searchActive = false;
    if (activeConvId) {
        openConversation(activeConvId, $('.discussion-item.active'));
    }
}

function searchMessages(query) {
    if (!activeConvId) return;
    searchActive = true;

    $('#msg-container').html('<div class="empty"><i class="fa fa-spinner fa-spin"></i> Mencari...</div>');

    $.get('{{ url("portal/discussion/conversations") }}/' + activeConvId + '/search', { q: query })
        .done(function (res) {
            var $container = $('#msg-container');
            $container.empty();

            if (!res.messages.length) {
                $container.html('<div class="empty"><i class="fa fa-search" style="color:#ccc;font-size:36px;display:block;margin-bottom:8px;"></i> Tidak ditemukan</div>');
                return;
            }

            var prevDate = '';
            $.each(res.messages, function (i, m) {
                var sep = buildDateSeparator(prevDate, m.created_at);
                if (sep) {
                    $container.append(sep);
                    prevDate = m.created_at.split(' ')[0];
                }
                var $el = $(buildMsgHtml(m));
                // Highlight match in body
                var $bodyDiv = $el.find('.bubble-wrap > div > div:last');
                var orig = $bodyDiv.text();
                var idx = orig.toLowerCase().indexOf(query.toLowerCase());
                if (idx !== -1) {
                    var before = orig.substring(0, idx);
                    var matched = orig.substring(idx, idx + query.length);
                    var after = orig.substring(idx + query.length);
                    $bodyDiv.html(esc(before) + '<span class="msg-highlight" style="background:#fff3b0;border-radius:2px;padding:0 1px;">' + esc(matched) + '</span>' + esc(after));
                }
                if (m.reads && m.reads.length) {
                    $el.find('.msg-reads-info').data('reads-data', m.reads);
                }
                $container.append($el);
            });

            scrollToBottom();
        })
        .fail(function () {
            $('#msg-container').html('<div class="empty"><i class="fa fa-exclamation-triangle" style="color:#e74c3c;"></i> Gagal mencari</div>');
        });
}

function showSidebar() {
    $('.discussion-sidebar').removeClass('hide-mobile');
    $('.discussion-main').removeClass('show-mobile');
}

function esc(text) {
    return $('<span>').text(text || '').html();
}

function formatMsg(text) {
    var html = esc(text);
    html = html.replace(/\*(.+?)\*/g, '<b>$1</b>');
    html = html.replace(/\n/g, '<br>');
    return html;
}

function getTodayDate() {
    var d = new Date();
    return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear();
}

function getYesterdayDate() {
    var d = new Date();
    d.setDate(d.getDate() - 1);
    return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear();
}

function pad(n) { return n < 10 ? '0' + n : '' + n; }

function formatServerDate(dateStr) {
    if (!dateStr) return '';
    var d = new Date(dateStr);
    return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
}
</script>
@endpush
