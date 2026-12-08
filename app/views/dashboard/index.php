<?php
/**
 * @var \app\model\User $currentUser
 * @var array $mine    produits de l'utilisateur : active, low, out, trash
 * @var array $alerts  produits en rupture / stock faible
 * @var array|null $global  (admin) chiffres de tous les produits
 */
?>
<h1>Tableau de bord</h1>
<p>Bonjour <?= e($currentUser->name) ?> (<?= e($currentUser->roleLabel()) ?>).</p>

<h2>Mes produits</h2>
<dl class="details">
    <dt>Produits actifs</dt><dd><?= e($mine['active']) ?></dd>
    <dt>Stock faible</dt><dd><?= e($mine['low']) ?></dd>
    <dt>En rupture</dt><dd><?= e($mine['out']) ?></dd>
    <dt>Dans ma corbeille</dt><dd><?= e($mine['trash']) ?> <a href="/corbeille">Ouvrir la corbeille</a></dd>
</dl>

<?php if (isset($global)) { ?>
    <h2>Vue d'ensemble (administrateur)</h2>
    <dl class="details">
        <dt>Produits actifs (tous)</dt><dd><?= e($global['active']) ?></dd>
        <dt>Stock faible (tous)</dt><dd><?= e($global['low']) ?></dd>
        <dt>En rupture (tous)</dt><dd><?= e($global['out']) ?></dd>
        <dt>Corbeille de tous</dt><dd><?= e($global['trash']) ?></dd>
        <dt>Catégories</dt><dd><?= e($categoryCount) ?> <a href="/categories">Gérer les catégories</a></dd>
        <dt>Utilisateurs</dt><dd><?= e($userCount) ?></dd>
    </dl>
<?php } ?>

<h2><?= $currentUser->isAdmin() ? 'Alertes de stock (tous les produits)' : 'Alertes de stock (mes produits)' ?></h2>
<?php if (!$alerts) { ?>
    <div class="empty"><p>Aucune alerte : tous les stocks sont suffisants.</p></div>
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
                    <tr>
                        <th scope="row"><a href="/produits/<?= e($product->id) ?>"><?= e($product->name) ?></a></th>
                        <td><?= e($product->sku) ?></td>
                        <td class="num"><?= e($product->stock) ?></td>
                        <td><?php include __DIR__ . '/../products/_badge.php'; ?></td>
                        <?php if ($currentUser->isAdmin()) { ?><td><?= e($product->ownerName) ?></td><?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>

<p>
    <a class="btn" href="/produits/nouveau">Nouveau produit</a>
    <a class="btn btn-secondary" href="/produits">Catalogue</a>
    <a class="btn btn-secondary" href="/profil">Mon profil</a>
</p>
