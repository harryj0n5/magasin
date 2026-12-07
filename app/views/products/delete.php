<h1>Supprimer le produit</h1>
<p>Voulez-vous vraiment supprimer <strong><?= e($product->name) ?></strong> (<?= e($product->sku) ?>) ?</p>
<p><small>Le produit disparaît de la liste (suppression logique : il reste en base avec une date de suppression).</small></p>

<!-- La suppression se fait en POST avec jeton CSRF, jamais en GET -->
<form method="post" action="/produits/<?= e($product->id) ?>/supprimer">
    <?= \app\utils\Csrf::field() ?>
    <button type="submit" class="btn btn-danger">Oui, supprimer</button>
    <a class="btn btn-secondary" href="/produits/<?= e($product->id) ?>">Annuler</a>
</form>
