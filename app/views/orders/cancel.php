<?php
/**
 * Confirmation d'annulation (n'annule rien : le bouton envoie un POST avec jeton CSRF).
 * @var array $kind
 * @var \app\model\Order $order
 */
$base = $kind['base'];
?>
<h1>Annuler <?= e($order->reference()) ?> ?</h1>

<div class="panel">
    <p><?= e($kind['cancelNote']) ?></p>
    <ul>
        <?php foreach ($order->items as $item) { ?>
            <li><?= e($item->quantity) ?> × <?= e($item->productName) ?> (<?= e($item->sku) ?>)<?= $item->productId === null ? ' : produit supprimé, stock inchangé' : '' ?></li>
        <?php } ?>
    </ul>
    <p>Total concerné : <strong><?= e(money($order->total)) ?></strong>. L'opération reste visible dans la liste, marquée « Annulée », et l'annulation est inscrite au journal.</p>
</div>

<form method="post" action="<?= e($base) ?>/<?= e($order->id) ?>/annuler" class="actions" data-loading="Annulation…">
    <?= \app\utils\Csrf::field() ?>
    <button type="submit" class="btn btn-danger">Oui, annuler l'opération</button>
    <a class="btn btn-secondary" href="<?= e($base) ?>/<?= e($order->id) ?>">Non, retour</a>
</form>
