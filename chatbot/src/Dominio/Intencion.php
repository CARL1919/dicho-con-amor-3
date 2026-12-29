<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Enum: conjunto cerrado de intenciones que el asistente reconoce.
 * Reemplaza los «strings mágicos». El valor se guarda en la tabla chatbot_mensajes
 * y alimenta las estadísticas del panel «Asistente virtual».
 */
enum Intencion: string
{
    case SALUDO       = 'Saludo';
    case ASESOR       = 'Asesor';
    case DESPEDIDA    = 'Despedida';
    case PEDIDO       = 'Pedido';
    case RECOMENDADOR = 'Recomendador';
    case PELUCHES     = 'Peluches';
    case HORARIO      = 'Horario';
    case UBICACION    = 'Ubicacion';
    case PAGO         = 'Pago';
    case DELIVERY     = 'Delivery';
    case COMO_COMPRAR = 'ComoComprar';
    case PROMOCIONES  = 'Promociones';
    case CATALOGO     = 'Catalogo';
    case CATEGORIA    = 'Categoria';
    case STOCK        = 'Stock';
    case CONSULTA_IA  = 'IA';
    case IA_DERIVADA  = 'IA-Derivada';
    case BUSQUEDA     = 'Busqueda';
    case SIN_RESPUESTA = 'SinRespuesta';
    case CANCELAR     = 'Cancelar';
    case LIMITE       = 'Limite';
    case ENTRADA_INVALIDA = 'EntradaInvalida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SALUDO       => 'Saludo',
            self::ASESOR       => 'Hablar con una persona',
            self::DESPEDIDA    => 'Despedida',
            self::PEDIDO       => 'Estado del pedido',
            self::RECOMENDADOR => 'Recomendador de regalos',
            self::PELUCHES     => 'Peluches',
            self::HORARIO      => 'Horario',
            self::UBICACION    => 'Ubicación',
            self::PAGO         => 'Formas de pago',
            self::DELIVERY     => 'Delivery',
            self::COMO_COMPRAR => 'Cómo comprar',
            self::PROMOCIONES  => 'Promociones',
            self::CATALOGO     => 'Catálogo',
            self::CATEGORIA    => 'Categoría',
            self::STOCK        => 'Disponibilidad',
            self::CONSULTA_IA  => 'Consulta resuelta con IA',
            self::IA_DERIVADA  => 'IA sin el dato (derivada)',
            self::BUSQUEDA     => 'Búsqueda en el catálogo',
            self::SIN_RESPUESTA => 'Sin respuesta',
            self::CANCELAR     => 'Cancelar',
            self::LIMITE       => 'Límite de mensajes',
            self::ENTRADA_INVALIDA => 'Entrada inválida',
        };
    }
}
