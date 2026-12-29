<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\Enlaces;

final class EnlacesTienda implements Enlaces
{
    private readonly string $numero;

    public function __construct(
        private readonly string $urlBase,
        string $numeroWhatsApp = '',
    ) {
        $numero = preg_replace('/\D+/', '', $numeroWhatsApp) ?? '';
        $this->numero = strlen($numero) >= 8 && strlen($numero) <= 15 ? $numero : '';
    }

    public function whatsapp(string $texto): ?string
    {
        return $this->numero === '' ? null : 'https://wa.me/' . $this->numero . '?text=' . rawurlencode($texto);
    }

    public function tienda(string $ruta): string
    {
        return rtrim($this->urlBase, '/') . '/' . ltrim($ruta, '/');
    }
}
