<?php
declare(strict_types=1);

namespace App\Dominio;

use InvalidArgumentException;

/**
 * Objeto de valor INMUTABLE con el texto que escribió el cliente.
 * Valida en su constructor: un Mensaje inválido no puede existir.
 *
 * Caso especial: Mensaje::apertura() representa la apertura del chat (sin texto),
 * que el asistente usa para dar una bienvenida según la página.
 */
final class Mensaje
{
    public const MAX_LARGO = 500;

    private function __construct(
        private readonly string $texto,
        private readonly string $normalizado,
        private readonly bool $complejo = false,
    ) {}

    public static function deCliente(string $texto): self
    {
        $texto = trim(preg_replace('/[ \t\r\n]+/u', ' ', $texto) ?? '');
        if ($texto === '') {
            throw new InvalidArgumentException('El mensaje no puede estar vacío.');
        }
        if (mb_strlen($texto, 'UTF-8') > self::MAX_LARGO) {
            throw new InvalidArgumentException('El mensaje supera los ' . self::MAX_LARGO . ' caracteres.');
        }
        return new self($texto, Texto::normalizar($texto));
    }

    public static function apertura(): self
    {
        return new self('', '');
    }

    /** Devuelve una COPIA marcada por el clasificador (el original no cambia). */
    public function marcadoComoComplejo(bool $complejo): self
    {
        return new self($this->texto, $this->normalizado, $complejo);
    }

    public function texto(): string { return $this->texto; }
    public function normalizado(): string { return $this->normalizado; }
    public function esApertura(): bool { return $this->texto === ''; }
    public function esComplejo(): bool { return $this->complejo; }

    /** ¿El cliente pulsó exactamente este botón? */
    public function esBoton(string $etiqueta): bool
    {
        return $this->texto === $etiqueta;
    }

    /** Los botones del chat empiezan con un emoji; lo escrito empieza con letras o números. */
    public function esBotonDelMenu(): bool
    {
        return $this->texto !== '' && preg_match('/^[\p{L}\p{N}¿¡"\'(#]/u', $this->texto) !== 1;
    }

    public function contieneAlguna(array $frases): bool
    {
        return Texto::tiene($this->normalizado, $frases);
    }

    public function cantidadPalabras(): int
    {
        return $this->normalizado === '' ? 0 : count(explode(' ', $this->normalizado));
    }
}
