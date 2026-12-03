<?php
require_once 'config/database.php';
session_start();

$pageTitle = "Connexion - Vite & Gourmand";
$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if (!$user['actif']) {
            $erreur = "Ce compte a été désactivé par l'administrateur.";
        } else {
            // Régénération de l'ID de session (protection contre la fixation de session)
            session_regenerate_id(true);
            $_SESSION['utilisateur'] = [
                'id' => $user['utilisateur_id'],
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'email' => $user['email'],
                'telephone' => $user['telephone'],
                'adresse' => $user['adresse_postale'],
                'role_id' => $user['role_id']
            ];

            // Redirection selon le rôle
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
        $erreur = "Identifiants incorrects. Vérifiez votre e-mail et votre mot de passe.";
    }
}

require_once 'includes/header.php';
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm p-4 bg-white">
          <h1 class="h3 text-center text-bordeaux fw-bold mb-4">Se connecter</h1>

          <?php if ($erreur): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div>
          <?php endif; ?>

          <form method="POST" action="connexion.php">
            <div class="mb-3">
              <label for="login-email" class="form-label fw-semibold">Adresse e-mail</label>
              <input type="email" class="form-control" id="login-email" name="email" required placeholder="exemple@mail.fr">
            </div>

            <div class="mb-4">
              <label for="login-password" class="form-label fw-semibold">Mot de passe</label>
              <input type="password" class="form-control" id="login-password" name="password" required>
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

<?php require_once 'includes/footer.php'; ?>