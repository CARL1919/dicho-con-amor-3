<?php
declare(strict_types=1);

namespace App\Dominio;

use InvalidArgumentException;

/**
 * Entidad de dominio. Encapsula las reglas de precio y stock:
 *  - el precio vigente es el de oferta solo si es menor que el normal;
 *  - stock <= 0 significa agotado.
 */
final class Producto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly float $precio,
        public readonly ?float $precioOferta,
        public readonly int $stock,
        public readonly string $descripcion = '',
        public readonly string $categoria = '',
        public readonly string $imagen = '',
    ) {
        if ($id <= 0) {
            throw new InvalidArgumentException('El ID del producto debe ser positivo.');
        }
        if ($precio < 0) {
            throw new InvalidArgumentException('El precio no puede ser negativo.');
        }
    }

    public function enOferta(): bool
    {
        return $this->precioOferta !== null && $this->precioOferta > 0 && $this->precioOferta < $this->precio;
    }

    public function precioVigente(): float
    {
        return $this->enOferta() ? (float)$this->precioOferta : $this->precio;
    }

    public function agotado(): bool
    {
        return $this->stock <= 0;
    }

    public function disponibilidad(): string
    {
        return match (true) {
            $this->stock > 5 => 'disponible',
            $this->stock > 0 => "¡últimas {$this->stock} unidades!",
            default          => 'agotado por ahora',
        };
    }

    public function describir(): string
    {
        return sprintf('%s — %s (%s)', $this->nombre, Texto::soles($this->precioVigente()), $this->agotado() ? 'AGOTADO' : 'disponible');
    }

    /** Datos que se envían a la IA: solo lo necesario y siempre desde la base de datos. */
    public function aContextoIA(): array
    {
        return [
            'id'            => $this->id,
            'producto'      => $this->nombre,
            'categoria'     => $this->categoria,
            'descripcion'   => Texto::recortar(strip_tags($this->descripcion), 160),
            'precio'        => $this->precio,
            'precio_oferta' => $this->enOferta() ? $this->precioOferta : null,
            'stock'         => $this->stock,
        ];
    }
}
