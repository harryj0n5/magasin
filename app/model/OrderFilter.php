<?php
declare(strict_types=1);

namespace app\model;

/**
 * Paramètres de la liste des ventes ou des achats : recherche, période, statut, tri, pagination.
 * Sert de contrat entre contrôleur, service et repository (comme ProductFilter).
 */
class OrderFilter
{
    /** Clé de tri (URL) => colonne SQL. Liste blanche : jamais de colonne issue de l'URL. */
    public const SORTABLE = [
        'created_at' => 'o.created_at',
        'total'      => 'o.total',
        'party'      => 'o.party_name',
    ];

    /** Périodes proposées (en jours). Les mêmes que celles du tableau de bord. */
    public const PERIODS = [7, 30, 90];

    public const STATUS_VALID = 'valid';
    public const STATUS_CANCELLED = 'cancelled';

    public const SEARCH_MAX = 100;
    public const PER_PAGE_OPTIONS = [10, 20, 50];
    public const DEFAULT_PER_PAGE = 10;

    public string $type = Order::TYPE_SALE;
    public string $search = '';
    public ?int $days = null;             // null = toute la période
    public ?string $status = null;        // STATUS_* ou null (toutes)
    public ?int $ownerId = null;          // null = tous les utilisateurs (administrateur)
    public bool $mine = false;            // « mes opérations » (le service renseigne ownerId)
    public string $sort = 'created_at';
    public string $direction = 'desc';
    public int $page = 1;
    public int $perPage = self::DEFAULT_PER_PAGE;

    /** Construit un filtre sûr à partir de $_GET (toute valeur invalide revient au défaut). */
    public static function fromQuery(string $type, array $query): self
    {
        $f = new self();
        $f->type = $type;
        $f->search = mb_substr(trim((string) ($query['q'] ?? '')), 0, self::SEARCH_MAX);

        $days = (int) ($query['periode'] ?? 0);
        $f->days = in_array($days, self::PERIODS, true) ? $days : null;

        $status = (string) ($query['statut'] ?? '');
        $f->status = in_array($status, [self::STATUS_VALID, self::STATUS_CANCELLED], true) ? $status : null;
        $f->mine = (string) ($query['mine'] ?? '') === '1';

        $sort = (string) ($query['sort'] ?? '');
        if (isset(self::SORTABLE[$sort])) {
            $f->sort = $sort;
        }
        $f->direction = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $f->page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? self::DEFAULT_PER_PAGE);
        $f->perPage = in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;

        return $f;
    }

    public function isFiltered(): bool
    {
        return $this->search !== '' || $this->days !== null || $this->status !== null || $this->mine;
    }

    public function sortColumn(): string
    {
        return self::SORTABLE[$this->sort] ?? self::SORTABLE['created_at'];
    }

    public function sortDirection(): string
    {
        return $this->direction === 'asc' ? 'ASC' : 'DESC';
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function totalPages(int $total): int
    {
        return max(1, (int) ceil($total / $this->perPage));
    }

    /** Paramètres d'URL à conserver dans les liens de pagination et de tri. */
    public function toQuery(array $override = []): array
    {
        $query = array_filter([
            'q'        => $this->search,
            'periode'  => $this->days,
            'statut'   => $this->status,
            'mine'     => $this->mine ? 1 : null,
            'sort'     => $this->sort,
            'dir'      => $this->direction,
            'per_page' => $this->perPage,
            'page'     => $this->page,
        ], static function ($v) {
            return $v !== null && $v !== '';
        });
        return array_merge($query, $override);
    }
}
