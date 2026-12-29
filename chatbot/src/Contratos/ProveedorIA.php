<?php
declare(strict_types=1);

namespace App\Contratos;

use App\Dominio\{RespuestaIA, SolicitudIA};

/**
 * Strategy: el sistema depende de ESTE contrato, no de Gemini (Inversión de dependencias).
 * Implementaciones: GeminiAdapter (real) e IASimulada (pruebas / sin clave).
 */
interface ProveedorIA
{
    /** null si la IA no pudo responder (sin clave, sin cuota, error de red...). */
    public function responder(SolicitudIA $solicitud): ?RespuestaIA;

    public function nombre(): string;
}
