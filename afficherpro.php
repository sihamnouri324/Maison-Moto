<?php
require_once __DIR__ . '/includes/app.php';
foreach (($produits ?? []) as $produit) {
    $row = is_object($produit) ? get_object_vars($produit) : $produit;
    if (!is_array($row)) {
        continue;
    }
    $idProduit = $row['id_produit'] ?? $row['id'] ?? null;
    if (filter_var($idProduit, FILTER_VALIDATE_INT) === false || (int) $idProduit < 1) {
        continue;
    }
    ?>
    <div class="card col-md-4 mb-2">
        <?php if (!empty($row['image'])): ?>
            <img class="card-img-top w-75 mx-auto" src="<?= h($row['image']) ?>"
                 alt="<?= h($row['nom_produit'] ?? '') ?>">
        <?php endif; ?>
        <div class="card-body">
            <h5 class="card-title"><?= h($row['nom_produit'] ?? $row['libelle'] ?? '') ?></h5>
            <p class="card-text"><?= h($row['description'] ?? '') ?></p>
            <p class="card-text"><?= number_format((float) ($row['prix'] ?? 0), 2, ',', ' ') ?> MAD</p>
            <?php if (isset($row['date_creation'])): ?>
                <p class="card-text"><small class="text-muted">Ajouté le :
                    <?= h(date('Y/m/d', strtotime((string) $row['date_creation']))) ?></small></p>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <a class="btn btn-primary" href="modifierpro.php?id_produit=<?= (int) $idProduit ?>">Modifier</a>
                <form method="post" action="supprimerpro.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_produit" value="<?= (int) $idProduit ?>">
                    <button class="btn btn-danger" type="submit">Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="card-footer bg-white" style="z-index: 10">
            <?php include __DIR__ . '/counter.php'; ?>
        </div>
    </div>
    <?php
}
if (empty($produits)) {
    ?>
    <div class="alert alert-info" role="alert">Pas de produits pour l'instant</div>
    <?php
}
