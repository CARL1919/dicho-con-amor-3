<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Objeto de valor: todo lo que se le envía a un proveedor de IA.
 * El contexto sale SIEMPRE de la base de datos; la IA no consulta nada por su cuenta.
 */
final class SolicitudIA
{
    /**
     * @param array                                  $contexto  datos reales de la tienda
     * @param list<array{rol:string, texto:string}>  $historial turnos anteriores
     * @param int[]                                  $idsPermitidos productos enviados en el contexto
     */
    public function __construct(
        public readonly string $instrucciones,
        public readonly array $contexto,
        public readonly string $pregunta,
        public readonly array $historial = [],
        public readonly array $idsPermitidos = [],
    ) {}
}
