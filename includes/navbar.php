<?php
require_once __DIR__ . '/app.php';
$user = current_user();
$menuCategories = $pdo->query('SELECT id_categorie, libelle FROM categorie ORDER BY libelle LIMIT 10')->fetchAll();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isActivePage = static function (array $pages) use ($currentPage): string {
    return in_array($currentPage, $pages, true) ? ' aria-current="page"' : '';
};
?>
<link rel="stylesheet" href="theme.css">
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="accueil.php">Maison Moto</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#site-navigation"
            aria-controls="site-navigation" aria-expanded="false" aria-label="Ouvrir le menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="site-navigation">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="accueil.php"<?= $isActivePage(['accueil.php', 'index.php']) ?>>Accueil</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="voirarticle.php"<?= $isActivePage(['voirarticle.php', 'catalogue.php']) ?>>Motos</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle<?= in_array($currentPage, ['categorie.php', 'affichercat.php'], true) ? ' active' : '' ?>"
             href="categorie.php" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">Catégories</a>
          <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
            <li><a class="dropdown-item" href="categorie.php">Toutes les catégories</a></li>
            <?php foreach ($menuCategories as $category): ?>
              <li><a class="dropdown-item" href="affichercat.php?id=<?= (int) $category['id_categorie'] ?>"><?= h($category['libelle']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="panier.php"<?= $isActivePage(['panier.php', 'paiement.php']) ?>>Panier <span class="badge rounded-pill text-bg-light"><?= cart_count() ?></span></a>
        </li>
        <?php if ($user !== null): ?>
          <li class="nav-item"><a class="nav-link" href="mon_compte.php"<?= $isActivePage(['mon_compte.php']) ?>>Mon compte</a></li>
          <?php if (!is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="mes_commandes.php"<?= $isActivePage(['mes_commandes.php', 'confirmation_commande.php']) ?>>Mes commandes</a></li>
          <?php endif; ?>
          <?php if (is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="admin.php">Administration</a></li>
          <?php endif; ?>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="connexion1.php">Connexion</a></li>
          <li class="nav-item"><a class="nav-link" href="inscription.php">Inscription</a></li>
        <?php endif; ?>
        <?php if ($user !== null): ?>
          <li class="nav-item">
            <form method="post" action="deconnexion.php" class="d-flex">
              <?= csrf_field() ?>
              <button class="nav-link" type="submit">Déconnexion</button>
            </form>
          </li>
        <?php endif; ?>
      </ul>
      <form class="nav-search" action="voirarticle.php" method="get" role="search">
        <input class="form-control" type="search" name="q" value="<?= h(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>"
               placeholder="Rechercher une moto" aria-label="Rechercher une moto">
        <button class="btn btn-light" type="submit">Rechercher</button>
      </form>
    </div>
  </div>
</nav>
