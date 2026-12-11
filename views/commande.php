<?php
// =========================================================================
// 1. INITIALISATION DES VARIABLES DE VUE & CHARGEMENT DE L'EN-TÊTE
// =========================================================================
$user = $user ?? [];
$menusDisponibles = $menusDisponibles ?? [];
$erreur = $erreur ?? '';
$succes = $succes ?? '';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     2. FORMULAIRE DE COMMANDE & RÉCAPITULATIF FINANCIER EN TEMPS RÉEL
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="text-center text-bordeaux fw-bold mb-2">Finaliser votre commande</h1>
    <p class="text-center text-muted mb-5">Le tarif, la remise de 10 % et les frais de livraison se calculent automatiquement.</p>

    <?php if ($erreur): ?>
      <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if ($succes): ?>
      <div class="alert alert-success" role="alert">
        <?= htmlspecialchars($succes) ?> <a href="espace-client.php" class="fw-bold">Voir mes commandes</a>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Colonne gauche : Formulaire de saisie -->
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm p-4 bg-white">
          <form method="POST" action="commande.php">
            <?= champCsrf() ?>
            <h2 class="h5 fw-bold text-bordeaux border-bottom pb-2 mb-3">1. Votre menu et vos convives</h2>

            <div class="mb-3">
              <label for="select-menu" class="form-label fw-semibold">Menu choisi *</label>
              <select id="select-menu" name="menu_id" class="form-select" required>
                <?php $menuUrl = (int)($_GET['menu'] ?? 0); ?>
                <?php foreach ($menusDisponibles as $m): ?>
                  <option value="<?= (int)$m['id'] ?>" <?= $menuUrl === (int)$m['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['titre']) ?> — <?= number_format($m['prixParPersonne'], 2, ',', ' ') ?> €/pers. (Min. <?= (int)$m['personnesMin'] ?> pers.)
                  </option>
                <?php endforeach; ?>
              </select>
              <div id="info-conditions-menu" class="form-text text-dark mt-2"></div>
            </div>

            <div class="mb-4">
              <label for="nb-personnes" class="form-label fw-semibold">Nombre de personnes *</label>
              <input type="number" id="nb-personnes" name="nb_personnes" class="form-control" required>
              <div id="aide-personnes" class="form-text"></div>
            </div>

            <h2 class="h5 fw-bold text-bordeaux border-bottom pb-2 mb-3">2. Date, heure et lieu de livraison</h2>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Client</label>
                <input type="text" class="form-control bg-light" readonly value="<?= htmlspecialchars(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Téléphone (GSM)</label>
                <input type="text" class="form-control bg-light" readonly value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label for="date-prestation" class="form-label fw-semibold">Date de l'événement *</label>
                <input type="date" id="date-prestation" name="date_prestation" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label for="heure-livraison" class="form-label fw-semibold">Heure de livraison *</label>
                <input type="time" id="heure-livraison" name="heure_livraison" class="form-control" required value="12:00">
              </div>
            </div>

            <div class="mb-3">
              <label for="adresse-livraison" class="form-label fw-semibold">Adresse de livraison *</label>
              <input type="text" id="adresse-livraison" name="adresse_livraison" class="form-control" required value="<?= htmlspecialchars($user['adresse'] ?? '') ?>">
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="ville-livraison" class="form-label fw-semibold">Ville *</label>
                <input type="text" id="ville-livraison" name="ville_livraison" class="form-control" required value="Bordeaux">
              </div>
              <div class="col-md-6">
                <label for="distance-km" class="form-label fw-semibold">Distance depuis Bordeaux (km)</label>
                <input type="number" id="distance-km" name="distance_km" class="form-control" min="0" step="1" value="0">
                <div class="form-text">Gratuit sur Bordeaux. Hors Bordeaux : 5 € + 0,59 €/km.</div>
              </div>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="pret-materiel" name="pret_materiel">
              <label class="form-check-label small" for="pret-materiel">
                Je souhaite bénéficier du <strong>prêt de matériel</strong> (restitution sous 10 jours ouvrés, caution de 600 € selon CGV).
              </label>
            </div>

            <button type="submit" class="btn btn-bordeaux w-100 fw-bold py-2 fs-5">Confirmer ma commande</button>
          </form>
        </div>
      </div>

      <!-- Colonne droite : Récapitulatif financier -->
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm p-4 bg-white sticky-top" style="top: 20px;">
          <h2 class="h5 fw-bold text-bordeaux border-bottom pb-2 mb-3">Récapitulatif du tarif</h2>
          <ul class="list-unstyled mb-3">
            <li class="d-flex justify-content-between mb-2">
              <span>Menu (<span id="recap-qte">0</span> pers. × <span id="recap-pu">0,00</span> €) :</span>
              <strong id="recap-sous-total">0,00 €</strong>
            </li>
            <li id="ligne-remise" class="d-flex justify-content-between mb-2 text-success d-none">
              <span>Remise quantité (-10 %) :</span>
              <strong id="recap-remise">- 0,00 €</strong>
            </li>
            <li class="d-flex justify-content-between mb-2">
              <span>Frais de livraison :</span>
              <strong id="recap-livraison">0,00 €</strong>
            </li>
          </ul>
          <hr>
          <div class="d-flex justify-content-between align-items-center fs-5 fw-bold text-bordeaux">
            <span>Total TTC à régler :</span>
            <span id="recap-total">0,00 €</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<!-- =========================================================================
     3. CHARGEMENT DU PIED DE PAGE & DU SCRIPT JS DÉDIÉ
     ========================================================================= -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>