<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Limitador;

/**
 * Patrón COMPOSITE: varios limitadores se usan como uno solo.
 * Ej.: 30 mensajes/minuto por sesión Y 60/minuto por IP. Quien lo usa no sabe cuántos hay.
 */
final class LimitadorCompuesto implements Limitador
{
    /** @var Limitador[] */
    private readonly array $limitadores;

    public function __construct(Limitador ...$limitadores)
    {
        $this->limitadores = $limitadores;
    }

    public function permitir(string $clave): bool
    {
        foreach ($this->limitadores as $l) {
            if (!$l->permitir($clave)) {
                return false;
            }
        }
        return true;
    }
}
