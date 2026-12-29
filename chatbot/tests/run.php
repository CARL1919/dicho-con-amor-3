<?php
declare(strict_types=1);

/**
 * Pruebas automáticas del chatbot.  Ejecutar:   php chatbot/tests/run.php
 * No necesitan internet, ni MariaDB, ni clave de Gemini:
 *  - la IA se reemplaza por IASimulada o por GeminiAdapter + HttpFalso;
 *  - la base de datos por SQLite en memoria (:memory:);
 *  - la sesión por almacenes en memoria.
 */

use App\Aplicacion\{Autocargador, ConstructorCadena, PresentadorRespuesta};
use App\Dominio\{Conversacion, FiltroProductos, Mensaje, Origen, Producto, Respuesta, RespuestaIA, SolicitudIA, Texto};
use App\Infraestructura\{EnlacesTienda, FabricaProveedores, GeminiAdapter, IASimulada, LimitadorCompuesto, LimitadorMemoria,
    RegistroMensajesPDO, RelojFijo, RepositorioPedidosPDO, RepositorioProductosPDO, RepositorioPromocionesPDO};
use App\Manejadores\{ManejadorDespedida, ManejadorRespaldo};

ini_set('error_log', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'chatbot-tests.log');   // los avisos esperados no ensucian la salida
require __DIR__ . '/../src/Aplicacion/Autocargador.php';
Autocargador::registrar(__DIR__ . '/../src');
require __DIR__ . '/Ejecutor.php';
require __DIR__ . '/Escenario.php';

$t = new Ejecutor();
$a = Ejecutor::afirmar(...);
$igual = Ejecutor::iguales(...);

/** Envía varios mensajes seguidos a un escenario y devuelve la última respuesta. */
$conversar = static function (Escenario $e, string ...$mensajes): Respuesta {
    $r = null;
    foreach ($mensajes as $m) {
        $r = $e->bot->conversar($m)->respuesta;
    }
    return $r;
};

// ─────────────────────────────────────────────────────────────────────────
$t->bloque('1. Dominio (Value Objects inmutables y validaciones)');

$t->prueba('Mensaje rechaza textos vacíos y de más de 500 caracteres', function () {
    Ejecutor::lanza(InvalidArgumentException::class, fn() => Mensaje::deCliente('   '));
    Ejecutor::lanza(InvalidArgumentException::class, fn() => Mensaje::deCliente(str_repeat('a', 501)));
});
$t->prueba('Mensaje normaliza tildes, mayúsculas y espacios', function () use ($igual) {
    $m = Mensaje::deCliente("  ¿Cuánto   CUESTA el Ramo?  ");
    $igual('¿Cuánto CUESTA el Ramo?', $m->texto(), 'texto');
    Ejecutor::afirmar(str_contains($m->normalizado(), 'cuanto cuesta el ramo'), 'normalizado: ' . $m->normalizado());
});
$t->prueba('Mensaje es inmutable: marcadoComoComplejo devuelve una copia', function () use ($a) {
    $m = Mensaje::deCliente('hola');
    $c = $m->marcadoComoComplejo(true);
    $a($m !== $c && !$m->esComplejo() && $c->esComplejo(), 'el original cambió');
});
$t->prueba('Producto no acepta precio negativo ni id 0', function () {
    Ejecutor::lanza(InvalidArgumentException::class, fn() => new Producto(1, 'X', -5.0, null, 1));
    Ejecutor::lanza(InvalidArgumentException::class, fn() => new Producto(0, 'X', 5.0, null, 1));
});
$t->prueba('Producto calcula oferta y disponibilidad', function () use ($a, $igual) {
    $p = new Producto(3, 'Girasoles', 70.0, 60.0, 0);
    $a($p->enOferta() && $p->agotado(), 'oferta/agotado');
    $igual(60.0, $p->precioVigente(), 'precio vigente');
    $a(!(new Producto(4, 'Y', 50.0, 80.0, 2))->enOferta(), 'oferta mayor al precio no es oferta');
});
$t->prueba('Respuesta es inmutable (los «con...» devuelven otra instancia)', function () use ($a, $igual) {
    $r = Respuesta::texto('hola');
    $r2 = $r->conBotones(['A', 'A', 'B'])->conEnlace('WhatsApp', 'https://wa.me/1');
    $a($r->botones === [] && $r->enlace === null, 'el original cambió');
    $igual(['A', 'B'], $r2->botones, 'botones sin duplicados');
});
$t->prueba('Texto::soles da formato de moneda peruana', fn() => Ejecutor::iguales('S/ 1,250.50', Texto::soles(1250.5)));
$t->prueba('Conversacion guarda como máximo 12 turnos y sobrevive a la serialización', function () use ($igual) {
    $c = new Conversacion();
    for ($i = 1; $i <= 20; $i++) {
        $c->registrar(Mensaje::deCliente("mensaje $i"), Respuesta::texto("respuesta $i"));
    }
    $igual(12, $c->cantidadTurnos(), 'turnos');
    $igual(12, Conversacion::desdeArreglo($c->aArreglo())->cantidadTurnos(), 'turnos tras serializar');
});

// ─────────────────────────────────────────────────────────────────────────
$t->bloque('2. Cadena de responsabilidad (cada eslabón, extremo a extremo con la fachada)');

$t->prueba('Abrir el chat sin texto da la bienvenida con el menú', function () use ($a) {
    $e = new Escenario();
    $r = $e->bot->conversar('')->respuesta;
    $a(str_contains($r->texto, 'Dicho con Amor') && count($r->botones) === 10, $r->texto);
});
$t->prueba('Un saludo lo atiende ManejadorSaludo (reglas, sin IA)', function () use ($conversar, $igual, $a) {
    $e = new Escenario();
    $r = $conversar($e, 'hola');
    $igual('Saludo', $r->intencion?->value, 'intención');
    $a($e->ia->llamadas === 0, 'no debió llamar a la IA');
});
$t->prueba('Horario sale de la configuración de la tienda', function () use ($conversar, $a) {
    $r = $conversar(new Escenario(), '🕐 Horario');
    $a(str_contains($r->texto, 'Lunes a sábado'), $r->texto);
});
$t->prueba('Formas de pago no configuradas → no inventa Yape/Plin', function () use ($conversar, $a) {
    $r = $conversar(new Escenario(), '💳 Formas de pago');
    $a(!str_contains(mb_strtolower($r->texto), 'yape') && $r->enlace !== null, $r->texto);
});
$t->prueba('Delivery calcula cuánto falta para el envío gratis', function () use ($conversar, $a) {
    $r = $conversar(new Escenario(subtotalCarrito: 140.0), '🚚 Delivery');
    $a(str_contains($r->texto, 'S/ 10.00'), $r->texto);
});
$t->prueba('Delivery a otra ciudad (Juliaca) → aclara que solo es en la ciudad de Puno', function () use ($conversar, $igual, $a) {
    $e = new Escenario();
    $r = $conversar($e, '¿hacen delivery a Juliaca?');
    $igual('Delivery', $r->intencion?->value, 'intención');
    $a(str_contains($r->texto, 'no hacemos delivery a Juliaca') && str_contains($r->texto, 'ciudad de Puno'), $r->texto);
    $a(!str_contains($r->texto, 'Envío gratis') && $e->ia->llamadas === 0, 'no debió ofrecer envío gratis ni llamar a la IA');
    $r2 = $conversar(new Escenario(), '¿hacen delivery al Jr. Lima?');
    $a(!str_contains($r2->texto, 'no hacemos delivery'), 'Jr. Lima es una calle de Puno: ' . $r2->texto);
});
$t->prueba('«¿tienen peluches?» muestra peluches solos y combos sin llamar a la IA', function () use ($conversar, $igual, $a) {
    $e = new Escenario();
    $r = $conversar($e, '¿tienen peluches?');
    $igual('Peluches', $r->intencion?->value, 'intención');
    $ids = array_map(static fn($p) => $p->id, $r->productos);
    $a(in_array(4, $ids, true) && in_array(5, $ids, true), 'faltan productos: ' . implode(',', $ids));
    $a($e->ia->llamadas === 0, 'no debió llamar a la IA');
});
$t->prueba('Recomendador guiado: ocasión → presupuesto → tipo → productos en rango', function () use ($conversar, $igual, $a) {
    $r = $conversar(new Escenario(), '🎁 Ayúdame a elegir', '🎂 Cumpleaños', '💵 S/ 50 a S/ 100', 'Flores');
    $igual('Recomendador', $r->intencion?->value, 'intención');
    $a($r->productos !== [], 'sin productos');
    foreach ($r->productos as $p) {
        $a($p->precioVigente() >= 50 && $p->precioVigente() <= 100 && !$p->agotado(), "{$p->nombre} fuera de rango o agotado");
    }
});
$t->prueba('«cancelar» en medio del recomendador sale del flujo', function () use ($conversar, $igual) {
    $r = $conversar(new Escenario(), '🎁 Ayúdame a elegir', 'cancelar');
    $igual('Cancelar', $r->intencion?->value, 'intención');
});
$t->prueba('Pedido: con los 4 últimos dígitos correctos muestra el estado', function () use ($conversar, $a) {
    $r = $conversar(new Escenario(), 'pedido 7', '4321');
    $a(str_contains($r->texto, '#7') && str_contains($r->texto, 'Ruben'), $r->texto);
});
$t->prueba('Pedido: dígitos incorrectos NO revelan datos del cliente', function () use ($conversar, $a) {
    $r = $conversar(new Escenario(), 'pedido 7', '0000');
    $a(!str_contains($r->texto, 'Ruben') && !str_contains($r->texto, '70.00'), $r->texto);
});
$t->prueba('Pedido: los dígitos del teléfono no se guardan en el registro', function () use ($conversar, $a) {
    $e = new Escenario();
    $conversar($e, 'pedido 7', '4321');
    $a(!str_contains(json_encode($e->registro->filas), '4321'), 'el registro contiene el dato privado');
});
$t->prueba('Pedido: tras 5 intentos el limitador bloquea la fuerza bruta', function () use ($conversar, $a) {
    $e = new Escenario(intentosPedido: new LimitadorMemoria(2));
    $r = $conversar($e, 'pedido 7', '0000', 'pedido 7', '0001', 'pedido 7', '4321');
    $a(!str_contains($r->texto, 'Ruben'), 'debió bloquear: ' . $r->texto);
});
$t->prueba('Promociones muestran el código vigente', function () use ($conversar, $a) {
    $r = $conversar(new Escenario(), '🎉 Promociones');
    $a(str_contains($r->texto, 'DESC20'), $r->texto);
});
$t->prueba('Pregunta compleja va a la IA con el contexto real de la tienda', function () use ($a) {
    $ia = IASimulada::queResponde('Te recomiendo el ramo de rosas 🌹', [1, 999]);
    $e = new Escenario(ia: $ia);
    $r = $e->bot->conversar('qué diferencia hay entre el ramo de rosas y el de girasoles, cuál dura más tiempo?')->respuesta;
    $a($r->origen === Origen::IA && $ia->llamadas === 1, 'no pasó por la IA');
    $a($r->idsProductos() === [1], 'debió descartar el ID 999 inventado: ' . json_encode($r->idsProductos()));
    $a(isset($ia->ultimaSolicitud->contexto['productos']) && str_contains($ia->ultimaSolicitud->instrucciones, 'NO'), 'faltan contexto o reglas');
});
$t->prueba('La IA puede derivar a una persona por WhatsApp', function () use ($igual, $a) {
    $e = new Escenario(ia: IASimulada::queResponde('Eso lo coordina la tienda', [], true));
    $r = $e->bot->conversar('necesito que alguien de la tienda me llame para un arreglo grande para una boda')->respuesta;
    $igual('IA-Derivada', $r->intencion?->value, 'intención');
    $a($r->enlace !== null && str_starts_with((string)$r->enlace->url, 'https://wa.me/'), 'sin enlace de WhatsApp');
});
$t->prueba('Sin IA (Null Object): un texto sin sentido cae en ManejadorRespaldo', function () use ($conversar, $igual) {
    $r = $conversar(new Escenario(), 'asdfgh qwerty zxcvb');
    $igual(Origen::RESPALDO, $r->origen, 'origen');
});
$t->prueba('Cuota de IA agotada → no llama a la IA y sigue la cadena', function () use ($a) {
    $ia = IASimulada::queResponde('hola');
    $e = new Escenario(ia: $ia, cuotaIA: 0);
    $r = $e->bot->conversar('qué diferencia hay entre el ramo de rosas y el de girasoles, cuál dura más tiempo?')->respuesta;
    $a($ia->llamadas === 0 && $r->origen !== Origen::IA, 'usó la IA sin cuota');
});
$t->prueba('La fachada aplica el límite de mensajes (HTTP 429)', function () use ($a) {
    $e = new Escenario(limiteMensajes: 2);
    $e->bot->conversar('hola');
    $e->bot->conversar('hola');
    $a($e->bot->conversar('hola')->limitado, 'no limitó');
});
$t->prueba('Valorar 👍/👎 guarda la opinión en el registro', function () use ($a) {
    $e = new Escenario();
    $id = $e->bot->conversar('hola')->idRegistro;
    $a($id !== null && $e->bot->valorar($id, true) && $e->registro->filas[$id]['util'] === true, 'no se guardó');
});
$t->prueba('ConstructorCadena: el orden de los eslabones es la prioridad', function () use ($igual) {
    $enlaces = new EnlacesTienda('https://t.test/');
    $cadena = (new ConstructorCadena())->agregar(new ManejadorDespedida())->agregar(new ManejadorRespaldo($enlaces))->construir();
    $r = $cadena->manejar(Mensaje::deCliente('gracias'), new Conversacion());
    $igual('Despedida', $r?->intencion?->value, 'intención');
});

// ─────────────────────────────────────────────────────────────────────────
$t->bloque('3. GeminiAdapter (Adapter) con HttpFalso — sin internet');

$solicitud = new SolicitudIA('reglas', ['productos' => []], '¿qué me recomiendas?', [], [1, 2]);

$t->prueba('Sin clave no llama a la API', function () use ($solicitud, $a) {
    $http = new HttpFalso([HttpFalso::gemini(['texto' => 'x', 'productos_ids' => []])]);
    $a((new GeminiAdapter($http, 'PEGA_AQUI_TU_CLAVE', 'm', 25, 0))->responder($solicitud) === null && $http->llamadas === [], 'llamó');
});
$t->prueba('La clave viaja en la cabecera x-goog-api-key, nunca en la URL', function () use ($solicitud, $a) {
    $http = new HttpFalso([HttpFalso::gemini(['texto' => 'Hola', 'productos_ids' => [1]])]);
    (new GeminiAdapter($http, 'CLAVE-DE-PRUEBA', 'm', 25, 0))->responder($solicitud);
    $l = $http->llamadas[0];
    $a(in_array('x-goog-api-key: CLAVE-DE-PRUEBA', $l['cabeceras'], true) && !str_contains($l['url'], 'CLAVE'), 'clave mal enviada');
});
$t->prueba('Traduce el JSON de Gemini a RespuestaIA', function () use ($solicitud, $igual) {
    $http = new HttpFalso([HttpFalso::gemini(['texto' => 'Te va el ramo', 'productos_ids' => [2], 'sugerencias' => ['Delivery'], 'derivar_humano' => false])]);
    $r = (new GeminiAdapter($http, 'k', 'm', 25, 0))->responder($solicitud);
    $igual(['Te va el ramo', [2], ['Delivery']], [$r?->texto, $r?->productosIds, $r?->sugerencias], 'respuesta');
});
$t->prueba('503 (saturado) → reintenta y luego responde', function () use ($solicitud, $a) {
    $http = new HttpFalso([['codigo' => 503, 'cuerpo' => '{}'], HttpFalso::gemini(['texto' => 'ok', 'productos_ids' => []])]);
    $r = (new GeminiAdapter($http, 'k', 'm', 25, 0))->responder($solicitud);
    $a($r?->texto === 'ok' && count($http->llamadas) === 2, 'no reintentó');
});
$t->prueba('404 (modelo inexistente) → pasa al modelo de respaldo', function () use ($solicitud, $a) {
    $http = new HttpFalso([['codigo' => 404, 'cuerpo' => '{}'], HttpFalso::gemini(['texto' => 'ok', 'productos_ids' => []])]);
    (new GeminiAdapter($http, 'k', 'modelo-viejo', 25, 0))->responder($solicitud);
    $a(str_contains($http->llamadas[1]['url'], GeminiAdapter::MODELO_RESPALDO), 'no cambió de modelo');
});
$t->prueba('Error de red (código 0) → null, el bot sigue con la búsqueda', function () use ($solicitud, $a) {
    $http = new HttpFalso([['codigo' => 0, 'cuerpo' => '']]);
    $a((new GeminiAdapter($http, 'k', 'm', 25, 0))->responder($solicitud) === null && count($http->llamadas) === 1, 'falló');
});
$t->prueba('FabricaProveedores crea el proveedor según la configuración', function () use ($a) {
    $a(FabricaProveedores::crear(['proveedor_ia' => 'gemini', 'gemini_api_key' => 'k']) instanceof GeminiAdapter, 'gemini');
    $a(FabricaProveedores::crear(['proveedor_ia' => 'simulada']) instanceof IASimulada, 'simulada');
    Ejecutor::lanza(InvalidArgumentException::class, fn() => FabricaProveedores::crear(['proveedor_ia' => 'otra']));
});

// ─────────────────────────────────────────────────────────────────────────
$t->bloque('4. Infraestructura PDO (SQLite en memoria) y seguridad');

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(<<<SQL
    CREATE TABLE categorias (id INTEGER PRIMARY KEY, nombre TEXT, activo INT DEFAULT 1, orden INT DEFAULT 0);
    CREATE TABLE productos (id INTEGER PRIMARY KEY, categoria_id INT, nombre TEXT, slug TEXT, descripcion TEXT, precio REAL,
        precio_oferta REAL, stock INT, imagen_principal TEXT, activo INT DEFAULT 1, es_destacado INT DEFAULT 0);
    CREATE TABLE pedidos (id INTEGER PRIMARY KEY, nombre_cliente TEXT, telefono TEXT, estado TEXT, total REAL, created_at TEXT);
    CREATE TABLE pedido_items (id INTEGER PRIMARY KEY, pedido_id INT, nombre_producto TEXT, cantidad INT);
    CREATE TABLE promociones (id INTEGER PRIMARY KEY, nombre TEXT, codigo TEXT, tipo TEXT, valor REAL, monto_minimo REAL,
        fecha_inicio TEXT, fecha_fin TEXT, limite_usos INT, usos_actuales INT DEFAULT 0, activo INT DEFAULT 1);
    INSERT INTO categorias VALUES (1,'Flores',1,1),(2,'Peluches',1,2),(3,'Globos',1,3);
    INSERT INTO productos VALUES
        (1,1,'Ramo de rosas rojas','ramo-rosas','Doce rosas',85,NULL,5,'a.jpg',1,1),
        (2,1,'Ramo de girasoles','ramo-girasoles','Girasoles',70,60,0,'b.jpg',1,0),
        (3,2,'Peluche osito','peluche-osito','Osito',20,NULL,3,'c.jpg',1,0),
        (4,1,'Rosas inactivas','inactivo','No se vende',10,NULL,9,'d.jpg',0,0);
    INSERT INTO pedidos VALUES (7,'Ruben Pérez','987-654-321','enviado',70,'2026-12-14 14:28:00');
    INSERT INTO pedido_items VALUES (1,7,'Ramo de girasoles',1);
    INSERT INTO promociones VALUES (1,'Navidad','DESC20','monto',20,100,'2026-12-01','2026-12-31',NULL,0,1),
        (2,'Vencida','VIEJA','monto',5,0,'2025-01-01','2025-01-31',NULL,0,1);
    SQL);
$repo = new RepositorioProductosPDO($pdo, static fn(string $r) => 'https://t.test/img/' . $r);

$t->prueba('Buscar «rosas» encuentra solo productos activos', function () use ($repo, $igual) {
    $igual([1], array_map(static fn(Producto $p) => $p->id, $repo->buscar('tienen rosas?')), 'ids');
});
$t->prueba('Inyección SQL: rosas\'; DROP TABLE productos;-- no rompe nada', function () use ($repo, $pdo, $igual) {
    $repo->buscar("rosas'; DROP TABLE productos;--");
    $igual(4, (int)$pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn(), 'productos');
});
$t->prueba('porIds respeta el orden y omite inactivos', function () use ($repo, $igual) {
    $igual([3, 1], array_map(static fn(Producto $p) => $p->id, $repo->porIds([3, 4, 1])), 'ids');
});
$t->prueba('Categorías vacías no se ofrecen al cliente', function () use ($repo, $igual) {
    $igual(['Flores', 'Peluches'], array_map(static fn($c) => $c->nombre, $repo->categorias()), 'categorías');
});
$t->prueba('Filtro de regalo: rango de precio sobre el precio vigente y solo con stock', function () use ($repo, $igual) {
    $ids = array_map(static fn(Producto $p) => $p->id, $repo->filtrar(FiltroProductos::paraRegalo(50.0, 100.0, null, [])));
    $igual([1], $ids, 'ids');
});
$t->prueba('Pedido PDO: verificación por los 4 últimos dígitos (hash_equals)', function () use ($pdo, $a) {
    $r = new RepositorioPedidosPDO($pdo);
    $p = $r->buscarVerificado(7, '4321');
    $a($p !== null && $p->items[0]['nombre'] === 'Ramo de girasoles' && $r->buscarVerificado(7, '1234') === null, 'verificación');
});
$t->prueba('Promociones PDO: solo las vigentes según el Reloj inyectado', function () use ($pdo, $igual) {
    $r = new RepositorioPromocionesPDO($pdo, new RelojFijo(new DateTimeImmutable('2026-12-20 10:00')));
    $igual(['DESC20'], array_map(static fn($p) => $p->codigo, $r->vigentes()), 'códigos');
});
$t->prueba('El registro enmascara teléfonos y documentos', function () use ($igual) {
    $igual('mi número es ••••••', RegistroMensajesPDO::enmascarar('mi número es 987 654 321'), 'texto');
});
$t->prueba('LimitadorCompuesto bloquea si cualquiera de sus limitadores bloquea', function () use ($a) {
    $l = new LimitadorCompuesto(new LimitadorMemoria(5), new LimitadorMemoria(1));
    $a($l->permitir('x') && !$l->permitir('x'), 'no bloqueó');
});
$t->prueba('El presentador no expone datos internos al navegador', function () use ($a) {
    $r = Respuesta::texto('hola')->conMotor('gemini')->comoMensajeSensible()->conProductos([new Producto(1, 'Ramo', 85.0, null, 2)]);
    $json = (new PresentadorRespuesta(new EnlacesTienda('https://t.test/')))->aArreglo($r, 5);
    $a(!isset($json['motor']) && !isset($json['intencion']) && $json['productos'][0]['url'] === 'https://t.test/producto.php?id=1', json_encode($json));
});
$t->prueba('Ninguna clave real de Gemini en el código fuente', function () use ($a) {
    $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src'));
    foreach ($archivos as $f) {
        if ($f->isFile() && preg_match('/AIza[0-9A-Za-z_\-]{20,}/', (string)file_get_contents($f->getPathname()))) {
            $a(false, 'clave encontrada en ' . $f->getFilename());
        }
    }
});
$t->prueba('Todos los archivos declaran strict_types', function () use ($a) {
    $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src'));
    foreach ($archivos as $f) {
        if ($f->isFile() && $f->getExtension() === 'php') {
            $a(str_contains((string)file_get_contents($f->getPathname()), 'declare(strict_types=1)'), $f->getFilename());
        }
    }
});

exit($t->terminar());
