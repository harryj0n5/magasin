<?php
declare(strict_types=1);

namespace app\repository;

use app\model\AuditEntry;
use PDO;

/** Accès SQL à la table `audit_log` (journal des actions). */
class AuditRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function add(AuditEntry $e): void
    {
        $stmt = $this->db->prepare('INSERT INTO audit_log (user_id, action, entity, entity_id, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$e->userId, $e->action, $e->entity, $e->entityId, $e->details]);
    }
}
