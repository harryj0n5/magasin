<h1>Supprimer définitivement</h1>
<div class="panel confirm">
<p>Voulez-vous vraiment supprimer définitivement <strong><?= e($product->name) ?></strong> (<?= e($product->sku) ?>), propriétaire : <?= e($product->ownerName) ?> ?</p>
<p><strong>Cette action est irréversible.</strong></p>

<!-- La purge se fait en POST avec jeton CSRF, jamais en GET -->
<form data-loading="Suppression…" method="post" action="/corbeille/<?= e($product->id) ?>/purger">
    <?= \app\utils\Csrf::field() ?>
    <button type="submit" class="btn btn-danger">Oui, supprimer définitivement</button>
    <a class="btn btn-secondary" href="/corbeille">Annuler</a>
</form>
</div>
