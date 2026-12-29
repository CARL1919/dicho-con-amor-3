<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Servicio de dominio: decide si una consulta es «simple» (la resuelve una regla)
 * o «compleja» (combina temas, hace cálculos o se refiere a algo dicho antes)
 * y por tanto conviene que la responda la IA con los datos de la tienda.
 */
final class ClasificadorConsulta
{
    private const REFERENCIAS = ['esos', 'esas', 'estos', 'estas', 'ese', 'esa', 'ese ramo', 'esa caja', 'el primero', 'el segundo',
        'el ultimo', 'el mas barato', 'el mas caro', 'de esos', 'de esas', 'del que', 'lo mismo', 'el anterior'];

    private const CALCULO = ['llevo', 'llevar', 'llevaria', 'total', 'cuanto', 'cuesta', 'cuestan', 'sale', 'saldria', 'suma',
        'sumar', 'falta', 'faltaria', 'llego', 'alcanza', 'pagaria', 'seria'];

    private const GRUPOS_DE_TEMAS = [
        ['delivery', 'envio', 'enviar', 'envian', 'envien', 'mandan', 'entrega', 'entregan', 'domicilio', 'reparto', 'juliaca'],
        ['pago', 'pagar', 'yape', 'plin', 'transferencia', 'tarjeta', 'efectivo'],
        ['horario', 'atienden', 'abierto'],
        ['promocion', 'descuento', 'cupon', 'oferta'],
        ['cuanto', 'precio', 'cuesta', 'cuestan'],
    ];

    public function esCompleja(Mensaje $m, Conversacion $c): bool
    {
        if ($m->esApertura()) {
            return false;
        }
        // Varias preguntas en un mismo mensaje.
        if (count(array_filter(explode('?', $m->texto()), static fn($p) => trim($p) !== '')) > 1) {
            return true;
        }
        // Cálculos: "si llevo 2, ¿cuánto sería?"
        if (preg_match('/\d/', $m->normalizado()) === 1 && $m->contieneAlguna(self::CALCULO)) {
            return true;
        }
        if ($m->contieneAlguna(['cuanto seria', 'cuanto sale', 'cuanto es en total', 'llego al envio', 'me falta para', 'alcanza para'])) {
            return true;
        }
        // Seguimiento sobre productos ya mostrados.
        if ($c->productosRecientes() !== [] && $m->contieneAlguna(self::REFERENCIAS)) {
            return true;
        }
        // Bancos concretos, que las reglas no conocen.
        if ($m->contieneAlguna(['banco', 'bancos', 'interbank', 'bcp', 'bbva', 'scotiabank'])) {
            return true;
        }
        // Dos o más temas distintos a la vez.
        $temas = count(array_filter(self::GRUPOS_DE_TEMAS, static fn(array $g) => $m->contieneAlguna($g)));
        return $temas >= 2;
    }
}
