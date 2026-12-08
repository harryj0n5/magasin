<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Order;
use app\model\OrderFilter;
use app\model\OrderItem;
use PDO;

/** Accès SQL aux tables `orders` et `order_items` (ventes et achats). */
class OrderRepository
{
    private PDO $db;

    /** Commande + nom de l'auteur + nombre d'unités, en une seule requête (pas de N+1). */
    private const SELECT = 'SELECT o.*, u.name AS user_name,
                                   (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS units
                            FROM orders o
                            JOIN users u ON u.id = o.user_id';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Exécute $work dans UNE transaction : tout est enregistré, ou rien.
     * BEGIN IMMEDIATE prend le verrou d'écriture tout de suite : deux ventes simultanées
     * ne peuvent pas lire le même stock puis le décrémenter chacune de leur côté.
     * @return mixed la valeur renvoyée par $work
     */
    public function transaction(callable $work)
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $work();
            $this->db->exec('COMMIT');
            return $result;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->exec('ROLLBACK');
            }
            throw $e;
        }
    }

    public function create(string $type, ?string $partyName, int $total, int $userId): int
    {
        $stmt = $this->db->prepare('INSERT INTO orders (type, party_name, total, user_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$type, $partyName, $total, $userId]);
        return (int) $this->db->lastInsertId();
    }

    public function addItem(int $orderId, ?int $productId, string $name, string $sku, int $quantity, int $unitPrice): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, sku, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $productId, $name, $sku, $quantity, $unitPrice, $quantity * $unitPrice]);
    }

    /** Une commande de ce type avec ses lignes, ou null. */
    public function find(int $id, string $type): ?Order
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE o.id = ? AND o.type = ?');
        $stmt->execute([$id, $type]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $order = Order::fromRow($row);
        $items = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
        $items->execute([$id]);
        $order->items = array_map([OrderItem::class, 'fromRow'], $items->fetchAll(PDO::FETCH_ASSOC));
        return $order;
    }

    /** Annule la commande. Renvoie false si elle l'était déjà (deux clics, deux onglets). */
    public function markCancelled(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE orders SET cancelled_at = datetime('now'), cancelled_by = ? WHERE id = ? AND cancelled_at IS NULL");
        $stmt->execute([$userId, $id]);
        return $stmt->rowCount() === 1;
    }

    /** Condition WHERE d'un filtre. Les valeurs passent toujours par des paramètres liés. */
    private function where(OrderFilter $f, array &$params, bool $validOnly = false): string
    {
        $where = ['o.type = :type'];
        $params[':type'] = $f->type;

        if ($f->search !== '') {
            $where[] = "(o.party_name LIKE :q ESCAPE '\\'
                         OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id
                                    AND (oi.product_name LIKE :q ESCAPE '\\' OR oi.sku LIKE :q ESCAPE '\\')))";
            $params[':q'] = '%' . addcslashes($f->search, '%_\\') . '%';
        }
        if ($f->days !== null) {
            // N derniers jours calendaires, aujourd'hui compris (texte « AAAA-MM-JJ » : l'index sur created_at reste utilisable).
            $where[] = "o.created_at >= date('now', :since)";
            $params[':since'] = '-' . ($f->days - 1) . ' days';
        }
        if ($f->ownerId !== null) {
            $where[] = 'o.user_id = :owner';
            $params[':owner'] = $f->ownerId;
        }
        if ($validOnly || $f->status === OrderFilter::STATUS_VALID) {
            $where[] = 'o.cancelled_at IS NULL';
        } elseif ($f->status === OrderFilter::STATUS_CANCELLED) {
            $where[] = 'o.cancelled_at IS NOT NULL';
        }
        return ' WHERE ' . implode(' AND ', $where);
    }

    private function bind(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    public function countFiltered(OrderFilter $f): int
    {
        $params = [];
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders o' . $this->where($f, $params));
        $this->bind($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Une page de commandes : filtre + tri sur TOUTE la liste + pagination SQL. @return Order[] */
    public function findFiltered(OrderFilter $f): array
    {
        $params = [];
        $sql = self::SELECT . $this->where($f, $params)
            . ' ORDER BY ' . $f->sortColumn() . ' ' . $f->sortDirection() . ', o.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', $f->perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $f->offset(), PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Order::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Total des commandes VALIDES correspondant au filtre (le statut du filtre est ignoré :
     * une commande annulée ne compte jamais). Même WHERE que la liste => mêmes chiffres que le tableau de bord.
     * @return array{count:int,total:int}
     */
    public function sumFiltered(OrderFilter $f): array
    {
        $params = [];
        $stmt = $this->db->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(o.total), 0) AS total FROM orders o' . $this->where($f, $params, true));
        $this->bind($stmt, $params);
        $stmt->execute();
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return ['count' => (int) $r['n'], 'total' => (int) $r['total']];
    }

    /**
     * Nombre et total des commandes valides des $days derniers jours ($ownerId null = tous).
     * @return array{count:int,total:int}
     */
    public function summary(string $type, ?int $ownerId, int $days): array
    {
        $f = new OrderFilter();
        $f->type = $type;
        $f->days = $days;
        $f->ownerId = $ownerId;
        return $this->sumFiltered($f);
    }

    /**
     * Produits les plus vendus sur la période (commandes valides), par chiffre d'affaires.
     * @return array<int,array{name:string,sku:string,quantity:int,revenue:int}>
     */
    public function topProducts(?int $ownerId, int $days, int $limit): array
    {
        $stmt = $this->db->prepare(
            "SELECT oi.product_name AS name, oi.sku AS sku, SUM(oi.quantity) AS quantity, SUM(oi.line_total) AS revenue
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.type = 'sale' AND o.cancelled_at IS NULL
               AND o.created_at >= date('now', :since) AND (:u IS NULL OR o.user_id = :u)
             GROUP BY oi.sku, oi.product_name
             ORDER BY revenue DESC, quantity DESC LIMIT :limit"
        );
        $stmt->bindValue(':since', '-' . ($days - 1) . ' days');
        $stmt->bindValue(':u', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(static function (array $r): array {
            return ['name' => (string) $r['name'], 'sku' => (string) $r['sku'], 'quantity' => (int) $r['quantity'], 'revenue' => (int) $r['revenue']];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Total des commandes valides par jour (date UTC) sur les $days derniers jours calendaires, aujourd'hui compris.
     * @return array<string,int> ex. ['2026-12-08' => 150000]
     */
    public function dailyTotals(string $type, ?int $ownerId, int $days): array
    {
        $stmt = $this->db->prepare(
            "SELECT date(created_at) AS d, SUM(total) AS total FROM orders
             WHERE type = :type AND cancelled_at IS NULL
               AND created_at >= date('now', :since) AND (:u IS NULL OR user_id = :u)
             GROUP BY d"
        );
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':since', '-' . ($days - 1) . ' days');
        $stmt->bindValue(':u', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(string) $row['d']] = (int) $row['total'];
        }
        return $out;
    }
}
