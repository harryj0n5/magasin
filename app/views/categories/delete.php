<?php /** @var \app\model\Category $category @var array $errors */ ?>
<h1>Supprimer la catégorie</h1>
<div class="panel confirm">

<?php if (isset($errors['form'])) { ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php } ?>

<?php if ($category->isDeletable()) { ?>
    <p>Voulez-vous vraiment supprimer la catégorie <strong><?= e($category->name) ?></strong> ? Cette action est définitive.</p>
    <form data-loading="Suppression…" method="post" action="/categories/<?= e($category->id) ?>/supprimer">
        <?= \app\utils\Csrf::field() ?>
        <button type="submit" class="btn btn-danger">Oui, supprimer</button>
        <a class="btn btn-secondary" href="/categories">Annuler</a>
    </form>
<?php } else { ?>
    <p>La catégorie <strong><?= e($category->name) ?></strong> contient encore <?= e($category->productCount) ?> produit(s) (corbeille comprise) : elle ne peut pas être supprimée.</p>
    <p><a class="btn btn-secondary" href="/categories">Retour aux catégories</a></p>
<?php } ?>
</div>
