<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\RegistroMensajes;
use App\Dominio\{Mensaje, Respuesta, Texto};
use PDO;
use Throwable;

/**
 * Guarda cada intercambio en `chatbot_mensajes` para el panel «Asistente virtual».
 * Privacidad:
 *  - la sesión se guarda como un hash corto (no se puede recuperar la cookie);
 *  - las secuencias de 6+ dígitos (teléfonos, documentos) se enmascaran;
 *  - los mensajes marcados como sensibles no se guardan; no se guarda la IP.
 */
final class RegistroMensajesPDO implements RegistroMensajes
{
    private bool $tablaVerificada = false;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $sesion,
        private readonly string $archivoTabla = '',
    ) {}

    public static function sesionDe(string $idSesion): string
    {
        return substr(hash('sha256', $idSesion . '|afd-bot'), 0, 16);
    }

    public static function enmascarar(string $texto): string
    {
        return preg_replace('/\d[\d\s-]{4,}\d/', '••••••', $texto) ?? $texto;
    }

    public function registrar(Mensaje $mensaje, Respuesta $respuesta, string $pagina, int $tiempoMs): ?int
    {
        try {
            $this->asegurarTabla();
            $texto = $respuesta->mensajeSensible ? '[dato privado oculto]' : self::enmascarar($mensaje->texto());
            $st = $this->pdo->prepare('INSERT INTO chatbot_mensajes (sesion, mensaje, mensaje_norm, respuesta, origen, intencion, motor,
                productos, es_boton, pagina, tiempo_ms) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([
                $this->sesion,
                mb_substr($texto, 0, 300, 'UTF-8'),
                $respuesta->mensajeSensible ? '' : mb_substr(Texto::normalizar($texto), 0, 300, 'UTF-8'),
                Texto::recortar($respuesta->texto, 2000),
                $respuesta->origen->value,
                $respuesta->intencion?->value,
                $respuesta->motor,
                implode(',', $respuesta->idsProductos()) ?: null,
                $mensaje->esBotonDelMenu() ? 1 : 0,
                $pagina !== '' ? mb_substr($pagina, 0, 120, 'UTF-8') : null,
                $tiempoMs,
            ]);
            return (int)$this->pdo->lastInsertId() ?: null;
        } catch (Throwable $e) {
            error_log('RegistroMensajesPDO: ' . $e->getMessage());
            return null;
        }
    }

    public function valorar(int $id, bool $util): bool
    {
        try {
            $this->asegurarTabla();
            $st = $this->pdo->prepare('UPDATE chatbot_mensajes SET util = ? WHERE id = ? AND sesion = ?');
            $st->execute([$util ? 1 : 0, $id, $this->sesion]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            error_log('RegistroMensajesPDO: ' . $e->getMessage());
            return false;
        }
    }

    /** Crea la tabla la primera vez (equivale a config/chatbot_mensajes.sql). */
    public function asegurarTabla(): void
    {
        if ($this->tablaVerificada || $this->archivoTabla === '' || !is_file($this->archivoTabla)) {
            return;
        }
        $sql = (string)file_get_contents($this->archivoTabla);
        if (preg_match('/CREATE TABLE IF NOT EXISTS.*?;/s', $sql, $m) === 1) {
            $this->pdo->exec($m[0]);
        }
        $this->tablaVerificada = true;
    }
}
