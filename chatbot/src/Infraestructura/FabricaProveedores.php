<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\{ClienteHttp, ProveedorIA};
use InvalidArgumentException;

/** Patrón FACTORY: decide qué ProveedorIA construir según la configuración. */
final class FabricaProveedores
{
    private function __construct() {}

    /** @param array{proveedor_ia?:string, gemini_api_key?:string, gemini_modelo?:string} $config */
    public static function crear(array $config, ?ClienteHttp $http = null): ProveedorIA
    {
        $proveedor = (string)($config['proveedor_ia'] ?? 'simulada');
        return match ($proveedor) {
            'gemini'   => new GeminiAdapter(
                $http ?? new ClienteHttpCurl(),
                (string)($config['gemini_api_key'] ?? ''),
                (string)($config['gemini_modelo'] ?? GeminiAdapter::MODELO_RESPALDO),
            ),
            'simulada' => new IASimulada(null),   // sin IA: el chat sigue con reglas y búsqueda
            default    => throw new InvalidArgumentException('Proveedor de IA desconocido: ' . $proveedor),
        };
    }

    /** 'gemini' si hay una clave real; si no, 'simulada'. */
    public static function proveedorSegunClave(string $apiKey): string
    {
        return in_array(trim($apiKey), ['', 'PEGA_AQUI_TU_CLAVE'], true) ? 'simulada' : 'gemini';
    }
}
