<?php
declare(strict_types=1);

namespace App\Aplicacion;

use App\Contratos\{AlmacenConversacion, Limitador, Manejador, RegistroMensajes};
use App\Dominio\{ClasificadorConsulta, Conversacion, Intencion, Mensaje, Origen, Respuesta};
use InvalidArgumentException;

/**
 * Patrón FACHADA: un único punto de entrada simple para la capa de presentación.
 * Orquesta el caso de uso «conversar»:
 *   límite → validar mensaje → cargar conversación → clasificar → cadena → guardar → registrar.
 */
final class ChatbotFachada
{
    public function __construct(
        private readonly Manejador $cadena,
        private readonly AlmacenConversacion $almacen,
        private readonly RegistroMensajes $registro,
        private readonly Limitador $limitador,
        private readonly string $claveCliente,
        private readonly ClasificadorConsulta $clasificador = new ClasificadorConsulta(),
    ) {}

    public function conversar(string $texto, string $pagina = '', int $productoId = 0): ResultadoConversacion
    {
        if (!$this->limitador->permitir('bot_' . $this->claveCliente)) {
            return new ResultadoConversacion(
                Respuesta::texto('Vas muy rápido 😅. Espera un momento y vuelve a escribirme.')->conIntencion(Intencion::LIMITE),
                null,
                true,
            );
        }
        try {
            $mensaje = trim($texto) === '' ? Mensaje::apertura() : Mensaje::deCliente($texto);
        } catch (InvalidArgumentException $e) {
            return new ResultadoConversacion(Respuesta::texto($e->getMessage())->conIntencion(Intencion::ENTRADA_INVALIDA));
        }

        $inicio = hrtime(true);
        $conversacion = $this->almacen->cargar();
        $conversacion->ubicarEn($pagina, $productoId);
        $mensaje = $mensaje->marcadoComoComplejo($this->clasificador->esCompleja($mensaje, $conversacion));

        $respuesta = $this->cadena->manejar($mensaje, $conversacion)
            ?? Respuesta::texto('Sin respuesta disponible.', Origen::RESPALDO)->conIntencion(Intencion::SIN_RESPUESTA);

        $conversacion->registrar($mensaje, $respuesta);
        $this->almacen->guardar($conversacion);

        $ms = (int)round((hrtime(true) - $inicio) / 1_000_000);
        return new ResultadoConversacion($respuesta, $this->registro->registrar($mensaje, $respuesta, $pagina, $ms));
    }

    public function reiniciar(): void
    {
        $this->almacen->guardar(new Conversacion());
    }

    public function valorar(int $idRegistro, bool $util): bool
    {
        return $this->registro->valorar($idRegistro, $util);
    }
}
