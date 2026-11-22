<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/uploads.php';
require_admin();
$error = null;
$imagePath = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    try {
        if (!isset($_FILES['image'])) {
            throw new RuntimeException('Sélectionnez une image.');
        }
        $imagePath = save_product_image($_FILES['image']);
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Téléverser une image</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-4" style="max-width:680px">
    <h1>Téléverser une image</h1>
    <?php if ($error !== null): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <?php if ($imagePath !== null): ?>
        <div class="alert alert-success">Image enregistrée : <code><?= h($imagePath) ?></code></div>
        <img class="img-fluid mb-3" src="<?= h($imagePath) ?>" alt="Image téléversée">
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="form-label" for="image">Image JPEG, PNG ou WebP (5 Mo maximum)</label>
        <input class="form-control mb-3" id="image" name="image" type="file"
               accept="image/jpeg,image/png,image/webp" required>
        <button class="btn btn-warning" type="submit">Envoyer l’image</button>
    </form>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
