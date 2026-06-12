let notifSound = null;

window.initNotifSound = function () {
    try {
        notifSound = new Audio('/assets/sound/notif.mp3');
        notifSound.volume = 0.5;

        var unlock = function () {
            if (!notifSound) return;
            notifSound.play().then(function () {
                notifSound.pause();
                notifSound.currentTime = 0;
            }).catch(function () {});
            document.removeEventListener('click', unlock);
            document.removeEventListener('touchstart', unlock);
            document.removeEventListener('keydown', unlock);
        };
        document.addEventListener('click', unlock);
        document.addEventListener('touchstart', unlock);
        document.addEventListener('keydown', unlock);
    } catch (e) {}
};

function playNotifSound() {
    try {
        if (!notifSound) {
            notifSound = new Audio('/assets/sound/notif.mp3');
            notifSound.volume = 0.5;
        }
        notifSound.currentTime = 0;
        notifSound.play().catch(function () {});
    } catch (e) {}
}

window.showNotification = function (opts) {
    if (!opts) opts = {};
    var title = opts.title || 'Notifikasi';
    var message = opts.message || '';
    var type = opts.type || 'info';
    var redirectUrl = opts.redirect_url || null;
    var playSound = opts.sound !== false;

    if (playSound) playNotifSound();

    var colors = {
        info: { bg: '#3498db', icon: 'fa-info-circle' },
        success: { bg: '#27ae60', icon: 'fa-check-circle' },
        warning: { bg: '#f39c12', icon: 'fa-exclamation-triangle' },
        danger: { bg: '#e74c3c', icon: 'fa-times-circle' },
        primary: { bg: '#337ab7', icon: 'fa-bell' },
    };
    var c = colors[type] || colors.info;
    var color = c.bg;
    var icon = opts.icon || c.icon;

    var toastId = 'notif-toast-' + Date.now();
    var html =
        '<div id="' + toastId + '" style="position:fixed;top:20px;right:20px;z-index:99999;min-width:320px;max-width:420px;background:#fff;border-radius:8px;box-shadow:0 6px 25px rgba(0,0,0,0.18);overflow:hidden;cursor:pointer;animation:notifSlideIn 0.35s ease;font-family:Arial,sans-serif;">' +
            '<div style="display:flex;align-items:stretch;">' +
                '<div style="width:6px;background:' + color + ';flex-shrink:0;"></div>' +
                '<div style="flex:1;padding:14px 16px;">' +
                    '<div style="display:flex;align-items:flex-start;gap:12px;">' +
                        '<i class="fa ' + icon + '" style="font-size:20px;color:' + color + ';margin-top:2px;"></i>' +
                        '<div style="flex:1;min-width:0;">' +
                            '<div style="font-weight:700;font-size:14px;color:#333;margin-bottom:4px;">' + title + '</div>' +
                            (message ? '<div style="font-size:13px;color:#666;line-height:1.4;">' + message + '</div>' : '') +
                        '</div>' +
                        '<button onclick="closeNotif(\'' + toastId + '\')" style="background:none;border:none;font-size:16px;color:#999;cursor:pointer;padding:0;line-height:1;">&times;</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>';

    $('body').append(html);

    var $toast = $('#' + toastId);

    if (redirectUrl) {
        $toast.on('click', function (e) {
            if ($(e.target).is('button')) return;
            closeNotif(toastId);
            window.location.href = redirectUrl;
        });
    }

    setTimeout(function () {
        closeNotif(toastId);
    }, 8000);
};

window.closeNotif = function (id) {
    var $el = $('#' + id);
    if ($el.length) {
        $el.css('animation', 'notifFadeOut 0.3s ease');
        setTimeout(function () { $el.remove(); }, 300);
    }
};

var styleSheet = document.createElement('style');
styleSheet.textContent =
    '@keyframes notifSlideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }' +
    '@keyframes notifFadeOut { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(100%); } }';
document.head.appendChild(styleSheet);
