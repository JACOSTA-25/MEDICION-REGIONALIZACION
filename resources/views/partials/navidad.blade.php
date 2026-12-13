@php
    $modoNavidad = strtolower((string) config('elisa.navidad', 'auto'));
    $hoyNavidad = now(config('app.timezone'));
    $temporadaNavidad = ($hoyNavidad->month === 12) || ($hoyNavidad->month === 1 && $hoyNavidad->day <= 6);
    $mostrarNavidad = $modoNavidad === 'on' || ($modoNavidad === 'auto' && $temporadaNavidad);
@endphp

@if ($mostrarNavidad)
    @php
        $navidadCss = public_path('assets/css/components/navidad.css');
        $navidadJs = public_path('assets/js/navidad.js');
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/components/navidad.css') }}?v={{ is_file($navidadCss) ? filemtime($navidadCss) : '1' }}">
    <script src="{{ asset('assets/js/navidad.js') }}?v={{ is_file($navidadJs) ? filemtime($navidadJs) : '1' }}" defer></script>
@endif
