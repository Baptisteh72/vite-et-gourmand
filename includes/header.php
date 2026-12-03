<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Vite & Gourmand - Traiteur à Bordeaux' ?></title>
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

  <header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-bordeaux shadow-sm" aria-label="Navigation principale">
      <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="index.php">Vite &amp; Gourmand</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" 
                aria-controls="menuPrincipal" aria-expanded="false" aria-label="Ouvrir le menu de navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-lg-3 align-items-lg-center">
            <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link" href="menus.php">Tous les menus</a></li>
            <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>

            <?php if (isset($_SESSION['utilisateur'])): ?>
              <?php
                // Lien dynamique vers le bon espace selon le rôle en base de données
                $lienEspace = 'espace-client.php';
                if ($_SESSION['utilisateur']['role_id'] == 1) $lienEspace = 'espace-admin.php';
                elseif ($_SESSION['utilisateur']['role_id'] == 2) $lienEspace = 'espace-employe.php';
              ?>
              <li class="nav-item">
                <a class="nav-link text-warning fw-semibold" href="<?= $lienEspace ?>">Mon espace</a>
              </li>
              <li class="nav-item">
                <a class="btn btn-outline-light btn-sm ms-lg-2" href="deconnexion.php">Déconnexion</a>
              </li>
            <?php else: ?>
              <li class="nav-item">
                <a class="btn btn-light text-bordeaux fw-semibold ms-lg-2" href="connexion.php">Connexion</a>
              </li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
  </header>