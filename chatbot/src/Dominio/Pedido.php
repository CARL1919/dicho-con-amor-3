<?php
declare(strict_types=1);

namespace App\Dominio;

use DateTimeImmutable;

/** Entidad: pedido de un cliente, ya verificado con su teléfono. */
final class Pedido
{
    private const ESTADOS = [
        'pendiente'  => ['🕓', 'Pendiente', 'Recibimos tu pedido y está por confirmarse. Te contactaremos pronto.'],
        'confirmado' => ['✅', 'Confirmado', 'Tu pedido fue confirmado y pronto empezaremos a prepararlo.'],
        'preparando' => ['💐', 'En preparación', 'Estamos preparando tu pedido con mucho cariño.'],
        'enviado'    => ['🚚', 'En camino', 'Tu pedido ya salió y va en camino.'],
        'entregado'  => ['🎉', 'Entregado', 'Tu pedido fue entregado. ¡Gracias por confiar en nosotros!'],
        'cancelado'  => ['❌', 'Cancelado', 'Este pedido figura como cancelado. Si crees que es un error, escríbenos.'],
    ];

    /** @param list<array{nombre:string, cantidad:int}> $items */
    public function __construct(
        public readonly int $id,
        public readonly string $cliente,
        public readonly string $estado,
        public readonly float $total,
        public readonly DateTimeImmutable $fecha,
        public readonly array $items = [],
    ) {}

    public function nombreCorto(): string
    {
        return explode(' ', trim($this->cliente))[0] ?: 'cliente';
    }

    /** @return array{0:string, 1:string, 2:string} icono, estado legible, detalle */
    public function estadoLegible(): array
    {
        return self::ESTADOS[$this->estado] ?? ['📦', ucfirst($this->estado), ''];
    }
}
