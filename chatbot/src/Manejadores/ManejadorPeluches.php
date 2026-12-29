<?php
declare(strict_types=1);

namespace App\Manejadores;

use App\Contratos\{CatalogoProductos, RepositorioProductos};
use App\Dominio\{Conversacion, FiltroProductos, Intencion, Mensaje, Respuesta};

/** Distingue peluches individuales de combos con peluche (pregunta frecuente de la tienda). */
final class ManejadorPeluches extends ManejadorBase
{
    private const INDIVIDUALES = ['peluche solo', 'solo peluche', 'peluches solos', 'solo el peluche', 'peluche individual', 'peluches individuales'];
    private const COMBOS = ['combos de peluche', 'combo de peluche', 'combos con peluche', 'peluche con rosas', 'peluche con chocolates', 'ver combos de peluches'];
    /** Preguntas generales («¿tienen peluches?»): mostramos peluches solos y combos juntos. */
    private const GENERALES = ['tienen peluche', 'tienen peluches', 'hay peluche', 'hay peluches', 'venden peluche', 'venden peluches',
        'ver peluche', 'ver peluches', 'quiero un peluche', 'quiero peluche', 'busco un peluche', 'busco peluche', 'que peluches',
        'peluches disponibles', 'tienen ositos', 'tienen osito'];
    /** Mensajes que son solo la palabra (el cliente escribe «peluches»). */
    private const SOLO_PALABRA = ['peluche', 'peluches', 'un peluche', 'los peluches', 'ositos'];

    public function __construct(
        private readonly CatalogoProductos $catalogo,
        private readonly RepositorioProductos $productos,
    ) {}

    protected function puedeManejar(Mensaje $m, Conversacion $c): bool
    {
        return $m->contieneAlguna(self::INDIVIDUALES) || $m->contieneAlguna(self::COMBOS) || $this->esGeneral($m);
    }

    /** Pregunta general por peluches (no por un producto concreto ni mezclada con otros temas). */
    private function esGeneral(Mensaje $m): bool
    {
        $texto = $m->normalizado();
        return !$m->esComplejo()
            && ($m->contieneAlguna(self::GENERALES) || in_array($texto, self::SOLO_PALABRA, true));
    }

    protected function responder(Mensaje $m, Conversacion $c): ?Respuesta
    {
        if (!$m->contieneAlguna(self::INDIVIDUALES) && !$m->contieneAlguna(self::COMBOS)) {
            $lista = $this->catalogo->filtrar(FiltroProductos::porSlugs([
                'peluche-osito-corazon-individual', 'peluche-osito-birrete-individual',
                'flor-peluche-rosas-chocolates', 'flor-combo-peluche-globo-rosas',
            ])) ?: $this->productos->buscar('peluche');
            return $lista === [] ? null
                : Respuesta::texto('🧸 ¡Sí! Tenemos peluches solos y combos con flores o chocolates. Estos son los disponibles:')
                    ->conProductos($lista)
                    ->conBotones(['🧸 Peluche solo', '🎁 Ver combos de peluches', '🛒 Cómo comprar']);
        }
        if ($m->contieneAlguna(self::INDIVIDUALES)) {
            $lista = $this->catalogo->filtrar(FiltroProductos::porSlugs(['peluche-osito-birrete-individual', 'peluche-osito-corazon-individual']))
                ?: $this->productos->buscar('peluche individual');
            return $lista === [] ? null
                : Respuesta::texto('🧸 Estos son nuestros peluches individuales (se venden por unidad, sin flores ni chocolates):')
                    ->conProductos($lista)
                    ->conBotones(['🎁 Ver combos de peluches', '🌹 Ver productos', '🛒 Cómo comprar']);
        }
        $lista = $this->catalogo->filtrar(FiltroProductos::porSlugs(['flor-peluche-rosas-chocolates', 'flor-combo-peluche-globo-rosas']))
            ?: $this->productos->buscar('peluche combo');
        return $lista === [] ? null
            : Respuesta::texto('🎁 Estos son nuestros arreglos y combos que incluyen peluche:')
                ->conProductos($lista)
                ->conBotones(['🧸 Peluche solo', '🌹 Ver productos', '🛒 Cómo comprar']);
    }

    protected function intencion(): Intencion { return Intencion::PELUCHES; }
}
