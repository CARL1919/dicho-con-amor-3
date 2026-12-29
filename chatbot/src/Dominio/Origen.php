<?php
declare(strict_types=1);

namespace App\Dominio;

/** Quién produjo la respuesta. El widget y el panel usan estos valores. */
enum Origen: string
{
    case REGLAS   = 'reglas';
    case IA       = 'ia';
    case BUSQUEDA = 'busqueda';
    case RESPALDO = 'respaldo';
    case ERROR    = 'error';
}
