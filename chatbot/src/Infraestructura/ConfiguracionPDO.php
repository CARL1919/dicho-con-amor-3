<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\ConfiguracionTienda;
use PDO;
use Throwable;

/** Lee la tabla `configuracion` que el administrador edita en el panel. */
final class ConfiguracionPDO implements ConfiguracionTienda
{
    /** Textos por defecto si el administrador aún no los configuró. */
    private const POR_DEFECTO = [
        'horario_atencion' => "Lunes a viernes: 8:00 a. m. – 6:00 p. m.\nSábados: 9:00 a. m. – 2:00 p. m.\nDomingos: cerrado.",
        'info_delivery'    => 'Hacemos delivery solo dentro de la ciudad de Puno. Coordinamos contigo la dirección, la fecha y la hora de entrega; el costo se confirma al coordinar el pedido. Por ahora no hacemos envíos a otras ciudades.',
        'metodos_pago'     => "Yape\nPlin\nTransferencia bancaria\nEfectivo",
        'mapa_url'         => 'https://www.google.com/maps?q=-15.8402218,-70.0218805',
    ];

    /** @var array<string,string>|null */
    private ?array $valores = null;

    public function __construct(private readonly PDO $pdo) {}

    public function valor(string $clave): string
    {
        if ($this->valores === null) {
            try {
                $this->valores = $this->pdo->query('SELECT clave, valor FROM configuracion')->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            } catch (Throwable $e) {
                error_log('ConfiguracionPDO: ' . $e->getMessage());
                $this->valores = [];
            }
        }
        $valor = trim((string)($this->valores[$clave] ?? ''));
        return $valor !== '' ? $valor : (self::POR_DEFECTO[$clave] ?? '');
    }
}
