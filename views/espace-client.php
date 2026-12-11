<?php
// =========================================================================
// 1. INITIALISATION DES VARIABLES DE VUE & CHARGEMENT DE L'EN-TÊTE
// =========================================================================
$message = $message ?? '';
$mesCommandes = $mesCommandes ?? [];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     2. ESPACE PERSONNEL DU CLIENT (PROFIL, SUIVI COMMANDES & AVIS)
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h1 class="h2 text-bordeaux fw-bold mb-0">Bonjour <?= htmlspecialchars($_SESSION['utilisateur']['prenom'] ?? '') ?></h1>
      <a href="menus.php" class="btn btn-bordeaux fw-semibold">Passer une nouvelle commande</a>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success" role="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- Section 1 : Modification des informations personnelles -->
    <section class="card border-0 shadow-sm p-4 bg-white mb-4">
      <h2 class="h5 fw-bold text-bordeaux mb-3">Mes informations personnelles</h2>
      <form method="POST" class="row g-3">
        <?= champCsrf() ?>
        <input type="hidden" name="maj_profil" value="1">
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Prénom</label>
          <input type="text" name="prenom" class="form-control form-control-sm" value="<?= htmlspecialchars($_SESSION['utilisateur']['prenom'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Nom</label>
          <input type="text" name="nom" class="form-control form-control-sm" value="<?= htmlspecialchars($_SESSION['utilisateur']['nom'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Téléphone (GSM)</label>
          <input type="tel" name="telephone" class="form-control form-control-sm" value="<?= htmlspecialchars($_SESSION['utilisateur']['telephone'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Adresse postale</label>
          <input type="text" name="adresse" class="form-control form-control-sm" value="<?= htmlspecialchars($_SESSION['utilisateur']['adresse'] ?? '') ?>" required>
        </div>
        <div class="col-12 text-end">
          <button type="submit" class="btn btn-bordeaux btn-sm">Enregistrer mes modifications</button>
        </div>
      </form>
    </section>

    <!-- Section 2 : Historique et suivi des commandes -->
    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-4">Historique et suivi de mes commandes</h2>
      
      <?php if (empty($mesCommandes)): ?>
        <p class="text-muted">Vous n'avez pas encore passé de commande. <a href="menus.php">Découvrez nos menus !</a></p>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($mesCommandes as $cmd): ?>
            <?php $totalTtc = $cmd['prix_menu_total'] + $cmd['prix_livraison']; ?>
            <div class="col-md-6">
              <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold">Commande #<?= (int)$cmd['numero_commande'] ?></span>
                    <span class="badge <?= $cmd['statut'] === 'Terminée' ? 'bg-success' : ($cmd['statut'] === 'Annulée' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                      <?= htmlspecialchars($cmd['statut']) ?>
                    </span>
                  </div>
                  <p class="mb-1"><strong>Menu :</strong> <?= htmlspecialchars($cmd['menu_titre']) ?></p>
                  <p class="mb-1 small text-muted">
                    <strong>Prestation :</strong> le <?= date('d/m/Y', strtotime($cmd['date_prestation'])) ?> à <?= substr($cmd['heure_livraison'], 0, 5) ?><br>
                    <strong>Convives :</strong> <?= (int)$cmd['nombre_personne'] ?> pers. — <strong>Total TTC :</strong> <?= number_format($totalTtc, 2, ',', ' ') ?> €
                  </p>
                </div>

                <div class="mt-3 pt-2 border-top">
                  <?php if ($cmd['statut'] === 'En attente'): ?>
                    <form method="POST" onsubmit="return confirm('Confirmer l\'annulation de cette commande ?');">
                      <?= champCsrf() ?>
                      <input type="hidden" name="annuler_commande_id" value="<?= (int)$cmd['numero_commande'] ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm">Annuler la commande</button>
                    </form>
                  <?php elseif ($cmd['statut'] === 'Terminée' && !$cmd['avis_id']): ?>
                    <form method="POST" class="mt-2">
                      <?= champCsrf() ?>
                      <input type="hidden" name="avis_commande_id" value="<?= (int)$cmd['numero_commande'] ?>">
                      <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text">Note</span>
                        <select name="note" class="form-select">
                          <option value="5">5 / 5 ★</option>
                          <option value="4">4 / 5 ★</option>
                          <option value="3">3 / 5 ★</option>
                          <option value="2">2 / 5 ★</option>
                          <option value="1">1 / 5 ★</option>
                        </select>
                      </div>
                      <textarea name="description" class="form-control form-control-sm mb-2" rows="2" required placeholder="Votre avis sur la prestation..."></textarea>
                      <button type="submit" class="btn btn-bordeaux btn-sm w-100">Publier mon avis</button>
                    </form>
                  <?php elseif ($cmd['avis_id']): ?>
                    <span class="text-success small fw-semibold">✅ Avis enregistré</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<!-- =========================================================================
     3. CHARGEMENT DU PIED DE PAGE
     ========================================================================= -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
