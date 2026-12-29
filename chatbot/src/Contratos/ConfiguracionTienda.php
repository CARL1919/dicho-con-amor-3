<?php
declare(strict_types=1);

namespace App\Contratos;

/** Datos que el administrador edita en Configuración (horario, pagos, delivery...). */
interface ConfiguracionTienda
{
    /** Valor configurado o un texto por defecto; '' si no existe. */
    public function valor(string $clave): string;
}
