<?php
require_once __DIR__ . '/includes/app.php';
require_admin();
$error = null;
$label = '';
$description = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $label = trim((string) ($_POST['libelle'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    if ($label === '' || mb_strlen($label) > 120) {
        $error = 'Le libellé est obligatoire (120 caractères maximum).';
    } else {
        try {
            $insert = $pdo->prepare('INSERT INTO categorie (libelle, description) VALUES (?, ?)');
            $insert->execute([$label, $description]);
            set_flash('success', 'La catégorie a été ajoutée.');
            redirect_to('categorie.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'Une catégorie portant ce libellé existe déjà.';
            } else {
                error_log('Category creation failed: ' . $exception->getMessage());
                $error = 'La catégorie n’a pas pu être enregistrée.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter une catégorie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-2">
    <h1>Ajouter une catégorie</h1>
    <?php if ($error !== null): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label for="libelle" class="form-label">Libellé</label>
        <input class="form-control mb-3" id="libelle" name="libelle" maxlength="120"
               value="<?= h($label) ?>" required>
        <label for="description" class="form-label">Description</label>
        <textarea class="form-control mb-3" id="description" name="description" rows="4"><?= h($description) ?></textarea>
        <button class="btn btn-warning" type="submit">Ajouter la catégorie</button>
    </form>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
