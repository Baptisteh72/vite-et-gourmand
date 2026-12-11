<?php
// =========================================================================
// 1. INITIALISATION DES VARIABLES DE VUE & CHARGEMENT DE L'EN-TÊTE
// =========================================================================
$alerte = $alerte ?? '';
$erreur = $erreur ?? '';
$listeMenus = $listeMenus ?? [];
$filtreMenu = $filtreMenu ?? '';
$dateDebut = $dateDebut ?? '';
$dateFin = $dateFin ?? '';
$totalCommandes = $totalCommandes ?? 0;
$caGlobal = $caGlobal ?? 0;
$statsMenus = $statsMenus ?? [];
$employes = $employes ?? [];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     2. TABLEAU DE BORD ADMINISTRATEUR (STATISTIQUES NOSQL & EMPLOYÉS)
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="h2 text-bordeaux fw-bold mb-4">Espace Administrateur — José</h1>

    <?php if ($alerte): ?><div class="alert alert-success" role="alert"><?= htmlspecialchars($alerte) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>

    <!-- Section 1 : Chiffre d'affaires & comparatif graphique (NoSQL) -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Chiffre d'affaires &amp; Comparatif des commandes (NoSQL)</h2>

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

      <div class="row g-3 mb-4 text-center">
        <div class="col-md-6">
          <div class="p-3 bg-light rounded border">
            <span class="text-muted small d-block">Commandes comptabilisées</span>
            <strong class="fs-3 text-bordeaux"><?= (int)$totalCommandes ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 bg-light rounded border">
            <span class="text-muted small d-block">Chiffre d'affaires sur la sélection</span>
            <strong class="fs-3 text-success"><?= number_format($caGlobal, 2, ',', ' ') ?> €</strong>
          </div>
        </div>
      </div>

      <h3 class="h6 fw-bold text-muted mb-3">Comparatif graphique par menu :</h3>
      <?php foreach ($statsMenus as $stat): ?>
        <?php $pct = $totalCommandes > 0 ? round(($stat['nb_commandes'] / $totalCommandes) * 100) : 0; ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between small fw-semibold mb-1">
            <span><?= htmlspecialchars($stat['titre']) ?></span>
            <span><?= (int)$stat['nb_commandes'] ?> cmd — <?= number_format($stat['ca_menu'], 2, ',', ' ') ?> € (<?= $pct ?>%)</span>
          </div>
          <div class="progress" style="height: 22px;">
            <div class="progress-bar bg-bordeaux" role="progressbar" style="width: <?= $pct ?>%" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><?= $pct ?>%</div>
          </div>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- Section 2 : Création & désactivation des comptes employés -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des comptes Employés</h2>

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

      <ul class="list-group">
        <?php foreach ($employes as $emp): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>
              <strong><?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?></strong> (<?= htmlspecialchars($emp['email']) ?>)
              <?= $emp['actif'] ? '<span class="badge bg-success ms-2">Actif</span>' : '<span class="badge bg-danger ms-2">Désactivé</span>' ?>
            </span>
            <form method="POST">
              <?= champCsrf() ?>
              <input type="hidden" name="toggle_employe_id" value="<?= (int)$emp['utilisateur_id'] ?>">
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

<!-- =========================================================================
     3. CHARGEMENT DU PIED DE PAGE
     ========================================================================= -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>