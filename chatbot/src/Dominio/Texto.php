<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Funciones puras de texto (sin estado ni dependencias).
 * Se agrupan en una clase final con métodos estáticos para no crear funciones globales.
 */
final class Texto
{
    private function __construct() {}

    /** Minúsculas, sin tildes ni signos: "¿Cuánto cuesta?" → "cuanto cuesta". */
    public static function normalizar(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        $s = preg_replace('/[^a-z0-9 ]+/u', ' ', $s) ?? '';
        return trim(preg_replace('/\s+/', ' ', $s) ?? '');
    }

    /** ¿El texto normalizado contiene alguna de las frases como palabras completas? */
    public static function tiene(string $normalizado, array $frases): bool
    {
        foreach ($frases as $f) {
            $f = self::normalizar((string)$f);
            if ($f !== '' && preg_match('/(^| )' . preg_quote($f, '/') . '($| )/u', $normalizado) === 1) {
                return true;
            }
        }
        return false;
    }

    /** Quita Markdown y LaTeX simples que a veces devuelve la IA. */
    public static function limpiarFormato(string $texto): string
    {
        $texto = str_replace(['\\times', '\\cdot', '\\div'], ['×', '×', '÷'], $texto);
        $texto = preg_replace('/\$\$(.*?)\$\$/s', '$1', $texto) ?? $texto;
        $texto = preg_replace('/\$([^$\n]+?)\$/', '$1', $texto) ?? $texto;
        $texto = preg_replace('/\*\*(.*?)\*\*/s', '$1', $texto) ?? $texto;
        $texto = preg_replace('/__(.*?)__/s', '$1', $texto) ?? $texto;
        $texto = preg_replace('/^[ \t]*[\*\-][ \t]+/m', '• ', $texto) ?? $texto;
        $texto = preg_replace('/^#{1,6}\s*/m', '', $texto) ?? $texto;
        $texto = str_replace(['`', '**', '__'], '', $texto);
        return trim($texto);
    }

    /** Recorta a una longitud máxima en UTF-8, agregando «…». */
    public static function recortar(string $texto, int $max): string
    {
        $texto = trim($texto);
        return mb_strlen($texto, 'UTF-8') > $max ? mb_substr($texto, 0, $max, 'UTF-8') . '…' : $texto;
    }

    /** "🎂 Cumpleaños" → "Cumpleaños". */
    public static function sinEmoji(string $etiqueta): string
    {
        return trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $etiqueta) ?? $etiqueta);
    }

    /** Monto en soles: 70 → "S/ 70.00". */
    public static function soles(float $monto): string
    {
        return 'S/ ' . number_format($monto, 2, '.', ',');
    }
}
