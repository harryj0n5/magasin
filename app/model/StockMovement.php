<?php
declare(strict_types=1);

namespace app\model;

/** Table `stock_movements` : une variation du stock d'un produit, avec sa cause. */
class StockMovement
{
    public const INITIAL = 'initial';
    public const SALE = 'sale';
    public const PURCHASE = 'purchase';
    public const SALE_CANCEL = 'sale_cancel';
    public const PURCHASE_CANCEL = 'purchase_cancel';
    public const ADJUSTMENT = 'adjustment';

    public ?int $id = null;
    public int $productId = 0;
    public string $type = self::ADJUSTMENT;
    public int $quantity = 0;      // signée : -3 = trois unités sorties
    public int $stockAfter = 0;
    public ?int $orderId = null;
    public ?int $userId = null;
    public ?string $createdAt = null;

    /** Champs issus de jointures. */
    public ?string $userName = null;
    public ?string $orderType = null;

    public static function fromRow(array $row): self
    {
        $m = new self();
        $m->id = isset($row['id']) ? (int) $row['id'] : null;
        $m->productId = (int) ($row['product_id'] ?? 0);
        $m->type = (string) ($row['type'] ?? self::ADJUSTMENT);
        $m->quantity = (int) ($row['quantity'] ?? 0);
        $m->stockAfter = (int) ($row['stock_after'] ?? 0);
        $m->orderId = isset($row['order_id']) ? (int) $row['order_id'] : null;
        $m->userId = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $m->createdAt = $row['created_at'] ?? null;
        $m->userName = $row['user_name'] ?? null;
        $m->orderType = $row['order_type'] ?? null;
        return $m;
    }

    public function label(): string
    {
        $labels = [
            self::INITIAL         => 'Stock initial',
            self::SALE            => 'Vente',
            self::PURCHASE        => 'Achat (réapprovisionnement)',
            self::SALE_CANCEL     => 'Vente annulée',
            self::PURCHASE_CANCEL => 'Achat annulé',
            self::ADJUSTMENT      => 'Correction manuelle',
        ];
        return $labels[$this->type] ?? $this->type;
    }

    /** Adresse de la commande liée (null si la variation n'en a pas). */
    public function orderUrl(): ?string
    {
        if ($this->orderId === null || $this->orderType === null) {
            return null;
        }
        return ($this->orderType === Order::TYPE_SALE ? '/ventes/' : '/achats/') . $this->orderId;
    }
}
