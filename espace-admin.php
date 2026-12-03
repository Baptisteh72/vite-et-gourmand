<?php
require_once 'config/database.php';
session_start();

// Sécurité : réservé strictement à l'Administrateur (role_id = 1)
if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role_id'] != 1) {
    header('Location: connexion.php');
    exit;
}

$alerte = "";

// Action 1 : Création d'un compte Employé (role_id = 2)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_employe'])) {
    $email = trim($_POST['email'] ?? '');
    $prenom = trim($_POST['prenom'] ?? 'Employé');
    $nom = trim($_POST['nom'] ?? 'Vite & Gourmand');
    $password = $_POST['password'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($password) >= 8) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO utilisateur (email, password, nom, prenom, telephone, adresse_postale, role_id)
            VALUES (:email, :password, :nom, :prenom, '0556000000', '24 Cours de l Intendance, Bordeaux', 2)
        ");
        $stmt->execute(['email' => $email, 'password' => $hash, 'nom' => $nom, 'prenom' => $prenom]);
        $alerte = "Compte employé créé pour $email.";
    }
}

// Action 2 : Activation / Désactivation d'un compte Employé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_employe_id'])) {
    $empId = (int)$_POST['toggle_employe_id'];
    $stmt = $pdo->prepare("UPDATE utilisateur SET actif = NOT actif WHERE utilisateur_id = :id AND role_id = 2");
    $stmt->execute(['id' => $empId]);
    $alerte = "Statut du compte employé mis à jour.";
}

// Récupération des employés
$employes = $pdo->query("SELECT * FROM utilisateur WHERE role_id = 2 ORDER BY utilisateur_id ASC")->fetchAll();

// Statistiques par menu (agrégation SQL / analytique)
$statsMenus = $pdo->query("
    SELECT m.titre, COUNT(c.numero_commande) AS nb_commandes, COALESCE(SUM(c.prix_menu_total + c.prix_livraison), 0) AS ca_menu
    FROM menu m
    LEFT JOIN commande c ON m.menu_id = c.menu_id AND c.statut != 'Annulée'
    GROUP BY m.menu_id, m.titre
")->fetchAll();

$totalCommandes = array_sum(array_column($statsMenus, 'nb_commandes'));
$caGlobal = array_sum(array_column($statsMenus, 'ca_menu'));

$pageTitle = "Administration - Vite & Gourmand";
require_once 'includes/header.php';
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="h2 text-bordeaux fw-bold mb-4">Espace Administrateur — José</h1>

    <?php if ($alerte): ?>
      <div class="alert alert-success" role="alert"><?= htmlspecialchars($alerte) ?></div>
    <?php endif; ?>

    <!-- 1. Chiffre d'affaires & Statistiques -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-4">Chiffre d'affaires &amp; Répartition des commandes</h2>
      <div class="row g-3 mb-4 text-center">
        <div class="col-md-6">
          <div class="p-3 bg-light rounded border">
            <span class="text-muted small d-block">Commandes validées</span>
            <strong class="fs-3 text-bordeaux"><?= $totalCommandes ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 bg-light rounded border">
            <span class="text-muted small d-block">Chiffre d'affaires cumulé</span>
            <strong class="fs-3 text-success"><?= number_format($caGlobal, 2, ',', ' ') ?> €</strong>
          </div>
        </div>
      </div>

      <h3 class="h6 fw-bold text-muted mb-3">Comparatif par menu :</h3>
      <?php foreach ($statsMenus as $stat): ?>
        <?php $pct = $totalCommandes > 0 ? round(($stat['nb_commandes'] / $totalCommandes) * 100) : 0; ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between small fw-semibold mb-1">
            <span><?= htmlspecialchars($stat['titre']) ?></span>
            <span><?= $stat['nb_commandes'] ?> cmd — <?= number_format($stat['ca_menu'], 2, ',', ' ') ?> € (<?= $pct ?>%)</span>
          </div>
          <div class="progress" style="height: 20px;">
            <div class="progress-bar bg-bordeaux" style="width: <?= $pct ?>%"><?= $pct ?>%</div>
          </div>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- 2. Gestion des comptes Employés -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des comptes Employés</h2>
      <form method="POST" class="row g-2 mb-4">
        <input type="hidden" name="creer_employe" value="1">
        <div class="col-md-3">
          <input type="text" name="prenom" class="form-control" required placeholder="Prénom">
        </div>
        <div class="col-md-4">
          <input type="email" name="email" class="form-control" required placeholder="E-mail de l'employé">
        </div>
        <div class="col-md-3">
          <input type="password" name="password" class="form-control" required placeholder="Mot de passe">
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-bordeaux w-100 fw-semibold">Créer</button>
        </div>
      </form>

      <ul class="list-group">
        <?php foreach ($employes as $emp): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>
              <strong><?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?></strong> (<?= htmlspecialchars($emp['email']) ?>)
              <?= $emp['actif'] ? '<span class="badge bg-success ms-2">Actif</span>' : '<span class="badge bg-danger ms-2">Désactivé</span>' ?>
            </span>
            <form method="POST">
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