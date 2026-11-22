<?php
require_once __DIR__ . '/includes/app.php';

$rawSearch = $_GET['q'] ?? '';
$search = is_string($rawSearch) ? trim($rawSearch) : '';
$search = mb_substr($search, 0, 100);
$rawCategoryId = $_GET['categorie'] ?? null;
$categoryId = is_string($rawCategoryId) ? filter_var($rawCategoryId, FILTER_VALIDATE_INT) : false;
$rawBrandId = $_GET['marque'] ?? null;
$brandId = is_string($rawBrandId) ? filter_var($rawBrandId, FILTER_VALIDATE_INT) : false;
$minimumPrice = $_GET['prix_min'] ?? '';
$maximumPrice = $_GET['prix_max'] ?? '';
$inStock = ($_GET['disponible'] ?? '') === '1';
$sort = $_GET['tri'] ?? 'recent';
$sortOptions = [
    'recent' => 'p.date_creation DESC, p.id_produit DESC',
    'prix_croissant' => 'prix_net ASC, p.nom_produit ASC',
    'prix_decroissant' => 'prix_net DESC, p.nom_produit ASC',
    'nom' => 'p.nom_produit ASC',
];
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'recent';
}

$conditions = [];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(p.nom_produit LIKE ? OR p.description LIKE ? OR m.nom_marque LIKE ? OR c.libelle LIKE ?)';
    $pattern = '%' . $search . '%';
    array_push($parameters, $pattern, $pattern, $pattern, $pattern);
}
if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
    $conditions[] = 'p.id_categorie = ?';
    $parameters[] = $categoryId;
} else {
    $categoryId = null;
}
if ($brandId !== false && $brandId !== null && $brandId > 0) {
    $conditions[] = 'p.id_marque = ?';
    $parameters[] = $brandId;
} else {
    $brandId = null;
}
if (is_string($minimumPrice) && $minimumPrice !== '' && is_numeric($minimumPrice)
    && (float) $minimumPrice >= 0 && (float) $minimumPrice <= 999999999) {
    $conditions[] = '(p.prix * (100 - p.discount) / 100) >= ?';
    $parameters[] = (float) $minimumPrice;
} else {
    $minimumPrice = '';
}
if (is_string($maximumPrice) && $maximumPrice !== '' && is_numeric($maximumPrice)
    && (float) $maximumPrice >= 0 && (float) $maximumPrice <= 999999999) {
    $conditions[] = '(p.prix * (100 - p.discount) / 100) <= ?';
    $parameters[] = (float) $maximumPrice;
} else {
    $maximumPrice = '';
}
if ($inStock) {
    $conditions[] = 'p.stock > 0';
}

$sql = 'SELECT p.id_produit, p.nom_produit, p.description, p.prix, p.discount, p.stock,
               p.image, p.date_creation, c.libelle AS categorie, m.nom_marque AS marque,
               (p.prix * (100 - p.discount) / 100) AS prix_net
        FROM produit p
        LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
        LEFT JOIN marque m ON m.id_marque = p.id_marque';
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$query = $pdo->prepare($sql);
$query->execute($parameters);
$products = $query->fetchAll();
$categories = $pdo->query('SELECT id_categorie, libelle FROM categorie ORDER BY libelle')->fetchAll();
$brands = $pdo->query('SELECT id_marque, nom_marque FROM marque ORDER BY nom_marque')->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Catalogue des motos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/navigation.php'; ?>
<main class="container">
    <header class="mb-4">
        <p class="text-uppercase small fw-bold mb-1" style="color: var(--color-secondary)">La collection</p>
        <h1>Découvrez nos motos</h1>
        <p class="text-secondary mb-0">Recherchez par nom, marque ou catégorie, puis affinez votre sélection.</p>
    </header>

    <form class="card p-3 p-lg-4 mb-4" action="voirarticle.php" method="get">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label" for="catalogue-search">Recherche</label>
                <input class="form-control" id="catalogue-search" type="search" name="q"
                       value="<?= h($search) ?>" placeholder="Modèle, marque, catégorie">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label" for="catalogue-category">Catégorie</label>
                <select class="form-select" id="catalogue-category" name="categorie">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id_categorie'] ?>"
                            <?= $categoryId === (int) $category['id_categorie'] ? 'selected' : '' ?>>
                            <?= h($category['libelle']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label" for="catalogue-brand">Marque</label>
                <select class="form-select" id="catalogue-brand" name="marque">
                    <option value="">Toutes</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int) $brand['id_marque'] ?>"
                            <?= $brandId === (int) $brand['id_marque'] ? 'selected' : '' ?>>
                            <?= h($brand['nom_marque']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label class="form-label" for="price-min">Min. MAD</label>
                <input class="form-control" id="price-min" type="number" name="prix_min" min="0" step="0.01"
                       value="<?= h($minimumPrice) ?>">
            </div>
            <div class="col-6 col-lg-1">
                <label class="form-label" for="price-max">Max. MAD</label>
                <input class="form-control" id="price-max" type="number" name="prix_max" min="0" step="0.01"
                       value="<?= h($maximumPrice) ?>">
            </div>
            <div class="col-12 col-lg-2">
                <label class="form-label" for="catalogue-sort">Trier par</label>
                <select class="form-select" id="catalogue-sort" name="tri">
                    <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Nouveautés</option>
                    <option value="prix_croissant" <?= $sort === 'prix_croissant' ? 'selected' : '' ?>>Prix croissant</option>
                    <option value="prix_decroissant" <?= $sort === 'prix_decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
                    <option value="nom" <?= $sort === 'nom' ? 'selected' : '' ?>>Nom</option>
                </select>
            </div>
            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="disponible" value="1"
                        <?= $inStock ? 'checked' : '' ?>>
                    <span class="form-check-label">En stock uniquement</span>
                </label>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-primary" href="voirarticle.php">Effacer</a>
                    <button class="btn btn-primary" type="submit">Appliquer les filtres</button>
                </div>
            </div>
        </div>
    </form>

    <p class="text-secondary mb-3"><?= count($products) ?> moto(s) trouvée(s)</p>
    <?php if ($products !== []): ?>
        <div class="catalogue-grid">
            <?php foreach ($products as $product): ?>
                <article class="card catalogue-card">
                    <?php if (!empty($product['image'])): ?>
                        <img class="catalogue-card-image" src="<?= h($product['image']) ?>"
                             alt="<?= h($product['nom_produit']) ?>" loading="lazy" decoding="async">
                    <?php else: ?>
                        <div class="catalogue-card-image d-grid place-items-center text-secondary">Image indisponible</div>
                    <?php endif; ?>
                    <div class="card-body">
                        <p class="small text-secondary mb-1">
                            <?= h($product['marque'] ?? 'Marque non renseignée') ?>
                            <?php if (!empty($product['categorie'])): ?> · <?= h($product['categorie']) ?><?php endif; ?>
                        </p>
                        <h2 class="h5 card-title"><?= h($product['nom_produit']) ?></h2>
                        <?php if (!empty($product['description'])): ?>
                            <p class="card-text text-secondary"><?= h($product['description']) ?></p>
                        <?php endif; ?>
                        <p class="h5 mb-1"><?= number_format(product_price_after_discount($product), 2, ',', ' ') ?> MAD</p>
                        <p class="small <?= (int) $product['stock'] > 0 ? 'text-success' : 'text-danger' ?>">
                            <?= (int) $product['stock'] > 0 ? 'En stock : ' . (int) $product['stock'] : 'Rupture de stock' ?>
                        </p>
                        <div class="card-actions">
                            <a class="btn btn-outline-primary"
                               href="fiche_produit.php?id=<?= (int) $product['id_produit'] ?>">Voir la moto</a>
                            <?php if ((int) $product['stock'] > 0): ?>
                                <form method="post" action="ajouter_panier.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_produit" value="<?= (int) $product['id_produit'] ?>">
                                    <input type="hidden" name="action" value="ajouter">
                                    <input type="hidden" name="retour" value="voirarticle.php">
                                    <input type="hidden" name="quantite" value="1">
                                    <button class="btn btn-primary" type="submit">Ajouter au panier</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card p-4 text-center">
            <h2 class="h5">Aucune moto ne correspond à ces critères</h2>
            <p class="text-secondary mb-3">Essayez une autre recherche ou retirez certains filtres.</p>
            <a class="btn btn-primary align-self-center" href="voirarticle.php">Afficher tout le catalogue</a>
        </div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
