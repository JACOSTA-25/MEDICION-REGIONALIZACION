@php
    $encuestaCss = public_path('assets/css/encuesta.css');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Selecciona tu sede | ELISA</title>

        <link rel="icon" type="image/webp" href="{{ asset('images/logo-uniguajira-seo-150x150.webp') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo-uniguajira-seo-150x150.webp') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:600,700,800|roboto:400,500,700&display=swap" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('assets/css/encuesta.css') }}?v={{ is_file($encuestaCss) ? filemtime($encuestaCss) : '1' }}">
    </head>
    <body class="ug-survey-body">
        <div class="ug-survey-bg" style="background-image: url('{{ asset('images/fondo-uniguajira.jpeg') }}')"></div>

        <main class="ug-survey">
            <header class="ug-survey-brand">
                <img src="{{ asset('assets/images/logo-uniguajira-blanco.webp') }}" alt="Universidad de La Guajira" class="ug-survey-ug">
                <span class="ug-survey-divider" aria-hidden="true"></span>
                <img src="{{ asset('images/logo-elisa-blanco.png') }}" alt="ELISA" class="ug-survey-elisa">
            </header>

            <section class="ug-survey-card ug-sede-card" aria-labelledby="ug-sede-title">
                <div class="ug-survey-head">
                    <span class="ug-survey-sede">Encuesta de satisfacción del servicio</span>
                    <h1 id="ug-sede-title">Selecciona tu sede</h1>
                    <p>Elige la sede donde recibiste la atención. Tu opinión es anónima y toma menos de un minuto.</p>
                </div>

                <nav class="ug-sede-grid" aria-label="Sedes">
                    @foreach ($sedes as $sede)
                        <a href="{{ route('survey.create', ['sede' => $sede->slug]) }}" class="ug-sede">
                            <span class="ug-sede-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                            </span>
                            <span class="ug-sede-text">
                                <strong>{{ $sede->nombre }}</strong>
                                <small>Responder encuesta</small>
                            </span>
                            <svg class="ug-sede-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    @endforeach
                </nav>

                <footer class="ug-survey-foot">
                    <span>Cada sede tiene sus propios procesos, dependencias y servicios.</span>
                    <span>Universidad de La Guajira · ELISA</span>
                </footer>
            </section>
        </main>
    </body>
</html>
