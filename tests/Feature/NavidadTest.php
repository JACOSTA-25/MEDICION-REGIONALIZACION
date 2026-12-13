<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class NavidadTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_decoracion_aparece_en_temporada_navidena(): void
    {
        Carbon::setTestNow('2026-12-15 10:00:00');
        config(['elisa.navidad' => 'auto']);

        $this->get('/login')->assertOk()->assertSee('assets/js/navidad.js', false);
    }

    public function test_decoracion_no_aparece_fuera_de_temporada(): void
    {
        Carbon::setTestNow('2027-01-07 10:00:00');
        config(['elisa.navidad' => 'auto']);

        $this->get('/login')->assertOk()->assertDontSee('assets/js/navidad.js', false);
    }

    public function test_decoracion_se_puede_apagar(): void
    {
        Carbon::setTestNow('2026-12-24 10:00:00');
        config(['elisa.navidad' => 'off']);

        $this->get('/login')->assertOk()->assertDontSee('assets/js/navidad.js', false);
    }
}
