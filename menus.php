<?php
// =========================================================================
// 1. CHARGEMENT DE LA BASE DE DONNÉES & RÉCUPÉRATION DES MENUS
// =========================================================================
require_once 'config/database.php';
$pageTitle = "Nos Menus - Vite & Gourmand";
$extraScript = "js/menus.js";

// Récupère tous les menus avec leur thème et leur régime alimentaire via jointures SQL
$stmtMenus = $pdo->query("
    SELECT m.*, t.libelle AS theme_libelle, r.libelle AS regime_libelle
    FROM menu m
    JOIN theme t ON m.theme_id = t.theme_id
    JOIN regime r ON m.regime_id = r.regime_id
    ORDER BY m.menu_id ASC
");
$menusBdd = $stmtMenus->fetchAll();

// Prépare les requêtes pour récupérer les plats et les allergènes de chaque menu
$stmtPlats = $pdo->prepare("
    SELECT p.titre_plat, p.categorie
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

// =========================================================================
// 2. ASSOCIATION DES PHOTOS DE PLATS À CHAQUE MENU (DOSSIER img/)
// =========================================================================
$extraScript = "js/menus.js?v=2";
// =========================================================================
// 2. ASSOCIATION DES PHOTOS DE PLATS À CHAQUE MENU (EXTENSION .jpeg)
// =========================================================================
$imagesMenus = [
    1 => 'img/menu-noel.jpeg',
    2 => 'img/menu-paques.jpeg',
    3 => 'img/menu-jardin.jpeg',
    4 => 'img/menu-vegan.jpeg'
];

// Construction du tableau complet transmis au JavaScript pour le filtrage dynamique
$menusPourJs = [];
foreach ($menusBdd as $m) {
    $idMenu = (int)$m['menu_id'];

    // Organisation des plats par catégorie (Entrée, Plat, Dessert)
    $stmtPlats->execute(['menu_id' => $idMenu]);
    $plats = $stmtPlats->fetchAll();

    $platsOrganises = ['entree' => 'Non renseignée', 'plat' => 'Non renseigné', 'dessert' => 'Non renseigné'];
    foreach ($plats as $p) {
        if ($p['categorie'] === 'Entrée') $platsOrganises['entree'] = $p['titre_plat'];
        if ($p['categorie'] === 'Plat') $platsOrganises['plat'] = $p['titre_plat'];
        if ($p['categorie'] === 'Dessert') $platsOrganises['dessert'] = $p['titre_plat'];
    }

    // Liste des allergènes du menu
    $stmtAllergenes->execute(['menu_id' => $idMenu]);
    $allergenes = $stmtAllergenes->fetchAll(PDO::FETCH_COLUMN);

    $menusPourJs[] = [
        'id' => $idMenu,
        'titre' => $m['titre'],
        'image' => $imagesMenus[$idMenu] ?? 'img/terroir-bordeaux.jpg',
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

// Listes des thèmes et régimes pour remplir les menus déroulants des filtres
$themes = $pdo->query("SELECT * FROM theme ORDER BY libelle ASC")->fetchAll();
$regimes = $pdo->query("SELECT * FROM regime ORDER BY libelle ASC")->fetchAll();

require_once 'includes/header.php';
?>

<!-- =========================================================================
     3. INTERFACE DE RECHERCHE DYNAMIQUE & CONTENEUR DES CARTES DE MENUS
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="text-center text-bordeaux fw-bold mb-2">Tous nos menus traiteur</h1>
    <p class="text-center text-muted mb-5">Filtrez nos créations en temps réel selon vos envies, votre régime alimentaire ou votre budget.</p>

    <!-- Formulaire de filtres multi-critères (sans rechargement de page) -->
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

    <!-- Message si aucun résultat -->
    <div id="aucun-resultat" class="alert alert-warning text-center d-none" role="alert">
      Aucun menu ne correspond à vos critères actuels. Essayez d'élargir vos filtres.
    </div>

    <!-- Grille alimentée dynamiquement par js/menus.js -->
    <section id="liste-menus" class="row g-4" aria-label="Liste des menus disponibles"></section>
  </div>
</main>

<!-- =========================================================================
     4. MODALE BOOTSTRAP POUR LA VUE DÉTAILLÉE D'UN MENU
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

<!-- Injection sécurisée des données PHP vers JavaScript -->
<script>
  const menusData = <?= json_encode($menusPourJs, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require_once 'includes/footer.php'; ?>