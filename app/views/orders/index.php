<?php
/**
 * Liste des ventes ou des achats : recherche, filtres, tri sur toute la liste, pagination.
 * @var array $kind                      libellés et adresses (voir OrderController::kind())
 * @var \app\model\Order[] $items
 * @var \app\model\OrderFilter $filter
 * @var array $sum                       count + total des opérations VALIDES de la sélection
 * @var int $total @var int $page @var int $pages
 * @var \app\model\User $currentUser
 */
$base = $kind['base'];
$isAdmin = $currentUser->isAdmin();
$isSale = $kind['type'] === 'sale';

$sortHeader = static function (string $key, string $label, string $class = '') use ($filter, $base): void {
    $active = $filter->sort === $key;
    $next = $active && $filter->direction === 'asc' ? 'desc' : 'asc';
    $aria = $active ? ($filter->direction === 'asc' ? 'ascending' : 'descending') : 'none';
    $url = query_url($base, $filter->toQuery(['sort' => $key, 'dir' => $next, 'page' => 1]));
    echo '<th scope="col"' . ($class ? ' class="' . $class . '"' : '') . ' aria-sort="' . $aria . '">'
        . '<a class="th-sort" href="' . e($url) . '">' . e($label)
        . '<span class="sort-mark" aria-hidden="true">' . ($active ? ($filter->direction === 'asc' ? '▲' : '▼') : '') . '</span></a></th>';
};
$pageUrl = static function (int $n) use ($filter, $base): string {
    return query_url($base, $filter->toQuery(['page' => $n]));
};
?>
<div class="page-head">
    <div>
        <h1><?= e($kind['title']) ?></h1>
        <p class="lede"><?= e($total) ?> opération(s)<?= $filter->isFiltered() ? ' correspondant à votre recherche' : '' ?></p>
    </div>
    <p class="actions">
        <a class="btn" href="<?= e($base) ?>/nouveau"><?= e($kind['new']) ?></a>
        <a class="btn btn-secondary" href="<?= $isSale ? '/achats' : '/ventes' ?>"><?= $isSale ? 'Achats' : 'Ventes' ?></a>
    </p>
</div>

<form class="filters" method="get" action="<?= e($base) ?>" role="search" aria-label="Rechercher et filtrer">
    <div class="field">
        <label for="q">Rechercher</label>
        <input id="q" name="q" type="search" value="<?= e($filter->search) ?>" maxlength="100" placeholder="<?= e($kind['party']) ?>, produit ou SKU">
    </div>
    <div class="field">
        <label for="periode">Période</label>
        <select id="periode" name="periode">
            <option value="">Toute la période</option>
            <?php foreach (\app\model\OrderFilter::PERIODS as $days) { ?>
                <option value="<?= e($days) ?>" <?= $filter->days === $days ? 'selected' : '' ?>><?= e($days) ?> derniers jours</option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="statut">Statut</label>
        <select id="statut" name="statut">
            <option value="">Tous</option>
            <option value="valid" <?= $filter->status === 'valid' ? 'selected' : '' ?>>Valides</option>
            <option value="cancelled" <?= $filter->status === 'cancelled' ? 'selected' : '' ?>>Annulées</option>
        </select>
    </div>
    <div class="field">
        <label for="per_page">Par page</label>
        <select id="per_page" name="per_page">
            <?php foreach (\app\model\OrderFilter::PER_PAGE_OPTIONS as $n) { ?>
                <option value="<?= e($n) ?>" <?= $filter->perPage === $n ? 'selected' : '' ?>><?= e($n) ?></option>
            <?php } ?>
        </select>
    </div>
    <?php if ($isAdmin) { ?>
        <label class="check"><input type="checkbox" name="mine" value="1" <?= $filter->mine ? 'checked' : '' ?>> Mes opérations</label>
    <?php } ?>
    <input type="hidden" name="sort" value="<?= e($filter->sort) ?>">
    <input type="hidden" name="dir" value="<?= e($filter->direction) ?>">
    <button type="submit" class="btn">Appliquer</button>
    <?php if ($filter->isFiltered()) { ?><a class="btn btn-secondary" href="<?= e($base) ?>">Réinitialiser</a><?php } ?>
</form>

<?php if (!$items) { ?>
    <div class="empty">
        <?php if ($filter->isFiltered()) { ?>
            <p>Aucune opération ne correspond à votre recherche.</p>
            <a class="btn" href="<?= e($base) ?>">Effacer les filtres</a>
        <?php } else { ?>
            <p><?= e($kind['empty']) ?></p>
            <a class="btn" href="<?= e($base) ?>/nouveau"><?= e($kind['new']) ?></a>
        <?php } ?>
    </div>
<?php } else { ?>
    <!-- Ce total suit exactement les filtres ci-dessus ; les opérations annulées n'y comptent jamais. -->
    <p class="trade-sum">
        <strong><?= e($kind['totalLabel']) ?> de la sélection : <?= e(money($sum['total'])) ?></strong>
        <span>(<?= e($sum['count']) ?> opération(s) valide(s), annulées exclues<?= $filter->days !== null ? ', ' . e($filter->days) . ' derniers jours, aujourd\'hui compris' : '' ?>)</span>
    </p>

    <div class="table-wrap">
        <table>
            <caption class="sr-only"><?= e($kind['title']) ?> (<?= e($total) ?> au total), page <?= e($page) ?> sur <?= e($pages) ?></caption>
            <thead>
                <tr>
                    <th scope="col">Référence</th>
                    <?php $sortHeader('created_at', 'Date'); ?>
                    <?php $sortHeader('party', $kind['party']); ?>
                    <th scope="col" class="num">Unités</th>
                    <?php $sortHeader('total', 'Total', 'num'); ?>
                    <th scope="col">Statut</th>
                    <?php if ($isAdmin) { ?><th scope="col">Saisi par</th><?php } ?>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $order) { ?>
                    <tr<?= $order->isCancelled() ? ' class="row-cancelled"' : '' ?>>
                        <th scope="row"><a href="<?= e($base) ?>/<?= e($order->id) ?>"><?= e($order->reference()) ?></a></th>
                        <td><?= e(date_fr($order->createdAt)) ?></td>
                        <td><?= $order->partyName !== null ? e($order->partyName) : '—' ?></td>
                        <td class="num"><?= e($order->units) ?></td>
                        <td class="num"><?= e(money($order->total)) ?></td>
                        <td><span class="badge <?= $order->isCancelled() ? 'badge-cancelled' : 'badge-ok' ?>"><?= e($order->statusLabel()) ?></span></td>
                        <?php if ($isAdmin) { ?><td><?= e($order->userName) ?></td><?php } ?>
                        <td>
                            <a href="<?= e($base) ?>/<?= e($order->id) ?>">Détail</a>
                            <?php if (!$order->isCancelled()) { ?><a href="<?= e($base) ?>/<?= e($order->id) ?>/annuler">Annuler</a><?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1) { ?><a href="<?= e($pageUrl($page - 1)) ?>">&laquo; Précédent</a><?php } ?>
        <span>Page <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> opérations)</span>
        <?php if ($page < $pages) { ?><a href="<?= e($pageUrl($page + 1)) ?>">Suivant &raquo;</a><?php } ?>
    </nav>
<?php } ?>
