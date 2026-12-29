<?php
declare(strict_types=1);

use App\Aplicacion\{ChatbotFachada, FabricaCadena, ServiciosTienda};
use App\Contratos\{ClienteHttp, Limitador, ProveedorIA};
use App\Dominio\{Categoria, Pedido, Producto, Promocion, ResumenCarrito};
use App\Infraestructura\{AlmacenConversacionMemoria, CarritoMemoria, ConfiguracionMemoria, EnlacesTienda, IASimulada,
    LimitadorMemoria, RegistroMensajesMemoria, RelojFijo, RepositorioMemoria, RepositorioPedidosMemoria, RepositorioPromocionesMemoria};

/**
 * Datos de prueba que imitan la tienda real, todo en memoria.
 * Armar un escenario = la misma cadena de producción (FabricaCadena) con dobles de prueba.
 */
final class Escenario
{
    public readonly ChatbotFachada $bot;
    public readonly RegistroMensajesMemoria $registro;
    public readonly IASimulada|ProveedorIA $ia;

    public function __construct(
        ?ProveedorIA $ia = null,
        int $cuotaIA = 100,
        int $limiteMensajes = 1000,
        float $subtotalCarrito = 140.0,
        array $config = [],
        ?Limitador $intentosPedido = null,
        string $hora = '10:00',
    ) {
        $this->ia = $ia ?? new IASimulada(null);
        $this->registro = new RegistroMensajesMemoria();
        $repo = self::repositorio();
        $servicios = new ServiciosTienda(
            productos: $repo,
            catalogo: $repo,
            pedidos: new RepositorioPedidosMemoria(
                [new Pedido(7, 'Ruben Pérez', 'pendiente', 70.0, new DateTimeImmutable('2026-12-14 14:28'), [['nombre' => 'Ramo de girasoles con nube', 'cantidad' => 1]])],
                [7 => '987 654 321'],
            ),
            promociones: new RepositorioPromocionesMemoria([new Promocion('Navidad', 'DESC20', 'monto', 20.0, 100.0)]),
            configuracion: new ConfiguracionMemoria($config + [
                'horario_atencion' => "Lunes a sábado: 9:00 a 20:00\nDomingos: cerrado",
                'info_delivery' => 'Delivery en Puno ciudad.',
                'envio_gratis_desde' => '150',
                'metodos_pago' => '',
                'direccion' => 'Jr. Lima 123, Puno',
            ]),
            carrito: new CarritoMemoria(new ResumenCarrito($subtotalCarrito > 0 ? [['producto' => 'Ramo de girasoles con nube', 'cantidad' => 2, 'precio' => 70.0]] : [], $subtotalCarrito)),
            enlaces: new EnlacesTienda('https://tienda.test/', '51999888777'),
            reloj: new RelojFijo(new DateTimeImmutable("2026-12-20 {$hora}")),
            ia: $this->ia,
            cuotaIA: new LimitadorMemoria($cuotaIA),
            intentosPedido: $intentosPedido ?? new LimitadorMemoria(5),
        );
        $this->bot = new ChatbotFachada(
            FabricaCadena::crear($servicios),
            new AlmacenConversacionMemoria(),
            $this->registro,
            new LimitadorMemoria($limiteMensajes),
            'ip-prueba',
        );
    }

    public static function repositorio(): RepositorioMemoria
    {
        return new RepositorioMemoria(
            [
                new Producto(1, 'Ramo de rosas rojas', 85.0, null, 5, 'Doce rosas rojas', 'Flores'),
                new Producto(2, 'Caja de chocolates', 40.0, null, 0, 'Chocolates surtidos', 'Chocofresas'),
                new Producto(3, 'Ramo de girasoles con nube', 70.0, 60.0, 8, 'Girasoles y globo', 'Flores'),
                new Producto(4, 'Peluche osito con birrete', 20.0, null, 3, 'Para graduación', 'Peluches'),
                new Producto(5, 'Peluche con rosas y chocolates', 150.0, 130.0, 2, 'Combo', 'Peluches'),
            ],
            [new Categoria(1, 'Flores', 2), new Categoria(2, 'Chocofresas', 1), new Categoria(3, 'Peluches', 2), new Categoria(4, 'Globos', 0)],
            [1 => 1, 2 => 2, 3 => 1, 4 => 3, 5 => 3],
            [4 => 'peluche-osito-birrete-individual', 5 => 'flor-peluche-rosas-chocolates'],
        );
    }
}

/** Doble de ClienteHttp: devuelve respuestas preparadas y recuerda cada llamada. */
final class HttpFalso implements ClienteHttp
{
    /** @var list<array{url:string, cabeceras:array, json:string}> */
    public array $llamadas = [];

    /** @param list<array{codigo:int, cuerpo:string}> $respuestas se usan en orden; la última se repite */
    public function __construct(private array $respuestas) {}

    public static function gemini(array $json): array
    {
        return ['codigo' => 200, 'cuerpo' => (string)json_encode(['candidates' => [['content' => ['parts' => [['text' => json_encode($json)]]]]]])];
    }

    public function postJson(string $url, array $cabeceras, string $json): array
    {
        $this->llamadas[] = compact('url', 'cabeceras', 'json');
        return count($this->respuestas) > 1 ? array_shift($this->respuestas) : $this->respuestas[0];
    }
}
