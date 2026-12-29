<?php
declare(strict_types=1);

namespace App\Dominio;

/** Objeto de valor: un código de descuento vigente. */
final class Promocion
{
    public function __construct(
        public readonly string $nombre,
        public readonly ?string $codigo,
        public readonly string $tipo,          // pct | monto | envio_gratis
        public readonly float $valor,
        public readonly float $montoMinimo = 0.0,
    ) {}

    public function describir(): string
    {
        $desc = match ($this->tipo) {
            'pct'          => rtrim(rtrim(number_format($this->valor, 2, '.', ''), '0'), '.') . '% de descuento',
            'monto'        => Texto::soles($this->valor) . ' de descuento',
            'envio_gratis' => 'envío gratis',
            default        => 'beneficio especial',
        };
        $minimo = $this->montoMinimo > 0 ? ' (compra mínima ' . Texto::soles($this->montoMinimo) . ')' : '';
        return ($this->codigo ? 'Código ' . $this->codigo . ': ' : '') . $desc . $minimo;
    }
}
