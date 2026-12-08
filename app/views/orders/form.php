<?php
/**
 * Formulaire de vente ou d'achat : un tiers (facultatif) et une ou plusieurs lignes produit + quantité.
 * Pour une vente, le prix vient du catalogue (jamais du navigateur). Pour un achat, le coût unitaire est saisi.
 * @var array $kind
 * @var array $errors   erreurs par champ (line_N_product_id, line_N_quantity, line_N_unit_price, party_name, lines)
 * @var array $old      valeurs à réafficher
 * @var string $token   jeton « une seule fois » contre le double envoi
 * @var \app\model\Product[] $products
 * @var string $listUrl
 * @var int $maxLines
 */
$isSale = $kind['type'] === 'sale';
$base = $kind['base'];
$lines = is_array($old['lines'] ?? null) ? $old['lines'] : [];
$rows = max(3, $lines ? max(array_keys($lines)) + 1 : 0);

/** Liste déroulante : nom, SKU, prix et stock de chaque produit. En vente, un produit en rupture n'est pas sélectionnable. */
$options = static function (string $selected) use ($products, $isSale): string {
    $html = '<option value="">— Choisir un produit —</option>';
    foreach ($products as $p) {
        $label = $p->name . ' · ' . $p->sku . ($isSale ? ' · ' . money($p->price) : '') . ' · stock ' . $p->stock . ($p->stock <= 0 ? ' (rupture)' : '');
        $disabled = $isSale && $p->stock <= 0 ? ' disabled' : '';
        $html .= '<option value="' . e($p->id) . '"' . ((string) $p->id === $selected ? ' selected' : '') . $disabled . '>' . e($label) . '</option>';
    }
    return $html;
};

/** Une ligne du formulaire (le gabarit JavaScript réutilise la même fonction avec l'indice __INDEX__). */
$row = static function ($i, array $values, array $errors) use ($options, $isSale, $kind): void {
    $pid = (string) ($values['product_id'] ?? '');
    ?>
    <div class="line-row">
        <div class="field field-product">
            <label for="line_<?= e($i) ?>_product_id">Produit</label>
            <select id="line_<?= e($i) ?>_product_id" name="lines[<?= e($i) ?>][product_id]"><?= $options($pid) ?></select>
            <?php if (isset($errors['line_' . $i . '_product_id'])) { ?><p class="error"><?= e($errors['line_' . $i . '_product_id']) ?></p><?php } ?>
        </div>
        <div class="field field-qty">
            <label for="line_<?= e($i) ?>_quantity">Quantité</label>
            <input id="line_<?= e($i) ?>_quantity" name="lines[<?= e($i) ?>][quantity]" type="text" inputmode="numeric" value="<?= e($values['quantity'] ?? '') ?>">
            <?php if (isset($errors['line_' . $i . '_quantity'])) { ?><p class="error"><?= e($errors['line_' . $i . '_quantity']) ?></p><?php } ?>
        </div>
        <?php if (!$isSale) { ?>
            <div class="field field-qty">
                <label for="line_<?= e($i) ?>_unit_price"><?= e($kind['priceLabel']) ?> (Ar)</label>
                <input id="line_<?= e($i) ?>_unit_price" name="lines[<?= e($i) ?>][unit_price]" type="text" inputmode="numeric" value="<?= e($values['unit_price'] ?? '') ?>">
                <?php if (isset($errors['line_' . $i . '_unit_price'])) { ?><p class="error"><?= e($errors['line_' . $i . '_unit_price']) ?></p><?php } ?>
            </div>
        <?php } ?>
    </div>
    <?php
};
?>
<h1><?= e($kind['new']) ?></h1>
<p class="lede"><?= e($kind['stockNote']) ?><?= $isSale ? ' Le prix est celui du catalogue.' : '' ?></p>

<?php if ($errors) { ?>
    <div class="error-summary" role="alert" tabindex="-1">
        <strong>Le formulaire contient <?= e(count($errors)) ?> erreur(s). Rien n'a été enregistré, le stock n'a pas bougé.</strong>
        <ul>
            <?php foreach ($errors as $field => $message) { ?>
                <li><a href="#<?= e($field) ?>"><?= e($message) ?></a></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<?php if (!$products) { ?>
    <div class="empty">
        <p>Vous n'avez aucun produit actif : ajoutez d'abord un produit au catalogue.</p>
        <a class="btn" href="/produits/nouveau">Nouveau produit</a>
    </div>
<?php } else { ?>
<form class="form-panel" method="post" action="<?= e($base) ?>" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>
    <input type="hidden" name="_once" value="<?= e($token) ?>">

    <div class="field">
        <label for="party_name"><?= e($kind['party']) ?> (facultatif)</label>
        <input id="party_name" name="party_name" type="text" maxlength="<?= e(\app\model\Order::PARTY_MAX) ?>" value="<?= e($old['party_name'] ?? '') ?>">
        <?php if (isset($errors['party_name'])) { ?><p class="error"><?= e($errors['party_name']) ?></p><?php } ?>
    </div>

    <fieldset id="lines" class="lines" data-max="<?= e($maxLines) ?>">
        <legend>Produits</legend>
        <?php if (isset($errors['lines'])) { ?><p class="error"><?= e($errors['lines']) ?></p><?php } ?>
        <?php for ($i = 0; $i < $rows; $i++) { $row($i, $lines[$i] ?? [], $errors); } ?>
    </fieldset>

    <!-- Bouton affiché par JavaScript uniquement : sans JavaScript, les trois lignes suffisent. -->
    <p><button type="button" class="btn btn-secondary" data-add-line hidden>Ajouter une ligne</button></p>

    <template id="line-template"><?php $row('__INDEX__', [], []); ?></template>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-secondary" href="<?= e($listUrl) ?>">Annuler</a>
</form>
<?php } ?>
