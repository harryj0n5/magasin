<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `orders` : une vente (le stock diminue) ou un achat (le stock augmente), avec ses lignes.
 */
class Order
{
    public const TYPE_SALE = 'sale';
    public const TYPE_PURCHASE = 'purchase';
    public const TYPES = [self::TYPE_SALE, self::TYPE_PURCHASE];

    public const PARTY_MAX = 120;
    public const MAX_LINES = 20;

    public ?int $id = null;
    public string $type = self::TYPE_SALE;
    public ?string $partyName = null;
    public int $total = 0;
    public int $userId = 0;
    public ?string $cancelledAt = null;
    public ?int $cancelledBy = null;
    public ?string $createdAt = null;

    /** Champs issus de jointures ou de sous-requêtes. */
    public ?string $userName = null;
    public int $units = 0;

    /** @var OrderItem[] */
    public array $items = [];

    public static function fromRow(array $row): self
    {
        $o = new self();
        $o->id = isset($row['id']) ? (int) $row['id'] : null;
        $o->type = (string) ($row['type'] ?? self::TYPE_SALE);
        $o->partyName = $row['party_name'] ?? null;
        $o->total = (int) ($row['total'] ?? 0);
        $o->userId = (int) ($row['user_id'] ?? 0);
        $o->cancelledAt = $row['cancelled_at'] ?? null;
        $o->cancelledBy = isset($row['cancelled_by']) ? (int) $row['cancelled_by'] : null;
        $o->createdAt = $row['created_at'] ?? null;
        $o->userName = $row['user_name'] ?? null;
        $o->units = (int) ($row['units'] ?? 0);
        return $o;
    }

    /** Numéro lisible : V-000012 pour une vente, A-000012 pour un achat. */
    public function reference(): string
    {
        return self::referenceFor($this->type, (int) $this->id);
    }

    public static function referenceFor(string $type, int $id): string
    {
        return ($type === self::TYPE_SALE ? 'V' : 'A') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public function isSale(): bool
    {
        return $this->type === self::TYPE_SALE;
    }

    public function isCancelled(): bool
    {
        return $this->cancelledAt !== null;
    }

    public function statusLabel(): string
    {
        return $this->isCancelled() ? 'Annulée' : 'Valide';
    }

    /** Propriétaire de la commande ou administrateur. */
    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || ($user->id !== null && $this->userId === $user->id);
    }
}
