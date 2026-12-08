<?php /** @var \app\model\Category[] $categories */ ?>
<div class="page-head">
    <div>
        <h1>Catégories</h1>
        <p class="lede">Classez les produits du catalogue.</p>
    </div>
    <p class="actions"><a class="btn" href="/categories/nouveau">Nouvelle catégorie</a></p>
</div>

<?php if (!$categories) { ?>
    <div class="empty">
        <p>Aucune catégorie pour le moment.</p>
        <a class="btn" href="/categories/nouveau">Créer la première catégorie</a>
    </div>
<?php } else { ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Liste des catégories</caption>
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Description</th>
                    <th scope="col" class="num">Produits</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category) { ?>
                    <tr>
                        <th scope="row"><?= e($category->name) ?></th>
                        <td><?= e($category->description ?? '—') ?></td>
                        <td class="num"><?= e($category->productCount) ?></td>
                        <td>
                            <a href="/categories/<?= e($category->id) ?>/modifier">Modifier</a>
                            <?php if ($category->isDeletable()) { ?>
                                <a href="/categories/<?= e($category->id) ?>/supprimer">Supprimer</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <p><small>Une catégorie ne peut être supprimée que si elle ne contient aucun produit (corbeille comprise).</small></p>
<?php } ?>
