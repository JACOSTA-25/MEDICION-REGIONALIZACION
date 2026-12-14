<?php

namespace App\Services\Panel;

use App\Support\IndicadorSatisfaccion;
use App\Models\ReportingQuarter;
use App\Models\User;
use App\Services\Reportes\ServicioTrimestresReporte;
use App\Services\Sedes\ServicioSedes;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores del trimestre actual para la pantalla de Inicio.
 *
 * Cada usuario solo ve los datos de su alcance: administradores globales la
 * sede seleccionada (o todas), administrador de sede su sede, lider de proceso
 * su proceso y lider de dependencia su dependencia.
 */
class ServicioIndicadoresPanel
{
    private const QUESTION_COLUMNS = [
        'pregunta1',
        'pregunta2',
        'pregunta3',
        'pregunta4',
        'pregunta5',
    ];

    public function __construct(
        private readonly ServicioTrimestresReporte $reportingQuarterService,
        private readonly ServicioSedes $sedeService,
    ) {}

    /**
     * @return array{
     *     quarter_label: string,
     *     quarter_period: string,
     *     previous_label: string|null,
     *     surveys: int,
     *     surveys_delta: float|null,
     *     average_score: float,
     *     satisfaction_percentage: float,
     *     satisfaction_level: string,
     *     satisfaction_delta: float|null,
     *     top_label: string,
     *     top_name: string|null,
     *     top_surveys: int,
     *     scope_label: string
     * }
     */
    public function build(User $user, ?int $selectedSedeId): array
    {
        $filters = $this->scopeFilters($user, $selectedSedeId);
        $quarters = $this->reportingQuarterService->forCurrentYear($filters['id_sede']);
        $current = $this->currentQuarter($quarters);
        $previous = $quarters->first(
            fn (ReportingQuarter $quarter): bool => (int) $quarter->quarter_number === (int) $current->quarter_number - 1
        );

        $currentTotals = $this->totals($this->baseQuery($current, $filters));
        $previousTotals = $previous ? $this->totals($this->baseQuery($previous, $filters)) : null;

        [$topLabel, $topName, $topSurveys] = $this->topEntity($user, $filters, $current);

        return [
            'quarter_label' => $current->label(),
            'quarter_period' => $current->periodLabel(),
            'previous_label' => $previous?->label(),
            'surveys' => $currentTotals['surveys'],
            'surveys_delta' => $previousTotals && $previousTotals['surveys'] > 0
                ? round((($currentTotals['surveys'] - $previousTotals['surveys']) / $previousTotals['surveys']) * 100)
                : null,
            'average_score' => $currentTotals['average_score'],
            'satisfaction_percentage' => $currentTotals['satisfaction_percentage'],
            'satisfaction_level' => IndicadorSatisfaccion::nivel($currentTotals['satisfaction_percentage']),
            'satisfaction_delta' => $previousTotals && $previousTotals['surveys'] > 0 && $currentTotals['surveys'] > 0
                ? round($currentTotals['satisfaction_percentage'] - $previousTotals['satisfaction_percentage'], 1)
                : null,
            'top_label' => $topLabel,
            'top_name' => $topName,
            'top_surveys' => $topSurveys,
            'scope_label' => $this->scopeLabel($user, $filters),
        ];
    }

    /**
     * @return array{id_sede: int|null, id_proceso: int|null, id_dependencia: int|null}
     */
    private function scopeFilters(User $user, ?int $selectedSedeId): array
    {
        $filters = [
            'id_sede' => $user->hasGlobalSedeAccess() ? $selectedSedeId : ($user->id_sede ? (int) $user->id_sede : null),
            'id_proceso' => null,
            'id_dependencia' => null,
        ];

        if (($user->isLiderProceso() || $user->isLiderDependencia()) && $user->id_proceso) {
            $filters['id_proceso'] = (int) $user->id_proceso;
        }

        if ($user->isLiderDependencia() && $user->id_dependencia) {
            $filters['id_dependencia'] = (int) $user->id_dependencia;
        }

        return $filters;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ReportingQuarter>  $quarters
     */
    private function currentQuarter($quarters): ReportingQuarter
    {
        $today = now(config('app.timezone'))->startOfDay();

        $matched = $quarters->first(
            fn (ReportingQuarter $quarter): bool => $quarter->start_date && $quarter->end_date
                && $today->betweenIncluded($quarter->start_date, $quarter->end_date)
        );

        if ($matched) {
            return $matched;
        }

        $started = $quarters->filter(
            fn (ReportingQuarter $quarter): bool => $quarter->start_date && $quarter->start_date->lte($today)
        );

        return $started->last() ?? $quarters->first();
    }

    /**
     * @param  array{id_sede: int|null, id_proceso: int|null, id_dependencia: int|null}  $filters
     */
    private function baseQuery(ReportingQuarter $quarter, array $filters): Builder
    {
        return DB::table('respuesta')
            ->whereDate('respuesta.fecha_respuesta', '>=', $quarter->start_date->toDateString())
            ->whereDate('respuesta.fecha_respuesta', '<=', $quarter->end_date->toDateString())
            ->when($filters['id_sede'] !== null, fn (Builder $query) => $query->where('respuesta.id_sede', $filters['id_sede']))
            ->when($filters['id_proceso'] !== null, fn (Builder $query) => $query->where('respuesta.id_proceso', $filters['id_proceso']))
            ->when($filters['id_dependencia'] !== null, fn (Builder $query) => $query->where('respuesta.id_dependencia', $filters['id_dependencia']));
    }

    /**
     * @return array{surveys: int, average_score: float, satisfaction_percentage: float}
     */
    private function totals(Builder $query): array
    {
        $valid = $this->expression('valid');
        $satisfied = $this->expression('satisfied');
        $score = $this->expression('score');

        $row = $query
            ->selectRaw('COUNT(*) as surveys')
            ->selectRaw("SUM({$valid}) as valid_answers")
            ->selectRaw("SUM({$satisfied}) as satisfied_answers")
            ->selectRaw("SUM({$score}) as score_sum")
            ->first();

        $validAnswers = (int) ($row?->valid_answers ?? 0);

        return [
            'surveys' => (int) ($row?->surveys ?? 0),
            'average_score' => $validAnswers > 0 ? round(((int) $row->score_sum) / $validAnswers, 1) : 0.0,
            // Formula de la sede principal: suma(respuesta x nivel) / (respuestas x 5).
            'satisfaction_percentage' => round(IndicadorSatisfaccion::porcentaje((int) ($row?->score_sum ?? 0), $validAnswers), 1),
        ];
    }

    /**
     * @param  array{id_sede: int|null, id_proceso: int|null, id_dependencia: int|null}  $filters
     * @return array{0: string, 1: string|null, 2: int}
     */
    private function topEntity(User $user, array $filters, ReportingQuarter $quarter): array
    {
        [$label, $table, $key] = match (true) {
            $user->isLiderDependencia() => ['Servicio con más respuestas', 'servicio', 'id_servicio'],
            $user->isLiderProceso() => ['Dependencia con más respuestas', 'dependencia', 'id_dependencia'],
            $filters['id_sede'] === null => ['Sede con más respuestas', 'sede', 'id_sede'],
            default => ['Proceso con más respuestas', 'proceso', 'id_proceso'],
        };

        $row = $this->baseQuery($quarter, $filters)
            ->join($table, "{$table}.{$key}", '=', "respuesta.{$key}")
            ->groupBy("respuesta.{$key}", "{$table}.nombre")
            ->select("{$table}.nombre as nombre")
            ->selectRaw('COUNT(*) as total')
            ->orderByDesc('total')
            ->orderBy("{$table}.nombre")
            ->first();

        return [$label, $row?->nombre, (int) ($row?->total ?? 0)];
    }

    /**
     * @param  array{id_sede: int|null, id_proceso: int|null, id_dependencia: int|null}  $filters
     */
    private function scopeLabel(User $user, array $filters): string
    {
        if ($user->isLiderDependencia()) {
            return 'tu dependencia';
        }

        if ($user->isLiderProceso()) {
            return 'tu proceso';
        }

        if ($filters['id_sede'] === null) {
            return 'todas las sedes';
        }

        return $this->sedeService->selectionLabel($filters['id_sede']);
    }

    private function expression(string $type): string
    {
        $parts = [];

        foreach (self::QUESTION_COLUMNS as $column) {
            $parts[] = match ($type) {
                'valid' => "CASE WHEN respuesta.{$column} BETWEEN 1 AND 5 THEN 1 ELSE 0 END",
                'satisfied' => "CASE WHEN respuesta.{$column} IN (4, 5) THEN 1 ELSE 0 END",
                'score' => "CASE WHEN respuesta.{$column} BETWEEN 1 AND 5 THEN respuesta.{$column} ELSE 0 END",
            };
        }

        return implode(' + ', $parts);
    }
}
