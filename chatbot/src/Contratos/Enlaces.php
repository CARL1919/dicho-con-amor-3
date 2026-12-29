<?php
declare(strict_types=1);

namespace App\Contratos;

/** Construye las URL de la tienda. El dominio no conoce BASE_URL ni el número de WhatsApp. */
interface Enlaces
{
    /** Enlace a WhatsApp con el texto ya escrito; null si la tienda no configuró un número. */
    public function whatsapp(string $texto): ?string;

    /** URL absoluta de una página de la tienda: tienda('catalogo.php'). */
    public function tienda(string $ruta): string;
}
