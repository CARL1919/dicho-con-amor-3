<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{CatalogoProductos, Enlaces};
use App\Dominio\{Categoria, Conversacion, EstadoFlujo, FiltroProductos, Intencion, Mensaje, Respuesta, Texto};

/**
 * Recomendador guiado de regalos.
 * Flujo: ocasión → presupuesto → tipo de regalo → productos sugeridos (reales, con stock).
 */
final class ManejadorRecomendador extends ManejadorFlujo
{
    protected const BOTON = '🎁 Ayúdame a elegir';
    protected const PALABRAS = ['ayudame a elegir', 'no se que regalar', 'que regalo', 'que puedo regalar', 'recomiendame',
        'recomiendas', 'recomendacion', 'recomendaciones', 'sugerencia', 'sugiereme', 'que me sugieres', 'elegir de nuevo',
        'ayudame a escoger', 'ideas de regalo'];

    /** Botón => palabras que suben la afinidad de los productos. */
    private const OCASIONES = [
        '🎂 Cumpleaños'            => ['cumpleanos', 'globo', 'feliz'],
        '💑 Aniversario o amor'    => ['rosas', 'rojas', 'amor', 'corazon'],
        '👩 Día de la madre'       => ['rosas', 'girasol', 'madre'],
        '🎓 Graduación'            => ['birrete', 'graduacion', 'girasol'],
        '🙏 Agradecer o disculpas' => ['girasol', 'girasoles', 'nube'],
        '✨ Solo porque sí'        => [],
    ];

    /** Botón => [mínimo, máximo] */
    private const PRESUPUESTOS = [
        '💵 Hasta S/ 50'     => [null, 50.0],
        '💵 S/ 50 a S/ 100'  => [50.0, 100.0],
        '💵 S/ 100 a S/ 150' => [100.0, 150.0],
        '💵 Más de S/ 150'   => [150.0, null],
        '🤷 Sin límite'      => [null, null],
    ];

    private const SORPRESA = '✨ Sorpréndeme';

    public function __construct(
        private readonly CatalogoProductos $catalogo,
        private readonly Enlaces $enlaces,
    ) {}

    protected function tipoFlujo(): string { return 'recomendador'; }
    protected function intencion(): Intencion { return Intencion::RECOMENDADOR; }

    protected function iniciar(Mensaje $m, Conversacion $c): ?Respuesta
    {
        $c->iniciarFlujo('recomendador', 'ocasion');
        return Respuesta::texto('🎁 ¡Te ayudo a encontrar el regalo perfecto! Primero, ¿para qué ocasión es?')
            ->conBotones(array_keys(self::OCASIONES));
    }

    protected function continuar(Mensaje $m, Conversacion $c, EstadoFlujo $flujo): ?Respuesta
    {
        $datos = $flujo->datos;
        switch ($flujo->paso) {
            case 'ocasion':
                $ocasion = self::coincidir($m, array_keys(self::OCASIONES));
                if ($ocasion === null) {
                    return null;
                }
                $c->iniciarFlujo('recomendador', 'presupuesto', ['ocasion' => $ocasion]);
                return Respuesta::texto('¡Qué lindo! 💐 ¿Cuánto te gustaría invertir aproximadamente?')
                    ->conBotones(array_keys(self::PRESUPUESTOS));

            case 'presupuesto':
                $rango = self::interpretarPresupuesto($m);
                if ($rango === null) {
                    return null;
                }
                $c->iniciarFlujo('recomendador', 'tipo', $datos + ['rango' => $rango]);
                $nombres = array_map(static fn(Categoria $cat) => $cat->nombre, $this->catalogo->categorias());
                return Respuesta::texto('Perfecto. Por último, ¿qué tipo de regalo prefieres?')
                    ->conBotones(array_merge($nombres, [self::SORPRESA]));

            case 'tipo':
                $categoriaId = null;
                if (!$m->esBoton(self::SORPRESA) && !$m->contieneAlguna(['sorprendeme', 'cualquiera', 'lo que sea', 'da igual'])) {
                    foreach ($this->catalogo->categorias() as $cat) {
                        if ($m->contieneAlguna([$cat->nombre])) {
                            $categoriaId = $cat->id;
                            break;
                        }
                    }
                    if ($categoriaId === null) {
                        return null;
                    }
                }
                $c->terminarFlujo();
                return $this->resultado((string)($datos['ocasion'] ?? ''), (array)($datos['rango'] ?? [null, null]), $categoriaId);
        }
        return null;
    }

    /** Busca y, si no hay resultados, relaja los filtros (primero la categoría, luego el precio). */
    private function resultado(string $ocasion, array $rango, ?int $categoriaId): Respuesta
    {
        [$min, $max] = $rango + [null, null];
        $filtro = FiltroProductos::paraRegalo($min, $max, $categoriaId, self::OCASIONES[$ocasion] ?? []);
        $aviso = '';

        $productos = $this->catalogo->filtrar($filtro);
        if ($productos === [] && $categoriaId !== null) {
            $productos = $this->catalogo->filtrar($filtro->sinCategoria());
            $aviso = 'No encontré opciones de ese tipo en tu presupuesto, así que amplié la búsqueda a otras categorías. ';
        }
        if ($productos === []) {
            $productos = $this->catalogo->filtrar($filtro->sinRangoDePrecio());
            $aviso = 'No encontré opciones exactas en ese rango de precio; estas son las más cercanas a lo que buscas. ';
        }
        if ($productos === []) {
            return Respuesta::texto('😕 Por ahora no tengo productos disponibles que encajen. Nuestro equipo puede armarte algo especial.')
                ->conEnlace('Pedir un arreglo personalizado', $this->enlaces->whatsapp('Hola, quisiera un arreglo personalizado para ' . Texto::sinEmoji($ocasion) . '.'))
                ->conBotones(['🔄 Elegir de nuevo', '🌹 Ver productos']);
        }
        return Respuesta::texto($aviso . '🌟 Para ' . mb_strtolower(Texto::sinEmoji($ocasion), 'UTF-8') . ', te recomiendo estas opciones:')
            ->conProductos($productos)
            ->conBotones(['🔄 Elegir de nuevo', '🛒 Cómo comprar', '👩‍💼 Hablar con una persona']);
    }

    /** Acepta el clic exacto en el botón o el texto escrito ("cumpleaños"). */
    private static function coincidir(Mensaje $m, array $etiquetas): ?string
    {
        foreach ($etiquetas as $e) {
            if ($m->esBoton($e)) {
                return $e;
            }
        }
        foreach ($etiquetas as $e) {
            foreach (preg_split('/ o /', Texto::normalizar($e)) ?: [] as $parte) {
                if ($parte !== '' && $m->contieneAlguna([$parte])) {
                    return $e;
                }
            }
        }
        return null;
    }

    /** @return array{0:?float, 1:?float}|null */
    private static function interpretarPresupuesto(Mensaje $m): ?array
    {
        foreach (self::PRESUPUESTOS as $etiqueta => $rango) {
            if ($m->esBoton($etiqueta)) {
                return $rango;
            }
        }
        if ($m->contieneAlguna(['sin limite', 'no importa', 'cualquier precio', 'lo que sea'])) {
            return [null, null];
        }
        if (preg_match_all('/\d+(?:[.,]\d+)?/', $m->texto(), $coincidencias) > 0) {
            $numeros = array_map(static fn($n) => (float)str_replace(',', '.', $n), $coincidencias[0]);
            if (count($numeros) >= 2) {
                return [min($numeros), max($numeros)];
            }
            return $m->contieneAlguna(['mas de', 'desde', 'minimo']) ? [$numeros[0], null] : [null, $numeros[0]];
        }
        return null;
    }
}
