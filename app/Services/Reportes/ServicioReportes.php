<?php

namespace App\Services\Reportes;

use App\Models\Dependencia;
use App\Models\Proceso;
use App\Models\Respuesta;
use App\Models\Sede;
use App\Models\Servicio;
use App\Support\IndicadorSatisfaccion;
use App\Support\Legacy\DatosReferenciaLegado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ServicioReportes
{
    private const QUESTION_NUMBERS = [1, 2, 3, 4, 5];

    private const SCALE_LABELS = [
        1 => 'Deficiente',
        2 => 'Malo',
        3 => 'Regular',
        4 => 'Bueno',
        5 => 'Excelente',
    ];

    private const SCALE_COLORS = [
        1 => '#FF0000',
        2 => '#FFC000',
        3 => '#FFFF00',
        4 => '#B7D7A8',
        5 => '#92D050',
    ];

    // Paleta institucional (verde azulado, cian, naranja y tonos derivados) para todas las graficas.
    private const PIE_COLORS = [
        '#01616C',
        '#29B1CC',
        '#F5A538',
        '#047D8B',
        '#CC5E50',
        '#7FC8D6',
        '#054F59',
        '#F7C27A',
        '#5B6770',
        '#A9D3D9',
    ];

    private const QUESTION_DIMENSIONS = [
        1 => 'Oportunidad y calidad',
        2 => 'Condiciones y comodidad',
        3 => 'Expectativa del servicio',
        4 => 'Informacion suministrada',
        5 => 'Trato, inclusion y lenguaje',
    ];

    private const CONSOLIDATED_CATEGORIES = [
        1 => 'Oportunidad y calidad',
        2 => 'Condiciones y comodidad',
        3 => 'Expectativa del servicio',
        4 => 'Informacion suministrada',
        5 => 'Trato, inclusion y lenguaje',
    ];

    /**
     * @return array{
     *     type: string,
     *     from: string,
     *     to: string,
     *     totals: array{survey_count: int, answer_count: int, questions_count: int},
     *     tables: array{
     *          surveyed_users: array<int, array{label: string, value: string}>,
     *          by_program: array<int, array{programa: string, encuestas: int, porcentaje: float}>,
     *          by_estamento: array<int, array{estamento: string, encuestas: int, porcentaje: float}>,
     *          services: array<int, array{servicio: string, encuestas: int, porcentaje: float}>,
     *          satisfaction_consolidated: array<int, array{
     *              number: int,
     *              dimension: string,
     *              question: string,
     *              satisfechos: int,
     *              neutros: int,
     *              insatisfechos: int,
     *              porcentaje_satisfechos: float,
     *              porcentaje_neutros: float,
     *              porcentaje_insatisfechos: float
     *          }>
     *     },
     *     questions: array<int, array{
     *          number: int,
     *          dimension: string,
     *          label: string,
     *          survey_base: int,
     *          valid_responses: int,
     *          average_score: float,
     *          frequencies: array<int, array{
     *              value: int,
     *              label: string,
     *              frequency: int,
     *              percentage: float,
     *              color: string
     *          }>,
     *          satisfaction: array{
     *              satisfied: int,
     *              neutral: int,
     *              dissatisfied: int,
     *              satisfied_percentage: float,
     *              neutral_percentage: float,
     *              dissatisfied_percentage: float
     *          }
     *     }>,
     *     indicators: array{
     *          global: array{
     *              satisfied_users: float,
     *              neutral_users: float,
     *              dissatisfied_users: float,
     *              satisfaction_percentage: float,
     *              neutral_percentage: float,
     *              dissatisfaction_percentage: float,
     *              satisfied_answers: int,
     *              neutral_answers: int,
     *              dissatisfied_answers: int,
     *              satisfaction_answer_percentage: float,
     *              neutral_answer_percentage: float,
     *              dissatisfaction_answer_percentage: float
     *          },
     *          by_question: array<int, array{
     *              number: int,
     *              dimension: string,
     *              question: string,
     *              satisfechos: int,
     *              neutros: int,
     *              insatisfechos: int,
     *              porcentaje_satisfechos: float,
     *              porcentaje_neutros: float,
     *              porcentaje_insatisfechos: float
     *          }>
     *     },
     *     charts: array{
     *          population_by_program: array{
     *              type: string,
     *              title: string,
     *              items: array<int, array{label: string, value: int, percentage: float, color: string}>
     *          },
     *          population_by_estamento: array{
     *              type: string,
     *              title: string,
     *              items: array<int, array{label: string, value: int, percentage: float, color: string}>
     *          },
     *          services: array{
     *              type: string,
     *              title: string,
     *              items: array<int, array{label: string, value: int, percentage: float, color: string}>
     *          },
     *          question_results: array<int, array{
     *              type: string,
     *              title: string,
     *              subtitle: string,
     *              items: array<int, array{label: string, value: int, percentage: float, color: string}>
     *          }>,
     *          satisfaction_by_dimension: array{
     *              type: string,
     *              title: string,
     *              items: array<int, array{label: string, value: float, color: string}>
     *          }
     *     },
     *     observations: array<int, string>
     * }
     */
    public function generate(
        string $type,
        string $from,
        string $to,
        ?int $processId = null,
        ?int $dependencyId = null,
        array $serviceIds = [],
        ?int $sedeId = null,
    ): array
    {
        $baseQuery = $this->filteredQuery($from, $to, $processId, $dependencyId, $serviceIds, $sedeId);

        $totalSurveys = (clone $baseQuery)->count('respuesta.id_respuesta');
        $totalAnswers = $totalSurveys * count(self::QUESTION_NUMBERS);

        $scopePopulation = $this->getScopePopulationTable($type, $from, $to, $processId, $dependencyId, $serviceIds, $sedeId);
        $populationByProgram = $this->getPopulationByProgram($baseQuery, $totalSurveys);
        $populationByEstamento = $this->getPopulationByEstamento($baseQuery, $totalSurveys);
        $servicesStats = $this->getServicesStats($baseQuery, $totalSurveys);

        $questionStats = $this->getQuestionStats($baseQuery, $totalSurveys);
        $satisfactionByQuestion = $this->getSatisfactionByQuestion($questionStats);
        $measurementConsolidated = $this->getMeasurementConsolidatedTable($questionStats);
        $globalIndicator = $this->getGlobalIndicator($satisfactionByQuestion, $totalSurveys, $totalAnswers);
        $observations = $this->getObservations($baseQuery);

        $serviceChartRows = $this->limitForChart($servicesStats, 'servicio');

        return [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'filters' => [
                'sede_id' => $sedeId,
                'process_id' => $processId,
                'dependency_id' => $dependencyId,
                'service_ids' => array_values($serviceIds),
            ],
            'totals' => [
                'survey_count' => $totalSurveys,
                'answer_count' => $totalAnswers,
                'questions_count' => count(self::QUESTION_NUMBERS),
            ],
            'tables' => [
                'surveyed_users' => [
                    [
                        'label' => 'Numero de usuarios encuestados',
                        'value' => (string) $totalSurveys,
                    ],
                    [
                        'label' => 'Numero total de respuestas',
                        'value' => (string) $totalAnswers,
                    ],
                ],
                'by_program' => $populationByProgram,
                'by_estamento' => $populationByEstamento,
                'services' => $servicesStats,
                'scope_population' => $scopePopulation,
                'measurement_consolidated' => $measurementConsolidated,
                'satisfaction_consolidated' => $satisfactionByQuestion,
            ],
            'questions' => $questionStats,
            'indicators' => [
                'global' => $globalIndicator,
                'by_question' => $satisfactionByQuestion,
            ],
            'charts' => [
                'population_by_program' => $this->buildPieChart(
                    'Poblacion atendida por programa',
                    $populationByProgram,
                    'programa'
                ),
                'population_by_estamento' => $this->buildPieChart(
                    'Poblacion atendida por estamento',
                    $populationByEstamento,
                    'estamento'
                ),
                'services' => $this->buildHorizontalBarChart(
                    'Servicios atendidos',
                    $serviceChartRows,
                    '#01616C'
                ),
                'question_results' => $this->buildQuestionCharts($questionStats),
                'satisfaction_by_dimension' => $this->buildVerticalBarChart(
                    'Indicador de satisfaccion por dimension',
                    array_map(static fn (array $row): array => [
                        'label' => $row['dimension'],
                        'value' => $row['indicador_porcentaje'],
                    ], $satisfactionByQuestion)
                ),
                'satisfied_users_percentage' => [
                    ...$this->buildVerticalBarChart(
                        'Indicador de satisfaccion por categoria',
                        array_map(static fn (array $row): array => [
                            'label' => self::QUESTION_DIMENSIONS[$row['question_number']],
                            'value' => $row['indicador_porcentaje'],
                        ], $measurementConsolidated['rows'])
                    ),
                    'summary' => [
                        'label' => 'Promedio general',
                        'value' => (float) $measurementConsolidated['summary']['indicador_porcentaje'],
                    ],
                ],
            ],
            'observations' => $observations,
        ];
    }

    /**
     * @return array<int, array{programa: string, encuestas: int, porcentaje: float}>
     */
    public function getPopulationByProgram(Builder $query, int $totalSurveys): array
    {
        return $this->groupedDistribution(
            $query,
            'programa',
            'id_programa',
            'Sin programa',
            $totalSurveys
        );
    }

    /**
     * @return array<int, array{estamento: string, encuestas: int, porcentaje: float}>
     */
    public function getPopulationByEstamento(Builder $query, int $totalSurveys): array
    {
        return $this->groupedDistribution(
            $query,
            'estamento',
            'id_estamento',
            'Sin estamento',
            $totalSurveys
        );
    }

    /**
     * @return array<int, array{servicio: string, encuestas: int, porcentaje: float}>
     */
    public function getServicesStats(Builder $query, int $totalSurveys): array
    {
        return $this->groupedDistribution(
            $query,
            'servicio',
            'id_servicio',
            'Sin servicio',
            $totalSurveys
        );
    }

    /**
     * @return array<int, array{
     *      number: int,
     *      dimension: string,
     *      label: string,
     *      survey_base: int,
     *      valid_responses: int,
     *      average_score: float,
     *      frequencies: array<int, array{
     *          value: int,
     *          label: string,
     *          frequency: int,
     *          percentage: float,
     *          color: string
     *      }>,
     *      satisfaction: array{
     *          satisfied: int,
     *          neutral: int,
     *          dissatisfied: int,
     *          satisfied_percentage: float,
     *          neutral_percentage: float,
     *          dissatisfied_percentage: float
     *      }
     * }>
     */
    public function getQuestionStats(Builder $query, int $totalSurveys): array
    {
        $rows = (clone $query)->get(array_map(
            static fn (int $questionNumber): string => 'pregunta'.$questionNumber,
            self::QUESTION_NUMBERS
        ));

        $questionLabels = DatosReferenciaLegado::questionLabels();
        $stats = [];

        foreach (self::QUESTION_NUMBERS as $questionNumber) {
            $stats[$questionNumber] = [
                'number' => $questionNumber,
                'dimension' => self::QUESTION_DIMENSIONS[$questionNumber],
                'label' => $questionLabels[$questionNumber] ?? ('Pregunta '.$questionNumber),
                'survey_base' => $totalSurveys,
                'valid_responses' => 0,
                'average_score' => 0.0,
                'score_sum' => 0,
                'frequencies' => array_map(
                    static fn (int $value): array => [
                        'value' => $value,
                        'label' => self::SCALE_LABELS[$value],
                        'frequency' => 0,
                        'percentage' => 0.0,
                        'color' => self::SCALE_COLORS[$value],
                    ],
                    array_keys(self::SCALE_LABELS)
                ),
            ];
        }

        foreach ($rows as $row) {
            foreach (self::QUESTION_NUMBERS as $questionNumber) {
                $value = (int) data_get($row, 'pregunta'.$questionNumber);

                if (! array_key_exists($value, self::SCALE_LABELS)) {
                    continue;
                }

                $index = $value - 1;
                $stats[$questionNumber]['frequencies'][$index]['frequency']++;
                $stats[$questionNumber]['valid_responses']++;
                $stats[$questionNumber]['score_sum'] += $value;
            }
        }

        foreach (self::QUESTION_NUMBERS as $questionNumber) {
            $question = &$stats[$questionNumber];

            foreach ($question['frequencies'] as $index => $frequencyRow) {
                // Como en el Excel: cantidad del nivel / total de respuestas de la pregunta.
                $question['frequencies'][$index]['percentage'] = $this->percentage(
                    $frequencyRow['frequency'],
                    $question['valid_responses']
                );
            }

            $satisfied = $question['frequencies'][3]['frequency'] + $question['frequencies'][4]['frequency'];
            $neutral = $question['frequencies'][2]['frequency'];
            $dissatisfied = $question['frequencies'][0]['frequency'] + $question['frequencies'][1]['frequency'];

            $question['satisfaction'] = [
                'satisfied' => $satisfied,
                'neutral' => $neutral,
                'dissatisfied' => $dissatisfied,
                'satisfied_percentage' => $this->percentage($satisfied, $totalSurveys),
                'neutral_percentage' => $this->percentage($neutral, $totalSurveys),
                'dissatisfied_percentage' => $this->percentage($dissatisfied, $totalSurveys),
            ];

            $question['average_score'] = $question['valid_responses'] > 0
                ? round($question['score_sum'] / $question['valid_responses'], 2)
                : 0.0;

            // Formula de la sede principal: suma(respuesta x nivel) / (respuestas x 5).
            $question['indicator_percentage'] = $this->weightedIndicator(
                $question['score_sum'],
                $question['valid_responses']
            );
            $question['indicator_exact'] = IndicadorSatisfaccion::porcentajeExacto(
                $question['score_sum'],
                $question['valid_responses']
            );
            $question['indicator_level'] = IndicadorSatisfaccion::nivel($question['indicator_percentage']);

            unset($question['score_sum']);
        }

        return array_values($stats);
    }

    /**
     * @param  array<int, array{
     *      number: int,
     *      dimension: string,
     *      label: string,
     *      satisfaction: array{
     *          satisfied: int,
     *          neutral: int,
     *          dissatisfied: int,
     *          satisfied_percentage: float,
     *          neutral_percentage: float,
     *          dissatisfied_percentage: float
     *      }
     * }>  $questionStats
     * @return array<int, array{
     *      number: int,
     *      dimension: string,
     *      question: string,
     *      satisfechos: int,
     *      neutros: int,
     *      insatisfechos: int,
     *      porcentaje_satisfechos: float,
     *      porcentaje_neutros: float,
     *      porcentaje_insatisfechos: float
     * }>
     */
    public function getSatisfactionByQuestion(array $questionStats): array
    {
        return array_values(array_map(
            static fn (array $question): array => [
                'number' => $question['number'],
                'dimension' => $question['dimension'],
                'question' => $question['label'],
                'satisfechos' => $question['satisfaction']['satisfied'],
                'neutros' => $question['satisfaction']['neutral'],
                'insatisfechos' => $question['satisfaction']['dissatisfied'],
                'porcentaje_satisfechos' => $question['satisfaction']['satisfied_percentage'],
                'porcentaje_neutros' => $question['satisfaction']['neutral_percentage'],
                'porcentaje_insatisfechos' => $question['satisfaction']['dissatisfied_percentage'],
                'indicador_porcentaje' => $question['indicator_percentage'],
                'indicador_exacto' => $question['indicator_exact'],
            ],
            $questionStats
        ));
    }

    /**
     * @param  array<int, array{
     *      satisfechos: int,
     *      neutros: int,
     *      insatisfechos: int,
     *      porcentaje_satisfechos: float,
     *      porcentaje_neutros: float,
     *      porcentaje_insatisfechos: float
     * }>  $satisfactionRows
     * @return array{
     *      satisfied_users: float,
     *      neutral_users: float,
     *      dissatisfied_users: float,
     *      satisfaction_percentage: float,
     *      neutral_percentage: float,
     *      dissatisfaction_percentage: float,
     *      satisfied_answers: int,
     *      neutral_answers: int,
     *      dissatisfied_answers: int,
     *      satisfaction_answer_percentage: float,
     *      neutral_answer_percentage: float,
     *      dissatisfaction_answer_percentage: float
     * }
     */
    public function getGlobalIndicator(array $satisfactionRows, int $totalSurveys, int $totalAnswers): array
    {
        if ($satisfactionRows === []) {
            return [
                'satisfied_users' => 0.0,
                'neutral_users' => 0.0,
                'dissatisfied_users' => 0.0,
                'satisfaction_percentage' => 0.0,
                'neutral_percentage' => 0.0,
                'dissatisfaction_percentage' => 0.0,
                'satisfied_answers' => 0,
                'neutral_answers' => 0,
                'dissatisfied_answers' => 0,
                'satisfaction_answer_percentage' => 0.0,
                'neutral_answer_percentage' => 0.0,
                'dissatisfaction_answer_percentage' => 0.0,
            ];
        }

        $questionCount = count($satisfactionRows);
        $satisfiedAnswers = (int) array_sum(array_column($satisfactionRows, 'satisfechos'));
        $neutralAnswers = (int) array_sum(array_column($satisfactionRows, 'neutros'));
        $dissatisfiedAnswers = (int) array_sum(array_column($satisfactionRows, 'insatisfechos'));

        $satisfiedUsers = $questionCount > 0 ? round($satisfiedAnswers / $questionCount, 2) : 0.0;
        $neutralUsers = $questionCount > 0 ? round($neutralAnswers / $questionCount, 2) : 0.0;
        $dissatisfiedUsers = $questionCount > 0 ? round($dissatisfiedAnswers / $questionCount, 2) : 0.0;

        // Indicador global = promedio de los indicadores ponderados de cada pregunta (hoja INDICADOR).
        $globalWeighted = IndicadorSatisfaccion::promedio(array_column($satisfactionRows, 'indicador_exacto'));

        return [
            'satisfied_users' => $satisfiedUsers,
            'neutral_users' => $neutralUsers,
            'dissatisfied_users' => $dissatisfiedUsers,
            'satisfaction_percentage' => $globalWeighted,
            'satisfaction_level' => IndicadorSatisfaccion::nivel($globalWeighted),
            'neutral_percentage' => $this->percentage($neutralUsers, $totalSurveys),
            'dissatisfaction_percentage' => $this->percentage($dissatisfiedUsers, $totalSurveys),
            'satisfied_answers' => $satisfiedAnswers,
            'neutral_answers' => $neutralAnswers,
            'dissatisfied_answers' => $dissatisfiedAnswers,
            'satisfaction_answer_percentage' => $this->percentage($satisfiedAnswers, $totalAnswers),
            'neutral_answer_percentage' => $this->percentage($neutralAnswers, $totalAnswers),
            'dissatisfaction_answer_percentage' => $this->percentage($dissatisfiedAnswers, $totalAnswers),
        ];
    }

    /**
     * @return array{
     *      first_column_title: string,
     *      second_column_title: string,
     *      rows: array<int, array{label: string, total: int}>,
     *      total_general: int
     * }
     */
    public function getScopePopulationTable(
        string $type,
        string $from,
        string $to,
        ?int $processId,
        ?int $dependencyId,
        array $serviceIds = [],
        ?int $sedeId = null,
    ): array {
        if ($type === 'general' && $sedeId === null) {
            return $this->getUniversityWideScopePopulationTable($from, $to);
        }

        $baseQuery = $this->filteredQuery($from, $to, $processId, $dependencyId, $serviceIds, $sedeId);

        $definition = match ($type) {
            'process' => [
                'field' => 'id_dependencia',
                'header' => 'Total encuestados del proceso',
                'items' => $processId !== null
                    ? Dependencia::query()
                        ->forSede($sedeId)
                        ->where('id_proceso', $processId)
                        ->orderBy('nombre')
                        ->get(['id_dependencia as id', 'nombre'])
                    : collect(),
                'fallback' => 'Dependencia sin catalogar',
            ],
            'individual' => $serviceIds !== []
                ? [
                    'field' => 'id_servicio',
                    'header' => 'Total encuestados del servicio',
                    'items' => Servicio::query()
                        ->forSede($sedeId)
                        ->whereIn('id_servicio', $serviceIds)
                        ->orderBy('nombre')
                        ->get(['id_servicio as id', 'nombre']),
                    'fallback' => 'Servicio sin catalogar',
                ]
                : [
                    'field' => 'id_dependencia',
                    'header' => 'Total encuestados de la dependencia',
                    'items' => $dependencyId !== null
                        ? Dependencia::query()
                            ->forSede($sedeId)
                            ->where('id_dependencia', $dependencyId)
                            ->get(['id_dependencia as id', 'nombre'])
                        : collect(),
                    'fallback' => 'Dependencia sin catalogar',
                ],
            default => [
                'field' => 'id_proceso',
                'header' => 'Total encuestados del proceso',
                'items' => Proceso::query()
                    ->forSede($sedeId)
                    ->orderBy('nombre')
                    ->get(['id_proceso as id', 'nombre']),
                'fallback' => 'Proceso sin catalogar',
            ],
        };

        $countRows = (clone $baseQuery)
            ->selectRaw('respuesta.'.$definition['field'].' as group_id, COUNT(*) as total')
            ->groupBy('group_id')
            ->get();

        $counts = [];

        foreach ($countRows as $row) {
            $key = $row->group_id === null ? 'null' : (string) $row->group_id;
            $counts[$key] = (int) $row->total;
        }

        $rows = [];

        foreach ($definition['items'] as $item) {
            $key = (string) $item->id;
            $rows[] = [
                'label' => (string) $item->nombre,
                'total' => $counts[$key] ?? 0,
            ];
            unset($counts[$key]);
        }

        if (array_key_exists('null', $counts)) {
            $rows[] = [
                'label' => $definition['fallback'],
                'total' => $counts['null'],
            ];
            unset($counts['null']);
        }

        foreach ($counts as $unmappedCount) {
            $rows[] = [
                'label' => $definition['fallback'],
                'total' => (int) $unmappedCount,
            ];
        }

        $totalGeneral = (int) array_sum(array_column($rows, 'total'));

        return [
            'first_column_title' => 'Encuestados',
            'second_column_title' => $definition['header'],
            'rows' => $rows,
            'total_general' => $totalGeneral,
        ];
    }

    /**
     * @return array{
     *      first_column_title: string,
     *      second_column_title: string,
     *      rows: array<int, array{label: string, total: int}>,
     *      total_general: int
     * }
     */
    private function getUniversityWideScopePopulationTable(string $from, string $to): array
    {
        $baseQuery = $this->filteredQuery($from, $to, null, null, [], null);

        $countsBySede = (clone $baseQuery)
            ->selectRaw('respuesta.id_sede as group_id, COUNT(*) as total')
            ->groupBy('group_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) $row->group_id => (int) $row->total]);

        $rows = [];

        foreach ($this->generalAggregatedSedes() as $sedeRow) {
            $rows[] = [
                'label' => (string) $sedeRow['nombre'],
                'total' => (int) ($countsBySede[(string) $sedeRow['id']] ?? 0),
            ];
        }

        return [
            'first_column_title' => 'Sede / Proceso',
            'second_column_title' => 'Total encuestados',
            'rows' => $rows,
            'total_general' => (int) array_sum(array_column($rows, 'total')),
        ];
    }

    /**
     * @return Collection<int, array{id:int, nombre:string}>
     */
    private function generalAggregatedSedes(): Collection
    {
        $sedes = Sede::query()
            ->orderBy('id_sede')
            ->get(['id_sede', 'nombre'])
            ->map(fn (Sede $sede): array => [
                'id' => (int) $sede->id_sede,
                'nombre' => (int) $sede->id_sede === Sede::ID_REGIONALIZACION
                    ? 'Oficina de Regionalización'
                    : (string) $sede->nombre,
            ]);

        if ($sedes->isNotEmpty()) {
            return $sedes->values();
        }

        return collect([
            ['id' => Sede::ID_MAICAO, 'nombre' => 'Sede Maicao'],
            ['id' => Sede::ID_FONSECA, 'nombre' => 'Sede Fonseca'],
            ['id' => Sede::ID_VILLANUEVA, 'nombre' => 'Sede Villanueva'],
            ['id' => Sede::ID_REGIONALIZACION, 'nombre' => 'Oficina de Regionalización'],
            ['id' => Sede::ID_RIOHACHA, 'nombre' => 'Sede Riohacha'],
        ]);
    }

    /**
     * @param  array<int, array{
     *      number: int,
     *      satisfaction: array{ satisfied: int, neutral: int, dissatisfied: int }
     * }>  $questionStats
     * @return array{
     *      rows: array<int, array{
     *          question_number: int,
     *          categoria: string,
     *          usuarios_satisfechos: int,
     *          usuarios_insatisfechos: int,
     *          usuarios_neutros: int,
     *          total: int,
     *          mejora: float,
     *          indicador: float,
     *          mejora_porcentaje: float,
     *          indicador_porcentaje: float
     *      }>,
     *      summary: array{
     *          label: string,
     *          usuarios_satisfechos: float,
     *          usuarios_insatisfechos: float,
     *          usuarios_neutros: float,
     *          total: float,
     *          mejora: float,
     *          indicador: float,
     *          mejora_porcentaje: float,
     *          indicador_porcentaje: float
     *      }
     * }
     */
    public function getMeasurementConsolidatedTable(array $questionStats): array
    {
        $rows = [];

        foreach ($questionStats as $question) {
            $frequency = static fn (int $value): int => (int) ($question['frequencies'][$value - 1]['frequency'] ?? 0);

            $satisfied = (int) $question['satisfaction']['satisfied'];
            $dissatisfied = (int) $question['satisfaction']['dissatisfied'];
            $neutral = (int) $question['satisfaction']['neutral'];
            $total = $satisfied + $dissatisfied + $neutral;

            $mejora = $total > 0 ? round($neutral / $total, 5) : 0.0;
            $indicadorPorcentaje = (float) ($question['indicator_percentage'] ?? 0.0);

            $rows[] = [
                'question_number' => $question['number'],
                'categoria' => self::CONSOLIDATED_CATEGORIES[$question['number']] ?? ('Pregunta '.$question['number']),
                'usuarios_muy_satisfechos' => $frequency(5),
                'usuarios_satisfechos_nivel' => $frequency(4),
                'usuarios_aceptable' => $frequency(3),
                'usuarios_insatisfechos_nivel' => $frequency(2),
                'usuarios_muy_insatisfechos' => $frequency(1),
                'usuarios_satisfechos' => $satisfied,
                'usuarios_insatisfechos' => $dissatisfied,
                'usuarios_neutros' => $neutral,
                'total' => $total,
                'mejora' => $mejora,
                'indicador' => round($indicadorPorcentaje / 100, 5),
                'mejora_porcentaje' => round($mejora * 100, 2),
                'indicador_porcentaje' => $indicadorPorcentaje,
                'indicador_exacto' => (float) ($question['indicator_exact'] ?? $indicadorPorcentaje),
                'nivel' => IndicadorSatisfaccion::nivel($indicadorPorcentaje),
            ];
        }

        $rowCount = count($rows);
        $average = static fn (string $key): float => $rowCount > 0
            ? round(array_sum(array_column($rows, $key)) / $rowCount, 2)
            : 0.0;

        $summaryTotal = $average('total');
        $summaryNeutral = $average('usuarios_neutros');
        $summaryMejora = $summaryTotal > 0 ? round($summaryNeutral / $summaryTotal, 5) : 0.0;
        // Igual que la hoja INDICADOR: el indicador general es el promedio de los indicadores por pregunta.
        $summaryIndicadorPorcentaje = IndicadorSatisfaccion::promedio(array_column($rows, 'indicador_exacto'));

        return [
            'rows' => $rows,
            'summary' => [
                'label' => 'Promedio general',
                'usuarios_muy_satisfechos' => $average('usuarios_muy_satisfechos'),
                'usuarios_satisfechos_nivel' => $average('usuarios_satisfechos_nivel'),
                'usuarios_aceptable' => $average('usuarios_aceptable'),
                'usuarios_insatisfechos_nivel' => $average('usuarios_insatisfechos_nivel'),
                'usuarios_muy_insatisfechos' => $average('usuarios_muy_insatisfechos'),
                'usuarios_satisfechos' => $average('usuarios_satisfechos'),
                'usuarios_insatisfechos' => $average('usuarios_insatisfechos'),
                'usuarios_neutros' => $summaryNeutral,
                'total' => $summaryTotal,
                'mejora' => $summaryMejora,
                'indicador' => round($summaryIndicadorPorcentaje / 100, 5),
                'mejora_porcentaje' => round($summaryMejora * 100, 2),
                'indicador_porcentaje' => $summaryIndicadorPorcentaje,
                'nivel' => IndicadorSatisfaccion::nivel($summaryIndicadorPorcentaje),
            ],
        ];
    }

    /**
     * Indicador ponderado de la sede principal: suma(respuesta x nivel) / (respuestas x 5) x 100.
     */
    private function weightedIndicator(int $scoreSum, int $validAnswers): float
    {
        return IndicadorSatisfaccion::porcentaje($scoreSum, $validAnswers);
    }

    private function filteredQuery(
        string $from,
        string $to,
        ?int $processId,
        ?int $dependencyId,
        array $serviceIds = [],
        ?int $sedeId = null,
    ): Builder
    {
        return Respuesta::query()
            ->when($sedeId !== null, fn (Builder $query) => $query->where('respuesta.id_sede', $sedeId))
            ->whereDate('fecha_respuesta', '>=', $from)
            ->whereDate('fecha_respuesta', '<=', $to)
            ->when($processId !== null, fn (Builder $query) => $query->where('respuesta.id_proceso', $processId))
            ->when($dependencyId !== null, fn (Builder $query) => $query->where('respuesta.id_dependencia', $dependencyId))
            ->when($serviceIds !== [], fn (Builder $query) => $query->whereIn('respuesta.id_servicio', $serviceIds));
    }

    /**
     * @return array<int, array{label: string, value: int, percentage: float, color: string}>
     */
    private function pieItems(array $rows, string $labelKey): array
    {
        $items = [];

        foreach ($rows as $index => $row) {
            $items[] = [
                'label' => $row[$labelKey],
                'value' => $row['encuestas'],
                'percentage' => $row['porcentaje'],
                'color' => self::PIE_COLORS[$index % count(self::PIE_COLORS)],
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, array{label: string, value: int, percentage: float}>  $rows
     * @return array{
     *      type: string,
     *      title: string,
     *      items: array<int, array{label: string, value: int, percentage: float, color: string}>
     * }
     */
    private function buildHorizontalBarChart(string $title, array $rows, string $defaultColor): array
    {
        return [
            'type' => 'bar-horizontal',
            'title' => $title,
            'items' => array_map(
                static fn (array $row): array => [
                    'label' => $row['label'],
                    'value' => $row['value'],
                    'percentage' => $row['percentage'],
                    'color' => $defaultColor,
                ],
                $rows
            ),
        ];
    }

    /**
     * @return array{
     *      type: string,
     *      title: string,
     *      items: array<int, array{label: string, value: float, color: string}>
     * }
     */
    private function buildVerticalBarChart(string $title, array $rows): array
    {
        return [
            'type' => 'bar-vertical',
            'title' => $title,
            'items' => array_values(array_map(
                static fn (array $row): array => [
                    'label' => $row['label'],
                    'value' => (float) $row['value'],
                    'color' => '#29B1CC',
                ],
                $rows
            )),
        ];
    }

    /**
     * @return array{
     *      type: string,
     *      title: string,
     *      items: array<int, array{label: string, value: int, percentage: float, color: string}>
     * }
     */
    private function buildPieChart(string $title, array $rows, string $labelKey): array
    {
        return [
            'type' => 'pie',
            'title' => $title,
            'items' => $this->pieItems($rows, $labelKey),
        ];
    }

    /**
     * @param  array<int, array{
     *      number: int,
     *      dimension: string,
     *      frequencies: array<int, array{
     *          label: string,
     *          frequency: int,
     *          percentage: float,
     *          color: string
     *      }>
     * }>  $questionStats
     * @return array<int, array{
     *      type: string,
     *      title: string,
     *      subtitle: string,
     *      items: array<int, array{label: string, value: int, percentage: float, color: string}>
     * }>
     */
    private function buildQuestionCharts(array $questionStats): array
    {
        $charts = [];

        foreach ($questionStats as $question) {
            // Cinco niveles, como el grafico de cada pregunta en el Excel.
            $levels = [
                5 => ['Muy satisfecho', '#01616C'],
                4 => ['Satisfecho', '#29B1CC'],
                3 => ['Aceptable', '#F5A538'],
                2 => ['Insatisfecho', '#E07B45'],
                1 => ['Muy insatisfecho', '#B5413A'],
            ];
            $items = [];

            foreach ($levels as $value => [$label, $color]) {
                $frequencyRow = $question['frequencies'][$value - 1] ?? [];
                $items[] = [
                    'label' => $label,
                    'value' => (int) ($frequencyRow['frequency'] ?? 0),
                    'percentage' => (float) ($frequencyRow['percentage'] ?? 0.0),
                    'color' => $color,
                ];
            }

            $charts[] = [
                'type' => 'pie',
                'title' => $question['dimension'],
                'subtitle' => 'Pregunta '.$question['number'],
                'items' => $items,
                'indicator' => (float) ($question['indicator_percentage'] ?? 0.0),
                'level' => (string) ($question['indicator_level'] ?? ''),
                'total' => (int) ($question['valid_responses'] ?? 0),
            ];
        }

        return $charts;
    }

    /**
     * @return array<int, array{label: string, value: int, percentage: float}>
     */
    private function limitForChart(array $rows, string $labelKey, int $limit = 15): array
    {
        if (count($rows) <= $limit) {
            return array_values(array_map(
                static fn (array $row) => [
                    'label' => $row[$labelKey],
                    'value' => $row['encuestas'],
                    'percentage' => $row['porcentaje'],
                ],
                $rows
            ));
        }

        $head = array_slice($rows, 0, $limit - 1);
        $tail = array_slice($rows, $limit - 1);

        $otherCount = array_sum(array_column($tail, 'encuestas'));
        $otherPercentage = round(array_sum(array_column($tail, 'porcentaje')), 2);

        $head[] = [
            $labelKey => 'Otros servicios ('.count($tail).')',
            'encuestas' => $otherCount,
            'porcentaje' => $otherPercentage,
        ];

        return array_values(array_map(
            static fn (array $row) => [
                'label' => $row[$labelKey],
                'value' => $row['encuestas'],
                'percentage' => $row['porcentaje'],
            ],
            $head
        ));
    }

    /**
     * @return array<int, string>
     */
    private function getObservations(Builder $query): array
    {
        return (clone $query)
            ->whereNotNull('observaciones')
            ->where('observaciones', '!=', '')
            ->orderByDesc('fecha_respuesta')
            ->limit(10)
            ->pluck('observaciones')
            ->map(static fn (string $observation): string => trim($observation))
            ->filter(static fn (string $observation): bool => $observation !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{encuestas: int, porcentaje: float}>
     */
    private function groupedDistribution(
        Builder $baseQuery,
        string $table,
        string $foreignKey,
        string $fallbackLabel,
        int $totalSurveys
    ): array {
        $rows = (clone $baseQuery)
            ->leftJoin($table, 'respuesta.'.$foreignKey, '=', $table.'.'.$foreignKey)
            ->selectRaw(
                'COALESCE(NULLIF(TRIM('.$table.'.nombre), \'\'), ?) as label, COUNT(*) as total',
                [$fallbackLabel]
            )
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();

        $labelKey = match ($table) {
            'programa' => 'programa',
            'estamento' => 'estamento',
            default => 'servicio',
        };

        return $rows->map(fn ($row): array => [
            $labelKey => (string) $row->label,
            'encuestas' => (int) $row->total,
            'porcentaje' => $this->percentage((int) $row->total, $totalSurveys),
        ])->values()->all();
    }

    private function percentage(float|int $value, int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($value / $total) * 100, 2);
    }
}
