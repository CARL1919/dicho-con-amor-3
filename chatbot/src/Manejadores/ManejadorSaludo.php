<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{Reloj, RepositorioProductos};
use App\Dominio\{Conversacion, Intencion, Mensaje, Menu, Respuesta};

/** Bienvenida (según la hora y la página), saludos cortos y botón «Menú principal». */
final class ManejadorSaludo extends ManejadorBase
{
    private const SALUDOS = ['inicio', 'menu', 'menu principal', 'hola', 'holi', 'buenas', 'buenos dias', 'buen dia',
        'buenas tardes', 'buenas noches', 'hey', 'saludos', 'que tal'];

    public function __construct(
        private readonly RepositorioProductos $productos,
        private readonly Reloj $reloj,
        private readonly string $negocio = 'Dicho con Amor',
    ) {}

    protected function puedeManejar(Mensaje $m, Conversacion $c): bool
    {
        if ($m->esApertura() || $m->esBoton(Menu::VOLVER)) {
            return true;
        }
        // Solo saludos «puros» y cortos: "hola, ¿tienen girasoles?" debe ir a la búsqueda.
        if ($m->cantidadPalabras() > 3) {
            return false;
        }
        foreach (self::SALUDOS as $s) {
            if ($m->normalizado() === $s || str_starts_with($m->normalizado(), $s . ' ')) {
                return true;
            }
        }
        return false;
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $hora = (int)$this->reloj->ahora()->format('G');
        $saludo = $hora < 12 ? '¡Buenos días!' : ($hora < 19 ? '¡Buenas tardes!' : '¡Buenas noches!');

        if ($m->esApertura() && ($bienvenida = $this->bienvenidaContextual($c, $saludo)) !== null) {
            return $bienvenida;
        }
        return Respuesta::texto($saludo . " 🌸 Soy el asistente de {$this->negocio}. Puedo ayudarte a elegir el regalo ideal, "
            . 'consultar precios y promociones, ver el estado de tu pedido o resolver cualquier duda. ¿En qué te ayudo?')
            ->conBotones(Menu::PRINCIPAL);
    }

    /** Bienvenida distinta si el chat se abre en un producto, el carrito, el catálogo o un pedido. */
    private function bienvenidaContextual(Conversacion $c, string $saludo): ?Respuesta
    {
        if ($c->productoEnPantalla() > 0 && ($p = $this->productos->porIds([$c->productoEnPantalla()])) !== []) {
            return Respuesta::texto($saludo . ' 🌷 Veo que te interesa «' . $p[0]->nombre . '». '
                . 'Puedo contarte sobre su disponibilidad, el delivery o ayudarte a combinarlo con otro detalle. ¿Qué te gustaría saber?')
                ->conProductos($p)
                ->conBotones(['¿Hacen delivery hoy?', '🎉 Promociones', '🎁 Ayúdame a elegir', Menu::VOLVER]);
        }
        return match ($c->pagina()) {
            'carrito' => Respuesta::texto($saludo . ' 🛒 ¿Te ayudo a completar tu pedido? Puedo contarte las promociones vigentes, '
                    . 'las formas de pago o cuánto te falta para el envío gratis.')
                ->conBotones(['🎉 Promociones', '🚚 Delivery', '💳 Formas de pago', Menu::VOLVER]),
            'catalogo' => Respuesta::texto($saludo . ' 🌸 ¿Buscas algo en especial? Cuéntame la ocasión y tu presupuesto, '
                    . 'o deja que te ayude a elegir paso a paso.')
                ->conBotones(['🎁 Ayúdame a elegir', '🎉 Promociones', Menu::VOLVER]),
            'pedido' => Respuesta::texto($saludo . ' 📦 Si ya hiciste tu pedido, puedo mostrarte su estado. ¿Tienes alguna duda?')
                ->conBotones(['📦 Estado de mi pedido', '💳 Formas de pago', '👩‍💼 Hablar con una persona']),
            default => null,
        };
    }

    protected function intencion(): Intencion { return Intencion::SALUDO; }
}
