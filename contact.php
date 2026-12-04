<?php
require_once 'config/mailer.php';
$pageTitle = "Contact - Vite & Gourmand";
$succes = "";
$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($titre) || empty($description)) {
        $erreur = "Veuillez remplir tous les champs obligatoires avec une adresse e-mail valide.";
    } else {
      envoyerEmailNotification(
    "contact@vite-et-gourmand-bordeaux.fr",
    "[Formulaire Contact] $titre",
    "Nouveau message reçu depuis le site Vite & Gourmand :\n\nExpéditeur : $email\nSujet : $titre\n\nMessage :\n$description"
);
        $succes = "Votre message a bien été transmis à l'équipe Vite & Gourmand ! Nous vous répondrons sous 24h.";
    }
}

require_once 'includes/header.php';
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm p-4 bg-white">
          <h1 class="h3 text-center text-bordeaux fw-bold mb-2">Nous contacter</h1>
          <p class="text-center text-muted small mb-4">
            Une question sur un menu, un régime alimentaire ou un événement sur-mesure à Bordeaux ? Écrivez à Julie &amp; José.
          </p>

          <?php if ($erreur): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div>
          <?php endif; ?>

          <?php if ($succes): ?>
            <div class="alert alert-success" role="alert"><?= htmlspecialchars($succes) ?></div>
          <?php endif; ?>

          <form method="POST" action="contact.php">
            <div class="mb-3">
              <label for="contact-email" class="form-label fw-semibold">Votre adresse e-mail *</label>
              <input type="email" class="form-control" id="contact-email" name="email" required placeholder="votre.email@exemple.fr">
            </div>

            <div class="mb-3">
              <label for="contact-titre" class="form-label fw-semibold">Titre de votre demande *</label>
              <input type="text" class="form-control" id="contact-titre" name="titre" required placeholder="Ex: Devis réception 30 personnes">
            </div>

            <div class="mb-4">
              <label for="contact-description" class="form-label fw-semibold">Description détaillée *</label>
              <textarea class="form-control" id="contact-description" name="description" rows="5" required placeholder="Précisez la date souhaitée, le lieu et vos besoins..."></textarea>
            </div>

            <button type="submit" class="btn btn-bordeaux w-100 fw-bold py-2">Envoyer mon message</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>