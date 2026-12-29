<?php
declare(strict_types=1);

namespace App\Dominio;

/** Objeto de valor: una categoría del catálogo con productos publicados. */
final class Categoria
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly int $totalProductos = 0,
    ) {}

    /** ¿El mensaje nombra esta categoría? (clic en el botón o mensaje corto que la menciona) */
    public function esMencionadaEn(Mensaje $m): bool
    {
        $nombre = Texto::normalizar($this->nombre);
        return $nombre !== '' && ($m->normalizado() === $nombre || ($m->cantidadPalabras() <= 4 && $m->contieneAlguna([$nombre])));
    }
}
