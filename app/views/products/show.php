<?php
/**
 * Détail d'un produit : informations, données liées, actions, historique.
 * @var \app\model\Product $product
 * @var \app\model\AuditEntry[] $history
 * @var string $listUrl  liste avec la recherche et les filtres de l'utilisateur
 */
?>
<h1><?= e($product->name) ?></h1>

<dl class="details panel">
    <dt>SKU</dt><dd><?= e($product->sku) ?></dd>
    <dt>Catégorie</dt><dd><a href="<?= e(query_url('/produits', ['category' => $product->categoryId])) ?>"><?= e($product->categoryName) ?></a></dd>
    <dt>Description</dt><dd><?= $product->description !== null ? nl2br(e($product->description)) : '—' ?></dd>
    <dt>Prix</dt><dd><?= e(money($product->price)) ?></dd>
    <dt>Stock</dt><dd><?= e($product->stock) ?> (seuil d'alerte : <?= e($product->minStock) ?>) <?php include __DIR__ . '/_badge.php'; ?></dd>
    <dt>Propriétaire</dt><dd><?= e($product->ownerName) ?></dd>
    <dt>Créé le</dt><dd><?= e(date_fr($product->createdAt)) ?></dd>
    <dt>Modifié le</dt><dd><?= e(date_fr($product->updatedAt)) ?></dd>
</dl>

<p class="actions">
    <a class="btn btn-secondary" href="<?= e($listUrl) ?>">Retour à la liste</a>
    <?php if ($product->isEditableBy($currentUser)) { ?>
        <a class="btn" href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
        <a class="btn btn-danger" href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
    <?php } ?>
</p>

<section class="panel" aria-labelledby="t-history">
    <h2 id="t-history">Historique</h2>
    <?php if (!$history) { ?>
        <p>Aucune action enregistrée pour ce produit.</p>
    <?php } else { ?>
        <ul class="history">
            <?php foreach ($history as $entry) { ?>
                <li>
                    <strong><?= e($entry->actionLabel()) ?></strong>
                    par <?= e($entry->userName ?? 'un utilisateur supprimé') ?>
                    <small><?= e(date_fr($entry->createdAt)) ?></small>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</section>
