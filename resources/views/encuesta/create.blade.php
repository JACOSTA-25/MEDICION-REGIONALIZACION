@php
    $selectedEstamento = old('id_estamento')
        ? $estamentos->firstWhere('id_estamento', (int) old('id_estamento'))
        : null;
    $showProgram = $selectedEstamento
        ? in_array(mb_strtolower($selectedEstamento->nombre), ['estudiante', 'docente', 'egresado'], true)
        : false;
    $preguntas = \App\Support\Legacy\DatosReferenciaLegado::questionLabels();
    $escala = [
        1 => ['label' => 'Deficiente', 'color' => '#CC5E50'],
        2 => ['label' => 'Malo', 'color' => '#E07B3C'],
        3 => ['label' => 'Regular', 'color' => '#F5A538'],
        4 => ['label' => 'Bueno', 'color' => '#4FA88A'],
        5 => ['label' => 'Excelente', 'color' => '#047D8B'],
    ];
    // Boca de cada carita: de triste (1) a muy feliz (5).
    $bocas = [
        1 => 'M15 31 Q24 23 33 31',
        2 => 'M16 30 Q24 26 32 30',
        3 => 'M16 29 L32 29',
        4 => 'M16 27 Q24 33 32 27',
        5 => 'M14 26 Q24 37 34 26 Z',
    ];
    $iconosEstamento = [
        'estudiante' => '<path d="M3 9l9-5 9 5-9 5-9-5z"/><path d="M7 11v4c0 1.7 2.2 3 5 3s5-1.3 5-3v-4"/><path d="M21 9v5"/>',
        'docente' => '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20l4-4 4 4"/><path d="M7 8h6M7 11h9"/>',
        'administrativo' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M3 13h18"/>',
        'egresado' => '<circle cx="12" cy="9" r="5"/><path d="M8.5 13.2 7 21l5-2.6 5 2.6-1.5-7.8"/>',
        'sector externo' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.8 3.8 5.8 3.8 9s-1.3 6.2-3.8 9c-2.5-2.8-3.8-5.8-3.8-9S9.5 5.8 12 3z"/>',
    ];
    $iconoDefecto = '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>';

    // Paso a abrir si el servidor devolvió errores.
    $pasoConError = 1;
    if ($errors->any()) {
        if ($errors->hasAny(['id_estamento', 'id_programa'])) {
            $pasoConError = 1;
        } elseif ($errors->hasAny(['id_proceso', 'id_dependencia', 'id_servicio'])) {
            $pasoConError = 2;
        } elseif ($errors->hasAny(['pregunta1', 'pregunta2', 'pregunta3', 'pregunta4', 'pregunta5'])) {
            $pasoConError = 3;
        } else {
            $pasoConError = 4;
        }
    }
    $encuestaCss = public_path('assets/css/encuesta.css');
    $encuestaJs = public_path('assets/js/encuesta-pasos.js');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Encuesta de satisfacción | ELISA</title>

        <link rel="icon" type="image/webp" href="{{ asset('images/logo-uniguajira-seo-150x150.webp') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo-uniguajira-seo-150x150.webp') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:600,700,800|roboto:400,500,700&display=swap" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/encuesta/formulario.js'])
        <link rel="stylesheet" href="{{ asset('assets/css/encuesta.css') }}?v={{ is_file($encuestaCss) ? filemtime($encuestaCss) : '1' }}">
        <script>document.documentElement.classList.add('js');</script>
    </head>
    <body class="ug-survey-body">
        <div class="ug-survey-bg" style="background-image: url('{{ asset('images/fondo-uniguajira.jpeg') }}')"></div>

        <main class="ug-survey">
            <header class="ug-survey-brand">
                <img src="{{ asset('assets/images/logo-uniguajira-blanco.webp') }}" alt="Universidad de La Guajira" class="ug-survey-ug">
                <span class="ug-survey-divider" aria-hidden="true"></span>
                <img src="{{ asset('images/logo-elisa-blanco.png') }}" alt="ELISA" class="ug-survey-elisa">
            </header>

            <section class="ug-survey-card" aria-labelledby="ug-survey-title">
                <div class="ug-survey-head">
                    <div>
                        <span class="ug-survey-sede">{{ $selectedSede->nombre }}</span>
                        <h1 id="ug-survey-title">Encuesta de satisfacción del servicio</h1>
                        <p>Tu opinión es anónima y nos ayuda a mejorar la atención. Toma menos de un minuto.</p>
                    </div>
                </div>

                <div class="ug-progress" aria-hidden="true">
                    <div class="ug-progress-bar"><span data-progress-fill></span></div>
                    <ol class="ug-progress-steps">
                        <li data-progress-step="1"><b>1</b><span>Tú</span></li>
                        <li data-progress-step="2"><b>2</b><span>Servicio</span></li>
                        <li data-progress-step="3"><b>3</b><span>Calificación</span></li>
                        <li data-progress-step="4"><b>4</b><span>Comentario</span></li>
                    </ol>
                </div>

                @if ($directAccessNotice)
                    <div class="ug-note ug-note-info">
                        <strong>Acceso por enlace único</strong>
                        <span>{{ $directAccessNotice }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="ug-note ug-note-error" role="alert">
                        <strong>Revisa la información del formulario.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('survey.store') }}"
                    class="ug-survey-form"
                    data-survey-form
                    data-survey-steps
                    data-start-step="{{ $pasoConError }}"
                    novalidate
                >
                    @csrf
                    <input type="hidden" name="id_sede" value="{{ $selectedSede->id_sede }}">
                    <div class="hidden" aria-hidden="true" style="display:none">
                        <label for="contact_name">No diligenciar este campo</label>
                        <input id="contact_name" type="text" name="contact_name" tabindex="-1" autocomplete="off">
                    </div>

                    {{-- Paso 1: quién responde --}}
                    <fieldset class="ug-step" data-step="1">
                        <legend class="ug-step-title">¿Cuál es tu relación con la universidad?</legend>
                        <p class="ug-step-help">Selecciona una opción.</p>

                        <div class="ug-chips" role="radiogroup" aria-label="Estamento">
                            @foreach ($estamentos as $estamento)
                                @php $clave = mb_strtolower($estamento->nombre); @endphp
                                <button
                                    type="button"
                                    class="ug-chip"
                                    role="radio"
                                    aria-checked="{{ (string) old('id_estamento') === (string) $estamento->id_estamento ? 'true' : 'false' }}"
                                    data-estamento-chip="{{ $estamento->id_estamento }}"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $iconosEstamento[$clave] ?? $iconoDefecto !!}</svg>
                                    <span>{{ $estamento->nombre }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="ug-field ug-field-native" data-native-estamento>
                            <label for="id_estamento">Estamento</label>
                            <select id="id_estamento" name="id_estamento" required>
                                <option value="">Seleccione un estamento</option>
                                @foreach ($estamentos as $estamento)
                                    <option
                                        value="{{ $estamento->id_estamento }}"
                                        data-requires-program="{{ in_array(mb_strtolower($estamento->nombre), ['estudiante', 'docente', 'egresado'], true) ? '1' : '0' }}"
                                        @selected((string) old('id_estamento') === (string) $estamento->id_estamento)
                                    >
                                        {{ $estamento->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('id_estamento')
                            <p class="ug-error">{{ $message }}</p>
                        @enderror

                        <div id="programa-container" class="ug-field {{ $showProgram ? '' : 'hidden' }}">
                            <label for="id_programa">¿A qué programa perteneces?</label>
                            <select
                                id="id_programa"
                                name="id_programa"
                                {{ $showProgram ? '' : 'disabled' }}
                                {{ $showProgram ? 'required' : '' }}
                            >
                                <option value="">Seleccione un programa</option>
                                @foreach ($programas as $programa)
                                    <option value="{{ $programa->id_programa }}" @selected((string) old('id_programa') === (string) $programa->id_programa)>
                                        {{ $programa->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_programa')
                                <p class="ug-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </fieldset>

                    {{-- Paso 2: servicio recibido --}}
                    <fieldset class="ug-step" data-step="2">
                        <legend class="ug-step-title">¿Qué servicio recibiste?</legend>
                        <p class="ug-step-help">Elige el proceso, luego la dependencia y por último el servicio. Solo verás los servicios que se prestan a tu estamento.</p>

                        <div class="ug-field">
                            <label for="id_proceso"><b class="ug-num">1</b> Proceso</label>
                            <select id="id_proceso" name="id_proceso" required>
                                <option value="">Seleccione un proceso</option>
                                @foreach ($procesos as $proceso)
                                    <option value="{{ $proceso->id_proceso }}" @selected((string) old('id_proceso') === (string) $proceso->id_proceso)>
                                        {{ $proceso->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_proceso')
                                <p class="ug-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="ug-field">
                            <label for="id_dependencia"><b class="ug-num">2</b> Dependencia</label>
                            <select id="id_dependencia" name="id_dependencia" {{ $dependencias->isEmpty() ? 'disabled' : '' }} required>
                                <option value="">Seleccione una dependencia</option>
                                @foreach ($dependencias as $dependencia)
                                    <option value="{{ $dependencia->id_dependencia }}" @selected((string) old('id_dependencia') === (string) $dependencia->id_dependencia)>
                                        {{ $dependencia->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_dependencia')
                                <p class="ug-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="ug-field">
                            <label for="id_servicio"><b class="ug-num">3</b> Servicio recibido</label>
                            <select id="id_servicio" name="id_servicio" {{ $servicios->isEmpty() ? 'disabled' : '' }} required>
                                <option value="">Seleccione un servicio</option>
                                @foreach ($servicios as $servicio)
                                    <option value="{{ $servicio->id_servicio }}" @selected((string) old('id_servicio') === (string) $servicio->id_servicio)>
                                        {{ $servicio->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_servicio')
                                <p class="ug-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <p class="ug-catalog-hint" data-catalog-hint hidden></p>
                    </fieldset>

                    {{-- Paso 3: calificación, una pregunta a la vez --}}
                    <div class="ug-step" data-step="3">
                        <p class="ug-step-kicker">Califica de 1 a 5 según tu experiencia</p>

                        @foreach ($preguntas as $numero => $pregunta)
                            <fieldset class="ug-question" data-question="{{ $numero }}">
                                <legend class="ug-step-title">
                                    <span class="ug-question-count">Pregunta {{ $numero }} de {{ count($preguntas) }}</span>
                                    {{ $pregunta }}
                                </legend>

                                <div class="ug-faces">
                                    @foreach ($escala as $valor => $nivel)
                                        <label class="ug-face" style="--face: {{ $nivel['color'] }}">
                                            <input
                                                type="radio"
                                                name="pregunta{{ $numero }}"
                                                value="{{ $valor }}"
                                                @checked((string) old('pregunta'.$numero) === (string) $valor)
                                                required
                                            >
                                            <svg viewBox="0 0 48 48" aria-hidden="true">
                                                <circle cx="24" cy="24" r="21" class="ug-face-bg"/>
                                                <circle cx="17" cy="19" r="2.6" class="ug-face-eye"/>
                                                <circle cx="31" cy="19" r="2.6" class="ug-face-eye"/>
                                                <path d="{{ $bocas[$valor] }}" class="ug-face-mouth {{ $valor === 5 ? 'is-open' : '' }}"/>
                                            </svg>
                                            <span class="ug-face-value">{{ $valor }}</span>
                                            <span class="ug-face-label">{{ $nivel['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                @error('pregunta'.$numero)
                                    <p class="ug-error">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach
                    </div>

                    {{-- Paso 4: comentario y envío --}}
                    <div class="ug-step" data-step="4">
                        <p class="ug-step-title">¿Quieres dejarnos un comentario?</p>
                        <p class="ug-step-help">Es opcional. Cuéntanos qué te gustó o qué podemos mejorar.</p>

                        <div class="ug-summary" data-summary hidden></div>

                        <div class="ug-field">
                            <label for="observaciones" class="sr-only">Observaciones</label>
                            <textarea
                                id="observaciones"
                                name="observaciones"
                                rows="4"
                                maxlength="1000"
                                placeholder="Escribe aquí tu comentario sobre el servicio recibido."
                                data-counter-source
                            >{{ old('observaciones') }}</textarea>
                            <span class="ug-counter" data-counter>0 / 1000</span>
                            @error('observaciones')
                                <p class="ug-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <p class="ug-step-alert" data-step-alert role="alert" hidden></p>

                    <div class="ug-actions">
                        <button type="button" class="ug-btn ug-btn-ghost" data-step-back>Atrás</button>
                        <button type="button" class="ug-btn ug-btn-primary" data-step-next>Continuar</button>
                        <button type="submit" class="ug-btn ug-btn-primary" data-step-submit>Enviar respuesta</button>
                    </div>
                </form>

                <footer class="ug-survey-foot">
                    <a href="{{ route('survey.create') }}">Cambiar de sede</a>
                    <span>Universidad de La Guajira · ELISA</span>
                </footer>
            </section>
        </main>

        @if ($surveySubmitted)
            <div class="ug-thanks" data-thanks role="dialog" aria-modal="true" aria-labelledby="ug-thanks-title">
                <div class="ug-thanks-card">
                    <svg class="ug-thanks-check" viewBox="0 0 52 52" aria-hidden="true">
                        <circle cx="26" cy="26" r="24"/>
                        <path d="M15 27l7 7 15-16"/>
                    </svg>
                    <h2 id="ug-thanks-title">¡Gracias por tu opinión!</h2>
                    <p>Tu respuesta quedó registrada. Con ella mejoramos la atención en {{ $selectedSede->nombre }}.</p>
                    <button type="button" class="ug-btn ug-btn-primary" data-thanks-close>Responder otra encuesta</button>
                </div>
            </div>
        @endif

        <script src="{{ asset('assets/js/encuesta-pasos.js') }}?v={{ is_file($encuestaJs) ? filemtime($encuestaJs) : '1' }}" defer></script>
    </body>
</html>
