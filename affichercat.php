<?php
require_once __DIR__ . '/includes/app.php';
$rawId = $_GET['id'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de catégorie invalide.');
}
$categoryQuery = $pdo->prepare(
    'SELECT id_categorie, libelle, description, date_creation FROM categorie WHERE id_categorie = ?'
);
$categoryQuery->execute([(int) $rawId]);
$category = $categoryQuery->fetch();
if ($category === false) {
    http_response_code(404);
    exit('Catégorie introuvable.');
}
$category = array_merge([
    'id_categorie' => (int) $rawId,
    'libelle' => 'Catégorie',
    'description' => '',
    'date_creation' => null,
], $category);
$categoryDescription = (string) ($category['description'] ?? '');
$productQuery = $pdo->prepare(
    'SELECT id_produit, nom_produit, prix, discount, stock, description, image, date_creation
     FROM produit WHERE id_categorie = ? ORDER BY nom_produit'
);
$productQuery->execute([(int) $rawId]);
$products = $productQuery->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($category['libelle']) ?> | Catégorie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-4">
    <a href="categorie.php" class="btn btn-link px-0">← Toutes les catégories</a>
    <h1><?= h($category['libelle']) ?></h1>
    <p class="text-secondary"><?= h($categoryDescription) ?></p>
    <div class="row g-4 mt-1">
        <?php foreach ($products as $product): ?>
            <div class="col-md-4 mb-4">
                <div class="card catalogue-card">
                    <?php if (!empty($product['image'])): ?>
                        <img src="<?= h($product['image']) ?>" class="catalogue-card-image"
                             alt="<?= h($product['nom_produit']) ?>" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?= h($product['nom_produit']) ?></h5>
                        <p class="card-text">Prix : <?= number_format(product_price_after_discount($product), 2, ',', ' ') ?> MAD</p>
                        <a class="btn btn-outline-primary mt-auto"
                           href="fiche_produit.php?id=<?= (int) $product['id_produit'] ?>">Voir la moto</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if ($products === []): ?><p>Aucune moto dans cette catégorie.</p><?php endif; ?>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
