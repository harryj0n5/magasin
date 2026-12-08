<?php /** @var string|null $message */ ?>
<h1>Accès refusé</h1>
<p><?= e($message ?? "Le formulaire a expiré ou n'est pas valide. Revenez en arrière, rechargez la page puis réessayez.") ?></p>
<p><a class="btn" href="<?= !empty($currentUser) ? '/produits' : '/' ?>"><?= !empty($currentUser) ? 'Retour aux produits' : "Retour à l'accueil" ?></a></p>
