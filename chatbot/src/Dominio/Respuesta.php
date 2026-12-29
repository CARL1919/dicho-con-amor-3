<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Objeto de valor INMUTABLE que devuelve cualquier manejador.
 * Cada método «con...» devuelve una COPIA modificada (estilo with-er):
 *     Respuesta::texto('Hola')->conBotones(Menu::PRINCIPAL)
 * así ningún eslabón de la cadena puede alterar una respuesta ya creada por otro.
 */
final class Respuesta
{
    /**
     * @param Producto[] $productos
     * @param string[]   $botones
     */
    private function __construct(
        public readonly string $texto,
        public readonly Origen $origen = Origen::REGLAS,
        public readonly ?Intencion $intencion = null,
        public readonly array $productos = [],
        public readonly ?Enlace $enlace = null,
        public readonly array $botones = [],
        public readonly ?string $motor = null,
        public readonly bool $mensajeSensible = false,
    ) {}

    public static function texto(string $texto, Origen $origen = Origen::REGLAS): self
    {
        return new self($texto, $origen);
    }

    /** @param Producto[] $productos */
    public function conProductos(array $productos): self
    {
        return $this->con(['productos' => array_values(array_filter($productos, static fn($p) => $p instanceof Producto))]);
    }

    /** Si no hay URL (p. ej. WhatsApp sin configurar), la respuesta queda igual. */
    public function conEnlace(string $texto, ?string $url): self
    {
        return $url === null || $url === '' ? $this : $this->con(['enlace' => new Enlace($texto, $url)]);
    }

    /** @param string[] $botones */
    public function conBotones(array $botones): self
    {
        $limpios = array_values(array_unique(array_filter(array_map('strval', $botones), static fn($b) => trim($b) !== '')));
        return $this->con(['botones' => array_slice($limpios, 0, 10)]);
    }

    public function conIntencion(Intencion $intencion): self
    {
        return $this->con(['intencion' => $intencion]);
    }

    /** La usa ManejadorBase: no pisa una intención más específica puesta por el manejador. */
    public function conIntencionSiFalta(Intencion $intencion): self
    {
        return $this->intencion === null ? $this->conIntencion($intencion) : $this;
    }

    public function conMotor(string $motor): self
    {
        return $this->con(['motor' => $motor]);
    }

    /** El mensaje del cliente que originó esta respuesta no debe guardarse (p. ej. dígitos de su teléfono). */
    public function comoMensajeSensible(): self
    {
        return $this->con(['mensajeSensible' => true]);
    }

    /** @return int[] */
    public function idsProductos(): array
    {
        return array_map(static fn(Producto $p) => $p->id, $this->productos);
    }

    private function con(array $cambios): self
    {
        return new self(...array_merge(get_object_vars($this), $cambios));
    }
}
