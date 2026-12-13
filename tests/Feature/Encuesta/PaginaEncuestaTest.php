<?php

namespace Tests\Feature\Encuesta;

use App\Models\Sede;
use Database\Seeders\EstamentoSeeder;
use Database\Seeders\EstructuraOrganizacionalSeeder;
use Database\Seeders\ProgramaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginaEncuestaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            EstamentoSeeder::class,
            ProgramaSeeder::class,
            EstructuraOrganizacionalSeeder::class,
        ]);
    }

    public function test_guest_can_open_the_public_survey(): void
    {
        $response = $this->get(route('survey.create'));

        $response->assertOk();
        $response->assertSee('Selecciona tu sede');
        $response->assertSee('Sede Maicao');
        $response->assertSee('Sede Fonseca');
        $response->assertSee('Sede Villanueva');
        $response->assertSee('Sede Riohacha');
    }

    public function test_guest_can_open_the_public_survey_for_a_specific_sede(): void
    {
        $response = $this->get(route('survey.create', ['sede' => 'maicao']));

        $response->assertOk();
        $response->assertSee('Encuesta de satisfacción del servicio');
        $response->assertSee('Seleccione un estamento');
        $response->assertSee(Sede::query()->findOrFail(Sede::ID_MAICAO)->nombre);
        $response->assertSee('name="contact_name"', false);
    }

    public function test_guest_can_open_the_public_survey_for_riohacha(): void
    {
        $response = $this->get(route('survey.create', ['sede' => 'riohacha']));

        $response->assertOk();
        $response->assertSee('Sede Riohacha');
    }

    public function test_dashboard_remains_protected_by_authentication(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }
}
