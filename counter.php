<?php
require_once __DIR__ . '/includes/app.php';
$counterProductId = filter_var($idProduit ?? null, FILTER_VALIDATE_INT);
if ($counterProductId === false || $counterProductId < 1) {
    return;
}
$counterCart = cart_items();
$counterQuantity = $counterCart[$counterProductId] ?? 0;
$counterStock = (int) ($row['stock'] ?? 99);
?>
<form method="post" class="counter d-flex" action="ajouter_panier.php">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $counterProductId ?>">
    <input type="hidden" name="action" value="modifier">
    <input type="hidden" name="retour" value="voirarticle.php">
    <button type="button" class="btn btn-primary mx-2 counter-moins"
            onclick="this.form.elements.qty.stepDown()">-</button>
    <input class="form-control" value="<?= (int) $counterQuantity ?>" type="number" name="qty"
           min="0" max="<?= $counterStock ?>">
    <button type="button" class="btn btn-primary mx-2 counter-plus mx-1"
            onclick="this.form.elements.qty.stepUp()">+</button>
    <button class="btn btn-success btn-sm" type="submit" name="ajouter">
        <?= $counterQuantity === 0 ? '<i class="fa fa-light fa-cart-plus"></i>' : '<i class="fa-solid fa-pencil"></i>' ?>
    </button>
    <?php if ($counterQuantity > 0): ?>
        <button formaction="supprimer_panier.php" class="btn btn-sm btn-danger mx-1" type="submit" name="supprimer">
            <i class="fa-solid fa-trash"></i>
        </button>
    <?php endif; ?>
</form>
