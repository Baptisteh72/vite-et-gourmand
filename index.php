<?php
require_once 'config/database.php';
$pageTitle = "Vite & Gourmand - Traiteur événementiel à Bordeaux";

// Récupération des avis validés par un employé (requête SQL)
$stmtAvis = $pdo->query("
    SELECT a.note, a.description, u.prenom, LEFT(u.nom, 1) AS initiale
    FROM avis a
    JOIN utilisateur u ON a.utilisateur_id = u.utilisateur_id
    WHERE a.statut = 'valide'
    ORDER BY a.date_avis DESC
");
$avisValides = $stmtAvis->fetchAll();

require_once 'includes/header.php';
?>

<main class="flex-grow-1">
  <!-- 1. Présentation de l'entreprise -->
  <section class="hero-banner py-5 text-center" aria-labelledby="titre-principal">
    <div class="container py-5">
      <span class="badge bg-warning text-dark mb-3 px-3 py-2 fs-6">Traiteur à Bordeaux depuis 25 ans</span>
      <h1 id="titre-principal" class="display-4 fw-bold mb-3">L'art de recevoir, signé Julie &amp; José</h1>
      <p class="lead mx-auto mb-4 hero-text">
        Depuis un quart de siècle à Bordeaux, <strong>Vite &amp; Gourmand</strong> sublime tous vos moments : 
        repas en famille, fêtes de Noël, Pâques ou événements professionnels, à travers des menus faits maison en constante évolution.
      </p>
      <a href="menus.php" class="btn btn-warning btn-lg fw-bold px-4">Découvrir nos menus</a>
    </div>
  </section>

  <!-- 2. Professionnalisme de l'équipe -->
  <section class="py-5 bg-white" aria-labelledby="titre-equipe">
    <div class="container">
      <h2 id="titre-equipe" class="text-center text-bordeaux fw-bold mb-5">Le savoir-faire de notre équipe</h2>
      <div class="row g-4">
        <div class="col-md-4">
          <div class="card h-100 border-0 shadow-sm p-3">
            <div class="card-body">
              <h3 class="h5 fw-bold text-bordeaux">25 ans d'expérience</h3>
              <p class="card-text text-muted">Julie et José mettent leur passion et leur rigueur culinaire au service de vos réceptions bordelaises depuis 25 ans.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card h-100 border-0 shadow-sm p-3">
            <div class="card-body">
              <h3 class="h5 fw-bold text-bordeaux">Cuisine inclusive &amp; transparente</h3>
              <p class="card-text text-muted">Menus classiques, végétariens ou vegans élaborés avec des produits frais et une indication claire de tous les allergènes.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card h-100 border-0 shadow-sm p-3">
            <div class="card-body">
              <h3 class="h5 fw-bold text-bordeaux">Livraison &amp; matériel</h3>
              <p class="card-text text-muted">Livraison ponctuelle à Bordeaux et en Gironde, avec possibilité de mise à disposition de matériel pour vos grands événements.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Avis clients validés (dynamiques depuis MySQL) -->
  <section class="py-5" aria-labelledby="titre-avis">
    <div class="container">
      <h2 id="titre-avis" class="text-center text-bordeaux fw-bold mb-5">Les avis de nos clients</h2>
      <div class="row g-4">
        <?php foreach ($avisValides as $avis): ?>
          <div class="col-md-6">
            <article class="card h-100 border-start border-4 border-warning shadow-sm">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="fw-bold"><?= htmlspecialchars($avis['prenom'] . ' ' . $avis['initiale'] . '.') ?></span>
                  <span class="badge bg-bordeaux"><?= (int)$avis['note'] ?> / 5 ★</span>
                </div>
                <p class="card-text fst-italic">« <?= htmlspecialchars($avis['description']) ?> »</p>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<?php require_once 'includes/footer.php'; ?>