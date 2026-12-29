<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Limitador;

/**
 * Cuota por clave (p. ej. una IP) con ventana deslizante, guardada en archivos temporales.
 * No depende de cookies: borrar la sesión no evita el límite. No requiere tablas.
 */
final class LimitadorArchivo implements Limitador
{
    public function __construct(
        private readonly string $directorio,
        private readonly int $maximo,
        private readonly int $ventanaSeg,
    ) {}

    public function permitir(string $clave): bool
    {
        if (!is_dir($this->directorio) && !@mkdir($this->directorio, 0700, true) && !is_dir($this->directorio)) {
            return true;   // si no se puede escribir, no se bloquea al cliente
        }
        $fp = @fopen($this->directorio . DIRECTORY_SEPARATOR . hash('sha256', $clave) . '.json', 'c+');
        if ($fp === false) {
            return true;
        }
        try {
            flock($fp, LOCK_EX);
            $ahora = time();
            $marcas = json_decode((string)stream_get_contents($fp), true);
            $marcas = array_values(array_filter(is_array($marcas) ? $marcas : [], fn($t) => is_int($t) && $t > $ahora - $this->ventanaSeg));
            $permitido = count($marcas) < $this->maximo;
            if ($permitido) {
                $marcas[] = $ahora;
            }
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string)json_encode($marcas));
            return $permitido;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
}
