<?php
require_once __DIR__ . '/includes/app.php';
require_admin();
$rawId = $_GET['id'] ?? $_POST['id'] ?? null;
if (!is_string($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
    http_response_code(400);
    exit('Identifiant de catégorie invalide.');
}
$id = (int) $rawId;
$query = $pdo->prepare('SELECT id_categorie, libelle, description, icone FROM categorie WHERE id_categorie = ?');
$query->execute([$id]);
$category = $query->fetch();
if ($category === false) {
    http_response_code(404);
    exit('Catégorie introuvable.');
}
$category = array_merge([
    'id_categorie' => $id,
    'libelle' => 'Catégorie',
    'description' => '',
    'icone' => '',
], $category);
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $label = trim((string) ($_POST['libelle'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $icon = trim((string) ($_POST['icone'] ?? ''));
    if ($label === '' || mb_strlen($label) > 120 || mb_strlen($icon) > 100) {
        $error = 'Le libellé est obligatoire et l’icône ne doit pas dépasser 100 caractères.';
    } else {
        try {
            $update = $pdo->prepare(
                'UPDATE categorie SET libelle = ?, description = ?, icone = ? WHERE id_categorie = ?'
            );
            $update->execute([$label, $description, $icon, $id]);
            set_flash('success', 'La catégorie a été modifiée.');
            redirect_to('gestion_categories.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'Une autre catégorie porte déjà ce libellé.';
            } else {
                error_log('Category update failed: ' . $exception->getMessage());
                $error = 'La catégorie n’a pas pu être modifiée.';
            }
        }
    }
    $category['libelle'] = $label;
    $category['description'] = $description;
    $category['icone'] = $icon;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier une catégorie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-2">
    <h1>Modifier la catégorie</h1>
    <?php if ($error !== null): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <label class="form-label" for="libelle">Libellé</label>
        <input class="form-control mb-3" id="libelle" name="libelle" maxlength="120"
               value="<?= h($category['libelle'] ?? 'Catégorie') ?>" required>
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control mb-3" id="description" name="description"><?= h($category['description'] ?? '') ?></textarea>
        <label class="form-label" for="icone">Icône (facultatif)</label>
        <input class="form-control mb-3" id="icone" name="icone" maxlength="100" value="<?= h($category['icone'] ?? '') ?>">
        <button class="btn btn-warning" type="submit">Enregistrer</button>
    </form>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
