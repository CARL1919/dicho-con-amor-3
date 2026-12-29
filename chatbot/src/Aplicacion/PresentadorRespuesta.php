<?php
declare(strict_types=1);

namespace App\Aplicacion;

use App\Contratos\Enlaces;
use App\Dominio\{Producto, Respuesta, Texto};

/**
 * Convierte una Respuesta del dominio en el JSON que entiende el widget del chat.
 * Datos internos (intención, motor, mensaje sensible) NO se envían al navegador.
 */
final class PresentadorRespuesta
{
    public function __construct(private readonly Enlaces $enlaces) {}

    public function aArreglo(Respuesta $r, ?int $idRegistro = null): array
    {
        $datos = ['texto' => $r->texto, 'origen' => $r->origen->value];
        if ($r->productos !== []) {
            $datos['productos'] = array_map(fn(Producto $p) => $this->tarjeta($p), $r->productos);
        }
        if ($r->enlace !== null) {
            $datos['enlace'] = ['texto' => $r->enlace->texto, 'url' => $r->enlace->url];
        }
        if ($r->botones !== []) {
            $datos['botones'] = $r->botones;
        }
        if ($idRegistro !== null) {
            $datos['id'] = $idRegistro;
        }
        return $datos;
    }

    private function tarjeta(Producto $p): array
    {
        return [
            'id'     => $p->id,
            'nombre' => $p->nombre,
            'precio' => Texto::soles($p->precio),
            'oferta' => $p->enOferta() ? Texto::soles((float)$p->precioOferta) : null,
            'stock'  => $p->stock,
            'url'    => $this->enlaces->tienda('producto.php?id=' . $p->id),
            'img'    => $p->imagen,
        ];
    }
}
