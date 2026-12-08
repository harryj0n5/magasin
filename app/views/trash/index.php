<?php
/**
 * @var \app\model\User $currentUser
 * @var \app\model\Product[] $items
 */
$isAdmin = $currentUser->isAdmin();
?>
<h1><?= $isAdmin ? 'Corbeille (tous les utilisateurs)' : 'Ma corbeille' ?></h1>
<p><small>
    <?= $isAdmin
        ? 'Vous pouvez restaurer un produit ou le supprimer définitivement.'
        : 'Vous pouvez restaurer vos produits supprimés. Seul un administrateur peut les supprimer définitivement.' ?>
</small></p>

<?php if (!$items) { ?>
    <div class="empty">
        <p>La corbeille est vide.</p>
        <a class="btn" href="/produits">Retour aux produits</a>
    </div>
<?php } else { ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Produits supprimés (<?= e($total) ?> au total)</caption>
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">SKU</th>
                    <th scope="col">Catégorie</th>
                    <?php if ($isAdmin) { ?><th scope="col">Propriétaire</th><?php } ?>
                    <th scope="col">Supprimé le</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $product) { ?>
                    <tr>
                        <th scope="row"><?= e($product->name) ?></th>
                        <td><?= e($product->sku) ?></td>
                        <td><?= e($product->categoryName) ?></td>
                        <?php if ($isAdmin) { ?><td><?= e($product->ownerName) ?></td><?php } ?>
                        <td><?= e($product->deletedAt) ?></td>
                        <td>
                            <!-- Restauration en POST avec jeton CSRF -->
                            <form method="post" action="/corbeille/<?= e($product->id) ?>/restaurer" class="inline">
                                <?= \app\utils\Csrf::field() ?>
                                <button type="submit" class="link">Restaurer</button>
                            </form>
                            <?php if ($isAdmin) { ?>
                                <a href="/corbeille/<?= e($product->id) ?>/purger">Supprimer définitivement</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1) { ?><a href="/corbeille?page=<?= e($page - 1) ?>">&laquo; Précédent</a><?php } ?>
        <span>Page <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> produits)</span>
        <?php if ($page < $pages) { ?><a href="/corbeille?page=<?= e($page + 1) ?>">Suivant &raquo;</a><?php } ?>
    </nav>
<?php } ?>
