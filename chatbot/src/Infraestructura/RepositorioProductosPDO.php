<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Contratos\{CatalogoProductos, RepositorioProductos};
use App\Dominio\{Categoria, FiltroProductos, Producto, Texto};
use Closure;
use PDO;

/**
 * Repository contra las tablas `productos` y `categorias` de la tienda (MariaDB).
 * Implementa DOS interfaces pequeñas (buscar / navegar el catálogo).
 * Todas las consultas son PREPARADAS: los textos del cliente nunca se concatenan al SQL.
 */
final class RepositorioProductosPDO implements RepositorioProductos, CatalogoProductos
{
    private const PALABRAS_VACIAS = [
        'quiero', 'quisiera', 'tienen', 'tiene', 'hay', 'busco', 'precio', 'cuanto', 'cuesta', 'vale', 'venden',
        'para', 'con', 'una', 'uno', 'unos', 'unas', 'los', 'las', 'del', 'que', 'por', 'favor', 'algo', 'me', 'de',
        'el', 'la', 'un', 'y', 'o', 'en', 'es', 'mi', 'su', 'tu', 'al', 'ver', 'cual', 'cuales', 'mas', 'muy', 'hola',
        'producto', 'productos', 'buscar', 'muestrame', 'mostrar', 'necesito', 'deseo', 'regalar', 'regalo',
        'disponible', 'disponibilidad', 'stock', 'queda', 'quedan', 'tienes', 'como', 'esta', 'este', 'esos', 'esas',
        'sera', 'seria', 'puedo', 'pueden', 'gracias', 'buenas', 'buenos', 'dias', 'tardes', 'noches',
    ];

    private const COLUMNAS = 'SELECT p.id, p.nombre, p.descripcion, p.precio, p.precio_oferta, p.stock, p.imagen_principal, c.nombre AS categoria';
    private const DESDE = ' FROM productos p LEFT JOIN categorias c ON c.id = p.categoria_id';
    private const PRECIO_VIGENTE = '(CASE WHEN p.precio_oferta > 0 AND p.precio_oferta < p.precio THEN p.precio_oferta ELSE p.precio END)';

    /** @var Categoria[]|null */
    private ?array $categorias = null;

    /** @param Closure(string):string|null $urlImagen convierte la ruta guardada en una URL pública */
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?Closure $urlImagen = null,
    ) {}

    public function buscar(string $texto, int $limite = 5): array
    {
        $palabras = $this->palabrasClave(Texto::normalizar($texto));
        if ($palabras === []) {
            return [];
        }
        $relevancia = $condiciones = $paramsRelevancia = $paramsCondicion = [];
        foreach ($palabras as $w) {
            $raiz = '%' . (mb_strlen($w, 'UTF-8') > 4 ? rtrim($w, 's') : $w) . '%';
            $relevancia[] = '(p.nombre LIKE ?)*4 + (c.nombre LIKE ?)*2 + (p.descripcion LIKE ?)';
            $condiciones[] = '(p.nombre LIKE ? OR p.descripcion LIKE ? OR c.nombre LIKE ?)';
            array_push($paramsRelevancia, $raiz, $raiz, $raiz);
            array_push($paramsCondicion, $raiz, $raiz, $raiz);
        }
        $sql = self::COLUMNAS . ', (' . implode(' + ', $relevancia) . ') AS relevancia' . self::DESDE
            . ' WHERE p.activo = 1 AND (' . implode(' OR ', $condiciones) . ')'
            . ' ORDER BY relevancia DESC, (p.stock > 0) DESC, p.es_destacado DESC, p.id DESC LIMIT ' . max(1, $limite);
        return $this->consultar($sql, array_merge($paramsRelevancia, $paramsCondicion));
    }

    public function porIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $i) => $i > 0)));
        if ($ids === []) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $porId = [];
        foreach ($this->consultar(self::COLUMNAS . self::DESDE . " WHERE p.activo = 1 AND p.id IN ($marcas)", $ids) as $p) {
            $porId[$p->id] = $p;
        }
        return array_values(array_filter(array_map(static fn(int $id) => $porId[$id] ?? null, $ids)));
    }

    public function categorias(): array
    {
        if ($this->categorias === null) {
            $st = $this->pdo->query('SELECT c.id, c.nombre, COUNT(p.id) AS total
                FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
                WHERE c.activo = 1 GROUP BY c.id, c.nombre, c.orden HAVING COUNT(p.id) > 0 ORDER BY c.orden, c.nombre');
            $this->categorias = array_map(
                static fn(array $f) => new Categoria((int)$f['id'], (string)$f['nombre'], (int)$f['total']),
                $st->fetchAll(PDO::FETCH_ASSOC),
            );
        }
        return $this->categorias;
    }

    public function filtrar(FiltroProductos $f): array
    {
        $donde = ['p.activo = 1'];
        $params = [];
        if ($f->soloDisponibles) { $donde[] = 'p.stock > 0'; }
        if ($f->soloOferta) { $donde[] = 'p.precio_oferta IS NOT NULL AND p.precio_oferta > 0 AND p.precio_oferta < p.precio'; }
        if ($f->precioMin !== null) { $donde[] = self::PRECIO_VIGENTE . ' >= CAST(? AS DECIMAL(10,2))'; $params[] = $f->precioMin; }
        if ($f->precioMax !== null) { $donde[] = self::PRECIO_VIGENTE . ' <= CAST(? AS DECIMAL(10,2))'; $params[] = $f->precioMax; }
        if ($f->categoriaId !== null) { $donde[] = 'p.categoria_id = ?'; $params[] = $f->categoriaId; }
        if ($f->slugs !== []) {
            $donde[] = 'p.slug IN (' . implode(',', array_fill(0, count($f->slugs), '?')) . ')';
            array_push($params, ...$f->slugs);
        }
        $afinidad = '0';
        $paramsAfinidad = [];
        foreach ($f->palabras as $w) {
            $afinidad .= ' + (p.nombre LIKE ?)*3 + (p.descripcion LIKE ?)';
            array_push($paramsAfinidad, "%$w%", "%$w%");
        }
        $sql = self::COLUMNAS . ", ($afinidad) AS afinidad" . self::DESDE . ' WHERE ' . implode(' AND ', $donde)
            . ' ORDER BY afinidad DESC, (p.stock > 0) DESC, p.es_destacado DESC, ' . self::PRECIO_VIGENTE . ' DESC, p.id DESC'
            . ' LIMIT ' . max(1, $f->limite);
        return $this->consultar($sql, array_merge($paramsAfinidad, $params));
    }

    /** @return string[] */
    private function palabrasClave(string $normalizado): array
    {
        $palabras = array_filter(
            explode(' ', $normalizado),
            static fn(string $w) => mb_strlen($w, 'UTF-8') >= 3 && !in_array($w, self::PALABRAS_VACIAS, true),
        );
        return array_slice(array_values(array_unique($palabras)), 0, 8);
    }

    /** @return Producto[] */
    private function consultar(string $sql, array $params): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return array_map(fn(array $f) => $this->aProducto($f), $st->fetchAll(PDO::FETCH_ASSOC));
    }

    private function aProducto(array $f): Producto
    {
        $oferta = isset($f['precio_oferta']) && (float)$f['precio_oferta'] > 0 ? (float)$f['precio_oferta'] : null;
        $imagen = (string)($f['imagen_principal'] ?? '');
        return new Producto(
            (int)$f['id'],
            (string)$f['nombre'],
            (float)$f['precio'],
            $oferta,
            (int)$f['stock'],
            (string)($f['descripcion'] ?? ''),
            (string)($f['categoria'] ?? ''),
            $this->urlImagen !== null ? ($this->urlImagen)($imagen) : $imagen,
        );
    }
}
