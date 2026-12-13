// Decoración navideña de ELISA: nieve, luces y gorro en el logo.
(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var STORAGE_KEY = 'elisa-nieve';
    var BULB_COLORS = ['#FF4D4D', '#FFC53D', '#3FD06B', '#38B6FF', '#FF8A3D', '#C77DFF'];

    var HAT_SVG =
        '<svg viewBox="0 0 64 56" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
        '<path d="M8 44 C14 22 30 6 50 8 C44 14 46 26 52 40 Z" fill="#C8302F"/>' +
        '<path d="M8 44 C14 22 30 6 50 8 C42 12 38 20 36 30 Z" fill="#E04342"/>' +
        '<rect x="2" y="38" width="56" height="13" rx="6.5" fill="#FFFFFF"/>' +
        '<rect x="2" y="38" width="56" height="5" rx="2.5" fill="#EEF4F5"/>' +
        '<circle cx="52" cy="9" r="7" fill="#FFFFFF"/>' +
        '</svg>';

    function addHat(img) {
        if (!img || img.dataset.xmasHat) return;
        img.dataset.xmasHat = '1';
        var wrap = document.createElement('span');
        wrap.className = 'ug-xmas-hat-wrap';
        img.parentNode.insertBefore(wrap, img);
        wrap.appendChild(img);
        var hat = document.createElement('span');
        hat.className = 'ug-xmas-hat';
        hat.innerHTML = HAT_SVG;
        wrap.appendChild(hat);
    }

    function addLights(container) {
        if (!container || container.querySelector('.ug-xmas-lights')) return;
        var width = 1400, spacing = 56, sag = 16, top = 4, svg = '';
        var defs = '<defs>' +
            '<filter id="ugx-glow" x="-150%" y="-150%" width="400%" height="400%"><feGaussianBlur stdDeviation="5"/></filter>' +
            '<linearGradient id="ugx-cap" x1="0" x2="1"><stop offset="0" stop-color="#6B6F72"/><stop offset=".45" stop-color="#E4E7E9"/><stop offset="1" stop-color="#5A5E61"/></linearGradient>';
        BULB_COLORS.forEach(function (color, index) {
            defs += '<radialGradient id="ugx-b' + index + '" cx=".38" cy=".3" r=".85">' +
                '<stop offset="0" stop-color="#FFFFFF" stop-opacity=".95"/>' +
                '<stop offset=".28" stop-color="' + color + '"/>' +
                '<stop offset="1" stop-color="' + shade(color, -0.35) + '"/></radialGradient>';
        });
        defs += '</defs>';

        // Cable con caída entre postes y bombillos colgando en el punto más bajo de cada tramo.
        var wire = 'M0 ' + top;
        for (var x = spacing; x <= width; x += spacing) {
            wire += ' Q' + (x - spacing / 2) + ' ' + (top + sag * 2) + ' ' + x + ' ' + top;
        }
        svg += '<path d="' + wire + '" fill="none" stroke="#173B33" stroke-width="2.2" stroke-linecap="round"/>';
        svg += '<path d="' + wire + '" fill="none" stroke="#2F6B5A" stroke-width="1" stroke-dasharray="3 3" opacity=".8"/>';

        var i = 0;
        for (var bx = spacing / 2; bx < width; bx += spacing, i++) {
            var ci = i % BULB_COLORS.length;
            var color = BULB_COLORS[ci];
            var by = top + sag; // punto más bajo de la curva
            var tilt = (i % 2 === 0 ? -8 : 8);
            svg += '<g class="bulb" transform="translate(' + bx + ' ' + by + ') rotate(' + tilt + ')">' +
                '<ellipse class="halo" cx="0" cy="17" rx="11" ry="13" fill="' + color + '" filter="url(#ugx-glow)"/>' +
                '<rect x="-3.6" y="0" width="7.2" height="7" rx="1.6" fill="url(#ugx-cap)"/>' +
                '<path d="M0 6.5 C7.5 9 8.6 17 6.4 23 C5 27.5 2.2 30.5 0 31.5 C-2.2 30.5 -5 27.5 -6.4 23 C-8.6 17 -7.5 9 0 6.5 Z" fill="url(#ugx-b' + ci + ')"/>' +
                '<ellipse cx="-2.6" cy="14" rx="1.6" ry="4.2" fill="#FFFFFF" opacity=".75" transform="rotate(14 -2.6 14)"/>' +
                '</g>';
        }

        var div = document.createElement('div');
        div.className = 'ug-xmas-lights';
        div.setAttribute('aria-hidden', 'true');
        div.innerHTML = '<svg viewBox="0 0 ' + width + ' 58" preserveAspectRatio="xMinYMin slice">' + defs + svg + '</svg>';
        if (getComputedStyle(container).position === 'static') container.style.position = 'relative';
        container.appendChild(div);
        document.body.classList.add('ug-xmas-on');
    }

    function shade(hex, amount) {
        var n = parseInt(hex.slice(1), 16);
        var r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
        var f = function (c) { return Math.max(0, Math.min(255, Math.round(c * (1 + amount)))); };
        return '#' + ((1 << 24) + (f(r) << 16) + (f(g) << 8) + f(b)).toString(16).slice(1);
    }

    function startSnow() {
        var canvas = document.createElement('canvas');
        canvas.className = 'ug-xmas-snow';
        canvas.setAttribute('aria-hidden', 'true');
        document.body.appendChild(canvas);
        var ctx = canvas.getContext('2d');
        var flakes = [], running = true, frame = null, w = 0, h = 0;
        var isLogin = !!document.querySelector('.ug-auth');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);

        function resize() {
            w = window.innerWidth;
            h = window.innerHeight;
            canvas.width = w * dpr;
            canvas.height = h * dpr;
            canvas.style.width = w + 'px';
            canvas.style.height = h + 'px';
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            var target = Math.round((w * h) / (isLogin ? 16000 : 30000));
            target = Math.max(20, Math.min(target, isLogin ? 110 : 60));
            while (flakes.length < target) flakes.push(newFlake(true));
            flakes.length = target;
        }

        function newFlake(anywhere) {
            return {
                x: Math.random() * w,
                y: anywhere ? Math.random() * h : -10,
                r: 1 + Math.random() * 2.6,
                speed: 0.35 + Math.random() * 0.9,
                drift: Math.random() * Math.PI * 2,
                alpha: 0.55 + Math.random() * 0.4,
            };
        }

        function tick() {
            ctx.clearRect(0, 0, w, h);
            for (var i = 0; i < flakes.length; i++) {
                var f = flakes[i];
                f.drift += 0.01;
                f.y += f.speed;
                f.x += Math.sin(f.drift) * 0.4;
                if (f.y > h + 10 || f.x < -10 || f.x > w + 10) {
                    flakes[i] = newFlake(false);
                    continue;
                }
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fillStyle = (isLogin ? 'rgba(255,255,255,' : 'rgba(150,196,205,') + f.alpha + ')';
                ctx.shadowColor = 'rgba(1,97,108,0.35)';
                ctx.shadowBlur = 2;
                ctx.fill();
            }
            frame = requestAnimationFrame(tick);
        }

        function play() { if (!frame && running && !document.hidden) frame = requestAnimationFrame(tick); }
        function pause() { if (frame) cancelAnimationFrame(frame); frame = null; }

        resize();
        window.addEventListener('resize', resize);
        document.addEventListener('visibilitychange', function () { document.hidden ? pause() : play(); });

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'ug-xmas-toggle';
        button.textContent = '❄';

        function apply(on) {
            running = on;
            canvas.style.display = on ? '' : 'none';
            button.classList.toggle('is-off', !on);
            button.title = on ? 'Pausar la nieve' : 'Activar la nieve';
            button.setAttribute('aria-label', button.title);
            on ? play() : pause();
        }

        button.addEventListener('click', function () {
            var next = !running;
            try { localStorage.setItem(STORAGE_KEY, next ? 'on' : 'off'); } catch (e) {}
            apply(next);
        });

        document.body.appendChild(button);
        var saved = null;
        try { saved = localStorage.getItem(STORAGE_KEY); } catch (e) {}
        apply(saved !== 'off');
    }

    function init() {
        document.querySelectorAll('.ug-auth-hero .ug-auth-elisa-logo, .ug-auth-band .ug-auth-elisa-logo, .ms-sidebar-elisa').forEach(addHat);
        addLights(document.querySelector('.ug-auth-hero'));
        addLights(document.querySelector('#ms-header'));
        if (!reduceMotion) startSnow();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
