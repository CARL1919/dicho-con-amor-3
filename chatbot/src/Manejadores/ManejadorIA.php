<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{Enlaces, Limitador, ProveedorIA, RepositorioProductos};
use App\Dominio\{ConstructorContextoIA, Conversacion, Intencion, Mensaje, Origen, Respuesta, Texto};

/**
 * Último recurso «inteligente» de la cadena.
 *  - Depende de la INTERFAZ ProveedorIA (Gemini o simulada), recibida por constructor.
 *  - El contexto con precios y stock sale SIEMPRE de la base (ConstructorContextoIA).
 *  - Solo muestra productos cuyos IDs estaban en ese contexto: la IA no puede inventar productos.
 *  - Una cuota (Limitador) protege el gasto de la API.
 */
final class ManejadorIA extends ManejadorBase
{
    private const BOTONES_POR_DEFECTO = ['🎁 Ayúdame a elegir', '🌹 Ver productos', '👩‍💼 Hablar con una persona'];

    public function __construct(
        private readonly ProveedorIA $proveedor,
        private readonly ConstructorContextoIA $contexto,
        private readonly RepositorioProductos $productos,
        private readonly Limitador $cuota,
        private readonly Enlaces $enlaces,
    ) {}

    protected function puedeManejar(Mensaje $m, Conversacion $c): bool
    {
        return !$m->esApertura();
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        if (!$this->cuota->permitir('ia')) {
            return null;   // cuota agotada → siguiente eslabón (búsqueda / respaldo)
        }
        $solicitud = $this->contexto->construir($m, $c);
        $ia = $this->proveedor->responder($solicitud);
        if ($ia === null) {
            return null;
        }
        $texto = Texto::limpiarFormato($ia->texto);
        if ($texto === '') {
            return null;
        }

        // Solo IDs que realmente enviamos en el contexto.
        $ids = array_values(array_intersect(array_map('intval', $ia->productosIds), $solicitud->idsPermitidos));
        $sugerencias = array_values(array_filter(
            array_map(static fn($s) => Texto::recortar(Texto::limpiarFormato((string)$s), 40), array_slice($ia->sugerencias, 0, 3)),
            static fn(string $s) => $s !== '',
        ));

        $respuesta = Respuesta::texto($texto, Origen::IA)
            ->conMotor($ia->modelo !== '' ? $ia->modelo : $this->proveedor->nombre())
            ->conProductos($this->productos->porIds(array_slice($ids, 0, 4)))
            ->conBotones($sugerencias ?: self::BOTONES_POR_DEFECTO);

        if ($ia->derivarHumano) {
            // La IA no tenía el dato: aparece en «Requieren atención» del panel.
            $respuesta = $respuesta->conIntencion(Intencion::IA_DERIVADA)
                ->conEnlace('Consultar con el equipo', $this->enlaces->whatsapp('Hola, tengo una consulta: ' . Texto::recortar($m->texto(), 200)));
        }
        return $respuesta;
    }

    protected function intencion(): Intencion { return Intencion::CONSULTA_IA; }
}
