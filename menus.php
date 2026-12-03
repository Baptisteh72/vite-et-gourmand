<?php
require_once 'config/database.php';
$pageTitle = "Tous nos menus - Vite & Gourmand";
$extraScript = "js/menus.js";

// Récupération des menus avec leurs thèmes et régimes
$stmt = $pdo->query("
    SELECT m.*, t.libelle AS theme_libelle, r.libelle AS regime_libelle
    FROM menu m
    JOIN theme t ON m.theme_id = t.theme_id
    JOIN regime r ON m.regime_id = r.regime_id
    ORDER BY m.menu_id ASC
");
$menusBdd = $stmt->fetchAll();

// Préparation des requêtes pour les plats et allergènes de chaque menu
$stmtPlats = $pdo->prepare("
    SELECT p.plat_id, p.titre_plat, p.categorie
    FROM plat p
    JOIN menu_plat mp ON p.plat_id = mp.plat_id
    WHERE mp.menu_id = :menu_id
");

$stmtAllergenes = $pdo->prepare("
    SELECT DISTINCT a.libelle
    FROM allergene a
    JOIN plat_allergene pa ON a.allergene_id = pa.allergene_id
    JOIN menu_plat mp ON pa.plat_id = mp.plat_id
    WHERE mp.menu_id = :menu_id
");

// Construction du tableau structuré pour le JavaScript
$menusPourJs = [];
foreach ($menusBdd as $m) {
    $stmtPlats->execute(['menu_id' => $m['menu_id']]);
    $plats = $stmtPlats->fetchAll();

    $platsOrganises = ['entree' => 'Non renseignée', 'plat' => 'Non renseigné', 'dessert' => 'Non renseigné'];
    foreach ($plats as $p) {
        if ($p['categorie'] === 'Entrée') $platsOrganises['entree'] = $p['titre_plat'];
        if ($p['categorie'] === 'Plat') $platsOrganises['plat'] = $p['titre_plat'];
        if ($p['categorie'] === 'Dessert') $platsOrganises['dessert'] = $p['titre_plat'];
    }

    $stmtAllergenes->execute(['menu_id' => $m['menu_id']]);
    $allergenes = $stmtAllergenes->fetchAll(PDO::FETCH_COLUMN);

    $menusPourJs[] = [
        'id' => (int)$m['menu_id'],
        'titre' => $m['titre'],
        'description' => $m['description'],
        'theme' => $m['theme_libelle'],
        'regime' => $m['regime_libelle'],
        'personnesMin' => (int)$m['nombre_personne_minimum'],
        'prixParPersonne' => (float)$m['prix_par_personne'],
        'stock' => (int)$m['quantite_restante'],
        'conditions' => $m['conditions'],
        'plats' => $platsOrganises,
        'allergenes' => $allergenes
    ];
}

require_once 'includes/header.php';
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="text-center text-bordeaux fw-bold mb-2">Tous nos menus événementiels</h1>
    <p class="text-center text-muted mb-5">
      Filtrez nos créations selon votre budget, votre thème ou votre régime alimentaire. 
      <span class="badge bg-warning text-dark">Bon plan : -10 % dès 5 personnes supplémentaires !</span>
    </p>

    <!-- Barre de filtres dynamiques -->
    <section class="card border-0 shadow-sm p-4 mb-5 bg-white" aria-label="Filtres de recherche des menus">
      <form id="form-filtres" class="row g-3 align-items-end">
        <div class="col-md-3">
          <label for="filtre-theme" class="form-label fw-semibold">Thème</label>
          <select id="filtre-theme" class="form-select">
            <option value="">Tous les thèmes</option>
            <option value="Noël">Noël</option>
            <option value="Pâques">Pâques</option>
            <option value="Classique">Classique</option>
            <option value="Événement">Événement</option>
          </select>
        </div>

        <div class="col-md-3">
          <label for="filtre-regime" class="form-label fw-semibold">Régime alimentaire</label>
          <select id="filtre-regime" class="form-select">
            <option value="">Tous les régimes</option>
            <option value="Classique">Classique</option>
            <option value="Végétarien">Végétarien</option>
            <option value="Vegan">Vegan</option>
          </select>
        </div>

        <div class="col-md-2">
          <label for="filtre-prix-min" class="form-label fw-semibold">Prix min (€)</label>
          <input type="number" id="filtre-prix-min" class="form-control" min="0" placeholder="Ex: 20">
        </div>

        <div class="col-md-2">
          <label for="filtre-prix-max" class="form-label fw-semibold">Prix max (€)</label>
          <input type="number" id="filtre-prix-max" class="form-control" min="0" placeholder="Ex: 50">
        </div>

        <div class="col-md-2">
          <label for="filtre-personnes" class="form-label fw-semibold">Pers. min max</label>
          <input type="number" id="filtre-personnes" class="form-control" min="1" placeholder="Ex: 6">
        </div>

        <div class="col-12 d-flex justify-content-between align-items-center mt-3">
          <span id="compteur-menus" class="text-muted small fw-semibold"></span>
          <button type="button" id="btn-reset" class="btn btn-outline-secondary btn-sm">Réinitialiser les filtres</button>
        </div>
      </form>
    </section>

    <!-- Grille dynamique des menus -->
    <section aria-label="Liste des menus disponibles">
      <div id="liste-menus" class="row g-4"></div>
      <div id="aucun-resultat" class="alert alert-warning text-center d-none mt-4" role="alert">
        Aucun menu ne correspond à vos critères de recherche.
      </div>
    </section>
  </div>
</main>

<!-- Modal Détail d'un menu -->
<div class="modal fade" id="modalDetailMenu" tabindex="-1" aria-labelledby="modalTitreMenu" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-bordeaux text-white">
        <h2 class="modal-title h5 fw-bold" id="modalTitreMenu">Détail du menu</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body" id="modalContenuMenu"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
        <a id="btn-commander-modal" href="commande.php" class="btn btn-bordeaux fw-bold">Commander ce menu</a>
      </div>
    </div>
  </div>
</div>

<!-- Injection sécurisée des données MySQL vers JavaScript -->
<script>
  const menusData = <?= json_encode($menusPourJs, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require_once 'includes/footer.php'; ?>