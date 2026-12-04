<?php
// =========================================================================
// 1. INITIALISATION & INCLUSION DES CONFIGURATIONS
// =========================================================================
require_once 'config/database.php';
require_once 'config/security.php';

$pageTitle = "Connexion - Vite & Gourmand";
$extraScript = "js/auth.js"; // Charge le JS qui gère la modale de mot de passe oublié
$erreur = "";

// =========================================================================
// 2. TRAITEMENT DU FORMULAIRE DE CONNEXION (MÉTHODE POST)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifie que le formulaire provient bien de notre site (anti-CSRF)
    verifierCsrfToken();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Recherche l'utilisateur par e-mail via une requête préparée (anti-injection SQL)
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    // Vérifie l'existence du compte ET la correspondance avec le hash Bcrypt en base
    if ($user && password_verify($password, $user['password'])) {
        
        // Vérifie si le compte n'a pas été désactivé par l'administrateur
        if (!$user['actif']) {
            $erreur = "Ce compte a été désactivé par l'administrateur.";
        } else {
            // Régénère l'ID de session pour empêcher le vol/fixation de session
            session_regenerate_id(true);

            // Stocke uniquement les infos utiles en session (jamais le mot de passe !)
            $_SESSION['utilisateur'] = [
                'id' => $user['utilisateur_id'],
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'email' => $user['email'],
                'telephone' => $user['telephone'],
                'adresse' => $user['adresse_postale'],
                'role_id' => $user['role_id']
            ];

            // Redirige chaque profil vers son espace dédié
            if ($user['role_id'] == 1) {
                header('Location: espace-admin.php');
            } elseif ($user['role_id'] == 2) {
                header('Location: espace-employe.php');
            } else {
                header('Location: espace-client.php');
            }
            exit;
        }
    } else {
        // Message volontairement générique pour ne pas indiquer si l'e-mail existe ou non
        $erreur = "Identifiants incorrects. Vérifiez votre e-mail et votre mot de passe.";
    }
}

require_once 'includes/header.php';
?>

<!-- =========================================================================
     3. AFFICHAGE DU FORMULAIRE DE CONNEXION
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm p-4 bg-white">
          <h1 class="h3 text-center text-bordeaux fw-bold mb-4">Se connecter</h1>

          <?php if ($erreur): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div>
          <?php endif; ?>

          <form method="POST" action="connexion.php">
            <!-- Champ caché contenant le jeton de sécurité CSRF -->
            <?= champCsrf() ?>

            <div class="mb-3">
              <label for="login-email" class="form-label fw-semibold">Adresse e-mail</label>
              <input type="email" class="form-control" id="login-email" name="email" required placeholder="exemple@mail.fr">
            </div>

            <div class="mb-2">
              <label for="login-password" class="form-label fw-semibold">Mot de passe</label>
              <input type="password" class="form-control" id="login-password" name="password" required>
            </div>

            <!-- Bouton déclenchant la modale de réinitialisation de mot de passe -->
            <div class="text-end mb-4">
              <button type="button" class="btn btn-link btn-sm text-bordeaux p-0" data-bs-toggle="modal" data-bs-target="#modalMdpOublie">
                Mot de passe oublié ?
              </button>
            </div>

            <button type="submit" class="btn btn-bordeaux w-100 fw-bold py-2">Connexion</button>
          </form>

          <hr class="my-4">
          <p class="text-center small mb-0">
            Pas encore de compte client ? <br>
            <a href="inscription.php" class="fw-bold text-bordeaux">Créer un compte gratuitement</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<!-- =========================================================================
     4. MODALE MOT DE PASSE OUBLIÉ (EXIGENCE DU CAHIER DES CHARGES)
     ========================================================================= -->
<div class="modal fade" id="modalMdpOublie" tabindex="-1" aria-labelledby="titreMdpOublie" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5 fw-bold" id="titreMdpOublie">Réinitialiser mon mot de passe</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <div id="alerte-reset" class="alert alert-success d-none" role="alert">
          Si un compte est associé à cette adresse e-mail, un lien de réinitialisation vient d'être envoyé.
        </div>
        <form id="form-reset-mdp">
          <div class="mb-3">
            <label for="reset-email" class="form-label fw-semibold">Votre adresse e-mail</label>
            <input type="email" class="form-control" id="reset-email" required placeholder="exemple@mail.fr">
          </div>
          <button type="submit" class="btn btn-bordeaux w-100 fw-bold">Envoyer le lien par e-mail</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>