<?php
require_once __DIR__ . '/includes/app.php';
require_admin();
$categories = $pdo->query(
    'SELECT c.id_categorie, c.libelle, c.description, COUNT(p.id_produit) AS nombre_motos
     FROM categorie c LEFT JOIN produit p ON p.id_categorie = c.id_categorie
     GROUP BY c.id_categorie, c.libelle, c.description ORDER BY c.libelle'
)->fetchAll();
$flash = take_flash();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gérer les catégories</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Gérer les catégories</h1>
        <a class="btn btn-warning" href="ajoutercategorie.php">Ajouter une catégorie</a>
    </div>
    <?php if ($flash !== null): ?><div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead><tr><th>Catégorie</th><th>Motos</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><?= h($category['libelle']) ?></td>
                    <td><?= (int) $category['nombre_motos'] ?></td>
                    <td class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary"
                           href="modifiercat.php?id=<?= (int) $category['id_categorie'] ?>">Modifier</a>
                        <form method="post" action="supprimercat.php"
                              onsubmit="return confirm('Supprimer cette catégorie ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_categorie" value="<?= (int) $category['id_categorie'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($categories === []): ?><tr><td colspan="3">Aucune catégorie.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
