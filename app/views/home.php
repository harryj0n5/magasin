<h1>Tsenako</h1>
<p>Application de gestion du catalogue et du stock d'un magasin.</p>
<p>
    <a class="btn" href="/produits">Voir les produits</a>
    <?php if (!$currentUser) { ?>
        <a class="btn btn-secondary" href="/register">Créer un compte</a>
        <a class="btn btn-secondary" href="/login">Se connecter</a>
    <?php } ?>
</p>
