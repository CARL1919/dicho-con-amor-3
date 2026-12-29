<?php
declare(strict_types=1);

namespace App\Aplicacion;

/** Autocarga PSR-4 mínima, sin Composer: App\Dominio\Mensaje → src/Dominio/Mensaje.php */
final class Autocargador
{
    public static function registrar(string $raizSrc): void
    {
        spl_autoload_register(static function (string $clase) use ($raizSrc): void {
            if (!str_starts_with($clase, 'App\\')) {
                return;
            }
            $relativa = substr($clase, 4);
            if (preg_match('/^[A-Za-z0-9_\\\\]+$/', $relativa) !== 1) {
                return;   // nombres raros nunca se convierten en rutas
            }
            $ruta = $raizSrc . '/' . str_replace('\\', '/', $relativa) . '.php';
            if (is_file($ruta)) {
                require_once $ruta;
            }
        });
    }
}
