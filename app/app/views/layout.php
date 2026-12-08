<?php
/**
 * Gabarit commun.
 * - Utilisateur connecté : menu latéral (en haut sur mobile) + contenu.
 * - Visiteur : simple barre du haut.
 */
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
/** Attribut aria-current sur le lien de la page en cours (le style « actif » s'appuie dessus). */
$current = static function (string $prefix) use ($path): string {
    return ($path === $prefix || strpos($path, $prefix . '/') === 0) ? ' aria-current="page"' : '';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Tsenako</title>
    <link rel="preload" href="/assets/fonts/public-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="<?= $currentUser ? 'app' : 'guest' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>

<?php if ($currentUser) { ?>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="/dashboard">Tsenako</a>

        <nav class="menu" aria-label="Navigation principale">
            <a href="/dashboard"<?= $current('/dashboard') ?>><?= icon('dashboard') ?>Tableau de bord</a>
            <a href="/produits"<?= $current('/produits') ?>><?= icon('box') ?>Produits</a>
            <a href="/corbeille"<?= $current('/corbeille') ?>><?= icon('trash') ?>Corbeille</a>
            <?php if ($currentUser->isAdmin()) { ?>
                <p class="menu-title">Administration</p>
                <a href="/categories"<?= $current('/categories') ?>><?= icon('tag') ?>Catégories</a>
            <?php } ?>
        </nav>

        <div class="sidebar-foot">
            <a class="account" href="/profil"<?= $current('/profil') ?>>
                <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($currentUser->name, 0, 1))) ?></span>
                <div><strong><?= e($currentUser->name) ?></strong><small><?= e($currentUser->roleLabel()) ?></small></div>
            </a>
            <!-- Déconnexion en POST avec jeton CSRF -->
            <form method="post" action="/logout" class="inline link-out">
                <?= \app\utils\Csrf::field() ?>
                <button type="submit" class="link">Déconnexion</button>
            </form>
        </div>
    </aside>

    <div class="main-col">
        <main id="contenu">
            <?php foreach ($flashes as $flash) { ?>
                <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
            <?php } ?>

            <?= $content ?>
        </main>
        <footer>Tsenako : gestion de catalogue et de stock</footer>
    </div>
</div>
<?php } else { ?>
    <header class="guest-bar">
        <a class="brand" href="/">Tsenako</a>
        <nav aria-label="Navigation principale">
            <a href="/login"<?= $current('/login') ?>>Connexion</a>
            <a class="btn" href="/register">Créer un compte</a>
        </nav>
    </header>

    <main id="contenu">
        <?php foreach ($flashes as $flash) { ?>
            <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
        <?php } ?>

        <?= $content ?>
    </main>
    <footer>Tsenako : gestion de catalogue et de stock</footer>
<?php } ?>
</body>
</html>
