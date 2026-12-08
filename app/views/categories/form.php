<?php
/**
 * @var string $action
 * @var array  $errors
 * @var array  $old
 */
?>
<h1><?= e($title) ?></h1>

<form data-loading="Enregistrement…" class="form-panel" method="post" action="<?= e($action) ?>" novalidate>
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="name">Nom</label>
        <input id="name" name="name" type="text" value="<?= e($old['name'] ?? '') ?>" required>
        <?php if (isset($errors['name'])) { ?><p class="error"><?= e($errors['name']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="description">Description (facultative)</label>
        <textarea id="description" name="description" rows="3"><?= e($old['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])) { ?><p class="error"><?= e($errors['description']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-secondary" href="/categories">Annuler</a>
</form>
