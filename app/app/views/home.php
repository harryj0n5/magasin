<?php if ($currentUser) { ?>
    <div class="page-head">
        <div>
            <h1>Tsenako</h1>
            <p class="lede">Bon retour, <?= e($currentUser->name) ?>.</p>
        </div>
    </div>
    <p class="actions">
        <a class="btn" href="/dashboard">Aller au tableau de bord</a>
        <a class="btn btn-secondary" href="/produits">Voir les produits</a>
    </p>
<?php } else { ?>
    <section class="hero">
        <div class="hero-text">
        <h1>Votre catalogue et votre stock, au même endroit.</h1>
        <p>Tsenako aide votre équipe à suivre les produits du magasin, à repérer les ruptures avant qu'elles arrivent et à garder une trace de chaque changement.</p>
        <p class="actions">
            <a class="btn" href="/register">Créer un compte</a>
            <a class="btn btn-secondary" href="/login">Se connecter</a>
        </p>
        </div>

        <!-- Aperçu illustratif : montre comment les alertes de stock apparaissent -->
        <div class="sample table-wrap" aria-hidden="true">
            <table>
                <thead><tr><th scope="col">Produit</th><th scope="col" class="num">Stock</th><th scope="col">Statut</th></tr></thead>
                <tbody>
                    <tr class="row-ok"><th scope="row">Clé USB 64 Go</th><td class="num">40</td><td><span class="badge badge-ok">Disponible</span></td></tr>
                    <tr class="row-low"><th scope="row">Souris sans fil</th><td class="num">2</td><td><span class="badge badge-low">Stock faible</span></td></tr>
                    <tr class="row-out"><th scope="row">Ramette papier A4</th><td class="num">0</td><td><span class="badge badge-out">Rupture</span></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <ul class="features">
        <li>
            <h2>Voir les alertes de stock</h2>
            <p>Chaque produit a un seuil d'alerte. Les ruptures et les stocks faibles ressortent dès le tableau de bord.</p>
        </li>
        <li>
            <h2>Récupérer ce qui est supprimé</h2>
            <p>Un produit supprimé va dans la corbeille. Vous pouvez le restaurer tant qu'un administrateur ne l'a pas purgé.</p>
        </li>
        <li>
            <h2>Travailler à plusieurs</h2>
            <p>Chacun gère ses produits. Les administrateurs gèrent les catégories et peuvent intervenir sur tout le catalogue.</p>
        </li>
    </ul>
<?php } ?>
