<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\ConfiguracionTienda;
use App\Dominio\{Conversacion, Intencion, Mensaje, Respuesta};

/** Horario de atención (editable en Admin → Configuración). */
final class ManejadorHorario extends ManejadorInformativo
{
    protected const BOTON = '🕐 Horario';
    protected const PALABRAS = ['horario', 'horarios', 'atienden', 'abierto', 'abren', 'cierran', 'hora de atencion'];

    public function __construct(private readonly ConfiguracionTienda $config) {}

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $lineas = array_filter(array_map('trim', explode("\n", $this->config->valor('horario_atencion'))));
        return Respuesta::texto("🕐 Horario de atención:\n" . implode("\n", array_map(static fn($l) => '• ' . ltrim($l, '•- '), $lineas)))
            ->conBotones(['🚚 Delivery', '📍 Ubicación', '🛒 Cómo comprar']);
    }

    protected function intencion(): Intencion { return Intencion::HORARIO; }
}
