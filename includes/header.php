<?php
// =========================================================================
// 1. INITIALISATION DE LA SESSION & CHARGEMENT DE LA SÉCURITÉ
// =========================================================================
// Démarre la session PHP uniquement si elle n'est pas déjà active (évite les erreurs)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Charge les fonctions de sécurité (protection CSRF et validation des mots de passe)
// sur toutes les pages du site automatiquement
require_once __DIR__ . '/../config/security.php';

// Récupère le nom du fichier actuel (ex: "menus.php") pour surligner le lien actif dans le menu
$pageCourante = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- Titre dynamique sécurisé contre la faille XSS via htmlspecialchars -->
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Vite & Gourmand - Traiteur à Bordeaux' ?></title>
  <link rel="icon" href="data:,">

  <!-- =====================================================================
       2. IMPORTATION DES POLICES (CHARTE GRAPHIQUE) & FEUILLES DE STYLE
       ===================================================================== -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css?v=7">
</head>
<body class="d-flex flex-column min-vh-100">

  <!-- =====================================================================
       3. ACCESSIBILITÉ RGAA : LIEN D'ÉVITEMENT (SKIP LINK)
       Permet aux utilisateurs au clavier / lecteurs d'écran de sauter le menu
       ===================================================================== -->
  <a href="#contenu-principal" class="visually-hidden-focusable btn btn-warning position-absolute top-0 start-0 m-2 z-3">
    Aller au contenu principal
  </a>

  <!-- =====================================================================
       4. BARRE DE NAVIGATION RESPONSIVE ET ADAPTATIVE SELON LE RÔLE
       ===================================================================== -->
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-bordeaux shadow-sm" aria-label="Navigation principale">
      <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="index.php">Vite &amp; Gourmand</a>
        
        <!-- Bouton burger pour l'affichage mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" 
                aria-controls="menuPrincipal" aria-expanded="false" aria-label="Ouvrir le menu de navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-lg-3 align-items-lg-center">
            <li class="nav-item">
              <a class="nav-link <?= $pageCourante === 'index.php' ? 'active fw-bold' : '' ?>" <?= $pageCourante === 'index.php' ? 'aria-current="page"' : '' ?> href="index.php">Accueil</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $pageCourante === 'menus.php' ? 'active fw-bold' : '' ?>" <?= $pageCourante === 'menus.php' ? 'aria-current="page"' : '' ?> href="menus.php">Tous les menus</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $pageCourante === 'contact.php' ? 'active fw-bold' : '' ?>" <?= $pageCourante === 'contact.php' ? 'aria-current="page"' : '' ?> href="contact.php">Contact</a>
            </li>

            <!-- Affichage conditionnel selon que l'utilisateur est connecté ou visiteur -->
            <?php if (isset($_SESSION['utilisateur'])): ?>
              <?php
                // Redirection intelligente vers le bon tableau de bord selon le role_id :
                // 1 = Administrateur, 2 = Employé, 3 = Utilisateur (Client)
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