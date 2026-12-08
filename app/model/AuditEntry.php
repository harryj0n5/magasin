<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `audit_log` : historique des actions sur les entités métier.
 * `user_id` vaut NULL si l'utilisateur a été supprimé.
 */
class AuditEntry
{
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';
    public const ACTION_RESTORE = 'restore';
    public const ACTION_PURGE = 'purge';
    public const ACTION_CANCEL = 'cancel';
    public const ACTIONS = [
        self::ACTION_CREATE, self::ACTION_UPDATE, self::ACTION_DELETE,
        self::ACTION_RESTORE, self::ACTION_PURGE, self::ACTION_CANCEL,
    ];

    public const ENTITY_PRODUCT = 'product';
    public const ENTITY_CATEGORY = 'category';
    public const ENTITY_SALE = 'sale';
    public const ENTITY_PURCHASE = 'purchase';

    public ?int $id = null;
    public ?int $userId = null;
    public string $action = '';
    public string $entity = self::ENTITY_PRODUCT;
    public int $entityId = 0;
    public ?string $details = null;
    public ?string $createdAt = null;

    /** Champ issu d'une jointure avec users. */
    public ?string $userName = null;

    public static function fromRow(array $row): self
    {
        $e = new self();
        $e->id = isset($row['id']) ? (int) $row['id'] : null;
        $e->userId = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $e->action = (string) ($row['action'] ?? '');
        $e->entity = (string) ($row['entity'] ?? self::ENTITY_PRODUCT);
        $e->entityId = (int) ($row['entity_id'] ?? 0);
        $e->details = $row['details'] ?? null;
        $e->createdAt = $row['created_at'] ?? null;
        $e->userName = $row['user_name'] ?? null;
        return $e;
    }

    public static function make(?int $userId, string $action, string $entity, int $entityId, ?string $details = null): self
    {
        $e = new self();
        $e->userId = $userId;
        $e->action = $action;
        $e->entity = $entity;
        $e->entityId = $entityId;
        $e->details = $details;
        return $e;
    }

    public function actionLabel(): string
    {
        $labels = [
            self::ACTION_CREATE => 'Création',
            self::ACTION_UPDATE => 'Modification',
            self::ACTION_DELETE => 'Suppression',
            self::ACTION_RESTORE => 'Restauration',
            self::ACTION_PURGE => 'Suppression définitive',
            self::ACTION_CANCEL => 'Annulation',
        ];
        return $labels[$this->action] ?? $this->action;
    }
}