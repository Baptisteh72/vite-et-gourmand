<?php
// =========================================================================
// 1. INITIALISATION DES VARIABLES DE VUE & CHARGEMENT DE L'EN-TÊTE
// =========================================================================
$themes = $themes ?? [];
$regimes = $regimes ?? [];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     2. INTERFACE DE RECHERCHE DYNAMIQUE AJAX & CONTENEUR DES CARTES DE MENUS
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="text-center text-bordeaux fw-bold mb-2">Tous nos menus traiteur</h1>
    <p class="text-center text-muted mb-5">Filtrez nos créations en temps réel selon vos envies, votre régime alimentaire ou votre budget.</p>

    <!-- Formulaire de filtres multi-critères (interroge api/menus.php via fetch) -->
    <section class="card border-0 shadow-sm p-4 mb-5 bg-white" aria-label="Filtres de recherche">
      <form id="form-filtres" class="row g-3 align-items-end">
        <div class="col-md-3">
          <label for="filtre-theme" class="form-label fw-semibold">Thème</label>
          <select id="filtre-theme" class="form-select">
            <option value="">Tous les thèmes</option>
            <?php foreach ($themes as $t): ?>
              <option value="<?= htmlspecialchars($t['libelle']) ?>"><?= htmlspecialchars($t['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label for="filtre-regime" class="form-label fw-semibold">Régime alimentaire</label>
          <select id="filtre-regime" class="form-select">
            <option value="">Tous les régimes</option>
            <?php foreach ($regimes as $r): ?>
              <option value="<?= htmlspecialchars($r['libelle']) ?>"><?= htmlspecialchars($r['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-2">
          <label for="filtre-prix-min" class="form-label fw-semibold">Prix min (€/pers.)</label>
          <input type="number" id="filtre-prix-min" class="form-control" min="0" placeholder="Ex: 20">
        </div>

        <div class="col-md-2">
          <label for="filtre-prix-max" class="form-label fw-semibold">Prix max (€/pers.)</label>
          <input type="number" id="filtre-prix-max" class="form-control" min="0" placeholder="Ex: 50">
        </div>

        <div class="col-md-2">
          <label for="filtre-personnes" class="form-label fw-semibold">Convives max</label>
          <input type="number" id="filtre-personnes" class="form-control" min="1" placeholder="Ex: 10">
        </div>

        <div class="col-12 d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
          <span id="compteur-menus" class="text-muted small fw-semibold" aria-live="polite"></span>
          <button type="button" id="btn-reset" class="btn btn-outline-secondary btn-sm">Réinitialiser les filtres</button>
        </div>
      </form>
    </section>

    <!-- Message d'alerte si aucun menu ne correspond aux filtres -->
    <div id="aucun-resultat" class="alert alert-warning text-center d-none" role="alert">
      Aucun menu ne correspond à vos critères actuels. Essayez d'élargir vos filtres.
    </div>

    <!-- Grille alimentée dynamiquement en AJAX par js/menus.js -->
    <section id="liste-menus" class="row g-4" aria-label="Liste des menus disponibles"></section>
  </div>
</main>

<!-- =========================================================================
     3. MODALE BOOTSTRAP POUR LA VUE DÉTAILLÉE D'UN MENU
     ========================================================================= -->
<div class="modal fade" id="modalDetailMenu" tabindex="-1" aria-labelledby="modalTitreMenu" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h4 fw-bold" id="modalTitreMenu">Détail du menu</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer la fenêtre"></button>
      </div>
      <div class="modal-body" id="modalContenuMenu"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
        <a href="#" id="btn-commander-modal" class="btn btn-bordeaux fw-bold">Commander ce menu</a>
      </div>
    </div>
  </div>
</div>

<!-- =========================================================================
     4. CHARGEMENT DU PIED DE PAGE & DU SCRIPT JS DÉDIÉ
     ========================================================================= -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>