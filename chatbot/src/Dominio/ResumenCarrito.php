<?php
declare(strict_types=1);

namespace App\Dominio;

/** Objeto de valor: lo que el cliente tiene en su carrito en este momento. */
final class ResumenCarrito
{
    /** @param list<array{producto:string, cantidad:int, precio:float}> $items */
    public function __construct(
        public readonly array $items = [],
        public readonly float $subtotal = 0.0,
    ) {}

    public function estaVacio(): bool
    {
        return $this->items === [] || $this->subtotal <= 0;
    }

    /** Cuánto falta para llegar a un monto (0 si ya lo alcanza). */
    public function faltaPara(float $monto): float
    {
        return max(0.0, round($monto - $this->subtotal, 2));
    }

    public function aContextoIA(): array
    {
        return ['items' => $this->items, 'subtotal' => round($this->subtotal, 2)];
    }
}
