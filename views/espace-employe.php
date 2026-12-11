<?php
// =========================================================================
// 1. INITIALISATION DES VARIABLES DE VUE & CHARGEMENT DE L'EN-TÊTE
// =========================================================================
$alerte = $alerte ?? '';
$erreur = $erreur ?? '';
$filtreStatut = $filtreStatut ?? '';
$filtreClient = $filtreClient ?? '';
$commandes = $commandes ?? [];
$avisAttente = $avisAttente ?? [];
$menusCatalogue = $menusCatalogue ?? [];
$horaires = $horaires ?? [];
$statutsSansAnnulee = $statutsSansAnnulee ?? [];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     2. TABLEAU DE BORD EMPLOYÉ (COMMANDES, AVIS, MENUS & HORAIRES)
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="h2 text-bordeaux fw-bold mb-4">Tableau de bord Employé</h1>

    <?php if ($alerte): ?><div class="alert alert-info" role="alert"><?= htmlspecialchars($alerte) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>

    <!-- Section 1 : Gestion et filtrage des commandes clients -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des commandes clients</h2>

      <form method="GET" class="row g-2 align-items-end mb-4 bg-light p-3 rounded border">
        <div class="col-md-4">
          <label for="filtre-statut" class="form-label small fw-semibold">Filtrer par statut</label>
          <select id="filtre-statut" name="filtre_statut" class="form-select form-select-sm">
            <option value="">Tous les statuts</option>
            <?php foreach (array_merge($statutsSansAnnulee, ['Annulée']) as $s): ?>
              <option value="<?= htmlspecialchars($s) ?>" <?= $filtreStatut === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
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
                <td><strong>#<?= (int)$cmd['numero_commande'] ?></strong></td>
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
                      <input type="hidden" name="commande_id" value="<?= (int)$cmd['numero_commande'] ?>">
                      <select name="nouveau_statut" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($statutsSansAnnulee as $s): ?>
                          <option value="<?= htmlspecialchars($s) ?>" <?= $cmd['statut'] === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!in_array($cmd['statut'], ['Terminée', 'Annulée'])): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm"
                            data-bs-toggle="modal" data-bs-target="#modalAnnulerCmd"
                            onclick="document.getElementById('input-annuler-cmd-id').value = <?= (int)$cmd['numero_commande'] ?>">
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

    <!-- Section 2 : Modération des avis clients -->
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
                  <input type="hidden" name="avis_id" value="<?= (int)$avis['avis_id'] ?>">
                  <button type="submit" name="decision_avis" value="valider" class="btn btn-success btn-sm">Valider et publier</button>
                  <button type="submit" name="decision_avis" value="refuser" class="btn btn-outline-danger btn-sm">Refuser</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Section 3 : Modification des menus (tarifs, stocks & conditions) -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-5">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Gestion des menus (Tarifs, Stocks &amp; Conditions)</h2>
      <div class="row g-3">
        <?php foreach ($menusCatalogue as $m): ?>
          <form method="POST" class="col-md-6">
            <?= champCsrf() ?>
            <input type="hidden" name="maj_menu_id" value="<?= (int)$m['menu_id'] ?>">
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

    <!-- Section 4 : Modification des horaires d'ouverture (7j/7) -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Modifier les horaires d'ouverture</h2>
      <div class="row g-2">
        <?php foreach ($horaires as $h): ?>
          <form method="POST" class="col-md-6 d-flex align-items-center gap-2 border rounded p-2">
            <?= champCsrf() ?>
            <input type="hidden" name="maj_horaire_id" value="<?= (int)$h['horaire_id'] ?>">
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
     3. MODALE D'ANNULATION OBLIGATOIRE (MOTIF + CONTACT GSM/MAIL)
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

<!-- =========================================================================
     4. CHARGEMENT DU PIED DE PAGE
     ========================================================================= -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>