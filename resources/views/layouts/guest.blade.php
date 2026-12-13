<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" type="image/webp" href="{{ asset('images/logo-uniguajira-seo-150x150.webp') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo-uniguajira-seo-150x150.webp') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:600,700,800|roboto:400,500,700&display=swap" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            .ug-auth {
                --ug-teal: #01616c;
                --ug-teal-dark: #054f59;
                --ug-teal-2: #047d8b;
                --ug-cyan: #29b1cc;
                --ug-orange: #f5a538;
                --ug-red: #cc5e50;
                --ug-ink: #03090f;
                --ug-muted: #4a5560;
                --ug-bg: #f4f8f9;
                --ug-line: #d3e5e9;

                display: grid;
                min-height: 100vh;
                min-height: 100dvh;
                grid-template-columns: 1fr;
                background: var(--ug-bg);
                color: var(--ug-ink);
                font-family: 'Roboto', ui-sans-serif, system-ui, sans-serif;
            }

            .ug-auth h1,
            .ug-auth h2,
            .ug-auth .ug-mont {
                font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
            }

            .ug-auth-hero {
                position: relative;
                display: none;
                flex-direction: column;
                justify-content: space-between;
                overflow: hidden;
                padding: 2.75rem 3.5rem;
                color: #fff;
                background-color: var(--ug-teal);
                background-position: center;
                background-size: cover;
            }

            .ug-auth-hero::before {
                content: "";
                position: absolute;
                inset: 0;
                background: linear-gradient(160deg, rgba(5, 79, 89, 0.94) 0%, rgba(1, 97, 108, 0.86) 45%, rgba(4, 125, 139, 0.72) 100%);
            }

            .ug-auth-hero::after,
            .ug-auth-band::after {
                content: "";
                position: absolute;
                left: 0;
                right: 0;
                bottom: 0;
                height: 5px;
                background: linear-gradient(90deg, var(--ug-orange), var(--ug-cyan), var(--ug-red));
            }

            .ug-auth-hero > * {
                position: relative;
            }

            .ug-auth-ug-logo {
                display: block;
                align-self: flex-start;
                height: 3.4rem;
                width: auto;
                max-width: none;
            }

            .ug-auth-elisa-logo {
                display: block;
                width: 19rem;
                max-width: 100%;
                height: auto;
            }

            .ug-auth-hero h1 {
                margin-top: 2rem;
                max-width: 33rem;
                font-size: clamp(2rem, 2.8vw, 2.6rem);
                font-weight: 700;
                line-height: 1.15;
            }

            .ug-auth-lead {
                margin-top: 1rem;
                max-width: 30rem;
                font-size: 1.06rem;
                line-height: 1.6;
                opacity: 0.88;
            }

            .ug-auth-stats {
                display: flex;
                gap: 2.25rem;
                margin-top: 2.1rem;
            }

            .ug-auth-stats b {
                display: block;
                font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
                font-size: 1.6rem;
                font-weight: 700;
            }

            .ug-auth-stats span {
                font-size: 0.82rem;
                opacity: 0.8;
            }

            .ug-auth-copy {
                font-size: 0.82rem;
                opacity: 0.75;
            }

            .ug-i2s-zone {
                display: flex;
                justify-content: center;
                margin-top: 1.5rem;
            }

            .ug-i2s {
                display: block;
                width: 9.5rem;
                height: auto;
                cursor: grab;
                touch-action: none;
                user-select: none;
                filter:
                    drop-shadow(1.5px 0 0 #fff) drop-shadow(-1.5px 0 0 #fff)
                    drop-shadow(0 1.5px 0 #fff) drop-shadow(0 -1.5px 0 #fff)
                    drop-shadow(0 14px 18px rgba(0, 0, 0, 0.35));
                animation: ug-float 5s ease-in-out infinite;
                will-change: transform;
            }

            .ug-i2s.is-dragging {
                cursor: grabbing;
                animation: none;
            }

            .ug-i2s.is-returning {
                animation: none;
                transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            @keyframes ug-float {
                0%, 100% { transform: translateY(0) rotate(-2deg); }
                50% { transform: translateY(-8px) rotate(2deg); }
            }

            @media (prefers-reduced-motion: reduce) {
                .ug-i2s { animation: none; }
                .ug-i2s.is-returning { transition: none; }
            }

            .ug-auth-band {
                position: relative;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                padding: 1rem 1.25rem 1.25rem;
                background: linear-gradient(120deg, var(--ug-teal-dark), var(--ug-teal) 55%, var(--ug-teal-2));
            }

            .ug-auth-band .ug-auth-ug-logo {
                height: 2.6rem;
            }

            .ug-auth-band .ug-auth-elisa-logo {
                width: 7.5rem;
            }

            .ug-auth-side {
                display: flex;
                flex-direction: column;
            }

            .ug-auth-main {
                display: flex;
                flex: 1;
                align-items: center;
                justify-content: center;
                padding: 2.5rem 1.25rem;
                background:
                    radial-gradient(circle at 85% 10%, rgba(41, 177, 204, 0.14), transparent 45%),
                    radial-gradient(circle at 10% 95%, rgba(245, 165, 56, 0.10), transparent 40%),
                    linear-gradient(180deg, #eef6f7 0%, #e3eff1 100%);
            }

            .ug-auth-panel {
                position: relative;
                width: 100%;
                max-width: 28rem;
                overflow: hidden;
                padding: 2.5rem 2.25rem 2rem;
                border: 1px solid rgba(4, 125, 139, 0.18);
                border-radius: 1.25rem;
                background: linear-gradient(180deg, #ffffff 0%, #fbfdfd 100%);
                box-shadow:
                    inset 0 1px 0 #ffffff,
                    inset 0 -3px 0 rgba(1, 97, 108, 0.06),
                    0 1px 2px rgba(3, 9, 15, 0.06),
                    0 8px 16px -8px rgba(1, 60, 68, 0.18),
                    0 32px 64px -24px rgba(1, 60, 68, 0.38);
            }

            .ug-auth-panel::before {
                content: "";
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 5px;
                background: linear-gradient(90deg, var(--ug-teal-dark), var(--ug-teal) 45%, var(--ug-cyan) 75%, var(--ug-orange));
            }

            .ug-auth-panel .ug-input {
                box-shadow: inset 0 1px 2px rgba(3, 9, 15, 0.06);
            }

            @media (max-width: 480px) {
                .ug-auth-panel {
                    padding: 2rem 1.35rem 1.6rem;
                }
            }

            @media (min-width: 1024px) {
                .ug-auth {
                    grid-template-columns: 1.15fr 1fr;
                }

                .ug-auth-hero {
                    display: flex;
                }

                .ug-auth-band {
                    display: none;
                }
            }

            /* Formulario */
            .ug-eyebrow {
                font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
                font-size: 0.75rem;
                font-weight: 600;
                letter-spacing: 0.18em;
                text-transform: uppercase;
                color: var(--ug-teal-2);
            }

            .ug-title {
                margin-top: 0.4rem;
                font-size: 1.75rem;
                font-weight: 700;
                color: var(--ug-ink);
            }

            .ug-sub {
                margin-top: 0.4rem;
                font-size: 0.95rem;
                line-height: 1.55;
                color: var(--ug-muted);
            }

            .ug-label {
                display: block;
                margin-bottom: 0.45rem;
                font-size: 0.82rem;
                font-weight: 500;
                color: #2b3640;
            }

            .ug-input-wrap {
                position: relative;
            }

            .ug-input-icon {
                position: absolute;
                left: 0.9rem;
                top: 50%;
                width: 1.15rem;
                height: 1.15rem;
                transform: translateY(-50%);
                color: #6b7a83;
                pointer-events: none;
            }

            .ug-input {
                display: block;
                width: 100%;
                height: 3rem;
                border: 1px solid #c9dadf;
                border-radius: 0.65rem;
                background: #fff;
                padding: 0 0.9rem 0 2.75rem;
                font-size: 0.95rem;
                color: var(--ug-ink);
                box-shadow: none;
                transition: border-color 0.15s, box-shadow 0.15s;
            }

            .ug-input::placeholder {
                color: #8a979f;
            }

            .ug-input:focus,
            .ug-auth-panel .ug-input:focus {
                outline: none;
                border-color: var(--ug-teal-2);
                box-shadow: 0 0 0 3px rgba(4, 125, 139, 0.15);
            }

            .ug-input.has-toggle {
                padding-right: 3.25rem;
            }

            .ug-toggle {
                position: absolute;
                top: 0;
                right: 0;
                bottom: 0;
                display: inline-flex;
                width: 3rem;
                align-items: center;
                justify-content: center;
                color: #6b7a83;
                background: transparent;
                border: 0;
                cursor: pointer;
            }

            .ug-toggle:hover {
                color: var(--ug-teal);
            }

            .ug-toggle:focus-visible {
                outline: 2px solid var(--ug-teal-2);
                outline-offset: -4px;
                border-radius: 0.5rem;
            }

            .ug-check {
                display: inline-flex;
                align-items: center;
                gap: 0.6rem;
                font-size: 0.9rem;
                color: var(--ug-muted);
                cursor: pointer;
            }

            .ug-check input {
                width: 1.1rem;
                height: 1.1rem;
                border-radius: 0.3rem;
                border-color: #9fb4bb;
                color: var(--ug-teal);
            }

            .ug-check input:focus {
                --tw-ring-color: var(--ug-teal-2);
            }

            .ug-btn {
                display: inline-flex;
                width: 100%;
                height: 3.15rem;
                align-items: center;
                justify-content: center;
                gap: 0.6rem;
                border: 0;
                border-radius: 0.65rem;
                background: var(--ug-teal);
                color: #fff;
                font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
                font-size: 0.95rem;
                font-weight: 600;
                letter-spacing: 0.02em;
                cursor: pointer;
                box-shadow: 0 10px 24px -12px rgba(1, 97, 108, 0.8);
                transition: background-color 0.15s;
            }

            .ug-btn:hover {
                background: var(--ug-teal-dark);
            }

            .ug-btn:focus-visible {
                outline: 3px solid rgba(4, 125, 139, 0.35);
                outline-offset: 2px;
            }

            .ug-error {
                margin-top: 0.45rem;
                font-size: 0.85rem;
                color: #b24a3d;
            }

            .ug-secure {
                display: flex;
                align-items: flex-start;
                gap: 0.6rem;
                margin-top: 1.5rem;
                border-top: 1px solid var(--ug-line);
                padding-top: 1.1rem;
                font-size: 0.82rem;
                line-height: 1.45;
                color: var(--ug-muted);
            }

            .ug-secure svg {
                flex: none;
                width: 1.1rem;
                height: 1.1rem;
                color: var(--ug-teal-2);
            }

            /* Vistas de invitado que no usan las clases ug- (confirmar contrasena, registro) */
            .ug-auth-panel button[type="submit"]:not(.ug-btn) {
                background: var(--ug-teal);
            }
        </style>
    </head>
    <body class="min-h-screen antialiased">
        <div class="ug-auth">
            <section
                class="ug-auth-hero"
                style="background-image: url('{{ asset('images/fondo-uniguajira.jpeg') }}?v={{ filemtime(public_path('images/fondo-uniguajira.jpeg')) }}')"
                aria-hidden="false"
            >
                <img
                    src="{{ asset('assets/images/logo-uniguajira-blanco.webp') }}"
                    alt="Universidad de La Guajira"
                    class="ug-auth-ug-logo"
                >

                <div>
                    <img
                        src="{{ asset('images/logo-elisa-blanco.png') }}"
                        alt="ELISA"
                        class="ug-auth-elisa-logo"
                    >
                    <h1>Evaluación en Línea de Satisfacción y Atención al Usuario</h1>
                    <p class="ug-auth-lead">
                        Plataforma institucional para medir la calidad de los servicios en todas las sedes
                        de la Universidad de La Guajira.
                    </p>

                    <div class="ug-auth-stats">
                        <div><b>100%</b><span>en línea</span></div>
                    </div>

                    <div class="ug-i2s-zone">
                        <img
                            src="{{ asset('images/logo-i2s.png') }}"
                            alt="Semillero I2S Innovation to Software"
                            class="ug-i2s"
                            id="ug-i2s"
                            draggable="false"
                            title="Arrástrame"
                        >
                    </div>
                </div>

                <p class="ug-auth-copy">
                    &copy; {{ date('Y') }} Universidad de La Guajira &mdash; Diseñado y desarrollado por el semillero de investigación Innovation to Software
                </p>
            </section>

            <section class="ug-auth-side">
                <div class="ug-auth-band">
                    <img
                        src="{{ asset('assets/images/logo-uniguajira-blanco.webp') }}"
                        alt="Universidad de La Guajira"
                        class="ug-auth-ug-logo"
                    >
                    <img
                        src="{{ asset('images/logo-elisa-blanco.png') }}"
                        alt="ELISA"
                        class="ug-auth-elisa-logo"
                    >
                </div>

                <main class="ug-auth-main">
                    <div class="ug-auth-panel">
                        {{ $slot }}
                    </div>
                </main>
            </section>
        </div>
        <script>
            (function () {
                var logo = document.getElementById('ug-i2s');
                if (!logo) return;
                var startX = 0, startY = 0, dx = 0, dy = 0, dragging = false;

                logo.addEventListener('pointerdown', function (e) {
                    dragging = true;
                    startX = e.clientX;
                    startY = e.clientY;
                    logo.classList.remove('is-returning');
                    logo.classList.add('is-dragging');
                    logo.setPointerCapture(e.pointerId);
                });

                logo.addEventListener('pointermove', function (e) {
                    if (!dragging) return;
                    dx = e.clientX - startX;
                    dy = e.clientY - startY;
                    var tilt = Math.max(-15, Math.min(15, dx / 12));
                    logo.style.transform = 'translate(' + dx + 'px,' + dy + 'px) rotate(' + tilt + 'deg) scale(1.06)';
                });

                function release() {
                    if (!dragging) return;
                    dragging = false;
                    logo.classList.remove('is-dragging');
                    logo.classList.add('is-returning');
                    logo.style.transform = '';
                    setTimeout(function () { logo.classList.remove('is-returning'); }, 650);
                }

                logo.addEventListener('pointerup', release);
                logo.addEventListener('pointercancel', release);
            })();
        </script>
        @include('partials.navidad')
    </body>
</html>
