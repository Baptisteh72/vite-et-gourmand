<?php
// =========================================================================
// 1. CHARGEMENT DE LA BASE DE DONNÉES & RÉCUPÉRATION DES AVIS VALIDÉS
// =========================================================================
require_once 'config/database.php';
$pageTitle = "Vite & Gourmand - Traiteur événementiel à Bordeaux";

// Récupère uniquement les avis ayant reçu la validation d'un employé (statut = 'valide')
// Masque le nom de famille par une initiale (ex: "Camille D.") pour la confidentialité RGPD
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

<main id="contenu-principal" class="flex-grow-1">

  <!-- =====================================================================
       2. BANNIÈRE HERO : VIGNOBLE NATUREL + CADRE GASTRONOMIE DU TERROIR
       ===================================================================== -->
  <section class="hero-banner py-5 position-relative overflow-hidden" aria-labelledby="titre-principal">
    <div class="container py-4 position-relative" style="z-index: 2;">
      <div class="row align-items-center g-5">

        <!-- Colonne gauche : Présentation de la maison Julie & José -->
        <div class="col-lg-7 text-center text-lg-start">
          <span class="badge bg-warning text-dark mb-3 px-3 py-2 fs-6 shadow-sm">
            <span class="emoji-scintille">✨</span> Traiteur à Bordeaux depuis 25 ans
          </span>

          <h1 id="titre-principal" class="display-4 fw-bold mb-2">
            L'art de recevoir, signé Julie &amp; José
            <!-- Icône SVG animée : 2 verres de vin rouge qui trinquent -->
            <span class="verres-rouge-anim" aria-hidden="true">
              <svg width="42" height="42" viewBox="0 0 64 64" fill="none" xmlns="http://w3.org">
                <!-- Verre gauche incliné -->
                <g transform="rotate(-12 22 44)">
                  <path d="M14 14H30L28.5 27C28 31.5 25.5 34 22 34C18.5 34 16 31.5 15.5 27L14 14Z" fill="#FFFFFF" fill-opacity="0.25" stroke="#FFFFFF" stroke-width="2.2"/>
                  <!-- Vin rouge bordeaux -->
                  <path d="M15.2 21H28.8L28.2 26.8C27.8 30.8 25.3 33.2 22 33.2C18.7 33.2 16.2 30.8 15.8 26.8L15.2 21Z" fill="#9B1C1C"/>
                  <line x1="22" y1="34" x2="22" y2="50" stroke="#FFFFFF" stroke-width="2.2"/>
                  <line x1="16" y1="50" x2="28" y2="50" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/>
                </g>
                <!-- Verre droit incliné -->
                <g transform="rotate(12 42 44)">
                  <path d="M34 14H50L48.5 27C48 31.5 45.5 34 42 34C38.5 34 36 31.5 35.5 27L34 14Z" fill="#FFFFFF" fill-opacity="0.25" stroke="#FFFFFF" stroke-width="2.2"/>
                  <!-- Vin rouge bordeaux -->
                  <path d="M35.2 21H48.8L48.2 26.8C47.8 30.8 45.3 33.2 42 33.2C38.7 33.2 36.2 30.8 35.8 26.8L35.2 21Z" fill="#B91C1C"/>
                  <line x1="42" y1="34" x2="42" y2="50" stroke="#FFFFFF" stroke-width="2.2"/>
                  <line x1="36" y1="50" x2="48" y2="50" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/>
                </g>
                <!-- Petits éclats dorés au-dessus des verres -->
                <line x1="32" y1="4" x2="32" y2="9" stroke="#D4AF37" stroke-width="2" stroke-linecap="round"/>
                <line x1="26" y1="6" x2="28" y2="10" stroke="#D4AF37" stroke-width="2" stroke-linecap="round"/>
                <line x1="38" y1="6" x2="36" y2="10" stroke="#D4AF37" stroke-width="2" stroke-linecap="round"/>
              </svg>
            </span>
          </h1>

          <p class="hero-subtitle fs-4 fst-italic mb-3">
            Votre traiteur événementiel sur mesure à Bordeaux
          </p>

          <p class="lead mb-4 hero-text">
            Depuis un quart de siècle à Bordeaux, <strong>Vite &amp; Gourmand</strong> sublime tous vos moments : 
            repas en famille, fêtes de Noël, Pâques ou événements professionnels, à travers des menus faits maison en constante évolution.
          </p>

          <a href="menus.php" class="btn btn-warning btn-lg fw-bold px-4 shadow-sm">Découvrir nos menus</a>
        </div>

            <!-- Colonne droite : Diaporama des menus dans le cadre élégant -->
        <div class="col-lg-5">
          <figure class="cadre-terroir mb-0 mx-auto">
            <div id="carouselMenusAccueil" class="carousel slide carousel-fade rounded-3 overflow-hidden" data-bs-ride="carousel" data-bs-interval="3500">
              
              <!-- Indicateurs discrets en bas -->
              <div class="carousel-indicators mb-2">
                <button type="button" data-bs-target="#carouselMenusAccueil" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Menu Féerie de Noël"></button>
                <button type="button" data-bs-target="#carouselMenusAccueil" data-bs-slide-to="1" aria-label="Menu Printemps de Pâques"></button>
                <button type="button" data-bs-target="#carouselMenusAccueil" data-bs-slide-to="2" aria-label="Menu Jardin Bordelais"></button>
                <button type="button" data-bs-target="#carouselMenusAccueil" data-bs-slide-to="3" aria-label="Menu Réception 100% Végétal"></button>
              </div>

              <!-- Images des 4 menus -->
              <div class="carousel-inner">
                <div class="carousel-item active">
                  <img src="img/menu-noel.jpeg" class="d-block w-100" alt="Menu Féerie de Noël : volaille rôtie aux marrons et gratin dauphinois">
                </div>
                <div class="carousel-item">
                  <img src="img/menu-paques.jpeg" class="d-block w-100" alt="Menu Printemps de Pâques : gigot d'agneau rôti aux herbes et légumes de saison">
                </div>
                <div class="carousel-item">
                  <img src="img/menu-jardin.jpeg" class="d-block w-100" alt="Menu Jardin Bordelais : risotto crémeux aux cèpes de Bordeaux">
                </div>
                <div class="carousel-item">
                  <img src="img/menu-vegan.jpeg" class="d-block w-100" alt="Menu Réception 100% Végétal : tofu doré au sésame et légumes croquants">
                </div>
              </div>

              <!-- Flèches de navigation accessibles (RGAA) -->
              <button class="carousel-control-prev" type="button" data-bs-target="#carouselMenusAccueil" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Photo précédente</span>
              </button>
              <button class="carousel-control-next" type="button" data-bs-target="#carouselMenusAccueil" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Photo suivante</span>
              </button>
            </div>

            <figcaption class="badge-terroir d-inline-flex align-items-center gap-2" style="z-index: 5;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 18h20"/>
                <path d="M4 18a8 8 0 0 1 16 0"/>
                <path d="M12 6v2"/>
                <circle cx="12" cy="5" r="1" fill="#D4AF37"/>
              </svg>
              <span>Spécialités du Sud-Ouest faites maison</span>
            </figcaption>
          </figure>
        </div>
  </section>

  <!-- =====================================================================
       3. MISE EN AVANT DU PROFESSIONNALISME DE L'ÉQUIPE
       ===================================================================== -->
  <section class="py-5 bg-light" aria-labelledby="titre-presentation">
    <div class="container">
      <div class="text-center mb-5">
        <span class="badge bg-bordeaux px-3 py-2 mb-2">Notre engagement</span>
        <h2 id="titre-presentation" class="text-bordeaux fw-bold mb-2">Le savoir-faire de notre équipe</h2>
        <p class="text-muted">Une cuisine artisanale bordelaise alliant tradition, transparence et sens du service.</p>
      </div>

      <div class="row g-4">
        <!-- Carte 1 : 25 ans d'expérience -->
        <div class="col-md-4">
          <article class="card carte-savoir-faire h-100 border-0 shadow-sm overflow-hidden">
            <div class="cadre-photo-savoir-faire">
             <img src="img/savoir-faire.jpg" alt="Chef cuisinier dressant un plat gastronomique avec précision">
              <span class="pastille-icone" aria-hidden="true">👨‍🍳</span>
            </div>
            <div class="card-body p-4 text-center">
              <h3 class="h5 fw-bold text-bordeaux mb-3">25 ans d'expérience</h3>
              <p class="text-muted mb-0">Julie et José mettent leur passion au service de vos réceptions depuis 25 ans.</p>
            </div>
          </article>
        </div>

        <!-- Carte 2 : Cuisine inclusive & transparente -->
        <div class="col-md-4">
          <article class="card carte-savoir-faire h-100 border-0 shadow-sm overflow-hidden">
            <div class="cadre-photo-savoir-faire">
              <img src="img/cuisine-inclusive.jpg" alt="Préparation de légumes et d'herbes fraîches sur planche en bois">
              <span class="pastille-icone" aria-hidden="true">🌿</span>
            </div>
            <div class="card-body p-4 text-center">
              <h3 class="h5 fw-bold text-bordeaux mb-3">Cuisine inclusive &amp; transparente</h3>
              <p class="text-muted mb-0">Menus variés élaborés avec des produits frais et indication claire des allergènes.</p>
            </div>
          </article>
        </div>

        <!-- Carte 3 : Livraison & matériel -->
        <div class="col-md-4">
          <article class="card carte-savoir-faire h-100 border-0 shadow-sm overflow-hidden">
            <div class="cadre-photo-savoir-faire">
              <img src="img/livraison-materiel.jpg" alt="Buffet traiteur et matériel professionnel de réception">
              <span class="pastille-icone" aria-hidden="true">🍽️</span>
            </div>
            <div class="card-body p-4 text-center">
              <h3 class="h5 fw-bold text-bordeaux mb-3">Livraison &amp; matériel</h3>
              <p class="text-muted mb-0">Livraison ponctuelle à Bordeaux et mise à disposition de matériel.</p>
            </div>
          </article>
        </div>
      </div>
    </div>
  </section>
  <!-- =====================================================================
       4. AVIS CLIENTS VALIDÉS (DESIGN PRESTIGE & ACCESSIBLE RGAA)
       ===================================================================== -->
  <section class="py-5" aria-labelledby="titre-avis">
    <div class="container">
      <div class="text-center mb-5">
        <span class="badge bg-bordeaux px-3 py-2 mb-2">Témoignages vérifiés</span>
        <h2 id="titre-avis" class="text-bordeaux fw-bold mb-2">Les avis de nos clients</h2>
        <p class="text-muted">La satisfaction de nos convives à Bordeaux et en Gironde depuis 25 ans.</p>
      </div>

      <?php if (empty($avisValides)): ?>
        <p class="text-center text-muted">Aucun avis client publié pour le moment.</p>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($avisValides as $avis): ?>
            <?php $note = (int)$avis['note']; ?>
            <div class="col-md-6">
              <article class="card carte-avis h-100 border-0 shadow-sm p-2">
                <div class="card-body d-flex flex-column justify-content-between">
                  
                  <!-- En-tête : Avatar, Nom masqué RGPD et Étoiles dorées -->
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-3">
                      <div class="avatar-client" aria-hidden="true">
                        <?= htmlspecialchars(strtoupper(mb_substr($avis['prenom'], 0, 1) . $avis['initiale'])) ?>
                      </div>
                      <div>
                        <span class="fw-bold d-block text-dark">
                          <?= htmlspecialchars($avis['prenom'] . ' ' . $avis['initiale'] . '.') ?>
                        </span>
                        <small class="text-success fw-semibold">✓ Client vérifié</small>
                      </div>
                    </div>

                    <!-- Affichage des 5 étoiles SVG avec libellé vocal RGAA -->
                    <div class="d-flex align-items-center gap-1" role="img" aria-label="Note de <?= $note ?> sur 5 étoiles">
                      <?php for ($i = 1; $i <= 5; $i++): ?>
                        <?php $estPleine = ($i <= $note); ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"
                             fill="<?= $estPleine ? '#D4AF37' : '#E5E7EB' ?>"
                             stroke="<?= $estPleine ? '#B8860B' : '#CBD5E1' ?>"
                             stroke-width="1.5">
                          <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                      <?php endfor; ?>
                      <span class="badge bg-bordeaux ms-2"><?= $note ?>/5</span>
                    </div>
                  </div>

                  <!-- Commentaire client mis en valeur -->
                  <blockquote class="blockquote-avis mb-0 mt-2">
                    <p class="mb-0 fst-italic text-dark">
                      « <?= htmlspecialchars($avis['description']) ?> »
                    </p>
                  </blockquote>

                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

<?php require_once 'includes/footer.php'; ?>