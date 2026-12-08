<?php
/**
 * Détail d'une vente ou d'un achat : informations, lignes, actions.
 * @var array $kind
 * @var \app\model\Order $order
 * @var string $listUrl
 */
$base = $kind['base'];
?>
<h1><?= e($kind['label']) ?> <?= e($order->reference()) ?> <span class="badge <?= $order->isCancelled() ? 'badge-cancelled' : 'badge-ok' ?>"><?= e($order->statusLabel()) ?></span></h1>

<dl class="details panel">
    <dt>Date</dt><dd><?= e(date_fr($order->createdAt)) ?> (UTC)</dd>
    <dt><?= e($kind['party']) ?></dt><dd><?= $order->partyName !== null ? e($order->partyName) : '—' ?></dd>
    <dt>Saisi par</dt><dd><?= e($order->userName) ?></dd>
    <dt>Total</dt><dd><strong><?= e(money($order->total)) ?></strong><?= $order->isCancelled() ? ' (non compté : opération annulée)' : '' ?></dd>
    <?php if ($order->isCancelled()) { ?>
        <dt>Annulée le</dt><dd><?= e(date_fr($order->cancelledAt)) ?> (UTC)</dd>
    <?php } ?>
</dl>

<section class="panel" aria-labelledby="t-lines">
    <h2 id="t-lines">Lignes</h2>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Produits de cette opération</caption>
            <thead>
                <tr>
                    <th scope="col">Produit</th>
                    <th scope="col">SKU</th>
                    <th scope="col" class="num">Quantité</th>
                    <th scope="col" class="num"><?= e($kind['priceLabel']) ?></th>
                    <th scope="col" class="num">Total ligne</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order->items as $item) { ?>
                    <tr>
                        <th scope="row">
                            <?php if ($item->productId !== null) { ?>
                                <a href="/produits/<?= e($item->productId) ?>"><?= e($item->productName) ?></a>
                            <?php } else { ?>
                                <?= e($item->productName) ?> <small>(produit supprimé définitivement)</small>
                            <?php } ?>
                        </th>
                        <td class="sku"><?= e($item->sku) ?></td>
                        <td class="num"><?= e($item->quantity) ?></td>
                        <td class="num"><?= e(money($item->unitPrice)) ?></td>
                        <td class="num"><?= e(money($item->lineTotal)) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <p><small>Les noms et les prix sont ceux du moment de l'opération : ils ne changent pas si le produit est modifié ensuite.</small></p>
</section>

<p class="actions">
    <a class="btn btn-secondary" href="<?= e($listUrl) ?>">Retour à la liste</a>
    <a class="btn" href="<?= e($base) ?>/nouveau"><?= e($kind['new']) ?></a>
    <?php if (!$order->isCancelled()) { ?>
        <a class="btn btn-danger" href="<?= e($base) ?>/<?= e($order->id) ?>/annuler">Annuler cette opération</a>
    <?php } ?>
</p>
