<?php
require_once __DIR__ . '/includes/app.php';
$categories = $pdo->query(
    'SELECT c.id_categorie, c.libelle, c.description, COUNT(p.id_produit) AS nombre_motos,
            (SELECT p2.image FROM produit p2
             WHERE p2.id_categorie = c.id_categorie AND p2.image IS NOT NULL AND p2.image <> \'\'
             ORDER BY p2.date_creation DESC, p2.id_produit DESC LIMIT 1) AS image
     FROM categorie c LEFT JOIN produit p ON p.id_categorie = c.id_categorie
     GROUP BY c.id_categorie, c.libelle, c.description ORDER BY c.libelle'
)->fetchAll();
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Catégories</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="categories-page">
<?php include __DIR__ . '/navigation.php'; ?>
<main class="container">
    <header class="mb-4">
        <p class="text-uppercase small fw-bold mb-1" style="color: var(--color-secondary)">Explorez la collection</p>
        <h1>Nos catégories</h1>
        <p class="text-secondary mb-0">Trouvez la moto adaptée à vos envies de route.</p>
    </header>
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
    <?php endif; ?>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-card text-decoration-none"
               href="affichercat.php?id=<?= (int) $category['id_categorie'] ?>">
                <?php if (!empty($category['image'])): ?>
                    <img src="<?= h($category['image']) ?>" alt="" loading="lazy" decoding="async">
                <?php else: ?>
                    <div class="category-card-placeholder" aria-hidden="true"></div>
                <?php endif; ?>
                <div class="category-card-body">
                    <h2><?= h($category['libelle']) ?></h2>
                    <p><?= h($category['description'] ?? '') ?></p>
                    <p><?= (int) $category['nombre_motos'] ?> moto(s)</p>
                </div>
            </a>
        <?php endforeach; ?>
        <?php if ($categories === []): ?>
            <p class="text-secondary">Aucune catégorie disponible pour le moment.</p>
        <?php endif; ?>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
