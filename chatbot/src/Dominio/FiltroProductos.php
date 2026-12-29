<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Objeto de valor con los criterios de una consulta al catálogo.
 * Los métodos estáticos con nombre («constructores con nombre») hacen legible
 * cada uso: FiltroProductos::enOferta(), FiltroProductos::paraRegalo(...).
 */
final class FiltroProductos
{
    /**
     * @param string[] $palabras palabras que suben la afinidad (ocasión)
     * @param string[] $slugs    productos concretos
     */
    private function __construct(
        public readonly ?float $precioMin = null,
        public readonly ?float $precioMax = null,
        public readonly ?int $categoriaId = null,
        public readonly array $palabras = [],
        public readonly array $slugs = [],
        public readonly bool $soloOferta = false,
        public readonly bool $soloDisponibles = false,
        public readonly int $limite = 5,
    ) {}

    public static function destacados(int $limite = 5): self
    {
        return new self(soloDisponibles: true, limite: $limite);
    }

    public static function enOferta(int $limite = 5): self
    {
        return new self(soloOferta: true, limite: $limite);
    }

    public static function deCategoria(int $categoriaId, int $limite = 5): self
    {
        return new self(categoriaId: $categoriaId, limite: $limite);
    }

    /** @param string[] $slugs */
    public static function porSlugs(array $slugs): self
    {
        return new self(slugs: array_values($slugs), limite: max(1, count($slugs)));
    }

    /** @param string[] $palabrasOcasion */
    public static function paraRegalo(?float $min, ?float $max, ?int $categoriaId, array $palabrasOcasion, int $limite = 4): self
    {
        return new self($min, $max, $categoriaId, array_slice($palabrasOcasion, 0, 6), [], false, true, $limite);
    }

    public function sinCategoria(): self
    {
        return new self($this->precioMin, $this->precioMax, null, $this->palabras, $this->slugs, $this->soloOferta, $this->soloDisponibles, $this->limite);
    }

    public function sinRangoDePrecio(): self
    {
        return new self(null, null, $this->categoriaId, $this->palabras, $this->slugs, $this->soloOferta, $this->soloDisponibles, $this->limite);
    }

    /** Regla de negocio reutilizable por cualquier repositorio (memoria, PDO...). */
    public function acepta(Producto $p, ?int $categoriaDelProducto = null, string $slug = ''): bool
    {
        $precio = $p->precioVigente();
        return !($this->soloDisponibles && $p->agotado())
            && !($this->soloOferta && !$p->enOferta())
            && !($this->precioMin !== null && $precio < $this->precioMin)
            && !($this->precioMax !== null && $precio > $this->precioMax)
            && !($this->categoriaId !== null && $categoriaDelProducto !== $this->categoriaId)
            && !($this->slugs !== [] && !in_array($slug, $this->slugs, true));
    }
}
