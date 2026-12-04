<?php
// =========================================================================
// PARTIE 1 : LOGIQUE BACK-END & SÉCURITÉ (espace-admin.php)
// =========================================================================

// --- 1.1 Chargement des configurations et contrôle d'accès strict ---
require_once 'config/database.php';
require_once 'config/mongodb.php';
require_once 'config/security.php';
require_once 'config/mailer.php';

// Vérifie que l'utilisateur est connecté ET qu'il a bien le rôle Administrateur (role_id = 1)
if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role_id'] != 1) {
    header('Location: connexion.php');
    exit;
}

$alerte = "";
$erreur = "";

// --- 1.2 Action POST : Création d'un compte Employé (role_id = 2) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_employe'])) {
    // Vérification du jeton anti-CSRF
    verifierCsrfToken();

    $email = trim($_POST['email'] ?? '');
    $prenom = trim($_POST['prenom'] ?? 'Employé');
    $nom = trim($_POST['nom'] ?? 'Vite & Gourmand');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Adresse e-mail invalide.";
    } elseif (!estMotDePasseValide($password)) {
        // Exige 10 caractères min + majuscule, minuscule, chiffre et caractère spécial
        $erreur = "Le mot de passe employé doit contenir 10 caractères minimum (majuscule, minuscule, chiffre, spécial).";
    } else {
        // Hachage sécurisé du mot de passe avant insertion en base
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO utilisateur (email, password, nom, prenom, telephone, adresse_postale, role_id)
            VALUES (:email, :password, :nom, :prenom, '0556000000', '24 Cours de l Intendance, Bordeaux', 2)
        ");
        $stmt->execute([
            'email' => $email,
            'password' => $hash,
            'nom' => $nom,
            'prenom' => $prenom
        ]);
        envoyerEmailNotification(
    $email,
    "Création de votre compte Employé - Vite & Gourmand",
    "Bonjour $prenom,\n\nUn compte Employé vient d'être créé pour vous sur l'application Vite & Gourmand avec l'identifiant : $email.\nPour des raisons de sécurité, votre mot de passe n'est pas communiqué dans ce mail : merci de vous rapprocher de José (Administrateur) pour l'obtenir.\n\nCordialement,\nL'administration"
);
        $alerte = "Compte employé créé pour $email (notification envoyée sans le mot de passe).";
    }
}

// --- 1.3 Action POST : Activer ou désactiver un compte Employé ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_employe_id'])) {
    verifierCsrfToken();

    $empId = (int)$_POST['toggle_employe_id'];
    // Inverse le statut actif (1 -> 0 ou 0 -> 1) uniquement pour les employés (role_id = 2)
    $stmt = $pdo->prepare("UPDATE utilisateur SET actif = NOT actif WHERE utilisateur_id = :id AND role_id = 2");
    $stmt->execute(['id' => $empId]);
    $alerte = "Statut du compte employé mis à jour.";
}

// --- 1.4 Récupération des listes (employés et menus pour le filtre) ---
$employes = $pdo->query("SELECT * FROM utilisateur WHERE role_id = 2 ORDER BY utilisateur_id ASC")->fetchAll();
$listeMenus = $pdo->query("SELECT menu_id, titre FROM menu ORDER BY titre ASC")->fetchAll();

// --- 1.5 Récupération des filtres analytiques (Menu et Plage de dates) ---
$filtreMenu = trim($_GET['filtre_menu'] ?? '');
$dateDebut = trim($_GET['date_debut'] ?? '');
$dateFin = trim($_GET['date_fin'] ?? '');

// --- 1.6 Lecture des statistiques depuis NoSQL (MongoDB) ---
$mongo = new MongoAnalytics();
$statsMenus = $mongo->getStatistiquesParMenu($dateDebut ?: null, $dateFin ?: null);

// Filet de sécurité SQL : prend le relais si l'extension PHP MongoDB n'est pas activée
if (empty($statsMenus)) {
    $sql = "SELECT m.titre, COUNT(c.numero_commande) AS nb_commandes, COALESCE(SUM(c.prix_menu_total + c.prix_livraison), 0) AS ca_menu
            FROM menu m
            LEFT JOIN commande c ON m.menu_id = c.menu_id AND c.statut != 'Annulée'
            WHERE 1=1";
    $params = [];
    if ($dateDebut) { $sql .= " AND c.date_prestation >= :debut"; $params['debut'] = $dateDebut; }
    if ($dateFin) { $sql .= " AND c.date_prestation <= :fin"; $params['fin'] = $dateFin; }
    $sql .= " GROUP BY m.menu_id, m.titre";

    $stmtStats = $pdo->prepare($sql);
    $stmtStats->execute($params);
    $statsMenus = $stmtStats->fetchAll();
}

// Filtrage par nom de menu si l'administrateur en a choisi un
if ($filtreMenu !== '') {
    $statsMenus = array_values(array_filter($statsMenus, fn($s) => $s['titre'] === $filtreMenu));
}

// Calcul des totaux globaux affichés dans les compteurs
$totalCommandes = array_sum(array_column($statsMenus, 'nb_commandes'));
$caGlobal = array_sum(array_column($statsMenus, 'ca_menu'));

$pageTitle = "Administration - Vite & Gourmand";
require_once 'includes/header.php';
?>
<!-- =========================================================================
     PARTIE 2 : INTERFACE VISUELLE HTML / BOOTSTRAP (espace-admin.php)
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="h2 text-bordeaux fw-bold mb-4">Espace Administrateur — José</h1>

    <!-- Affichage des messages de confirmation ou d'erreur -->
    <?php if ($alerte): ?><div class="alert alert-success" role="alert"><?= htmlspecialchars($alerte) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>

    <!-- =====================================================================
         SECTION 2.1 : CHIFFRE D'AFFAIRES & COMPARATIF GRAPHIQUE (NOSQL)
         ===================================================================== -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Chiffre d'affaires &amp; Comparatif des commandes (NoSQL)</h2>

      <!-- Formulaire de filtrage (méthode GET pour filtrer par menu et période) -->
      <form method="GET" class="row g-2 align-items-end mb-4 bg-light p-3 rounded border">
        <div class="col-md-4">
          <label for="filtre-menu" class="form-label small fw-semibold">Filtrer par menu</label>
          <select id="filtre-menu" name="filtre_menu" class="form-select form-select-sm">
            <option value="">Tous les menus</option>
            <?php foreach ($listeMenus as $m): ?>
              <option value="<?= htmlspecialchars($m['titre']) ?>" <?= $filtreMenu === $m['titre'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($m['titre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label for="date-debut" class="form-label small fw-semibold">Du</label>
          <input type="date" id="date-debut" name="date_debut" class="form-control form-control-sm" value="<?= htmlspecialchars($dateDebut) ?>">
        </div>
        <div class="col-md-3">
          <label for="date-fin" class="form-label small fw-semibold">Au</label>
          <input type="date" id="date-fin" name="date_fin" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFin) ?>">
        </div>
        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-bordeaux btn-sm w-100">Filtrer</button>
          <a href="espace-admin.php" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
      </form>

      <!-- Indicateurs clés (Volume de commandes et Chiffre d'affaires) -->
      <div class="row g-3 mb-4 text-center">
        <div class="col-md-6">
          <div class="p-3 bg-light rounded border">
            <span class="text-muted small d-block">Commandes comptabilisées</span>
            <strong class="fs-3 text-bordeaux"><?= $totalCommandes ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 bg-light rounded border">
            <span class="text-muted small d-block">Chiffre d'affaires sur la sélection</span>
            <strong class="fs-3 text-success"><?= number_format($caGlobal, 2, ',', ' ') ?> €</strong>
          </div>
        </div>
      </div>

      <!-- Barres de progression comparatives par menu -->
      <h3 class="h6 fw-bold text-muted mb-3">Comparatif graphique par menu :</h3>
      <?php foreach ($statsMenus as $stat): ?>
        <?php $pct = $totalCommandes > 0 ? round(($stat['nb_commandes'] / $totalCommandes) * 100) : 0; ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between small fw-semibold mb-1">
            <span><?= htmlspecialchars($stat['titre']) ?></span>
            <span><?= $stat['nb_commandes'] ?> cmd — <?= number_format($stat['ca_menu'], 2, ',', ' ') ?> € (<?= $pct ?>%)</span>
          </div>
          <div class="progress" style="height: 22px;">
            <div class="progress-bar bg-bordeaux" role="progressbar" style="width: <?= $pct ?>%" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><?= $pct ?>%</div>
          </div>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- =====================================================================
         SECTION 2.2 : CRÉATION & DÉSACTIVATION DES COMPTES EMPLOYÉS
         ===================================================================== -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des comptes Employés</h2>

      <!-- Formulaire de création d'un nouvel employé -->
      <form method="POST" class="row g-2 mb-4">
        <?= champCsrf() ?>
        <input type="hidden" name="creer_employe" value="1">
        <div class="col-md-3">
          <input type="text" name="prenom" class="form-control" required placeholder="Prénom">
        </div>
        <div class="col-md-4">
          <input type="email" name="email" class="form-control" required placeholder="E-mail de l'employé">
        </div>
        <div class="col-md-3">
          <input type="password" name="password" class="form-control" required placeholder="Mot de passe (10 car. min)">
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-bordeaux w-100 fw-semibold">Créer</button>
        </div>
      </form>

      <!-- Liste des employés existants avec bouton Activer / Désactiver -->
      <ul class="list-group">
        <?php foreach ($employes as $emp): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>
              <strong><?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?></strong> (<?= htmlspecialchars($emp['email']) ?>)
              <?= $emp['actif'] ? '<span class="badge bg-success ms-2">Actif</span>' : '<span class="badge bg-danger ms-2">Désactivé</span>' ?>
            </span>
            <form method="POST">
              <?= champCsrf() ?>
              <input type="hidden" name="toggle_employe_id" value="<?= $emp['utilisateur_id'] ?>">
              <button type="submit" class="btn btn-sm <?= $emp['actif'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                <?= $emp['actif'] ? 'Désactiver' : 'Réactiver' ?>
              </button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>