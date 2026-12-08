<?php
/**
 * Tableau de bord : peu d'indicateurs, chacun renvoie vers la liste qui le détaille (mêmes chiffres).
 * @var \app\model\User $currentUser
 * @var array $mine        produits de l'utilisateur : active, low, out, trash
 * @var array $alerts      produits en rupture / stock faible (les plus urgents)
 * @var int   $alertTotal  nombre total de produits en alerte (portée de l'utilisateur)
 * @var int   $period      période d'activité en jours
 * @var int[] $periods     périodes proposées
 * @var array $activity    actions par type sur la période
 * @var string $asOf       date et heure du calcul
 * @var array|null $global (admin) chiffres de tous les produits
 */
$isAdmin = $currentUser->isAdmin();
$scope = $global ?? $mine;                     // portée du graphique : tous les produits (admin) ou les miens
$ok = max(0, $scope['active'] - $scope['low'] - $scope['out']);
$bars = [
    ['label' => 'Disponible',   'class' => 'bar-ok',  'value' => $ok],
    ['label' => 'Stock faible', 'class' => 'bar-low', 'value' => $scope['low']],
    ['label' => 'En rupture',   'class' => 'bar-out', 'value' => $scope['out']],
];
$max = max(1, $ok, $scope['low'], $scope['out']);
$mineQ = $isAdmin ? [] : ['mine' => 1];        // un utilisateur simple voit ses chiffres : le lien filtre sur ses produits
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
        <div><dt>Produits actifs</dt><dd><?= e($mine['active']) ?><small><a href="<?= e(query_url('/produits', ['mine' => 1])) ?>">Voir la liste</a></small></dd></div>
        <div><dt>Stock faible</dt><dd class="<?= $mine['low'] > 0 ? 'tone-warn' : '' ?>"><?= e($mine['low']) ?><small><a href="<?= e(query_url('/produits', ['mine' => 1, 'stock' => 'low'])) ?>">Voir la liste</a></small></dd></div>
        <div><dt>En rupture</dt><dd class="<?= $mine['out'] > 0 ? 'tone-danger' : '' ?>"><?= e($mine['out']) ?><small><a href="<?= e(query_url('/produits', ['mine' => 1, 'stock' => 'out'])) ?>">Voir la liste</a></small></dd></div>
        <div><dt>Dans ma corbeille</dt><dd><?= e($mine['trash']) ?><small><a href="/corbeille">Ouvrir la corbeille</a></small></dd></div>
    </dl>
</section>

<?php if (isset($global)) { ?>
    <section class="panel" aria-labelledby="t-global">
        <h2 id="t-global">Vue d'ensemble</h2>
        <dl class="ledger">
            <div><dt>Produits actifs</dt><dd><?= e($global['active']) ?><small><a href="/produits">Voir la liste</a></small></dd></div>
            <div><dt>Stock faible</dt><dd class="<?= $global['low'] > 0 ? 'tone-warn' : '' ?>"><?= e($global['low']) ?><small><a href="<?= e(query_url('/produits', ['stock' => 'low'])) ?>">Voir la liste</a></small></dd></div>
            <div><dt>En rupture</dt><dd class="<?= $global['out'] > 0 ? 'tone-danger' : '' ?>"><?= e($global['out']) ?><small><a href="<?= e(query_url('/produits', ['stock' => 'out'])) ?>">Voir la liste</a></small></dd></div>
            <div><dt>Corbeille de tous</dt><dd><?= e($global['trash']) ?><small><a href="/corbeille">Ouvrir la corbeille</a></small></dd></div>
            <div><dt>Catégories</dt><dd><?= e($categoryCount) ?><small><a href="/categories">Gérer les catégories</a></small></dd></div>
            <div><dt>Utilisateurs</dt><dd><?= e($userCount) ?></dd></div>
        </dl>
    </section>
<?php } ?>

<section class="panel" aria-labelledby="t-chart">
    <h2 id="t-chart">Répartition du stock : <?= $isAdmin ? 'tous les produits' : 'mes produits' ?></h2>
    <?php if ($scope['active'] === 0) { ?>
        <div class="empty"><p>Aucun produit actif : le graphique apparaîtra dès le premier produit.</p></div>
    <?php } else { ?>
        <!-- Barres horizontales : adaptées à une comparaison de trois catégories. Le libellé et le nombre sont écrits, pas seulement la couleur. -->
        <svg class="chart" viewBox="0 0 480 130" role="img" aria-label="<?= e('Disponible : ' . $ok . ', stock faible : ' . $scope['low'] . ', en rupture : ' . $scope['out']) ?>">
            <?php foreach ($bars as $i => $bar) { $y = 8 + $i * 40; $w = (int) round(($bar['value'] / $max) * 290); ?>
                <text x="0" y="<?= $y + 20 ?>"><?= e($bar['label']) ?></text>
                <rect class="<?= e($bar['class']) ?>" x="110" y="<?= $y ?>" width="<?= max($bar['value'] > 0 ? 3 : 0, $w) ?>" height="28" rx="3"/>
                <text x="<?= 118 + max($bar['value'] > 0 ? 3 : 0, $w) ?>" y="<?= $y + 20 ?>"><?= e($bar['value']) ?></text>
            <?php } ?>
        </svg>
    <?php } ?>
</section>

<section class="panel" aria-labelledby="t-activity">
    <h2 id="t-activity">Activité sur <?= e($period) ?> jours<?= $isAdmin ? ' : tous les utilisateurs' : ' : mes actions' ?></h2>
    <nav class="period" aria-label="Période">
        <span>Période :</span>
        <?php foreach ($periods as $days) { ?>
            <a href="<?= e(query_url('/dashboard', ['periode' => $days])) ?>"<?= $days === $period ? ' aria-current="true"' : '' ?>><?= e($days) ?> jours</a>
        <?php } ?>
    </nav>
    <dl class="ledger">
        <div><dt>Créations</dt><dd><?= e($activity['create'] ?? 0) ?></dd></div>
        <div><dt>Modifications</dt><dd><?= e($activity['update'] ?? 0) ?></dd></div>
        <div><dt>Suppressions</dt><dd><?= e($activity['delete'] ?? 0) ?></dd></div>
        <div><dt>Restaurations</dt><dd><?= e($activity['restore'] ?? 0) ?></dd></div>
    </dl>
</section>

<section class="panel" aria-labelledby="t-alerts">
    <h2 id="t-alerts"><?= $isAdmin ? 'Alertes de stock : tous les produits' : 'Alertes de stock : mes produits' ?></h2>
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
                        <?php if ($isAdmin) { ?><th scope="col">Propriétaire</th><?php } ?>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $product) { ?>
                        <tr class="row-<?= e($product->stockStatus()) ?>">
                            <th scope="row"><a href="/produits/<?= e($product->id) ?>"><?= e($product->name) ?></a></th>
                            <td class="sku"><?= e($product->sku) ?></td>
                            <td class="num"><?= e($product->stock) ?></td>
                            <td><?php include __DIR__ . '/../products/_badge.php'; ?></td>
                            <?php if ($isAdmin) { ?><td><?= e($product->ownerName) ?></td><?php } ?>
                            <td><?php if ($product->isEditableBy($currentUser)) { ?><a href="/produits/<?= e($product->id) ?>/modifier">Réapprovisionner</a><?php } else { ?>—<?php } ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if ($alertTotal > count($alerts)) { ?>
            <p><a href="<?= e(query_url('/produits', ['stock' => 'alert'] + $mineQ)) ?>">Voir les <?= e($alertTotal) ?> produits en alerte</a></p>
        <?php } ?>
    <?php } ?>
</section>

<p class="source">Chiffres calculés le <?= e($asOf) ?> à partir du catalogue Tsenako (produits actifs et corbeille) et du journal des actions. Ils correspondent aux listes liées ci-dessus.</p>
