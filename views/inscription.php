<?php
// =========================================================================
// 1. INITIALISATION DES VARIABLES DE VUE & CHARGEMENT DE L'EN-TÊTE
// =========================================================================
$erreur = $erreur ?? '';
$succes = $succes ?? '';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     2. FORMULAIRE DE CRÉATION DE COMPTE CLIENT (SÉCURISÉ CSRF + CNIL)
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm p-4 bg-white">
          <h1 class="h3 text-center text-bordeaux fw-bold mb-2">Créer un compte client</h1>
          <p class="text-center text-muted small mb-4">Rejoignez Vite &amp; Gourmand pour commander vos menus à Bordeaux.</p>

          <?php if ($erreur): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div>
          <?php endif; ?>

          <?php if ($succes): ?>
            <div class="alert alert-success" role="alert">
              <?= htmlspecialchars($succes) ?> <a href="connexion.php" class="fw-bold">Se connecter</a>
            </div>
          <?php endif; ?>

          <form method="POST" action="inscription.php" novalidate>
            <!-- Jeton anti-CSRF obligatoire -->
            <?= champCsrf() ?>

            <div class="row g-3">
              <div class="col-md-6">
                <label for="nom" class="form-label fw-semibold">Nom *</label>
                <input type="text" class="form-control" id="nom" name="nom" required>
              </div>
              <div class="col-md-6">
                <label for="prenom" class="form-label fw-semibold">Prénom *</label>
                <input type="text" class="form-control" id="prenom" name="prenom" required>
              </div>
              <div class="col-md-6">
                <label for="email" class="form-label fw-semibold">Adresse e-mail *</label>
                <input type="email" class="form-control" id="email" name="email" required>
              </div>
              <div class="col-md-6">
                <label for="telephone" class="form-label fw-semibold">Numéro de téléphone *</label>
                <input type="tel" class="form-control" id="telephone" name="telephone" required>
              </div>
              <div class="col-12">
                <label for="adresse" class="form-label fw-semibold">Adresse postale complète *</label>
                <input type="text" class="form-control" id="adresse" name="adresse" required>
              </div>
              <div class="col-12">
                <label for="password" class="form-label fw-semibold">Mot de passe *</label>
                <input type="password" class="form-control" id="password" name="password" required>
                <ul id="regles-mdp" class="list-unstyled small mt-2 mb-0 text-muted">
                  <li id="regle-longueur">❌ Au moins 10 caractères</li>
                  <li id="regle-maj">❌ Au moins 1 majuscule</li>
                  <li id="regle-min">❌ Au moins 1 minuscule</li>
                  <li id="regle-chiffre">❌ Au moins 1 chiffre</li>
                  <li id="regle-special">❌ Au moins 1 caractère spécial (!@#$%^&*...)</li>
                </ul>
              </div>
              <div class="col-12">
                <label for="password-confirm" class="form-label fw-semibold">Confirmer le mot de passe *</label>
                <input type="password" class="form-control" id="password-confirm" name="password_confirm" required>
              </div>
            </div>

            <button type="submit" class="btn btn-bordeaux w-100 fw-bold py-2 mt-4">Valider mon inscription</button>
          </form>

          <hr class="my-4">
          <p class="text-center small mb-0">
            Vous avez déjà un compte ? <a href="connexion.php" class="fw-bold text-bordeaux">Connectez-vous ici</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<!-- =========================================================================
     3. CHARGEMENT DU PIED DE PAGE & DU SCRIPT JS DÉDIÉ
     ========================================================================= -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>