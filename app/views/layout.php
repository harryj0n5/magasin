<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Tsenako</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>

<header class="topbar">
    <a class="brand" href="/">Tsenako</a>
    <nav aria-label="Navigation principale">
        <?php if ($currentUser) { ?>
            <a href="/dashboard">Tableau de bord</a>
            <a href="/produits">Produits</a>
            <a href="/corbeille">Corbeille</a>
            <?php if ($currentUser->isAdmin()) { ?>
                <a href="/categories">Catégories</a>
            <?php } ?>
            <a href="/profil"><?= e($currentUser->name) ?> <small>(<?= e($currentUser->roleLabel()) ?>)</small></a>
            <!-- Déconnexion en POST avec jeton CSRF -->
            <form method="post" action="/logout" class="inline">
                <?= \app\utils\Csrf::field() ?>
                <button type="submit" class="link">Déconnexion</button>
            </form>
        <?php } else { ?>
            <a href="/login">Connexion</a>
            <a href="/register">Inscription</a>
        <?php } ?>
    </nav>
</header>

<main id="contenu">
    <?php foreach ($flashes as $flash) { ?>
        <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
    <?php } ?>

    <?= $content ?>
</main>

<footer>Tsenako : gestion de catalogue et de stock</footer>
</body>
</html>
