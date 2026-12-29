<?php
declare(strict_types=1);

namespace App\Dominio;

/** Objeto de valor: en qué paso va una conversación guiada (recomendador, pedido). */
final class EstadoFlujo
{
    public function __construct(
        public readonly string $tipo,
        public readonly string $paso,
        public readonly array $datos = [],
    ) {}

    public function aArreglo(): array
    {
        return ['tipo' => $this->tipo, 'paso' => $this->paso, 'datos' => $this->datos];
    }

    public static function desdeArreglo(mixed $d): ?self
    {
        return is_array($d) && isset($d['tipo'], $d['paso'])
            ? new self((string)$d['tipo'], (string)$d['paso'], is_array($d['datos'] ?? null) ? $d['datos'] : [])
            : null;
    }
}
