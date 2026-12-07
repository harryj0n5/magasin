<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Product;
use PDO;

/** Accès SQL à la table `products`. Les produits supprimés (deleted_at) sont ignorés. */
class ProductRepository
{
    private PDO $db;

    /** Requête de base : produit + nom de la catégorie + nom du propriétaire (une seule requête, pas de N+1). */
    private const SELECT = 'SELECT p.*, c.name AS category_name, u.name AS owner_name
                            FROM products p
                            JOIN categories c ON c.id = p.category_id
                            JOIN users u ON u.id = p.owner_id';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countActive(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')->fetchColumn();
    }

    /** Une page de produits actifs (pagination SQL : LIMIT / OFFSET). @return Product[] */
    public function findPage(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE p.deleted_at IS NULL ORDER BY p.created_at DESC, p.id DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findActive(int $id): ?Product
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id = ? AND p.deleted_at IS NULL');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Product::fromRow($row) : null;
    }

    /** Le SKU est-il déjà pris ? (on ignore le produit en cours de modification) */
    public function skuExists(string $sku, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM products WHERE sku = ? AND id != ?');
        $stmt->execute([$sku, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(Product $p, int $ownerId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, sku, description, price, stock, min_stock, category_id, owner_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$p->name, $p->sku, $p->description, $p->price, $p->stock, $p->minStock, $p->categoryId, $ownerId]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, Product $p): void
    {
        $stmt = $this->db->prepare(
            "UPDATE products
             SET name = ?, sku = ?, description = ?, price = ?, stock = ?, min_stock = ?, category_id = ?,
                 updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$p->name, $p->sku, $p->description, $p->price, $p->stock, $p->minStock, $p->categoryId, $id]);
    }

    /** Suppression logique : le produit reste en base avec une date dans deleted_at. */
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE products SET deleted_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$id]);
    }
}
