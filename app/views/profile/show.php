<?php
/**
 * @var \app\model\User $currentUser
 * @var array $errors          erreurs du formulaire de profil
 * @var array $old             valeurs ressaisies (profil)
 * @var array $passwordErrors  erreurs du formulaire de mot de passe
 */
$name          = $old['name'] ?? $currentUser->name;
$language      = $old['language'] ?? $currentUser->language;
$notifications = $old ? !empty($old['notifications']) : $currentUser->notificationsEnabled;
?>
<h1>Mon profil</h1>

<dl class="details panel">
    <dt>E-mail</dt><dd><?= e($currentUser->email) ?>
        <?php if ($currentUser->isEmailVerified()) { ?>
            <span class="badge badge-ok">Adresse confirmée</span>
        <?php } else { ?>
            <span class="badge badge-low">Non confirmée</span>
            <form method="post" action="/verification/renvoyer" class="inline" data-loading="Envoi…">
                <?= \app\utils\Csrf::field() ?>
                <button type="submit" class="link">Renvoyer le lien</button>
            </form>
        <?php } ?>
    </dd>
    <dt>Rôle</dt><dd><?= e($currentUser->roleLabel()) ?></dd>
    <dt>Membre depuis</dt><dd><?= e($currentUser->createdAt) ?></dd>
</dl>

<p><small>L'adresse e-mail et le rôle ne se modifient pas ici : l'adresse sert à vous identifier et à confirmer votre compte.</small></p>

<h2>Mes informations</h2>
<form class="form-panel" method="post" action="/profil" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="name">Nom</label>
        <input id="name" name="name" type="text" value="<?= e($name) ?>" required autocomplete="name">
        <?php if (isset($errors['name'])) { ?><p class="error"><?= e($errors['name']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="language">Langue</label>
        <select id="language" name="language">
            <option value="fr" <?= $language === 'fr' ? 'selected' : '' ?>>Français</option>
            <option value="en" <?= $language === 'en' ? 'selected' : '' ?>>English</option>
        </select>
        <?php if (isset($errors['language'])) { ?><p class="error"><?= e($errors['language']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="notifications">
            <input id="notifications" name="notifications" type="checkbox" value="1" <?= $notifications ? 'checked' : '' ?>>
            Recevoir les notifications
        </label>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
</form>

<h2>Changer mon mot de passe</h2>
<form class="form-panel" method="post" action="/profil/mot-de-passe" novalidate data-loading="Modification…">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="current_password">Mot de passe actuel</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
        <?php if (isset($passwordErrors['current_password'])) { ?><p class="error"><?= e($passwordErrors['current_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password">Nouveau mot de passe</label>
        <input id="new_password" name="new_password" type="password" required autocomplete="new-password">
        <small>8 caractères minimum, avec au moins une lettre et un chiffre.</small>
        <?php if (isset($passwordErrors['new_password'])) { ?><p class="error"><?= e($passwordErrors['new_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password_confirm">Confirmer le nouveau mot de passe</label>
        <input id="new_password_confirm" name="new_password_confirm" type="password" required autocomplete="new-password">
        <?php if (isset($passwordErrors['new_password_confirm'])) { ?><p class="error"><?= e($passwordErrors['new_password_confirm']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Changer le mot de passe</button>
</form>
