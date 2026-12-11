<?php

global $pdo;
require_once __DIR__ . '/../config/database.php';
// =========================================================================
// 1. RÉCUPÉRATION DYNAMIQUE DES HORAIRES DEPUIS MYSQL
// Permet d'afficher les 7 jours de la semaine à jour dès qu'un employé les modifie
// =========================================================================
require_once __DIR__ . '/../config/database.php';
$horairesFooter = $pdo->query("SELECT * FROM horaire ORDER BY horaire_id ASC")->fetchAll();
?>

  <!-- =====================================================================
       2. PIED DE PAGE CONTRASTÉ (CONFORME RGAA) AVEC MENTIONS LÉGALES & CGV
       ===================================================================== -->
  <footer class="bg-dark text-light pt-5 pb-3 mt-auto">
    <div class="container">
      <div class="row g-4">
        
        <!-- Colonne 1 : Présentation rapide -->
        <div class="col-md-4">
          <h3 class="h5 text-warning fw-bold">Vite &amp; Gourmand</h3>
          <p class="small text-light">Traiteur événementiel artisanal à Bordeaux.<br>Une cuisine généreuse par Julie &amp; José.</p>
        </div>

        <!-- Colonne 2 : Boucle sur les 7 jours de la table "horaire" -->
        <div class="col-md-4">
          <h3 class="h5 text-warning fw-bold">Nos horaires (7j/7)</h3>
          <ul class="list-unstyled small">
            <?php foreach ($horairesFooter as $h): ?>
              <li><?= htmlspecialchars($h['jour']) ?> : <?= htmlspecialchars($h['heure_ouverture']) ?> - <?= htmlspecialchars($h['heure_fermeture']) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Colonne 3 : Liens réglementaires obligatoires -->
        <div class="col-md-4">
          <h3 class="h5 text-warning fw-bold">Informations légales</h3>
          <ul class="list-unstyled small">
            <li><a href="mentions-legales.php" class="text-light text-decoration-underline">Mentions légales</a></li>
            <li><a href="cgv.php" class="text-light text-decoration-underline">Conditions Générales de Vente (CGV)</a></li>
            <li><a href="contact.php" class="text-light text-decoration-underline">Nous contacter</a></li>
          </ul>
        </div>
      </div>

      <hr class="border-light opacity-25 my-4">
      <p class="text-center small text-light mb-0">&copy; 2026 Vite &amp; Gourmand - Bordeaux - Tous droits réservés</p>
    </div>
  </footer>

  <!-- =====================================================================
       3. CHARGEMENT DES SCRIPTS JAVASCRIPT (BOOTSTRAP + SCRIPT SPÉCIFIQUE PAGE)
       ===================================================================== -->
  <script src="js/bootstrap.bundle.min.js"></script>
  <?php if (isset($extraScript)): ?>
    <script src="<?= htmlspecialchars($extraScript) ?>"></script>
  <?php endif; ?>
</body>
</html>