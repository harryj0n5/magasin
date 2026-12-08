<?php
/**
 * @var \app\model\User $currentUser
 * @var array $mine    produits de l'utilisateur : active, low, out, trash
 * @var array $alerts  produits en rupture / stock faible
 * @var array|null $global  (admin) chiffres de tous les produits
 */
?>
<div class="page-head">
    <div>
        <h1>Tableau de bord</h1>
        <p class="lede">Bonjour <?= e($currentUser->name) ?>.</p>
    </div>
    <p class="actions">
        <a class="btn" href="/produits/nouveau">Nouveau produit</a>
        <a class="btn btn-secondary" href="/produits">Voir le catalogue</a>
    </p>
</div>

<section class="panel" aria-labelledby="t-mine">
    <h2 id="t-mine">Mes produits</h2>
    <dl class="ledger">
        <div><dt>Produits actifs</dt><dd><?= e($mine['active']) ?></dd></div>
        <div><dt>Stock faible</dt><dd class="<?= $mine['low'] > 0 ? 'tone-warn' : '' ?>"><?= e($mine['low']) ?></dd></div>
        <div><dt>En rupture</dt><dd class="<?= $mine['out'] > 0 ? 'tone-danger' : '' ?>"><?= e($mine['out']) ?></dd></div>
        <div><dt>Dans ma corbeille</dt><dd><?= e($mine['trash']) ?><small><a href="/corbeille">Ouvrir la corbeille</a></small></dd></div>
    </dl>
</section>

<?php if (isset($global)) { ?>
    <section class="panel" aria-labelledby="t-global">
        <h2 id="t-global">Vue d'ensemble</h2>
        <dl class="ledger">
            <div><dt>Produits actifs</dt><dd><?= e($global['active']) ?></dd></div>
            <div><dt>Stock faible</dt><dd class="<?= $global['low'] > 0 ? 'tone-warn' : '' ?>"><?= e($global['low']) ?></dd></div>
            <div><dt>En rupture</dt><dd class="<?= $global['out'] > 0 ? 'tone-danger' : '' ?>"><?= e($global['out']) ?></dd></div>
            <div><dt>Corbeille de tous</dt><dd><?= e($global['trash']) ?></dd></div>
            <div><dt>Catégories</dt><dd><?= e($categoryCount) ?><small><a href="/categories">Gérer les catégories</a></small></dd></div>
            <div><dt>Utilisateurs</dt><dd><?= e($userCount) ?></dd></div>
        </dl>
    </section>
<?php } ?>

<section class="panel" aria-labelledby="t-alerts">
    <h2 id="t-alerts"><?= $currentUser->isAdmin() ? 'Alertes de stock : tous les produits' : 'Alertes de stock : mes produits' ?></h2>
    <?php if (!$alerts) { ?>
        <div class="empty"><p>Aucune alerte : tous les stocks sont au-dessus de leur seuil.</p></div>
    <?php } else { ?>
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Produits en rupture ou en stock faible</caption>
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">SKU</th>
                        <th scope="col" class="num">Stock</th>
                        <th scope="col">Statut</th>
                        <?php if ($currentUser->isAdmin()) { ?><th scope="col">Propriétaire</th><?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $product) { ?>
                        <tr class="row-<?= e($product->stockStatus()) ?>">
                            <th scope="row"><a href="/produits/<?= e($product->id) ?>"><?= e($product->name) ?></a></th>
                            <td class="sku"><?= e($product->sku) ?></td>
                            <td class="num"><?= e($product->stock) ?></td>
                            <td><?php include __DIR__ . '/../products/_badge.php'; ?></td>
                            <?php if ($currentUser->isAdmin()) { ?><td><?= e($product->ownerName) ?></td><?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</section>
