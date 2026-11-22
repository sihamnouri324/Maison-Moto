<?php
require_once __DIR__ . '/includes/app.php';
$produits = $pdo->query(
    'SELECT p.id_produit, p.nom_produit, p.description, p.prix, p.discount, p.stock, p.image,
            c.libelle AS categorie
     FROM produit p
     LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
     ORDER BY p.date_creation DESC, p.id_produit DESC LIMIT 6'
)->fetchAll();
$categories = $pdo->query(
    'SELECT c.id_categorie, c.libelle, COUNT(p.id_produit) AS nombre_motos
     FROM categorie c
     LEFT JOIN produit p ON p.id_categorie = c.id_categorie
     GROUP BY c.id_categorie, c.libelle
     ORDER BY c.libelle'
)->fetchAll();
$flash = take_flash();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vente des motos</title>
    <link rel="stylesheet" href="pro.css">
    <link rel="stylesheet" href="accueil.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="accueil-page">
<?php include __DIR__ . '/navigation.php'; ?>
<main class="accueil-content">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
    <?php endif; ?>

    <section class="accueil-hero">
        <h1>Vente de motos</h1>
        <p>Découvrez nos motos de tourisme, sportives, roadsters et d’aventure.</p>
        <a class="btn btn-primary" href="voirarticle.php">Découvrir le catalogue</a>
        <a class="btn btn-outline-light" href="categorie.php">Voir les catégories</a>
    </section>

    <section class="accueil-section" aria-labelledby="categories-title">
        <h2 id="categories-title">Parcourir par catégorie</h2>
        <div class="accueil-categories">
            <?php foreach ($categories as $category): ?>
                <a class="accueil-category" href="affichercat.php?id=<?= (int) $category['id_categorie'] ?>">
                    <span><?= h($category['libelle']) ?></span>
                    <small><?= (int) $category['nombre_motos'] ?> moto(s)</small>
                </a>
            <?php endforeach; ?>
            <?php if ($categories === []): ?>
                <p>Aucune catégorie disponible.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="accueil-section" aria-labelledby="motos-title">
        <div class="accueil-section-heading">
            <h2 id="motos-title">Nos motos</h2>
            <a href="voirarticle.php">Voir tout le catalogue</a>
        </div>
        <div class="accueil-products">
            <?php foreach ($produits as $produit):
                $imagePath = (string) ($produit['image'] ?? '');
                $imageFile = __DIR__ . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $imagePath);
                ?>
                <article class="accueil-product">
                    <?php if ($imagePath !== '' && is_file($imageFile)): ?>
                        <img src="<?= h($imagePath) ?>" alt="<?= h($produit['nom_produit']) ?>">
                    <?php else: ?>
                        <div class="accueil-image-missing">Image indisponible</div>
                    <?php endif; ?>
                    <div class="accueil-product-info">
                        <?php if (!empty($produit['categorie'])): ?>
                            <p class="accueil-product-category"><?= h($produit['categorie']) ?></p>
                        <?php endif; ?>
                        <h3><a class="text-decoration-none" href="fiche_produit.php?id=<?= (int) $produit['id_produit'] ?>">
                            <?= h($produit['nom_produit']) ?>
                        </a></h3>
                        <p class="accueil-product-description"><?= h($produit['description'] ?? '') ?></p>
                        <p class="accueil-product-price">
                            <?= number_format(product_price_after_discount($produit), 2, ',', ' ') ?> MAD
                        </p>
                        <p class="accueil-product-stock">
                            <?= (int) $produit['stock'] > 0
                                ? 'En stock : ' . (int) $produit['stock']
                                : 'Rupture de stock' ?>
                        </p>
                        <?php if ((int) $produit['stock'] > 0): ?>
                            <form method="post" action="ajouter_panier.php" class="accueil-add-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_produit" value="<?= (int) $produit['id_produit'] ?>">
                                <input type="hidden" name="action" value="ajouter">
                                <input type="hidden" name="quantite" value="1">
                                <input type="hidden" name="retour" value="accueil.php">
                                <button class="btn btn-primary" type="submit">Ajouter au panier</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if ($produits === []): ?>
                <p>Aucune moto disponible pour le moment.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
