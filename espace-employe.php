<?php
// =========================================================================
// PARTIE 1 : LOGIQUE BACK-END & SÉCURITÉ (espace-employe.php)
// =========================================================================

// --- 1.1 Contrôle d'accès strict (Employé = 2 ou Administrateur = 1) ---
require_once 'config/database.php';
require_once 'config/security.php';
require_once 'config/mailer.php';

if (!isset($_SESSION['utilisateur']) || !in_array($_SESSION['utilisateur']['role_id'], [1, 2])) {
    header('Location: connexion.php');
    exit;
}

$alerte = "";
$erreur = "";

// --- 1.2 Action POST N°1 : Mise à jour normale du statut d'une commande ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commande_id'], $_POST['nouveau_statut'])) {
    verifierCsrfToken();
    $cmdId = (int)$_POST['commande_id'];
    $statut = $_POST['nouveau_statut'];

    // Oblige à passer par la modale d'annulation (motif + mode de contact)
    if ($statut === 'Annulée') {
        $erreur = "Pour annuler une commande, cliquez sur le bouton « Annuler » après avoir contacté le client.";
    } else {
        $stmt = $pdo->prepare("UPDATE commande SET statut = :statut WHERE numero_commande = :id");
        $stmt->execute(['statut' => $statut, 'id' => $cmdId]);

       // Récupère les infos du client lié à cette commande pour lui envoyer le mail
        $stmtClient = $pdo->prepare("
            SELECT u.email, u.prenom
            FROM commande c
            JOIN utilisateur u ON c.utilisateur_id = u.utilisateur_id
            WHERE c.numero_commande = :id
        ");
        $stmtClient->execute(['id' => $cmdId]);
        $clientInfo = $stmtClient->fetch();

        if ($statut === 'En attente du retour de matériel') {
            if ($clientInfo) {
                envoyerEmailNotification(
                    $clientInfo['email'],
                    "Restitution de matériel - Commande #$cmdId",
                    "Bonjour {$clientInfo['prenom']},\n\nVotre prestation #$cmdId est terminée. Merci de reprendre contact avec nous pour restituer le matériel prêté sous 10 jours ouvrés.\nConformément à nos CGV, passé ce délai, une indemnité forfaitaire de 600,00 € sera facturée.\n\nCordialement,\nL'équipe Vite & Gourmand"
                );
            }
            $alerte = "Statut mis à jour ! Notification e-mail envoyée au client (restitution sous 10 jours ouvrés / pénalité 600 €).";
        } elseif ($statut === 'Terminée') {
            if ($clientInfo) {
                envoyerEmailNotification(
                    $clientInfo['email'],
                    "Donnez votre avis sur votre commande #$cmdId !",
                    "Bonjour {$clientInfo['prenom']},\n\nVotre commande #$cmdId est désormais clôturée. Connectez-vous à votre espace client pour noter votre prestation (de 1 à 5) et nous laisser un commentaire !\n\nMerci,\nJulie & José"
                );
            }
            $alerte = "Commande #$cmdId clôturée ! Le client est notifié par e-mail pour déposer son avis.";
        } else {
            $alerte = "Le statut de la commande #$cmdId est passé à « $statut ».";
        }
    }
}

// --- 1.3 Action POST N°2 : Annulation d'une commande avec motif & mode de contact ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler_cmd_employe'])) {
    verifierCsrfToken();
    $cmdId = (int)$_POST['annuler_cmd_id'];
    $modeContact = trim($_POST['mode_contact'] ?? '');
    $motif = trim($_POST['motif_annulation'] ?? '');

    if (empty($modeContact) || empty($motif)) {
        $erreur = "Vous devez obligatoirement préciser le mode de contact client (GSM ou Mail) et le motif d'annulation.";
    } else {
        $stmt = $pdo->prepare("UPDATE commande SET statut = 'Annulée' WHERE numero_commande = :id");
        $stmt->execute(['id' => $cmdId]);
        $alerte = "Commande #$cmdId annulée (Client contacté par $modeContact — Motif : $motif).";
    }
}

// --- 1.4 Action POST N°3 : Modération des avis clients ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['avis_id'], $_POST['decision_avis'])) {
    verifierCsrfToken();
    $avisId = (int)$_POST['avis_id'];
    $decision = $_POST['decision_avis'] === 'valider' ? 'valide' : 'refuse';

    $stmt = $pdo->prepare("UPDATE avis SET statut = :statut WHERE avis_id = :id");
    $stmt->execute(['statut' => $decision, 'id' => $avisId]);
    $alerte = "L'avis #$avisId a été marqué comme « $decision ».";
}

// --- 1.5 Action POST N°4 : Modification rapide d'un menu (prix, stock, conditions) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maj_menu_id'])) {
    verifierCsrfToken();
    $mId = (int)$_POST['maj_menu_id'];
    $prix = (float)$_POST['prix_par_personne'];
    $stock = (int)$_POST['quantite_restante'];
    $conditions = trim($_POST['conditions'] ?? '');

    if ($prix > 0 && $stock >= 0 && !empty($conditions)) {
        $stmtM = $pdo->prepare("UPDATE menu SET prix_par_personne = :prix, quantite_restante = :stock, conditions = :cond WHERE menu_id = :id");
        $stmtM->execute(['prix' => $prix, 'stock' => $stock, 'cond' => $conditions, 'id' => $mId]);
        $alerte = "Le menu #$mId a bien été mis à jour.";
    }
}

// --- 1.6 Action POST N°5 : Modification des horaires d'ouverture ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maj_horaire_id'])) {
    verifierCsrfToken();
    $hId = (int)$_POST['maj_horaire_id'];
    $ouv = trim($_POST['heure_ouverture'] ?? '');
    $ferm = trim($_POST['heure_fermeture'] ?? '');

    if ($ouv && $ferm) {
        $stmtH = $pdo->prepare("UPDATE horaire SET heure_ouverture = :ouv, heure_fermeture = :ferm WHERE horaire_id = :id");
        $stmtH->execute(['ouv' => $ouv, 'ferm' => $ferm, 'id' => $hId]);
        $alerte = "Les horaires ont bien été mis à jour dans le pied de page.";
    }
}

// --- 1.7 Récupération des données avec filtres (statut & client) ---
$filtreStatut = trim($_GET['filtre_statut'] ?? '');
$filtreClient = trim($_GET['filtre_client'] ?? '');

$sqlCmd = "SELECT c.*, u.prenom, u.nom, u.email, u.telephone, m.titre AS menu_titre
           FROM commande c
           JOIN utilisateur u ON c.utilisateur_id = u.utilisateur_id
           JOIN menu m ON c.menu_id = m.menu_id
           WHERE 1=1";
$paramsCmd = [];

if ($filtreStatut !== '') {
    $sqlCmd .= " AND c.statut = :statut";
    $paramsCmd['statut'] = $filtreStatut;
}
if ($filtreClient !== '') {
    $sqlCmd .= " AND (u.nom LIKE :client OR u.prenom LIKE :client OR u.email LIKE :client)";
    $paramsCmd['client'] = "%$filtreClient%";
}
$sqlCmd .= " ORDER BY c.date_commande DESC";

$stmtCmd = $pdo->prepare($sqlCmd);
$stmtCmd->execute($paramsCmd);
$commandes = $stmtCmd->fetchAll();

$avisAttente = $pdo->query("
    SELECT a.*, u.prenom, u.nom
    FROM avis a
    JOIN utilisateur u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.statut = 'en_attente'
    ORDER BY a.date_avis ASC
")->fetchAll();

$menusCatalogue = $pdo->query("SELECT * FROM menu ORDER BY menu_id ASC")->fetchAll();
$horaires = $pdo->query("SELECT * FROM horaire ORDER BY horaire_id ASC")->fetchAll();
$statutsSansAnnulee = ['En attente', 'Acceptée', 'En préparation', 'En cours de livraison', 'Livré', 'En attente du retour de matériel', 'Terminée'];

$pageTitle = "Espace Employé - Vite & Gourmand";
require_once 'includes/header.php';
?>
<!-- =========================================================================
     PARTIE 2 : GESTION DES COMMANDES & MODÉRATION DES AVIS (espace-employe.php)
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="h2 text-bordeaux fw-bold mb-4">Tableau de bord Employé</h1>

    <!-- Messages d'alerte ou d'erreur -->
    <?php if ($alerte): ?><div class="alert alert-info" role="alert"><?= htmlspecialchars($alerte) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>

    <!-- =====================================================================
         SECTION 2.1 : GESTION & FILTRAGE DES COMMANDES CLIENTS
         ===================================================================== -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des commandes clients</h2>

      <!-- Barre de filtres par statut et par client -->
      <form method="GET" class="row g-2 align-items-end mb-4 bg-light p-3 rounded border">
        <div class="col-md-4">
          <label for="filtre-statut" class="form-label small fw-semibold">Filtrer par statut</label>
          <select id="filtre-statut" name="filtre_statut" class="form-select form-select-sm">
            <option value="">Tous les statuts</option>
            <?php foreach (array_merge($statutsSansAnnulee, ['Annulée']) as $s): ?>
              <option value="<?= $s ?>" <?= $filtreStatut === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label for="filtre-client" class="form-label small fw-semibold">Rechercher un client</label>
          <input type="text" id="filtre-client" name="filtre_client" class="form-control form-control-sm" value="<?= htmlspecialchars($filtreClient) ?>" placeholder="Nom, prénom ou e-mail...">
        </div>
        <div class="col-md-3 d-flex gap-1">
          <button type="submit" class="btn btn-bordeaux btn-sm w-100">Filtrer</button>
          <a href="espace-employe.php" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
      </form>

      <!-- Tableau des commandes -->
      <div class="table-responsive">
        <table class="table align-middle">
          <thead class="table-light">
            <tr>
              <th>N°</th>
              <th>Client &amp; Contact</th>
              <th>Menu &amp; Convives</th>
              <th>Prestation</th>
              <th>Total TTC</th>
              <th>Statut</th>
              <th>Annulation</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($commandes as $cmd): ?>
              <tr>
                <td><strong>#<?= $cmd['numero_commande'] ?></strong></td>
                <td>
                  <?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?><br>
                  <small class="text-muted">📞 <?= htmlspecialchars($cmd['telephone']) ?> | ✉️ <?= htmlspecialchars($cmd['email']) ?></small>
                </td>
                <td><?= htmlspecialchars($cmd['menu_titre']) ?> (<?= (int)$cmd['nombre_personne'] ?> pers.)</td>
                <td><?= date('d/m/Y', strtotime($cmd['date_prestation'])) ?></td>
                <td><?= number_format($cmd['prix_menu_total'] + $cmd['prix_livraison'], 2, ',', ' ') ?> €</td>
                <td>
                  <?php if ($cmd['statut'] === 'Annulée'): ?>
                    <span class="badge bg-danger">Annulée</span>
                  <?php else: ?>
                    <form method="POST">
                      <?= champCsrf() ?>
                      <input type="hidden" name="commande_id" value="<?= $cmd['numero_commande'] ?>">
                      <select name="nouveau_statut" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($statutsSansAnnulee as $s): ?>
                          <option value="<?= $s ?>" <?= $cmd['statut'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!in_array($cmd['statut'], ['Terminée', 'Annulée'])): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm"
                            data-bs-toggle="modal" data-bs-target="#modalAnnulerCmd"
                            onclick="document.getElementById('input-annuler-cmd-id').value = <?= $cmd['numero_commande'] ?>">
                      Annuler
                    </button>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- =====================================================================
         SECTION 2.2 : MODÉRATION DES AVIS CLIENTS
         ===================================================================== -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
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
                  <?= champCsrf() ?>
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
     <!-- =====================================================================
         SECTION 2.3 : MODIFICATION DES MENUS (PRIX, STOCK & CONDITIONS)
         ===================================================================== -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des menus (Tarifs, Stocks &amp; Conditions)</h2>
      <div class="row g-3">
        <?php foreach ($menusCatalogue as $m): ?>
          <form method="POST" class="col-md-6">
            <?= champCsrf() ?>
            <input type="hidden" name="maj_menu_id" value="<?= $m['menu_id'] ?>">
            <div class="border rounded p-3 h-100 bg-light">
              <h3 class="h6 fw-bold text-bordeaux mb-2"><?= htmlspecialchars($m['titre']) ?></h3>
              <div class="row g-2 mb-2">
                <div class="col-6">
                  <label class="form-label small mb-1">Prix / pers. (€)</label>
                  <input type="number" step="0.01" name="prix_par_personne" class="form-control form-control-sm" value="<?= htmlspecialchars($m['prix_par_personne']) ?>" required>
                </div>
                <div class="col-6">
                  <label class="form-label small mb-1">Stock disponible</label>
                  <input type="number" name="quantite_restante" class="form-control form-control-sm" value="<?= (int)$m['quantite_restante'] ?>" required>
                </div>
              </div>
              <div class="mb-2">
                <label class="form-label small mb-1">Conditions de commande</label>
                <input type="text" name="conditions" class="form-control form-control-sm" value="<?= htmlspecialchars($m['conditions']) ?>" required>
              </div>
              <button type="submit" class="btn btn-bordeaux btn-sm w-100">Mettre à jour ce menu</button>
            </div>
          </form>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- =====================================================================
         SECTION 2.4 : MODIFICATION DES HORAIRES D'OUVERTURE (7J/7)
         ===================================================================== -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Modifier les horaires d'ouverture</h2>
      <div class="row g-2">
        <?php foreach ($horaires as $h): ?>
          <form method="POST" class="col-md-6 d-flex align-items-center gap-2 border rounded p-2">
            <?= champCsrf() ?>
            <input type="hidden" name="maj_horaire_id" value="<?= $h['horaire_id'] ?>">
            <strong style="min-width: 90px;"><?= htmlspecialchars($h['jour']) ?></strong>
            <input type="text" name="heure_ouverture" class="form-control form-control-sm" value="<?= htmlspecialchars($h['heure_ouverture']) ?>" required>
            <span>-</span>
            <input type="text" name="heure_fermeture" class="form-control form-control-sm" value="<?= htmlspecialchars($h['heure_fermeture']) ?>" required>
            <button type="submit" class="btn btn-bordeaux btn-sm">OK</button>
          </form>
        <?php endforeach; ?>
      </div>
    </section>

  </div>
</main>

<!-- =========================================================================
     SECTION 3 : MODALE D'ANNULATION OBLIGATOIRE (MOTIF + CONTACT GSM/MAIL)
     ========================================================================= -->
<div class="modal fade" id="modalAnnulerCmd" tabindex="-1" aria-labelledby="titreAnnulerCmd" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 fw-bold" id="titreAnnulerCmd">Annuler une commande client</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <?= champCsrf() ?>
          <input type="hidden" name="annuler_cmd_employe" value="1">
          <input type="hidden" id="input-annuler-cmd-id" name="annuler_cmd_id" value="">

          <div class="alert alert-warning small">
            <strong>Règle métier :</strong> Vous devez avoir contacté le client avant toute annulation.
          </div>

          <div class="mb-3">
            <label for="mode-contact" class="form-label fw-semibold">Mode de contact utilisé *</label>
            <select id="mode-contact" name="mode_contact" class="form-select" required>
              <option value="">Choisir...</option>
              <option value="Appel GSM">Appel téléphonique (GSM)</option>
              <option value="E-mail">Courrier électronique (E-mail)</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="motif-annulation" class="form-label fw-semibold">Motif de l'annulation *</label>
            <textarea id="motif-annulation" name="motif_annulation" class="form-control" rows="3" required placeholder="Précisez la raison convenue avec le client..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
          <button type="submit" class="btn btn-danger fw-bold">Confirmer l'annulation</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>