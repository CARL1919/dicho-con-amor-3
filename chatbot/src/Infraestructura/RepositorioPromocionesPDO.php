<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\{Reloj, RepositorioPromociones};
use App\Dominio\Promocion;
use PDO;

final class RepositorioPromocionesPDO implements RepositorioPromociones
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly Reloj $reloj,
    ) {}

    public function vigentes(): array
    {
        $ahora = $this->reloj->ahora()->format('Y-m-d H:i:s');
        $st = $this->pdo->prepare('SELECT nombre, codigo, tipo, valor, monto_minimo FROM promociones
            WHERE activo = 1 AND (fecha_inicio IS NULL OR fecha_inicio <= ?) AND (fecha_fin IS NULL OR fecha_fin >= ?)
              AND (limite_usos IS NULL OR usos_actuales < limite_usos)
            ORDER BY valor DESC LIMIT 5');
        $st->execute([$ahora, $ahora]);
        return array_map(
            static fn(array $f) => new Promocion((string)$f['nombre'], $f['codigo'] !== null ? (string)$f['codigo'] : null,
                (string)$f['tipo'], (float)$f['valor'], (float)($f['monto_minimo'] ?? 0)),
            $st->fetchAll(PDO::FETCH_ASSOC),
        );
    }
}
