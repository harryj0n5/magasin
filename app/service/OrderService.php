<?php
declare(strict_types=1);

namespace app\service;

use app\model\AuditEntry;
use app\model\Order;
use app\model\OrderFilter;
use app\model\Product;
use app\model\StockMovement;
use app\model\User;
use app\repository\AuditRepository;
use app\repository\OrderRepository;
use app\repository\ProductRepository;
use app\repository\StockMovementRepository;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/**
 * Règles métier des ventes et des achats.
 *
 *  - vente  : le stock diminue ; le prix est celui du catalogue (jamais envoyé par le navigateur) ;
 *  - achat  : le stock augmente ; le coût unitaire est saisi ;
 *  - tout est enregistré dans UNE transaction : commande, lignes, stock, mouvements, journal ;
 *  - on n'efface jamais : on ANNULE, ce qui remet le stock comme avant ;
 *  - un utilisateur ne voit et ne manipule que SES opérations et SES produits ; l'administrateur voit tout.
 */
class OrderService
{
    /** Nombre maximal de produits proposés dans les listes déroulantes des formulaires. */
    public const SELECTABLE_LIMIT = 500;
    public const TOP_PRODUCTS = 5;

    private OrderRepository $orders;
    private ProductRepository $products;
    private StockMovementRepository $movements;
    private AuditRepository $audit;

    public function __construct(OrderRepository $orders, ProductRepository $products, StockMovementRepository $movements, AuditRepository $audit)
    {
        $this->orders = $orders;
        $this->products = $products;
        $this->movements = $movements;
        $this->audit = $audit;
    }

    private static function entity(string $type): string
    {
        return $type === Order::TYPE_SALE ? AuditEntry::ENTITY_SALE : AuditEntry::ENTITY_PURCHASE;
    }

    /** Portée des données : un utilisateur ne voit que ses opérations, l'administrateur toutes. */
    private static function scope(User $user): ?int
    {
        return $user->isAdmin() ? null : (int) $user->id;
    }

    // ------------------------------------------------------------------ lecture

    /** Liste : recherche, période, statut, tri et pagination ; le total est celui des commandes valides de la sélection. */
    public function search(OrderFilter $filter, User $user): array
    {
        if (!$user->isAdmin() || $filter->mine) {
            $filter->ownerId = (int) $user->id;
        }
        $total = $this->orders->countFiltered($filter);
        $filter->page = min($filter->page, $filter->totalPages($total));

        return [
            'items'  => $this->orders->findFiltered($filter),
            'total'  => $total,
            'page'   => $filter->page,
            'pages'  => $filter->totalPages($total),
            'filter' => $filter,
            'sum'    => $this->orders->sumFiltered($filter),
        ];
    }

    /** Une commande avec ses lignes. 404 si elle n'existe pas OU si elle appartient à un autre (on ne révèle pas son existence). */
    public function get(string $type, int $id, User $user): Order
    {
        $order = $this->orders->find($id, $type);
        if ($order === null || !$order->isVisibleTo($user)) {
            throw new NotFoundException('Opération introuvable.');
        }
        return $order;
    }

    /** Produits proposés dans le formulaire : les siens (tous pour un administrateur). @return Product[] */
    public function selectableProducts(User $user): array
    {
        return $this->products->findSelectable(self::scope($user), self::SELECTABLE_LIMIT);
    }

    /** Mouvements de stock d'un produit, pour sa page de détail. @return StockMovement[] */
    public function movements(int $productId): array
    {
        return $this->movements->forProduct($productId);
    }

    // ------------------------------------------------------------------ création

    /**
     * Enregistre une vente ou un achat.
     * @return array{id:int,alerts:string[]}  id de la commande ; alerts = produits passés sous leur seuil par cette vente
     * @throws ValidationException erreurs par champ (rien n'est enregistré)
     */
    public function create(string $type, array $input, User $user): array
    {
        $isSale = $type === Order::TYPE_SALE;
        [$party, $lines] = $this->parseInput($isSale, $input);

        return $this->orders->transaction(function () use ($type, $isSale, $party, $lines, $user): array {
            // Relecture dans la transaction : le verrou d'écriture est pris, le stock lu est le vrai.
            $products = $this->products->findActiveByIds(array_column($lines, 'product_id'));
            $errors = [];
            $added = [];
            foreach ($lines as $i => $line) {
                $p = $products[$line['product_id']] ?? null;
                $key = 'line_' . $line['index'];
                if ($p === null) {
                    $errors[$key . '_product_id'] = "Ce produit n'est plus disponible.";
                    continue;
                }
                if (!$p->isEditableBy($user)) {
                    $errors[$key . '_product_id'] = 'Ce produit appartient à un autre utilisateur.';
                    continue;
                }
                if ($isSale && $line['quantity'] > $p->stock) {
                    $errors[$key . '_quantity'] = $p->stock > 0
                        ? 'Stock insuffisant pour « ' . $p->name . ' » : ' . $p->stock . ' disponible(s).'
                        : '« ' . $p->name . ' » est en rupture de stock.';
                }
                if (!$isSale) {
                    $added[$p->id] = ($added[$p->id] ?? 0) + $line['quantity'];
                    if ($p->stock + $added[$p->id] > Product::STOCK_MAX) {
                        $errors[$key . '_quantity'] = 'Le stock de « ' . $p->name . ' » ne peut pas dépasser ' . number_format(Product::STOCK_MAX, 0, ',', ' ') . '.';
                    }
                }
            }
            if ($errors) {
                throw new ValidationException($errors);
            }

            // Prix de vente : celui du catalogue à cet instant. Coût d'achat : celui saisi.
            $total = 0;
            foreach ($lines as $i => $line) {
                $lines[$i]['unit_price'] = $isSale ? $products[$line['product_id']]->price : $line['unit_price'];
                $total += $line['quantity'] * $lines[$i]['unit_price'];
            }

            $orderId = $this->orders->create($type, $party, $total, (int) $user->id);
            $alerts = [];
            foreach ($lines as $line) {
                $p = $products[$line['product_id']];
                $this->orders->addItem($orderId, (int) $p->id, $p->name, $p->sku, $line['quantity'], $line['unit_price']);

                if ($isSale) {
                    // Barrière finale : la baisse et la vérification sont une seule instruction SQL.
                    if (!$this->products->decrementStock((int) $p->id, $line['quantity'])) {
                        throw new ValidationException(['line_' . $line['index'] . '_quantity' => 'Le stock de « ' . $p->name . ' » vient de changer. Vérifiez la quantité.']);
                    }
                    $after = $this->products->stockOf((int) $p->id);
                    $this->movements->add((int) $p->id, StockMovement::SALE, -$line['quantity'], $after, $orderId, (int) $user->id);
                    if ($after <= $p->minStock) {
                        $alerts[$p->id] = $p->name . ' (reste ' . $after . ')';
                    }
                } else {
                    $this->products->incrementStock((int) $p->id, $line['quantity']);
                    $after = $this->products->stockOf((int) $p->id);
                    $this->movements->add((int) $p->id, StockMovement::PURCHASE, $line['quantity'], $after, $orderId, (int) $user->id);
                }
            }

            $reference = Order::referenceFor($type, $orderId);
            $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_CREATE, self::entity($type), $orderId, $reference . ' : ' . number_format($total, 0, ',', ' ') . ' Ar'));

            return ['id' => $orderId, 'alerts' => array_values($alerts)];
        });
    }

    // ------------------------------------------------------------------ annulation

    /**
     * Annule une vente (le stock revient) ou un achat (le stock est retiré, s'il en reste assez).
     * @throws NotFoundException    commande absente ou d'un autre utilisateur
     * @throws ValidationException  clé « order » : déjà annulée, ou stock actuel trop bas pour annuler un achat
     */
    public function cancel(string $type, int $id, User $user): void
    {
        $this->orders->transaction(function () use ($type, $id, $user): void {
            $order = $this->get($type, $id, $user);
            if (!$this->orders->markCancelled($id, (int) $user->id)) {
                throw new ValidationException(['order' => 'Cette opération est déjà annulée.']);
            }
            foreach ($order->items as $item) {
                if ($item->productId === null) {
                    continue;   // produit supprimé définitivement : plus de stock à corriger
                }
                if ($order->isSale()) {
                    $this->products->incrementStock($item->productId, $item->quantity);
                    $delta = $item->quantity;
                    $moveType = StockMovement::SALE_CANCEL;
                } else {
                    if (!$this->products->decrementStock($item->productId, $item->quantity, false)) {
                        throw new ValidationException(['order' => 'Annulation impossible : il ne reste que ' . $this->products->stockOf($item->productId)
                            . ' « ' . $item->productName . ' » en stock pour ' . $item->quantity . ' reçu(s) (une partie a déjà été vendue).']);
                    }
                    $delta = -$item->quantity;
                    $moveType = StockMovement::PURCHASE_CANCEL;
                }
                $this->movements->add($item->productId, $moveType, $delta, $this->products->stockOf($item->productId), $id, (int) $user->id);
            }
            $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_CANCEL, self::entity($type), $id, $order->reference()));
        });
    }

    // ------------------------------------------------------------------ tableau de bord

    /**
     * Chiffres du tableau de bord sur $days jours calendaires (aujourd'hui compris).
     * Mêmes requêtes que les listes : le chiffre d'affaires affiché est celui de /ventes?periode=N.
     */
    public function dashboard(User $user, int $days): array
    {
        $owner = self::scope($user);
        return [
            'sales'     => $this->orders->summary(Order::TYPE_SALE, $owner, $days),
            'purchases' => $this->orders->summary(Order::TYPE_PURCHASE, $owner, $days),
            'top'       => $this->orders->topProducts($owner, $days, self::TOP_PRODUCTS),
            'series'    => $this->series($owner, $days),
        ];
    }

    /**
     * Chiffre d'affaires par jour (7 et 30 jours) ou par semaine (90 jours), du plus ancien au plus récent.
     * @return array<int,array{label:string,total:int}>
     */
    private function series(?int $owner, int $days): array
    {
        $totals = $this->orders->dailyTotals(Order::TYPE_SALE, $owner, $days);
        $size = $days > 31 ? 7 : 1;
        $today = (int) strtotime(gmdate('Y-m-d') . ' UTC');
        $out = [];
        for ($b = (int) ceil($days / $size) - 1; $b >= 0; $b--) {
            $sum = 0;
            $oldest = null;
            for ($d = 0; $d < $size; $d++) {
                $ago = $b * $size + $d;
                if ($ago >= $days) {
                    break;
                }
                $date = $today - $ago * 86400;
                $sum += $totals[gmdate('Y-m-d', $date)] ?? 0;
                $oldest = $date;
            }
            $out[] = ['label' => gmdate('d/m', (int) $oldest), 'total' => $sum];
        }
        return $out;
    }

    // ------------------------------------------------------------------ validation du formulaire

    /**
     * Valide le FORMAT des données (valeurs brutes) : lignes, quantités, coûts. Les règles qui demandent
     * la base (produit existant, stock) sont vérifiées ensuite, dans la transaction.
     * @return array{0:?string,1:array<int,array{index:int,product_id:int,quantity:int,unit_price:int}>}
     */
    private function parseInput(bool $isSale, array $input): array
    {
        $errors = [];

        // Toute valeur qui n'est pas un texte ou un nombre (champ falsifié, tableau) devient une chaîne vide.
        $text = static function ($value): string {
            return is_scalar($value) ? trim((string) $value) : '';
        };

        $party = $text($input['party_name'] ?? '');
        if (mb_strlen($party) > Order::PARTY_MAX) {
            $errors['party_name'] = ($isSale ? 'Le nom du client' : 'Le nom du fournisseur') . ' est limité à ' . Order::PARTY_MAX . ' caractères.';
        }

        $raw = $input['lines'] ?? [];
        $raw = is_array($raw) ? $raw : [];
        if (count($raw) > Order::MAX_LINES) {
            $errors['lines'] = 'Une opération ne peut pas dépasser ' . Order::MAX_LINES . ' lignes.';
        }

        $lines = [];
        $filled = 0;
        foreach (array_slice($raw, 0, Order::MAX_LINES, true) as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $i = (int) $i;
            if ($i < 0 || $i >= Order::MAX_LINES) {
                continue;   // indice hors formulaire (champ falsifié) : ignoré
            }
            $pid = $text($row['product_id'] ?? '');
            $qty = $text($row['quantity'] ?? '');
            $price = $text($row['unit_price'] ?? '');
            if ($pid === '' && $qty === '' && ($isSale || $price === '')) {
                continue;   // ligne laissée vide : ignorée
            }
            $filled++;
            $before = count($errors);

            if (!preg_match('/^[0-9]{1,12}$/', $pid) || (int) $pid <= 0) {
                $errors['line_' . $i . '_product_id'] = 'Choisissez un produit.';
            }
            if (!preg_match('/^[0-9]{1,7}$/', $qty) || (int) $qty < 1 || (int) $qty > Product::STOCK_MAX) {
                $errors['line_' . $i . '_quantity'] = 'La quantité doit être un entier entre 1 et ' . number_format(Product::STOCK_MAX, 0, ',', ' ') . '.';
            }
            if (!$isSale && (!preg_match('/^[0-9]{1,12}$/', $price) || (int) $price > Product::PRICE_MAX)) {
                $errors['line_' . $i . '_unit_price'] = 'Le coût unitaire doit être un entier compris entre 0 et ' . number_format(Product::PRICE_MAX, 0, ',', ' ') . '.';
            }
            if (count($errors) === $before) {
                $lines[] = ['index' => $i, 'product_id' => (int) $pid, 'quantity' => (int) $qty, 'unit_price' => $isSale ? 0 : (int) $price];
            }
        }
        if ($filled === 0 && !isset($errors['lines'])) {
            $errors['lines'] = 'Ajoutez au moins un produit.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Vente : deux lignes du même produit sont regroupées (même prix, une seule ligne propre).
        if ($isSale) {
            $merged = [];
            foreach ($lines as $line) {
                $pid = $line['product_id'];
                if (isset($merged[$pid])) {
                    $merged[$pid]['quantity'] += $line['quantity'];
                } else {
                    $merged[$pid] = $line;
                }
            }
            $lines = array_values($merged);
        }
        return [$party !== '' ? $party : null, $lines];
    }
}
