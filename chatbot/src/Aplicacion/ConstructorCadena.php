<?php
declare(strict_types=1);

namespace App\Aplicacion;

use App\Contratos\Manejador;
use LogicException;

/** Patrón BUILDER sencillo: arma la cadena de responsabilidad en el orden recibido (el orden es la prioridad). */
final class ConstructorCadena
{
    /** @var Manejador[] */
    private array $eslabones = [];

    public function agregar(Manejador $manejador): self
    {
        $this->eslabones[] = $manejador;
        return $this;
    }

    public function construir(): Manejador
    {
        if ($this->eslabones === []) {
            throw new LogicException('La cadena no tiene eslabones.');
        }
        for ($i = 0; $i < count($this->eslabones) - 1; $i++) {
            $this->eslabones[$i]->establecerSiguiente($this->eslabones[$i + 1]);
        }
        return $this->eslabones[0];
    }
}
