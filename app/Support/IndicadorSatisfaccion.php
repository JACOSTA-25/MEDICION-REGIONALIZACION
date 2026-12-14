<?php

namespace App\Support;

/**
 * Formula y niveles del informe de medicion del servicio de la sede principal
 * (hojas PREGUNTA 1-5 e INDICADOR del Excel institucional).
 */
final class IndicadorSatisfaccion
{
    /**
     * suma(respuesta x nivel) / (respuestas x 5) x 100, redondeado a 2 decimales.
     */
    public static function porcentaje(int|float $sumaPuntajes, int $respuestasValidas): float
    {
        return round(self::porcentajeExacto($sumaPuntajes, $respuestasValidas), 2);
    }

    /**
     * Mismo calculo sin redondear, para promediar preguntas igual que el Excel.
     */
    public static function porcentajeExacto(int|float $sumaPuntajes, int $respuestasValidas): float
    {
        if ($respuestasValidas <= 0) {
            return 0.0;
        }

        return ($sumaPuntajes / ($respuestasValidas * 5)) * 100;
    }

    /**
     * Promedio de los indicadores de cada pregunta (hoja INDICADOR), redondeado a 2 decimales.
     *
     * @param  array<int, int|float>  $indicadoresExactos
     */
    public static function promedio(array $indicadoresExactos): float
    {
        if ($indicadoresExactos === []) {
            return 0.0;
        }

        return round(array_sum($indicadoresExactos) / count($indicadoresExactos), 2);
    }

    /**
     * Mismos cortes que la formula del Excel: <=59 %, <=79 %, <=94 %.
     */
    public static function nivel(int|float $porcentaje): string
    {
        return match (true) {
            $porcentaje <= 59 => 'Insatisfactorio',
            $porcentaje <= 79 => 'Aceptable',
            $porcentaje <= 94 => 'Satisfactorio',
            default => 'Muy satisfactorio',
        };
    }
}
