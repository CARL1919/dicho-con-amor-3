<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\ConfiguracionTienda;

final class ConfiguracionMemoria implements ConfiguracionTienda
{
    /** @param array<string,string> $valores */
    public function __construct(private readonly array $valores = []) {}

    public function valor(string $clave): string
    {
        return trim($this->valores[$clave] ?? '');
    }
}
