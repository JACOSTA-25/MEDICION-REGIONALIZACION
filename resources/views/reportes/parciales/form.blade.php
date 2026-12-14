<div class="ms-content-shell">
    @php
        $hasObservations = ! empty($report) && ($report['observations'] ?? []) !== [];
        $showConclusionConfirmation = ($requiresConclusionConfirmation ?? false) && filled($pdfUrl ?? null);
    @endphp

    <x-generals.top-bar
        :title="$title"
        :description="$description"
    />

    <div class="ms-panel-body">
        <div class="ms-report-grid" data-report-shell>
            <section class="ms-report-card">
                <div class="ms-report-card-header">
                    <h2>Filtros del reporte</h2>
                    <p>{{ $summary }}</p>
                </div>

                <form
                    method="GET"
                    action="{{ route('reports.index') }}"
                    class="ms-report-form"
                    data-report-filter-form
                    @if ($canSelectDependency)
                        data-dependencias-endpoint="{{ route('survey.catalogs.dependencias') }}"
                        data-servicios-endpoint="{{ route('reports.services') }}"
                        data-service-filter-process-id="{{ $serviceFilterProcessId ?? '' }}"
                    @endif
                >
                    <div class="ms-report-fields">
                        @php $allowedTypes = $allowedTypes ?? [$reportType]; @endphp
                        <div class="ms-field">
                            <label for="tipo">Tipo de reporte</label>
                            @if (count($allowedTypes) > 1)
                                <select id="tipo" name="tipo" data-report-type-select>
                                    @foreach ($allowedTypes as $allowedType)
                                        <option value="{{ $allowedType }}" @selected($reportType === $allowedType)>
                                            {{ $reportTypeLabels[$allowedType] ?? $allowedType }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="ms-field-help">Selecciona el tipo de reporte que deseas generar.</small>
                            @else
                                <select id="tipo" data-report-type-select disabled>
                                    <option value="{{ $reportType }}" selected>{{ $reportTypeLabels[$reportType] ?? $reportType }}</option>
                                </select>
                                <input type="hidden" name="tipo" value="{{ $reportType }}">
                                <small class="ms-field-help">Tu rol solo habilita este tipo de reporte.</small>
                            @endif
                        </div>

                        @if ($showSedeSelect)
                            <div class="ms-field">
                                <label for="id_sede">Sede</label>
                                <select id="id_sede" name="id_sede" data-sede-select>
                                    <option value="">Todas las sedes</option>
                                    @foreach ($sedes as $sede)
                                        <option value="{{ $sede->id_sede }}" @selected((string) $selectedSedeId === (string) $sede->id_sede)>
                                            {{ $sede->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($selectedSedeId)
                            <input type="hidden" name="id_sede" value="{{ $selectedSedeId }}">
                        @endif

                        <div class="ms-field">
                            <label for="trimestre">Trimestre</label>
                            <select id="trimestre" name="trimestre">
                                <option value="">Seleccione un trimestre</option>
                                @foreach ($quarters as $quarter)
                                    <option value="{{ $quarter->quarter_number }}" @selected((string) $selectedQuarterNumber === (string) $quarter->quarter_number)>
                                        {{ $quarter->label() }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($selectedQuarterPeriod !== '')
                                <small class="ms-field-help">Periodo {{ $quarterYear }}: {{ $selectedQuarterPeriod }}</small>
                            @else
                                <small class="ms-field-help">Selecciona uno de los cuatro trimestres configurados para {{ $quarterYear }}.</small>
                            @endif
                        </div>

                        @if ($canSelectProcess)
                            @php
                                $procesoSelectAttrs = $selectedProcessLocked
                                    ? 'disabled'
                                    : 'data-toggle-disabled'.($showProcessSelect ? '' : ' disabled');
                            @endphp
                            <div class="ms-field" data-show-for="process individual" @unless ($showProcessSelect) hidden @endunless>
                                <label for="id_proceso">Proceso</label>
                                <select
                                    id="id_proceso"
                                    name="id_proceso"
                                    data-process-select
                                    {!! $procesoSelectAttrs !!}
                                >
                                    <option value="">Seleccione un proceso</option>
                                    @foreach ($procesos as $proceso)
                                        <option value="{{ $proceso->id_proceso }}" @selected((string) $selectedProcesoId === (string) $proceso->id_proceso)>
                                            {{ $proceso->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($selectedProcessLocked)
                                    <input type="hidden" name="id_proceso" value="{{ $selectedProcesoId }}" data-toggle-disabled @unless ($showProcessSelect) disabled @endunless>
                                @endif
                            </div>
                        @endif

                        @if ($canSelectDependency)
                            @php
                                $dependencySelectAttrs = $selectedDependencyLocked
                                    ? 'disabled'
                                    : 'data-toggle-disabled'.(($dependencias->isEmpty() || ! $showDependencySelect) ? ' disabled' : '');
                            @endphp
                            <div class="ms-field" data-show-for="individual" @unless ($showDependencySelect) hidden @endunless>
                                <label for="id_dependencia">Dependencia</label>
                                <select
                                    id="id_dependencia"
                                    name="id_dependencia"
                                    data-dependency-select
                                    data-selected="{{ $selectedDependenciaId }}"
                                    {!! $dependencySelectAttrs !!}
                                >
                                    <option value="">Seleccione una dependencia</option>
                                    @foreach ($dependencias as $dependencia)
                                        <option value="{{ $dependencia->id_dependencia }}" @selected((string) $selectedDependenciaId === (string) $dependencia->id_dependencia)>
                                            {{ $dependencia->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($selectedDependencyLocked)
                                    <input type="hidden" name="id_dependencia" value="{{ $selectedDependenciaId }}" data-toggle-disabled @unless ($showDependencySelect) disabled @endunless>
                                @endif
                            </div>

                            <div
                                class="ms-field ms-field-services"
                                data-services-shell
                                data-selected-services='@json($selectedServiceIds ?? [])'
                                @if (! (($serviceSelectionEnabled ?? false) && $showDependencySelect))
                                    hidden
                                @endif
                            >
                                <div class="ms-field-heading">
                                    <span class="block text-sm font-semibold text-slate-700">Servicios</span>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Selecciona uno o varios servicios para construir el reporte individual de la dependencia.
                                    </p>
                                </div>

                                <div class="mt-3 grid gap-3 sm:grid-cols-2" data-service-checkbox-list>
                                    @if (blank($selectedDependenciaId))
                                        <p class="col-span-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">Selecciona una dependencia para listar sus servicios.</p>
                                    @elseif (collect($servicios ?? [])->isEmpty())
                                        <p class="col-span-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">La dependencia seleccionada no tiene servicios configurados.</p>
                                    @else
                                        @foreach ($servicios as $servicio)
                                            <label class="ms-service-choice">
                                                <input
                                                    type="checkbox"
                                                    name="id_servicios[]"
                                                    value="{{ $servicio->id_servicio }}"
                                                    @checked(in_array((int) $servicio->id_servicio, $selectedServiceIds ?? [], true))
                                                >
                                                <span class="ms-service-choice-copy">{{ $servicio->nombre }}</span>
                                            </label>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="ms-form-actions">
                        <button type="submit" class="ms-btn ms-btn-primary">
                            Ver reporte
                        </button>

                        @if ($pdfUrl)
                            @if ($showConclusionConfirmation)
                                <button
                                    type="button"
                                    class="ms-btn ms-btn-secondary"
                                    data-report-pdf-button
                                    data-pdf-url="{{ $pdfUrl }}"
                                    disabled
                                    aria-disabled="true"
                                >
                                    Descargar PDF
                                </button>
                            @else
                                <a href="{{ $pdfUrl }}" class="ms-btn ms-btn-secondary">
                                    Descargar PDF
                                </a>
                            @endif
                        @endif
                    </div>

                    @if ($filterError)
                        <div class="ms-inline-alert">
                            {{ $filterError }}
                        </div>
                    @elseif ($showConclusionConfirmation)
                        <p class="ms-form-note ms-form-note-highlight" data-report-pdf-note>
                            Genera y confirma la conclusion para habilitar la descarga del PDF.
                        </p>
                    @elseif (filled($pdfUnavailableReason ?? null))
                        <p class="ms-form-note ms-form-note-highlight">
                            {{ $pdfUnavailableReason }}
                        </p>
                    @else
                        <p class="ms-form-note">
                            Clasificacion de satisfaccion: Mala (1-2), Intermedia (3) y Buena (4-5).
                        </p>
                    @endif
                </form>
            </section>

            <aside class="ms-report-card ms-report-card-accent">
                <div class="ms-report-card-header">
                    <h2>Resumen del filtro</h2>
                    <p data-report-summary-text>{{ $selectionSummary }}</p>
                </div>

                <div data-report-summary-body>
                @if ($report)
                    <div class="ms-stat-grid">
                        <div class="ms-stat-card ms-stat-card-compact">
                            <span class="ms-stat-label">Encuestas</span>
                            <strong>{{ $report['totals']['survey_count'] }}</strong>
                            <small>Usuarios encuestados en el periodo</small>
                        </div>

                        <div class="ms-stat-card ms-stat-card-compact">
                            <span class="ms-stat-label">Respuestas</span>
                            <strong>{{ $report['totals']['answer_count'] }}</strong>
                            <small>Total de respuestas (5 preguntas por encuesta)</small>
                        </div>

                        <div class="ms-stat-card ms-stat-card-compact">
                            <span class="ms-stat-label">Indicador global</span>
                            <strong>{{ $report['indicators']['global']['satisfaction_percentage'] }}%</strong>
                            <small>Nivel: {{ $report['indicators']['global']['satisfaction_level'] ?? '' }}</small>
                            <small>Promedio del indicador ponderado de las 5 preguntas</small>
                        </div>

                        <div class="ms-stat-card ms-stat-card-compact">
                            <span class="ms-stat-label">Respuestas favorables (4 y 5)</span>
                            <strong>{{ $report['indicators']['global']['satisfaction_answer_percentage'] }}%</strong>
                            <small>Sobre el total de respuestas registradas</small>
                        </div>
                    </div>
                @else
                    <div class="ms-inline-alert ms-inline-alert-soft">
                        Genera el reporte para ver estadisticas consolidadas y exportar el PDF.
                    </div>
                @endif
                </div>
            </aside>
        </div>

        @if ($report)
            <div class="ms-report-results ms-report-accordion" data-report-results>
                <details class="ms-report-card ms-report-card-collapsible">
                    <summary class="ms-report-card-summary">
                        <span class="ms-report-card-summary-copy">
                            <span class="ms-report-card-summary-title">Distribucion poblacional</span>
                            <span class="ms-report-card-summary-description">Poblacion atendida por programa y estamento.</span>
                        </span>
                        <span class="ms-report-card-summary-indicator" aria-hidden="true"></span>
                    </summary>

                    <div class="ms-report-card-body">
                        <div class="ms-table-shell">
                            <table class="ms-data-table">
                                <thead>
                                    <tr>
                                        <th>Programa</th>
                                        <th>Encuestas</th>
                                        <th>Porcentaje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($report['tables']['by_program'] as $row)
                                        <tr>
                                            <td>{{ $row['programa'] }}</td>
                                            <td>{{ $row['encuestas'] }}</td>
                                            <td>{{ $row['porcentaje'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">Sin registros en el trimestre seleccionado.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="ms-table-shell">
                            <table class="ms-data-table">
                                <thead>
                                    <tr>
                                        <th>Estamento</th>
                                        <th>Encuestas</th>
                                        <th>Porcentaje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($report['tables']['by_estamento'] as $row)
                                        <tr>
                                            <td>{{ $row['estamento'] }}</td>
                                            <td>{{ $row['encuestas'] }}</td>
                                            <td>{{ $row['porcentaje'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">Sin registros en el trimestre seleccionado.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>

                <details class="ms-report-card ms-report-card-collapsible">
                    <summary class="ms-report-card-summary">
                        <span class="ms-report-card-summary-copy">
                            <span class="ms-report-card-summary-title">Servicios prestados</span>
                            <span class="ms-report-card-summary-description">Conteo de encuestas asociadas a cada servicio.</span>
                        </span>
                        <span class="ms-report-card-summary-indicator" aria-hidden="true"></span>
                    </summary>

                    <div class="ms-report-card-body">
                        <div class="ms-table-shell">
                            <table class="ms-data-table">
                                <thead>
                                    <tr>
                                        <th>Servicio</th>
                                        <th>Encuestas</th>
                                        <th>Porcentaje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($report['tables']['services'] as $row)
                                        <tr>
                                            <td>{{ $row['servicio'] }}</td>
                                            <td>{{ $row['encuestas'] }}</td>
                                            <td>{{ $row['porcentaje'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">Sin registros en el trimestre seleccionado.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>

                <details class="ms-report-card ms-report-card-collapsible">
                    <summary class="ms-report-card-summary">
                        <span class="ms-report-card-summary-copy">
                            <span class="ms-report-card-summary-title">Resultado por pregunta</span>
                            <span class="ms-report-card-summary-description">Frecuencia por valor (1 a 5) y porcentaje de satisfaccion por dimension.</span>
                        </span>
                        <span class="ms-report-card-summary-indicator" aria-hidden="true"></span>
                    </summary>

                    <div class="ms-report-card-body">
                        <div class="ms-table-shell">
                            <table class="ms-data-table">
                                <thead>
                                    <tr>
                                        <th>Pregunta</th>
                                        <th>Deficiente</th>
                                        <th>Malo</th>
                                        <th>Regular</th>
                                        <th>Bueno</th>
                                        <th>Excelente</th>
                                        <th>Indicador</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($report['questions'] as $question)
                                        <tr>
                                            <td>
                                                <strong>{{ $question['number'] }}.</strong>
                                                {{ $question['dimension'] }}
                                            </td>
                                            @foreach ($question['frequencies'] as $frequency)
                                                <td>
                                                    {{ $frequency['frequency'] }}
                                                    <span>{{ $frequency['percentage'] }}%</span>
                                                </td>
                                            @endforeach
                                            <td>{{ $question['indicator_percentage'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>

                <details class="ms-report-card ms-report-card-collapsible">
                    <summary class="ms-report-card-summary">
                        <span class="ms-report-card-summary-copy">
                            <span class="ms-report-card-summary-title">Consolidado de satisfaccion</span>
                            <span class="ms-report-card-summary-description">Usuarios satisfechos, neutros e insatisfechos por dimension.</span>
                        </span>
                        <span class="ms-report-card-summary-indicator" aria-hidden="true"></span>
                    </summary>

                    <div class="ms-report-card-body">
                        <div class="ms-table-shell">
                            <table class="ms-data-table">
                                <thead>
                                    <tr>
                                        <th>Pregunta</th>
                                        <th>Muy satisfechos</th>
                                        <th>Satisfechos</th>
                                        <th>Aceptable</th>
                                        <th>Insatisfechos</th>
                                        <th>Muy insatisfechos</th>
                                        <th>Total encuestados</th>
                                        <th>Indicador</th>
                                        <th>Nivel</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (($report['tables']['measurement_consolidated']['rows'] ?? []) as $row)
                                        <tr>
                                            <td>{{ $row['categoria'] }}</td>
                                            <td>{{ $row['usuarios_muy_satisfechos'] }}</td>
                                            <td>{{ $row['usuarios_satisfechos_nivel'] }}</td>
                                            <td>{{ $row['usuarios_aceptable'] }}</td>
                                            <td>{{ $row['usuarios_insatisfechos_nivel'] }}</td>
                                            <td>{{ $row['usuarios_muy_insatisfechos'] }}</td>
                                            <td>{{ $row['total'] }}</td>
                                            <td>{{ $row['indicador_porcentaje'] }}%</td>
                                            <td>{{ $row['nivel'] }}</td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td><strong>{{ $report['tables']['measurement_consolidated']['summary']['label'] ?? 'Promedio general' }}</strong></td>
                                        @foreach (['usuarios_muy_satisfechos', 'usuarios_satisfechos_nivel', 'usuarios_aceptable', 'usuarios_insatisfechos_nivel', 'usuarios_muy_insatisfechos'] as $summaryKey)
                                            <td><strong>{{ $report['tables']['measurement_consolidated']['summary'][$summaryKey] ?? 0 }}</strong></td>
                                        @endforeach
                                        <td><strong>{{ $report['tables']['measurement_consolidated']['summary']['total'] ?? 0 }}</strong></td>
                                        <td><strong>{{ $report['tables']['measurement_consolidated']['summary']['indicador_porcentaje'] ?? 0 }}%</strong></td>
                                        <td><strong>{{ $report['tables']['measurement_consolidated']['summary']['nivel'] ?? '' }}</strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>

                @if ($hasObservations || $showConclusionConfirmation)
                    <details class="ms-report-card ms-report-card-collapsible">
                        <summary class="ms-report-card-summary">
                            <span class="ms-report-card-summary-copy">
                                <span class="ms-report-card-summary-title">
                                    {{ $hasObservations ? 'Observaciones recientes' : 'Conclusion del reporte' }}
                                </span>
                                <span class="ms-report-card-summary-description">
                                    {{ $hasObservations ? 'Se muestran hasta diez comentarios del periodo consultado.' : 'No hay observaciones recientes, pero puedes redactar y confirmar la conclusion manualmente.' }}
                                </span>
                            </span>
                            <span class="ms-report-card-summary-indicator" aria-hidden="true"></span>
                        </summary>

                        <div class="ms-report-card-body">
                            @if ($hasObservations)
                                <div class="ms-observations-list">
                                    @foreach ($report['observations'] as $observation)
                                        <p>{{ $observation }}</p>
                                    @endforeach
                                </div>
                            @elseif ($showConclusionConfirmation)
                                <div class="ms-inline-alert ms-inline-alert-soft">
                                    No se registraron observaciones recientes para este periodo. Redacta y confirma la conclusion manualmente para habilitar la descarga del PDF.
                                </div>
                            @endif

                            @if ($showConclusionConfirmation)
                                <div
                                    class="ms-report-conclusion-shell"
                                    data-report-conclusion-shell
                                    data-conclusion-url="{{ $conclusionUrl }}"
                                    data-can-generate-conclusion="{{ $hasObservations ? '1' : '0' }}"
                                >
                                    <div class="ms-report-conclusion-head">
                                        <div>
                                            <h3>Conclusion editable para el PDF</h3>
                                            <p>
                                                {{ $hasObservations
                                                    ? 'La IA analizara estas observaciones y podras editar el resultado antes de descargar el reporte.'
                                                    : 'Como no hay observaciones recientes, puedes escribir la conclusion manualmente y confirmarla para habilitar el PDF.' }}
                                            </p>
                                        </div>
                                    </div>

                                    <textarea
                                        class="ms-report-conclusion-textarea"
                                        rows="6"
                                        maxlength="1200"
                                        placeholder="Escribe aqui la conclusion final. Cuando la tengas lista, oprime Concluir para habilitar el PDF."
                                        data-report-conclusion-textarea
                                    ></textarea>

                                    <div class="ms-report-conclusion-actions">
                                        <p class="ms-report-conclusion-status" data-report-conclusion-status>
                                            {{ $hasObservations
                                                ? 'Genera la conclusion y confirmala para habilitar el PDF.'
                                                : 'Escribe y confirma la conclusion para habilitar el PDF.' }}
                                        </p>

                                        <button type="button" class="ms-btn ms-btn-primary" data-report-conclude-button>
                                            Concluir
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </details>
                @endif
            </div>
        @endif
    </div>
</div>
