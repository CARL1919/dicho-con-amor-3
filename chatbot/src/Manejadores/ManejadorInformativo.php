<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Dominio\{Conversacion, Mensaje};

/**
 * Respuestas informativas rápidas (horario, pagos, delivery...).
 * Solo atienden consultas SIMPLES: si el clasificador marcó la consulta como compleja
 * («¿hacen delivery y aceptan Yape?»), la dejan pasar para que la resuelva la IA.
 */
abstract class ManejadorInformativo extends ManejadorPorPalabras
{
    protected function puedeManejar(Mensaje $mensaje, Conversacion $conversacion): bool
    {
        return !$mensaje->esComplejo() && $this->coincide($mensaje, $conversacion);
    }
}
