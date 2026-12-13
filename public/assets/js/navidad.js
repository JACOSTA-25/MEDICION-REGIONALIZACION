// Decoración navideña de ELISA: nieve, luces y gorro en el logo.
(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var STORAGE_KEY = 'elisa-nieve';
    var BULB_COLORS = ['#F5A538', '#CC5E50', '#29B1CC', '#FFFFFF', '#7BC67E'];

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
        var width = 1200, spacing = 42, svg = '';
        svg += '<path class="wire" d="';
        for (var x = 0; x <= width; x += spacing) {
            svg += (x === 0 ? 'M' : 'Q' + (x - spacing / 2) + ' 14 ') + x + ' 4 ';
        }
        svg += '"/>';
        var i = 0;
        for (var bx = spacing / 2; bx < width; bx += spacing, i++) {
            var color = BULB_COLORS[i % BULB_COLORS.length];
            svg += '<g class="bulb" style="color:' + color + '">' +
                '<rect class="cap" x="' + (bx - 3) + '" y="9" width="6" height="5" rx="1.2"/>' +
                '<ellipse cx="' + bx + '" cy="20.5" rx="5.4" ry="7.6" fill="' + color + '"/>' +
                '</g>';
        }
        var div = document.createElement('div');
        div.className = 'ug-xmas-lights';
        div.setAttribute('aria-hidden', 'true');
        div.innerHTML = '<svg viewBox="0 0 ' + width + ' 34" preserveAspectRatio="xMinYMin slice">' + svg + '</svg>';
        if (getComputedStyle(container).position === 'static') container.style.position = 'relative';
        container.appendChild(div);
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
