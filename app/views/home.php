<h1>Tsenako</h1>
<p>Application de gestion du catalogue et du stock d'un magasin.</p>
<p>
    <?php if ($currentUser) { ?>
        <a class="btn" href="/dashboard">Aller au tableau de bord</a>
        <a class="btn btn-secondary" href="/produits">Voir les produits</a>
    <?php } else { ?>
        <a class="btn" href="/login">Se connecter</a>
        <a class="btn btn-secondary" href="/register">Créer un compte</a>
    <?php } ?>
</p>
