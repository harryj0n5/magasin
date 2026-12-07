<h1>Produits</h1>

<p>
    <?php if ($currentUser) { ?>
        <a class="btn" href="/produits/nouveau">Nouveau produit</a>
    <?php } ?>
</p>

<?php if (!$items) { ?>
    <!-- État « liste vide » -->
    <div class="empty">
        <p>Aucun produit pour le moment.</p>
        <?php if ($currentUser) { ?>
            <a class="btn" href="/produits/nouveau">Ajouter le premier produit</a>
        <?php } else { ?>
            <a class="btn" href="/login">Se connecter pour ajouter un produit</a>
        <?php } ?>
    </div>
<?php } else { ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Liste des produits (<?= e($total) ?> au total)</caption>
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">SKU</th>
                    <th scope="col">Catégorie</th>
                    <th scope="col" class="num">Prix</th>
                    <th scope="col" class="num">Stock</th>
                    <th scope="col">Statut</th>
                    <?php if ($currentUser) { ?><th scope="col">Actions</th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $product) { ?>
                    <tr>
                        <th scope="row"><a href="/produits/<?= e($product->id) ?>"><?= e($product->name) ?></a></th>
                        <td><?= e($product->sku) ?></td>
                        <td><?= e($product->categoryName) ?></td>
                        <td class="num"><?= e(money($product->price)) ?></td>
                        <td class="num"><?= e($product->stock) ?></td>
                        <td><?php include __DIR__ . '/_badge.php'; ?></td>
                        <?php if ($currentUser) { ?>
                            <td>
                                <a href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
                                <a href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1) { ?><a href="/produits?page=<?= e($page - 1) ?>">&laquo; Précédent</a><?php } ?>
        <span>Page <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> produits)</span>
        <?php if ($page < $pages) { ?><a href="/produits?page=<?= e($page + 1) ?>">Suivant &raquo;</a><?php } ?>
    </nav>
<?php } ?>
