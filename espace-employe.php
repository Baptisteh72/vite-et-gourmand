<?php
require_once 'config/database.php';
session_start();

// Sécurité : réservé aux Employés (2) et Administrateurs (1)
if (!isset($_SESSION['utilisateur']) || !in_array($_SESSION['utilisateur']['role_id'], [1, 2])) {
    header('Location: connexion.php');
    exit;
}

$alerte = "";

// Mise à jour du statut d'une commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commande_id'], $_POST['nouveau_statut'])) {
    $cmdId = (int)$_POST['commande_id'];
    $statut = $_POST['nouveau_statut'];

    $stmt = $pdo->prepare("UPDATE commande SET statut = :statut WHERE numero_commande = :id");
    $stmt->execute(['statut' => $statut, 'id' => $cmdId]);

    if ($statut === 'En attente du retour de matériel') {
        $alerte = "Statut mis à jour ! Notification e-mail déclenchée au client (restitution sous 10 jours ouvrés / pénalité 600 €).";
    } elseif ($statut === 'Terminée') {
        $alerte = "Commande #$cmdId clôturée ! Le client peut désormais déposer son avis.";
    } else {
        $alerte = "Le statut de la commande #$cmdId est passé à « $statut ».";
    }
}

// Modération d'un avis client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['avis_id'], $_POST['decision_avis'])) {
    $avisId = (int)$_POST['avis_id'];
    $decision = $_POST['decision_avis'] === 'valider' ? 'valide' : 'refuse';

    $stmt = $pdo->prepare("UPDATE avis SET statut = :statut WHERE avis_id = :id");
    $stmt->execute(['statut' => $decision, 'id' => $avisId]);
    $alerte = "L'avis #$avisId a été marqué comme « $decision ».";
}

// Récupération de toutes les commandes
$commandes = $pdo->query("
    SELECT c.*, u.prenom, u.nom, u.email, m.titre AS menu_titre
    FROM commande c
    JOIN utilisateur u ON c.utilisateur_id = u.utilisateur_id
    JOIN menu m ON c.menu_id = m.menu_id
    ORDER BY c.date_commande DESC
")->fetchAll();

// Récupération des avis en attente de modération
$avisAttente = $pdo->query("
    SELECT a.*, u.prenom, u.nom
    FROM avis a
    JOIN utilisateur u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.statut = 'en_attente'
    ORDER BY a.date_avis ASC
")->fetchAll();

$statutsPossibles = ['En attente', 'Acceptée', 'En préparation', 'En cours de livraison', 'Livré', 'En attente du retour de matériel', 'Terminée', 'Annulée'];

$pageTitle = "Espace Employé - Vite & Gourmand";
require_once 'includes/header.php';
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="h2 text-bordeaux fw-bold mb-4">Tableau de bord Employé</h1>

    <?php if ($alerte): ?>
      <div class="alert alert-info" role="alert"><?= htmlspecialchars($alerte) ?></div>
    <?php endif; ?>

    <!-- 1. Gestion des commandes -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des commandes clients</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead class="table-light">
            <tr>
              <th>N°</th>
              <th>Client</th>
              <th>Menu &amp; Convives</th>
              <th>Date prestation</th>
              <th>Total TTC</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($commandes as $cmd): ?>
              <tr>
                <td><strong>#<?= $cmd['numero_commande'] ?></strong></td>
                <td><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?><br><small class="text-muted"><?= htmlspecialchars($cmd['email']) ?></small></td>
                <td><?= htmlspecialchars($cmd['menu_titre']) ?> (<?= (int)$cmd['nombre_personne'] ?> pers.)</td>
                <td><?= date('d/m/Y', strtotime($cmd['date_prestation'])) ?></td>
                <td><?= number_format($cmd['prix_menu_total'] + $cmd['prix_livraison'], 2, ',', ' ') ?> €</td>
                <td>
                  <form method="POST" class="d-flex gap-1">
                    <input type="hidden" name="commande_id" value="<?= $cmd['numero_commande'] ?>">
                    <select name="nouveau_statut" class="form-select form-select-sm" onchange="this.form.submit()">
                      <?php foreach ($statutsPossibles as $s): ?>
                        <option value="<?= $s ?>" <?= $cmd['statut'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 2. Modération des avis -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Avis clients à modérer (<?= count($avisAttente) ?>)</h2>
      <?php if (empty($avisAttente)): ?>
        <p class="text-muted mb-0">Aucun avis en attente de validation.</p>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($avisAttente as $avis): ?>
            <div class="col-md-6">
              <div class="border rounded p-3">
                <div class="d-flex justify-content-between mb-2">
                  <strong><?= htmlspecialchars($avis['prenom'] . ' ' . $avis['nom']) ?></strong>
                  <span class="badge bg-bordeaux"><?= (int)$avis['note'] ?> / 5 ★</span>
                </div>
                <p class="small fst-italic mb-3">« <?= htmlspecialchars($avis['description']) ?> »</p>
                <form method="POST" class="d-flex gap-2">
                  <input type="hidden" name="avis_id" value="<?= $avis['avis_id'] ?>">
                  <button type="submit" name="decision_avis" value="valider" class="btn btn-success btn-sm">Valider et publier</button>
                  <button type="submit" name="decision_avis" value="refuser" class="btn btn-outline-danger btn-sm">Refuser</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>