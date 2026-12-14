<?php

namespace Tests\Feature\Panel;

use App\Models\Dependencia;
use App\Models\Estamento;
use App\Models\Proceso;
use App\Models\Respuesta;
use App\Models\Sede;
use App\Models\Servicio;
use App\Models\User;
use App\Services\Sedes\ServicioSedes;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IndicadoresPanelTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array{proceso: Proceso, dependencia: Dependencia, servicio: Servicio}> */
    private array $estructura = [];

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-02-15 10:00:00');
        Carbon::setTestNow('2026-02-15 10:00:00');

        $this->estructura['academica'] = $this->crearEstructura(Sede::ID_MAICAO, 'Gestion Academica');
        $this->estructura['bienestar'] = $this->crearEstructura(Sede::ID_MAICAO, 'Bienestar');
        $this->estructura['fonseca'] = $this->crearEstructura(Sede::ID_FONSECA, 'Admisiones Fonseca');

        $this->crearRespuesta('academica', 5);
        $this->crearRespuesta('academica', 4);
        $this->crearRespuesta('bienestar', 2);
        $this->crearRespuesta('fonseca', 3);

        // Respuesta de otro trimestre: no debe contarse.
        $this->crearRespuesta('academica', 5, '2026-05-10 09:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_global_admin_sees_all_sedes_and_top_sede(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sede con más respuestas')
            ->assertViewHas('indicadores', function (array $indicadores): bool {
                return $indicadores['surveys'] === 4
                    && $indicadores['top_name'] === 'Sede Maicao'
                    && $indicadores['top_surveys'] === 3
                    && $indicadores['scope_label'] === 'todas las sedes';
            });
    }

    public function test_global_admin_with_selected_sede_sees_only_that_sede(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->withSession([ServicioSedes::SESSION_SCOPE_KEY => Sede::ID_MAICAO])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('indicadores', function (array $indicadores): bool {
                return $indicadores['surveys'] === 3
                    && $indicadores['top_label'] === 'Proceso con más respuestas'
                    && $indicadores['top_name'] === 'Gestion Academica';
            });
    }

    public function test_sede_admin_only_sees_their_sede(): void
    {
        $adminSede = User::factory()->create([
            'rol' => User::ROLE_ADMIN_SEDE,
            'id_sede' => Sede::ID_FONSECA,
        ]);

        $this->actingAs($adminSede)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('indicadores', fn (array $indicadores): bool => $indicadores['surveys'] === 1
                && $indicadores['top_name'] === 'Admisiones Fonseca');
    }

    public function test_process_leader_only_sees_their_process(): void
    {
        $leader = User::factory()->create([
            'rol' => User::ROLE_LIDER_PROCESO,
            'id_sede' => Sede::ID_MAICAO,
            'id_proceso' => $this->estructura['academica']['proceso']->id_proceso,
        ]);

        $this->actingAs($leader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dependencia con más respuestas')
            ->assertViewHas('indicadores', function (array $indicadores): bool {
                return $indicadores['surveys'] === 2
                    && $indicadores['satisfaction_percentage'] === 90.0
                    && $indicadores['satisfaction_level'] === 'Satisfactorio'
                    && $indicadores['average_score'] === 4.5
                    && $indicadores['scope_label'] === 'tu proceso';
            });
    }

    public function test_dependency_leader_only_sees_their_dependency(): void
    {
        $estructura = $this->estructura['bienestar'];

        $leader = User::factory()->create([
            'rol' => User::ROLE_LIDER_DEPENDENCIA,
            'id_sede' => Sede::ID_MAICAO,
            'id_proceso' => $estructura['proceso']->id_proceso,
            'id_dependencia' => $estructura['dependencia']->id_dependencia,
        ]);

        $this->actingAs($leader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Servicio con más respuestas')
            ->assertViewHas('indicadores', fn (array $indicadores): bool => $indicadores['surveys'] === 1
                && $indicadores['satisfaction_percentage'] === 40.0
                && $indicadores['satisfaction_level'] === 'Insatisfactorio'
                && $indicadores['top_name'] === 'Servicio Bienestar');
    }

    /**
     * @return array{proceso: Proceso, dependencia: Dependencia, servicio: Servicio}
     */
    private function crearEstructura(int $sedeId, string $nombre): array
    {
        $proceso = Proceso::query()->create([
            'id_sede' => $sedeId,
            'nombre' => $nombre,
            'activo' => true,
        ]);

        $dependencia = Dependencia::query()->create([
            'id_sede' => $sedeId,
            'id_proceso' => $proceso->id_proceso,
            'nombre' => 'Dependencia '.$nombre,
            'activo' => true,
        ]);

        $servicio = Servicio::query()->create([
            'id_sede' => $sedeId,
            'id_dependencia' => $dependencia->id_dependencia,
            'nombre' => 'Servicio '.$nombre,
            'activo' => true,
        ]);

        return compact('proceso', 'dependencia', 'servicio');
    }

    private function crearRespuesta(string $clave, int $calificacion, string $fecha = '2026-02-10 09:00:00'): void
    {
        $estructura = $this->estructura[$clave];
        $estamento = Estamento::query()->firstOrCreate(['nombre' => 'Estudiante']);

        Respuesta::query()->create([
            'id_sede' => $estructura['proceso']->id_sede,
            'id_estamento' => $estamento->id_estamento,
            'id_proceso' => $estructura['proceso']->id_proceso,
            'id_dependencia' => $estructura['dependencia']->id_dependencia,
            'id_servicio' => $estructura['servicio']->id_servicio,
            'pregunta1' => $calificacion,
            'pregunta2' => $calificacion,
            'pregunta3' => $calificacion,
            'pregunta4' => $calificacion,
            'pregunta5' => $calificacion,
            'fecha_respuesta' => $fecha,
        ]);
    }
}
