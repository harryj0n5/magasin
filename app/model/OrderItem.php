<?php
declare(strict_types=1);

namespace app\model;

/** Table `order_items` : une ligne de vente ou d'achat (nom, SKU et prix du moment). */
class OrderItem
{
    public ?int $id = null;
    public int $orderId = 0;
    public ?int $productId = null;   // NULL si le produit a été supprimé définitivement
    public string $productName = '';
    public string $sku = '';
    public int $quantity = 0;
    public int $unitPrice = 0;
    public int $lineTotal = 0;

    public static function fromRow(array $row): self
    {
        $i = new self();
        $i->id = isset($row['id']) ? (int) $row['id'] : null;
        $i->orderId = (int) ($row['order_id'] ?? 0);
        $i->productId = isset($row['product_id']) ? (int) $row['product_id'] : null;
        $i->productName = (string) ($row['product_name'] ?? '');
        $i->sku = (string) ($row['sku'] ?? '');
        $i->quantity = (int) ($row['quantity'] ?? 0);
        $i->unitPrice = (int) ($row['unit_price'] ?? 0);
        $i->lineTotal = (int) ($row['line_total'] ?? 0);
        return $i;
    }
}
