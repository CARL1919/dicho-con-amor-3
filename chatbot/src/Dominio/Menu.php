<?php
declare(strict_types=1);

namespace App\Dominio;

/** Botones del menú del chat (texto exacto que envía el widget al pulsarlos). */
final class Menu
{
    public const VOLVER = '📋 Menú principal';

    public const PRINCIPAL = [
        '🎁 Ayúdame a elegir', '🌹 Ver productos', '📦 Estado de mi pedido',
        '🚚 Delivery', '💳 Formas de pago', '🕐 Horario', '🎉 Promociones',
        '🛒 Cómo comprar', '📍 Ubicación', '👩‍💼 Hablar con una persona',
    ];

    private function __construct() {}
}
