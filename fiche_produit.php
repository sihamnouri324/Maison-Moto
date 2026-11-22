<?php
require_once __DIR__ . '/includes/app.php';

$rawId = $_GET['id'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de moto invalide.');
}

$productQuery = $pdo->prepare(
    'SELECT p.id_produit, p.id_categorie, p.nom_produit, p.description, p.prix, p.discount, p.stock,
            p.image, p.date_creation, c.libelle AS categorie, m.nom_marque AS marque
     FROM produit p
     LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
     LEFT JOIN marque m ON m.id_marque = p.id_marque
     WHERE p.id_produit = ?'
);
$productQuery->execute([(int) $rawId]);
$product = $productQuery->fetch();
if ($product === false) {
    http_response_code(404);
    exit('Moto introuvable.');
}

$relatedQuery = $pdo->prepare(
    'SELECT id_produit, nom_produit, prix, discount, stock, image
     FROM produit
     WHERE id_categorie = ? AND id_produit <> ?
     ORDER BY date_creation DESC, id_produit DESC LIMIT 3'
);
$relatedQuery->execute([(int) ($product['id_categorie'] ?? 0), (int) $rawId]);
$relatedProducts = $relatedQuery->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($product['nom_produit']) ?> | Maison Moto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/navigation.php'; ?>
<main class="container">
    <nav aria-label="Fil d’Ariane" class="mb-3">
        <a href="voirarticle.php">Catalogue</a>
        <span class="text-secondary"> / <?= h($product['nom_produit']) ?></span>
    </nav>
    <section class="card p-3 p-lg-4">
        <div class="row g-4 align-items-center">
            <div class="col-12 col-lg-7">
                <?php if (!empty($product['image'])): ?>
                    <img class="product-detail-image" src="<?= h($product['image']) ?>"
                         alt="<?= h($product['nom_produit']) ?>">
                <?php else: ?>
                    <div class="product-detail-image d-grid place-items-center text-secondary">Image indisponible</div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-lg-5">
                <?php if (!empty($product['categorie'])): ?>
                    <p class="text-uppercase small fw-bold mb-1" style="color: var(--color-secondary)">
                        <?= h($product['categorie']) ?>
                    </p>
                <?php endif; ?>
                <h1><?= h($product['nom_produit']) ?></h1>
                <p class="text-secondary"><?= h($product['marque'] ?? 'Marque non renseignée') ?></p>
                <p class="display-6 fw-bold"><?= number_format(product_price_after_discount($product), 2, ',', ' ') ?> MAD</p>
                <p class="<?= (int) $product['stock'] > 0 ? 'text-success' : 'text-danger' ?>">
                    <?= (int) $product['stock'] > 0
                        ? 'Disponible — ' . (int) $product['stock'] . ' en stock'
                        : 'Actuellement indisponible' ?>
                </p>
                <?php if (!empty($product['description'])): ?>
                    <h2 class="h5 mt-4">À propos de cette moto</h2>
                    <p><?= nl2br(h($product['description'])) ?></p>
                <?php endif; ?>
                <dl class="row small mt-4">
                    <?php if (!empty($product['marque'])): ?>
                        <dt class="col-5">Marque</dt><dd class="col-7"><?= h($product['marque']) ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($product['categorie'])): ?>
                        <dt class="col-5">Catégorie</dt><dd class="col-7"><?= h($product['categorie']) ?></dd>
                    <?php endif; ?>
                    <dt class="col-5">Référence</dt><dd class="col-7">#<?= (int) $product['id_produit'] ?></dd>
                </dl>
                <?php if ((int) $product['stock'] > 0): ?>
                    <form method="post" action="ajouter_panier.php" class="mt-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_produit" value="<?= (int) $product['id_produit'] ?>">
                        <input type="hidden" name="action" value="ajouter">
                        <input type="hidden" name="retour" value="voirarticle.php">
                        <label class="form-label" for="quantity">Quantité</label>
                        <div class="d-flex gap-2">
                            <input class="form-control" style="max-width: 100px" id="quantity" type="number"
                                   name="quantite" value="1" min="1" max="<?= (int) $product['stock'] ?>" required>
                            <button class="btn btn-primary" type="submit">Ajouter au panier</button>
                        </div>
                    </form>
                <?php endif; ?>
                <a class="btn btn-link px-0 mt-2" href="voirarticle.php">Retour au catalogue</a>
            </div>
        </div>
    </section>

    <?php if ($relatedProducts !== []): ?>
        <section class="mt-5" aria-labelledby="related-title">
            <h2 id="related-title" class="h3 mb-3">Vous aimerez aussi</h2>
            <div class="catalogue-grid">
                <?php foreach ($relatedProducts as $related): ?>
                    <article class="card catalogue-card">
                        <?php if (!empty($related['image'])): ?>
                            <img class="catalogue-card-image" src="<?= h($related['image']) ?>"
                                 alt="<?= h($related['nom_produit']) ?>" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="card-body">
                            <h3 class="h5"><?= h($related['nom_produit']) ?></h3>
                            <p><?= number_format(product_price_after_discount($related), 2, ',', ' ') ?> MAD</p>
                            <a class="btn btn-outline-primary mt-auto"
                               href="fiche_produit.php?id=<?= (int) $related['id_produit'] ?>">Découvrir</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
