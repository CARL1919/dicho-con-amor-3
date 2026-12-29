<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\ProveedorIA;
use App\Dominio\{RespuestaIA, SolicitudIA};

/**
 * Doble de pruebas y modo «sin clave»: polimorfismo en acción
 * (misma interfaz que GeminiAdapter, otro comportamiento).
 * Con respuesta null deja pasar el mensaje al siguiente eslabón (búsqueda / respaldo).
 */
final class IASimulada implements ProveedorIA
{
    public int $llamadas = 0;
    public ?SolicitudIA $ultimaSolicitud = null;

    public function __construct(private readonly ?RespuestaIA $respuesta = null) {}

    /** @param int[] $productosIds */
    public static function queResponde(string $texto, array $productosIds = [], bool $derivarHumano = false): self
    {
        return new self(new RespuestaIA($texto, $productosIds, [], $derivarHumano, 'simulada'));
    }

    public function nombre(): string
    {
        return 'simulada';
    }

    public function responder(SolicitudIA $solicitud): ?RespuestaIA
    {
        $this->llamadas++;
        $this->ultimaSolicitud = $solicitud;
        return $this->respuesta;
    }
}
