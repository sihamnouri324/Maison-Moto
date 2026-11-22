<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/uploads.php';
require_admin();
$categories = $pdo->query('SELECT id_categorie, libelle FROM categorie ORDER BY libelle')->fetchAll();
$brands = $pdo->query('SELECT id_marque, nom_marque FROM marque ORDER BY nom_marque')->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $name = trim((string) ($_POST['nom_produit'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $price = filter_var($_POST['prix'] ?? null, FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $categoryId = ($_POST['id_categorie'] ?? '') === '' ? null : filter_var($_POST['id_categorie'], FILTER_VALIDATE_INT);
    $brandId = ($_POST['id_marque'] ?? '') === '' ? null : filter_var($_POST['id_marque'], FILTER_VALIDATE_INT);
    if ($name === '' || mb_strlen($name) > 180 || $price === false || $price < 0
        || $stock === false || $stock < 0 || ($categoryId !== null && $categoryId === false)
        || ($brandId !== null && $brandId === false)) {
        $error = 'Vérifiez le nom, le prix, le stock et les choix de catégorie/marque.';
    } else {
        $imagePath = null;
        try {
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagePath = save_product_image($_FILES['image']);
            }
            $insert = $pdo->prepare(
                'INSERT INTO produit (nom_produit, description, prix, stock, id_categorie, id_marque, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([$name, $description, $price, $stock, $categoryId, $brandId, $imagePath]);
            set_flash('success', 'La moto a été ajoutée au catalogue.');
            redirect_to('catalogue.php');
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Product creation failed: ' . $exception->getMessage());
            $error = 'La moto n’a pas pu être enregistrée. Vérifiez la catégorie et la marque.';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter une moto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-2">
    <h1>Ajouter une moto</h1>
    <?php if ($error !== null): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="p-4 bg-white border rounded shadow-sm">
        <?= csrf_field() ?>
        <label class="form-label" for="nom_produit">Nom</label>
        <input class="form-control mb-3" id="nom_produit" name="nom_produit" maxlength="180" required>
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control mb-3" id="description" name="description" rows="3"></textarea>
        <label class="form-label" for="prix">Prix (MAD)</label>
        <input class="form-control mb-3" id="prix" name="prix" type="number" min="0" step="0.01" required>
        <label class="form-label" for="stock">Stock</label>
        <input class="form-control mb-3" id="stock" name="stock" type="number" min="0" step="1" required>
        <label class="form-label" for="id_categorie">Catégorie</label>
        <select class="form-select mb-3" id="id_categorie" name="id_categorie">
            <option value="">Aucune catégorie</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id_categorie'] ?>"><?= h($category['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="form-label" for="id_marque">Marque</label>
        <select class="form-select mb-3" id="id_marque" name="id_marque">
            <option value="">Aucune marque</option>
            <?php foreach ($brands as $brand): ?>
                <option value="<?= (int) $brand['id_marque'] ?>"><?= h($brand['nom_marque']) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="form-label" for="image">Image (JPEG, PNG ou WebP, 5 Mo maximum)</label>
        <input class="form-control mb-3" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
        <button class="btn btn-warning" type="submit">Enregistrer la moto</button>
    </form>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
