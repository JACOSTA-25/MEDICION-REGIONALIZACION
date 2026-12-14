<?php

namespace Tests\Unit;

use App\Support\IndicadorSatisfaccion;
use PHPUnit\Framework\TestCase;

class IndicadorSatisfaccionTest extends TestCase
{
    /**
     * Datos reales del informe de la sede principal (2do trimestre 2026, 68 encuestados).
     */
    public function test_reproduce_los_valores_del_excel_de_la_sede_principal(): void
    {
        $preguntas = [
            // [muy satisfecho, satisfecho, aceptable, insatisfecho, muy insatisfecho] => indicador esperado
            [[43, 24, 0, 0, 1], 91.76],
            [[33, 31, 3, 1, 0], 88.24],
            [[31, 33, 3, 0, 1], 87.35],
            [[33, 33, 1, 1, 0], 88.82],
            [[38, 27, 2, 1, 0], 90.00],
        ];

        $indicadores = [];

        foreach ($preguntas as [$conteos, $esperado]) {
            $puntaje = $conteos[0] * 5 + $conteos[1] * 4 + $conteos[2] * 3 + $conteos[3] * 2 + $conteos[4];
            $indicador = IndicadorSatisfaccion::porcentaje($puntaje, array_sum($conteos));

            $this->assertEquals($esperado, $indicador);
            $this->assertSame('Satisfactorio', IndicadorSatisfaccion::nivel($indicador));
            $indicadores[] = IndicadorSatisfaccion::porcentajeExacto($puntaje, array_sum($conteos));
        }

        // Hoja INDICADOR, celda R11: 89,24 %.
        $this->assertEquals(89.24, IndicadorSatisfaccion::promedio($indicadores));
    }

    public function test_usa_los_cortes_de_nivel_del_excel(): void
    {
        $this->assertSame('Insatisfactorio', IndicadorSatisfaccion::nivel(59));
        $this->assertSame('Aceptable', IndicadorSatisfaccion::nivel(59.01));
        $this->assertSame('Aceptable', IndicadorSatisfaccion::nivel(79));
        $this->assertSame('Satisfactorio', IndicadorSatisfaccion::nivel(79.5));
        $this->assertSame('Satisfactorio', IndicadorSatisfaccion::nivel(94));
        $this->assertSame('Muy satisfactorio', IndicadorSatisfaccion::nivel(94.01));
        $this->assertSame(0.0, IndicadorSatisfaccion::porcentaje(0, 0));
    }
}
