<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/uploads.php';
require_admin();
$rawId = $_GET['id_produit'] ?? $_GET['id'] ?? $_POST['id_produit'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de moto invalide.');
}
$id = (int) $rawId;
$productQuery = $pdo->prepare('SELECT * FROM produit WHERE id_produit = ?');
$productQuery->execute([$id]);
$product = $productQuery->fetch();
if ($product === false) {
    http_response_code(404);
    exit('Moto introuvable.');
}
$categories = $pdo->query('SELECT id_categorie, libelle FROM categorie ORDER BY libelle')->fetchAll();
$brands = $pdo->query('SELECT id_marque, nom_marque FROM marque ORDER BY nom_marque')->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $name = trim((string) ($_POST['nom_produit'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $price = filter_var($_POST['prix'] ?? null, FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $discount = filter_var($_POST['discount'] ?? '0', FILTER_VALIDATE_INT);
    $categoryId = ($_POST['id_categorie'] ?? '') === '' ? null : filter_var($_POST['id_categorie'], FILTER_VALIDATE_INT);
    $brandId = ($_POST['id_marque'] ?? '') === '' ? null : filter_var($_POST['id_marque'], FILTER_VALIDATE_INT);
    if ($name === '' || mb_strlen($name) > 180 || $price === false || $price < 0
        || $stock === false || $stock < 0 || $discount === false || $discount < 0 || $discount > 90
        || ($categoryId !== null && $categoryId === false)
        || ($brandId !== null && $brandId === false)) {
        $error = 'Vérifiez le nom, le prix, le stock, la remise et les choix de catégorie/marque.';
    } else {
        try {
            $imagePath = $product['image'];
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagePath = save_product_image($_FILES['image']);
            }
            $update = $pdo->prepare(
                'UPDATE produit
                 SET nom_produit = ?, description = ?, prix = ?, stock = ?, discount = ?,
                     id_categorie = ?, id_marque = ?, image = ?
                 WHERE id_produit = ?'
            );
            $update->execute([
                $name, $description, $price, $stock, $discount, $categoryId, $brandId, $imagePath, $id,
            ]);
            set_flash('success', 'La moto a été modifiée.');
            redirect_to('catalogue.php');
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Product update failed: ' . $exception->getMessage());
            $error = 'La moto n’a pas pu être modifiée. Vérifiez la catégorie et la marque.';
        }
    }
    $product['nom_produit'] = $name;
    $product['description'] = $description;
    $product['prix'] = $price === false ? $product['prix'] : $price;
    $product['stock'] = $stock === false ? $product['stock'] : $stock;
    $product['discount'] = $discount === false ? $product['discount'] : $discount;
    $product['id_categorie'] = $categoryId ?: null;
    $product['id_marque'] = $brandId ?: null;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier une moto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-2">
    <h1>Modifier une moto</h1>
    <?php if ($error !== null): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id_produit" value="<?= $id ?>">
        <label class="form-label" for="nom_produit">Nom</label>
        <input class="form-control mb-3" id="nom_produit" name="nom_produit" maxlength="180"
               value="<?= h($product['nom_produit']) ?>" required>
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control mb-3" id="description" name="description" rows="3"><?= h($product['description']) ?></textarea>
        <label class="form-label" for="prix">Prix (MAD)</label>
        <input class="form-control mb-3" id="prix" name="prix" type="number" min="0" step="0.01"
               value="<?= h($product['prix']) ?>" required>
        <label class="form-label" for="stock">Stock</label>
        <input class="form-control mb-3" id="stock" name="stock" type="number" min="0" step="1"
               value="<?= (int) $product['stock'] ?>" required>
        <label class="form-label" for="discount">Remise (%)</label>
        <input class="form-control mb-3" id="discount" name="discount" type="number" min="0" max="90"
               value="<?= (int) $product['discount'] ?>" required>
        <label class="form-label" for="id_categorie">Catégorie</label>
        <select class="form-select mb-3" id="id_categorie" name="id_categorie">
            <option value="">Aucune catégorie</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id_categorie'] ?>"
                    <?= (int) $product['id_categorie'] === (int) $category['id_categorie'] ? 'selected' : '' ?>>
                    <?= h($category['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label class="form-label" for="id_marque">Marque</label>
        <select class="form-select mb-3" id="id_marque" name="id_marque">
            <option value="">Aucune marque</option>
            <?php foreach ($brands as $brand): ?>
                <option value="<?= (int) $brand['id_marque'] ?>"
                    <?= (int) $product['id_marque'] === (int) $brand['id_marque'] ? 'selected' : '' ?>>
                    <?= h($brand['nom_marque']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($product['image'])): ?>
            <img width="250" class="img img-fluid" src="<?= h($product['image']) ?>" alt="Image actuelle">
        <?php endif; ?>
        <label class="form-label" for="image">Nouvelle image (facultatif)</label>
        <input class="form-control mb-3" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
        <button class="btn btn-warning" type="submit">Enregistrer les modifications</button>
    </form>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
