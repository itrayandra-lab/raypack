(function (global) {
    'use strict';

    var API_URL = 'https://api.qrserver.com/v1/create-qr-code/';

    var DEFAULTS = {
        size: 500,
        ecc: 'M',
        margin: null,
        qzone: null,
        colorDark: null,
        colorLight: null,
        logo: '/assets/logo.png',
        logoRatio: 0.35,
        base64: false,
        width: 110,
        height: null
    };

    function mergeOptions(options) {
        var result = {};
        var key;

        for (key in DEFAULTS) {
            if (Object.prototype.hasOwnProperty.call(DEFAULTS, key)) {
                result[key] = DEFAULTS[key];
            }
        }

        if (options) {
            for (key in options) {
                if (Object.prototype.hasOwnProperty.call(options, key) && options[key] !== null && options[key] !== undefined) {
                    result[key] = options[key];
                }
            }
        }

        return result;
    }

    function imageUrl(data, options) {
        var o = mergeOptions(options);
        var size = Math.max(50, Math.min(1000, parseInt(o.size, 10) || 500));
        var ecc = String(o.ecc).toUpperCase();
        var params = [
            'size=' + size + 'x' + size,
            'ecc=' + (['L', 'M', 'Q', 'H'].indexOf(ecc) >= 0 ? ecc : 'M'),
            'data=' + encodeURIComponent(data)
        ];

        if (o.margin !== null) {
            params.push('margin=' + o.margin);
        }
        if (o.qzone !== null) {
            params.push('qzone=' + o.qzone);
        }
        if (o.colorDark) {
            params.push('color=' + String(o.colorDark).replace('#', ''));
        }
        if (o.colorLight) {
            params.push('bgcolor=' + String(o.colorLight).replace('#', ''));
        }

        return API_URL + '?' + params.join('&');
    }

    function render(target, data, options) {
        var el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el) {
            return null;
        }

        var o = mergeOptions(options);
        var width = parseInt(o.width, 10) || 110;
        var height = parseInt(o.height, 10) || width;

        el.innerHTML = '';
        el.style.position = 'relative';
        el.style.display = el.style.display || 'inline-block';

        var qr = document.createElement('img');
        qr.alt = 'QR Code';
        qr.width = width;
        qr.height = height;

        if (o.base64) {
            dataUri(data, options, function (uri) {
                qr.src = uri || imageUrl(data, options);
            });
        } else {
            qr.src = imageUrl(data, options);
        }

        el.appendChild(qr);

        if (!o.base64 && o.logo !== false && o.logo) {
            var badge = document.createElement('img');
            var logoWidth = width * o.logoRatio;
            badge.src = o.logo;
            badge.alt = '';
            badge.style.position = 'absolute';
            badge.style.width = logoWidth + 'px';
            badge.style.top = '50%';
            badge.style.left = '50%';
            badge.style.transform = 'translate(-50%, -50%)';
            badge.style.background = '#fff';
            badge.style.padding = '2px';
            badge.style.borderRadius = '3px';
            el.appendChild(badge);
        }

        return el;
    }

    function dataUri(data, options, callback) {
        var o = mergeOptions(options);
        var done = callback || function () {};
        var canvas = document.createElement('canvas');
        var ctx = canvas.getContext('2d');
        var qr = new Image();
        qr.crossOrigin = 'anonymous';

        qr.onload = function () {
            canvas.width = qr.naturalWidth || qr.width;
            canvas.height = qr.naturalHeight || qr.height;
            ctx.drawImage(qr, 0, 0, canvas.width, canvas.height);

            function finish() {
                try {
                    done(canvas.toDataURL('image/png'));
                } catch (e) {
                    done(null);
                }
            }

            if (o.logo === false || !o.logo) {
                finish();
                return;
            }

            var logo = new Image();
            logo.crossOrigin = 'anonymous';
            logo.onload = function () {
                var logoWidth = canvas.width * o.logoRatio;
                var logoHeight = logoWidth * (logo.naturalHeight / logo.naturalWidth);
                var x = (canvas.width - logoWidth) / 2;
                var y = (canvas.height - logoHeight) / 2;
                ctx.fillStyle = '#fff';
                ctx.fillRect(x - 6, y - 6, logoWidth + 12, logoHeight + 12);
                ctx.drawImage(logo, x, y, logoWidth, logoHeight);
                finish();
            };
            logo.onerror = finish;
            logo.src = o.logo;
        };

        qr.onerror = function () {
            done(null);
        };
        qr.src = imageUrl(data, options);
    }

    global.QrHelper = {
        imageUrl: imageUrl,
        render: render,
        dataUri: dataUri
    };
})(typeof window !== 'undefined' ? window : this);
