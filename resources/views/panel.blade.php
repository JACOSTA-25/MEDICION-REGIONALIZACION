@php
    $user = auth()->user();
    $sedeService = app(\App\Services\Sedes\ServicioSedes::class);
    $selectedScopeSedeId = $sedeService->resolveForRequest($user, request());
    $selectedScopeSede = $selectedScopeSedeId !== null
        ? $sedeService->active()->firstWhere('id_sede', $selectedScopeSedeId)
        : null;
    $surveyLink = $selectedScopeSede?->slug
        ? route('survey.create', ['sede' => $selectedScopeSede->slug])
        : ($user?->id_sede && $user->sede?->slug
            ? route('survey.create', ['sede' => $user->sede->slug])
            : route('survey.create'));
    $quarterErrors = $errors->getBag('updateQuarters');

    $qrSubject = 'Encuesta institucional de medicion de servicios';
    $qrBody = 'Comparto el acceso directo a la encuesta institucional:'."\n\n".$surveyLink;
    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=480x480&margin=16&data='.urlencode($surveyLink);
    $gmailShareUrl = 'https://mail.google.com/mail/?view=cm&fs=1&su='.urlencode($qrSubject).'&body='.urlencode($qrBody);
    $whatsAppShareUrl = 'https://wa.me/?text='.urlencode('Comparto el acceso directo a la encuesta institucional: '.$surveyLink);

    $modules = [
        [
            'visible' => $user->puedeAccederModuloReportes(),
            'title' => 'Reportes',
            'description' => 'General, por proceso e individual según tu rol.',
            'route' => route('reports.index'),
            'icon' => 'reportes',
        ],
        [
            'visible' => $user->puedeAccederModuloEstadisticas(),
            'title' => 'Estadísticas',
            'description' => 'Procesos, dependencias y servicios.',
            'route' => route('statistics.index'),
            'icon' => 'estadisticas',
        ],
        [
            'visible' => $user->puedeAccederModuloUsuarios(),
            'title' => 'Usuarios',
            'description' => 'Cuentas y roles de acceso.',
            'route' => route('users.index'),
            'icon' => 'usuarios',
        ],
        [
            'visible' => $user->puedeAccederModuloProgramas(),
            'title' => 'Programas',
            'description' => 'Programas académicos por sede.',
            'route' => route('programs.index'),
            'icon' => 'programas',
        ],
        [
            'visible' => $user->puedeAccederModuloEstructuraOrganizacional(),
            'title' => 'Procesos y dependencias',
            'description' => 'Catálogo organizacional.',
            'route' => route('process-dependency.index'),
            'icon' => 'estructura',
        ],
    ];
    $availableModules = collect($modules)->where('visible', true)->values();

    $nameParts = collect(preg_split('/\s+/', trim((string) $user->nombre)))
        ->reject(fn ($part) => $part === '' || str_ends_with($part, '.'))
        ->values();
    $firstName = $nameParts->first() ?? 'bienvenido';
    $todayLabel = ucfirst(now(config('app.timezone'))->locale('es')->isoFormat('dddd D [de] MMMM'));
    $fmt = fn ($value, $decimals = 0) => number_format((float) $value, $decimals, ',', '.');
@endphp

<x-app-layout>
    <div class="ug-home">
        <div class="ug-hello">
            <div>
                <p class="ug-eyebrow">{{ $todayLabel }} · {{ $indicadores['quarter_label'] }} {{ $quarterYear }}</p>
                <h1>Hola, {{ $firstName }}</h1>
                <p class="ug-hello-sub">
                    Resumen de la medición de satisfacción en <strong>{{ $indicadores['scope_label'] }}</strong>
                    · Periodo {{ $indicadores['quarter_period'] }}.
                </p>
            </div>

            @if ($user->puedeAccederModuloReportes())
                <a href="{{ route('reports.index') }}" class="ug-btn-ghost">Ir a reportes</a>
            @endif
        </div>

        <div class="ug-kpis">
            <div class="ug-kpi">
                <span>Encuestas del trimestre</span>
                <b>{{ $fmt($indicadores['surveys']) }}</b>
                @if ($indicadores['surveys_delta'] !== null)
                    <em class="{{ $indicadores['surveys_delta'] >= 0 ? 'is-up' : 'is-down' }}">
                        {{ $indicadores['surveys_delta'] >= 0 ? '▲' : '▼' }} {{ $fmt(abs($indicadores['surveys_delta'])) }}% vs. {{ $indicadores['previous_label'] }}
                    </em>
                @else
                    <em>Primer trimestre del año</em>
                @endif
            </div>

            <div class="ug-kpi">
                <span>Satisfacción general</span>
                <b>{{ $fmt($indicadores['average_score'], 1) }}<small>/5</small></b>
                <div class="ug-kpi-bar"><i style="width: {{ min(100, $indicadores['average_score'] * 20) }}%"></i></div>
            </div>

            <div class="ug-kpi">
                <span>Indicador de satisfacción · {{ $indicadores['satisfaction_level'] }}</span>
                <b>{{ $fmt($indicadores['satisfaction_percentage']) }}%</b>
                @if ($indicadores['satisfaction_delta'] !== null)
                    <em class="{{ $indicadores['satisfaction_delta'] >= 0 ? 'is-up' : 'is-down' }}">
                        {{ $indicadores['satisfaction_delta'] >= 0 ? '▲' : '▼' }} {{ $fmt(abs($indicadores['satisfaction_delta']), 1) }} pts vs. {{ $indicadores['previous_label'] }}
                    </em>
                @else
                    <em>Promedio ponderado de las 5 preguntas</em>
                @endif
            </div>

            <div class="ug-kpi">
                <span>{{ $indicadores['top_label'] }}</span>
                @if ($indicadores['top_name'])
                    <b class="is-text" title="{{ $indicadores['top_name'] }}">{{ $indicadores['top_name'] }}</b>
                    <em>{{ $fmt($indicadores['top_surveys']) }} encuestas</em>
                @else
                    <b class="is-text">Sin datos</b>
                    <em>Aún no hay encuestas en este trimestre</em>
                @endif
            </div>
        </div>

        <div class="ug-home-grid">
            <section class="ms-report-card ug-card">
                <div class="ms-report-card-header">
                    <h2>Código QR de la encuesta</h2>
                    <p>El formulario público siempre es el mismo. Compártelo con los usuarios o descarga el código en PNG.</p>
                </div>

                <input type="hidden" id="dashboard-survey-link" value="{{ $surveyLink }}">

                <div class="ug-qr">
                    <div class="ug-qr-image">
                        <img
                            src="{{ $qrImageUrl }}"
                            alt="Código QR de la encuesta institucional"
                            loading="eager"
                        >
                    </div>

                    <div class="ug-qr-actions">
                        <a href="{{ $surveyLink }}" target="_blank" rel="noopener noreferrer" class="ms-btn ms-btn-primary">
                            Abrir encuesta
                        </a>
                        <button
                            type="button"
                            class="ms-btn ms-btn-primary"
                            data-qr-download-button
                            data-qr-image-url="{{ $qrImageUrl }}"
                            data-qr-filename="qr-encuesta-medicion.png"
                        >
                            Descargar QR
                        </button>
                        <div class="ug-qr-mini">
                            <button type="button" data-copy-trigger data-copy-target="#dashboard-survey-link">Copiar enlace</button>
                            <a href="{{ $gmailShareUrl }}" target="_blank" rel="noopener noreferrer">Correo</a>
                            <a href="{{ $whatsAppShareUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                        </div>
                        <code class="ug-qr-link" title="{{ $surveyLink }}">{{ $surveyLink }}</code>
                    </div>
                </div>

                <p class="ms-form-note" data-qr-download-status>
                    Puedes abrir el enlace, copiarlo, descargar el QR o compartirlo por correo y WhatsApp.
                </p>
            </section>

            <section class="ms-report-card ug-card">
                <div class="ms-report-card-header">
                    <h2>Accesos rápidos</h2>
                    <p>Módulos habilitados para tu rol.</p>
                </div>

                @if ($availableModules->isNotEmpty())
                    <div class="ug-modules">
                        @foreach ($availableModules as $module)
                            <a href="{{ $module['route'] }}" class="ug-module">
                                <span class="ug-module-icon">
                                    <img src="{{ asset('assets/icons/'.$module['icon'].'.svg') }}" alt="">
                                </span>
                                <b>{{ $module['title'] }}</b>
                                <small>{{ $module['description'] }}</small>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="ms-inline-alert">
                        Tu usuario no tiene módulos habilitados. Contacta al administrador.
                    </div>
                @endif
            </section>
        </div>

        @php
            $hoyTrimestre = now(config('app.timezone'))->startOfDay();
            $esTrimestreActual = fn ($quarter) => $quarter->start_date && $quarter->end_date
                && $hoyTrimestre->betweenIncluded($quarter->start_date->copy()->startOfDay(), $quarter->end_date->copy()->endOfDay());
            $fechaCorta = fn ($date) => $date ? str_replace('.', '', $date->copy()->locale('es')->isoFormat('DD MMM')) : '';
        @endphp

        <section class="ms-report-card ug-card ug-quarters">
            @if ($puedeGestionarTrimestres)
                <form
                    method="POST"
                    action="{{ route('dashboard.quarters.update') }}"
                    class="ms-report-form ug-quarters-form"
                    data-quarter-validation-form
                >
                    @csrf
                    @method('PUT')
            @endif

            <div class="ug-quarters-head">
                <div>
                    <h2>Trimestres {{ $quarterYear }} - {{ $quarterScopeLabel }}</h2>
                    <p>Fechas que usa el sistema para generar los reportes.</p>
                </div>
                @if ($puedeGestionarTrimestres)
                    <button type="submit" class="ms-btn ms-btn-primary">Guardar trimestres</button>
                @endif
            </div>

            @if (session('quarter_status'))
                <div class="ms-inline-alert ms-inline-alert-soft">
                    {{ session('quarter_status') }}
                </div>
            @endif

            @if ($quarterErrors->any())
                <div class="ms-inline-alert">
                    {{ $quarterErrors->first() }}
                </div>
            @endif

            <div class="ug-quarter-grid">
                @foreach ($quarters as $quarter)
                    @php
                        $quarterLimit = $quarterLimits[$quarter->quarter_number] ?? null;
                        $actual = $esTrimestreActual($quarter);
                    @endphp
                    <div @class(['ug-quarter', 'is-current' => $actual])>
                        <div class="ug-quarter-top">
                            <strong>{{ $quarter->label() }}</strong>
                            @if ($actual)
                                <span class="ug-quarter-badge">Actual</span>
                            @endif
                        </div>
                        <span class="ug-quarter-range">{{ $fechaCorta($quarter->start_date) }} &ndash; {{ $fechaCorta($quarter->end_date) }}</span>

                        @if ($puedeGestionarTrimestres)
                            <div class="ug-quarter-dates">
                                <label>
                                    <span>Desde</span>
                                        <input
                                            class="ms-quarter-input"
                                            type="date"
                                            name="quarters[{{ $quarter->quarter_number }}][start_date]"
                                            value="{{ old('quarters.'.$quarter->quarter_number.'.start_date', $quarter->start_date?->format('Y-m-d')) }}"
                                            min="{{ $quarterLimit['start_date'] ?? '' }}"
                                            max="{{ $quarterLimit['end_date'] ?? '' }}"
                                            aria-label="Fecha inicial {{ $quarter->label() }}"
                                            data-quarter-number="{{ $quarter->quarter_number }}"
                                            data-quarter-label="{{ $quarter->label() }}"
                                            data-allowed-start="{{ $quarterLimit['start_date'] ?? '' }}"
                                            data-allowed-end="{{ $quarterLimit['end_date'] ?? '' }}"
                                            data-quarter-role="start"
                                        >
                                </label>
                                <label>
                                    <span>Hasta</span>
                                        <input
                                            class="ms-quarter-input"
                                            type="date"
                                            name="quarters[{{ $quarter->quarter_number }}][end_date]"
                                            value="{{ old('quarters.'.$quarter->quarter_number.'.end_date', $quarter->end_date?->format('Y-m-d')) }}"
                                            min="{{ $quarterLimit['start_date'] ?? '' }}"
                                            max="{{ $quarterLimit['end_date'] ?? '' }}"
                                            aria-label="Fecha final {{ $quarter->label() }}"
                                            data-quarter-number="{{ $quarter->quarter_number }}"
                                            data-quarter-label="{{ $quarter->label() }}"
                                            data-allowed-start="{{ $quarterLimit['start_date'] ?? '' }}"
                                            data-allowed-end="{{ $quarterLimit['end_date'] ?? '' }}"
                                            data-quarter-role="end"
                                        >
                                </label>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($puedeGestionarTrimestres)
                    <p class="ms-form-note">
                        El Super Administrador puede actualizar el alcance global o la sede seleccionada. El Administrador de sede solo puede actualizar su propia sede. Cada trimestre debe mantenerse dentro de su rango natural: enero-marzo, abril-junio, julio-septiembre y octubre-diciembre.
                    </p>
                </form>
            @else
                <p class="ms-form-note">
                    Esta configuracion es administrada por el Super Administrador o por el Administrador de la sede correspondiente desde esta misma pantalla.
                </p>
            @endif
        </section>
    </div>
</x-app-layout>
