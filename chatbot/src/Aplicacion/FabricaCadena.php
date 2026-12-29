<?php
declare(strict_types=1);

namespace App\Aplicacion;

use App\Contratos\Manejador;
use App\Dominio\ConstructorContextoIA;
use App\Manejadores\{ManejadorAsesor, ManejadorBusqueda, ManejadorCancelar, ManejadorCatalogo, ManejadorCategoria,
    ManejadorComoComprar, ManejadorDelivery, ManejadorDespedida, ManejadorHorario, ManejadorIA, ManejadorPago,
    ManejadorPedido, ManejadorPeluches, ManejadorPromociones, ManejadorRecomendador, ManejadorRespaldo, ManejadorSaludo,
    ManejadorStock, ManejadorUbicacion};

/**
 * Patrón FACTORY: el ÚNICO lugar que conoce la cadena completa de la tienda y su orden.
 * La usan la raíz de composición (api/chatbot.php) y las pruebas, así ambas prueban lo mismo.
 *
 * Orden = prioridad:
 *   1. salir de un flujo · 2. flujos guiados · 3. intenciones prioritarias
 *   4. respuestas informativas (solo consultas simples) · 5. IA · 6. búsqueda · 7. respaldo (Null Object)
 */
final class FabricaCadena
{
    private function __construct() {}

    public static function crear(ServiciosTienda $s): Manejador
    {
        $contextoIA = new ConstructorContextoIA($s->productos, $s->catalogo, $s->promociones, $s->configuracion, $s->carrito, $s->negocio);

        return (new ConstructorCadena())
            ->agregar(new ManejadorCancelar())
            ->agregar(new ManejadorPedido($s->pedidos, $s->intentosPedido, $s->enlaces))
            ->agregar(new ManejadorRecomendador($s->catalogo, $s->enlaces))
            ->agregar(new ManejadorSaludo($s->productos, $s->reloj, $s->negocio))
            ->agregar(new ManejadorAsesor($s->enlaces, $s->configuracion))
            ->agregar(new ManejadorDespedida())
            ->agregar(new ManejadorPeluches($s->catalogo, $s->productos))
            ->agregar(new ManejadorHorario($s->configuracion))
            ->agregar(new ManejadorUbicacion($s->configuracion))
            ->agregar(new ManejadorPago($s->configuracion, $s->enlaces))
            ->agregar(new ManejadorDelivery($s->configuracion, $s->carrito, $s->enlaces))
            ->agregar(new ManejadorComoComprar($s->enlaces))
            ->agregar(new ManejadorPromociones($s->promociones, $s->catalogo, $s->enlaces))
            ->agregar(new ManejadorCatalogo($s->catalogo, $s->enlaces))
            ->agregar(new ManejadorStock($s->productos, $s->enlaces))
            ->agregar(new ManejadorCategoria($s->catalogo, $s->enlaces))
            ->agregar(new ManejadorIA($s->ia, $contextoIA, $s->productos, $s->cuotaIA, $s->enlaces))
            ->agregar(new ManejadorBusqueda($s->productos))
            ->agregar(new ManejadorRespaldo($s->enlaces))
            ->construir();
    }
}
