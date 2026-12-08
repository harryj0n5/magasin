<h1><?= e($product->name) ?></h1>

<dl class="details panel">
    <dt>SKU</dt><dd><?= e($product->sku) ?></dd>
    <dt>Catégorie</dt><dd><?= e($product->categoryName) ?></dd>
    <dt>Description</dt><dd><?= $product->description !== null ? nl2br(e($product->description)) : '—' ?></dd>
    <dt>Prix</dt><dd><?= e(money($product->price)) ?></dd>
    <dt>Stock</dt><dd><?= e($product->stock) ?> (seuil d'alerte : <?= e($product->minStock) ?>) <?php include __DIR__ . '/_badge.php'; ?></dd>
    <dt>Propriétaire</dt><dd><?= e($product->ownerName) ?></dd>
    <dt>Créé le</dt><dd><?= e($product->createdAt) ?></dd>
    <dt>Modifié le</dt><dd><?= e($product->updatedAt) ?></dd>
</dl>

<p class="actions">
    <a class="btn btn-secondary" href="/produits">Retour à la liste</a>
    <?php if ($product->isEditableBy($currentUser)) { ?>
        <a class="btn" href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
        <a class="btn btn-danger" href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
    <?php } ?>
</p>
