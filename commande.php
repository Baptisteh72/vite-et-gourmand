<?php
// =========================================================================
// 1. VÉRIFICATION DE SESSION & CHARGEMENT DES CONFIGURATIONS
// =========================================================================
require_once 'config/database.php';
require_once 'config/mongodb.php';
require_once 'config/security.php';
require_once 'config/mailer.php';

// Redirige vers la connexion si le visiteur n'est pas authentifié
if (!isset($_SESSION['utilisateur'])) {
    header('Location: connexion.php');
    exit;
}

$pageTitle = "Passer une commande - Vite & Gourmand";
$extraScript = "js/commande.js";
$user = $_SESSION['utilisateur'];

// =========================================================================
// 2. RÉCUPÉRATION DES MENUS EN STOCK POUR LE FORMULAIRE & LE JAVASCRIPT
// =========================================================================
$stmtMenus = $pdo->query("SELECT * FROM menu WHERE quantite_restante > 0 ORDER BY menu_id ASC");
$menusDisponibles = $stmtMenus->fetchAll();

$menusPourJs = [];
foreach ($menusDisponibles as $m) {
    $menusPourJs[] = [
        'id' => (int)$m['menu_id'],
        'titre' => $m['titre'],
        'personnesMin' => (int)$m['nombre_personne_minimum'],
        'prixParPersonne' => (float)$m['prix_par_personne'],
        'stock' => (int)$m['quantite_restante'],
        'conditions' => $m['conditions']
    ];
}

// =========================================================================
// 3. TRAITEMENT DE LA COMMANDE (MÉTHODE POST + TRANSACTION SQL + NOSQL)
// =========================================================================
$erreur = "";
$succes = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrfToken();

    $menuId = (int)($_POST['menu_id'] ?? 0);
    $nbPersonnes = (int)($_POST['nb_personnes'] ?? 0);
    $datePrestation = $_POST['date_prestation'] ?? '';
    $heureLivraison = $_POST['heure_livraison'] ?? '';
    $adresseLivraison = trim($_POST['adresse_livraison'] ?? '');
    $villeLivraison = trim($_POST['ville_livraison'] ?? '');
    $distanceKm = max(0, (float)($_POST['distance_km'] ?? 0));
    $pretMateriel = isset($_POST['pret_materiel']) ? 1 : 0;

    $stmtMenu = $pdo->prepare("SELECT * FROM menu WHERE menu_id = :id");
    $stmtMenu->execute(['id' => $menuId]);
    $menuChoisi = $stmtMenu->fetch();

    if (!$menuChoisi) {
        $erreur = "Le menu sélectionné n'existe pas.";
    } elseif ($menuChoisi['quantite_restante'] <= 0) {
        $erreur = "Ce menu n'est malheureusement plus en stock.";
    } elseif ($nbPersonnes < $menuChoisi['nombre_personne_minimum']) {
        $erreur = "Ce menu nécessite un minimum de " . $menuChoisi['nombre_personne_minimum'] . " personnes.";
    } elseif (empty($datePrestation) || empty($heureLivraison) || empty($adresseLivraison) || empty($villeLivraison)) {
        $erreur = "Veuillez remplir tous les champs de date et d'adresse de livraison.";
    } else {
        // Calcul métier côté serveur (ne jamais faire confiance uniquement au JS)
        $sousTotal = $nbPersonnes * (float)$menuChoisi['prix_par_personne'];
        $remiseAppliquee = ($nbPersonnes >= ($menuChoisi['nombre_personne_minimum'] + 5)) ? 1 : 0;
        $prixMenuTotal = $remiseAppliquee ? ($sousTotal * 0.90) : $sousTotal;

        if (strtolower($villeLivraison) === 'bordeaux') {
            $distanceKm = 0;
            $prixLivraison = 0;
        } else {
            $prixLivraison = 5 + ($distanceKm * 0.59);
        }

        // Transaction SQL : garantit que la commande et la baisse du stock réussissent ensemble
        $pdo->beginTransaction();
        try {
            $stmtInsert = $pdo->prepare("
                INSERT INTO commande (
                    date_prestation, heure_livraison, adresse_livraison, ville_livraison,
                    distance_km, prix_livraison, nombre_personne, remise_appliquee,
                    prix_menu_total, pret_materiel, utilisateur_id, menu_id
                ) VALUES (
                    :date_prestation, :heure_livraison, :adresse_livraison, :ville_livraison,
                    :distance_km, :prix_livraison, :nombre_personne, :remise_appliquee,
                    :prix_menu_total, :pret_materiel, :utilisateur_id, :menu_id
                )
            ");
            $stmtInsert->execute([
                'date_prestation' => $datePrestation,
                'heure_livraison' => $heureLivraison,
                'adresse_livraison' => $adresseLivraison,
                'ville_livraison' => $villeLivraison,
                'distance_km' => $distanceKm,
                'prix_livraison' => $prixLivraison,
                'nombre_personne' => $nbPersonnes,
                'remise_appliquee' => $remiseAppliquee,
                'prix_menu_total' => $prixMenuTotal,
                'pret_materiel' => $pretMateriel,
                'utilisateur_id' => $user['id'],
                'menu_id' => $menuId
            ]);

            $nouveauNumCommande = (int)$pdo->lastInsertId();

            $stmtStock = $pdo->prepare("UPDATE menu SET quantite_restante = quantite_restante - 1 WHERE menu_id = :id");
            $stmtStock->execute(['id' => $menuId]);

            $pdo->commit();

            // Enregistrement analytique dans MongoDB pour le tableau de bord de José
            $mongo = new MongoAnalytics();
            $mongo->enregistrerVente([
                'numero_commande' => $nouveauNumCommande,
                'menu_id' => $menuId,
                'menu_titre' => $menuChoisi['titre'],
                'date_prestation' => $datePrestation,
                'nombre_personne' => $nbPersonnes,
                'chiffre_affaires' => round($prixMenuTotal + $prixLivraison, 2),
                'ville' => $villeLivraison
            ]);
            $totalTtcMail = number_format($prixMenuTotal + $prixLivraison, 2, ',', ' ');
          envoyerEmailNotification(
              $user['email'],
           "Confirmation de votre commande #$nouveauNumCommande - Vite & Gourmand",
           "Bonjour {$user['prenom']},\n\nNous vous confirmons la prise en compte de votre commande #$nouveauNumCommande pour le $datePrestation à $heureLivraison.\nMenu : {$menuChoisi['titre']} ($nbPersonnes personnes)\nTotal TTC : $totalTtcMail €\n\nMerci de votre confiance,\nJulie & José"
);
            $succes = "Votre commande #$nouveauNumCommande a bien été enregistrée ! Un e-mail de confirmation vous a été envoyé.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $erreur = "Une erreur technique est survenue lors de l'enregistrement.";
        }
    }
}

require_once 'includes/header.php';
?>

<!-- =========================================================================
     4. FORMULAIRE DE COMMANDE & RÉCAPITULATIF FINANCIER EN TEMPS RÉEL
     ========================================================================= -->
<main id="contenu-principal" class="flex-grow-1 py-5">
  <div class="container">
    <h1 class="text-center text-bordeaux fw-bold mb-2">Finaliser votre commande</h1>
    <p class="text-center text-muted mb-5">Le tarif, la remise de 10 % et les frais de livraison se calculent automatiquement.</p>

    <?php if ($erreur): ?>
      <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if ($succes): ?>
      <div class="alert alert-success" role="alert">
        <?= htmlspecialchars($succes) ?> <a href="espace-client.php" class="fw-bold">Voir mes commandes</a>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Colonne gauche : Formulaire -->
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm p-4 bg-white">
          <form method="POST" action="commande.php">
            <?= champCsrf() ?>
            <h2 class="h5 fw-bold text-bordeaux border-bottom pb-2 mb-3">1. Votre menu et vos convives</h2>

            <div class="mb-3">
              <label for="select-menu" class="form-label fw-semibold">Menu choisi *</label>
              <select id="select-menu" name="menu_id" class="form-select" required>
                <?php $menuUrl = (int)($_GET['menu'] ?? 0); ?>
                <?php foreach ($menusDisponibles as $m): ?>
                  <option value="<?= (int)$m['menu_id'] ?>" <?= $menuUrl === (int)$m['menu_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['titre']) ?> — <?= number_format($m['prix_par_personne'], 2, ',', ' ') ?> €/pers. (Min. <?= (int)$m['nombre_personne_minimum'] ?> pers.)
                  </option>
                <?php endforeach; ?>
              </select>
              <div id="info-conditions-menu" class="form-text text-dark mt-2"></div>
            </div>

            <div class="mb-4">
              <label for="nb-personnes" class="form-label fw-semibold">Nombre de personnes *</label>
              <input type="number" id="nb-personnes" name="nb_personnes" class="form-control" required>
              <div id="aide-personnes" class="form-text"></div>
            </div>

            <h2 class="h5 fw-bold text-bordeaux border-bottom pb-2 mb-3">2. Date, heure et lieu de livraison</h2>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Client</label>
                <input type="text" class="form-control bg-light" readonly value="<?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Téléphone (GSM)</label>
                <input type="text" class="form-control bg-light" readonly value="<?= htmlspecialchars($user['telephone']) ?>">
              </div>
              <div class="col-md-6">
                <label for="date-prestation" class="form-label fw-semibold">Date de l'événement *</label>
                <input type="date" id="date-prestation" name="date_prestation" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label for="heure-livraison" class="form-label fw-semibold">Heure de livraison *</label>
                <input type="time" id="heure-livraison" name="heure_livraison" class="form-control" required value="12:00">
              </div>
            </div>

            <div class="mb-3">
              <label for="adresse-livraison" class="form-label fw-semibold">Adresse de livraison *</label>
              <input type="text" id="adresse-livraison" name="adresse_livraison" class="form-control" required value="<?= htmlspecialchars($user['adresse']) ?>">
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="ville-livraison" class="form-label fw-semibold">Ville *</label>
                <input type="text" id="ville-livraison" name="ville_livraison" class="form-control" required value="Bordeaux">
              </div>
              <div class="col-md-6">
                <label for="distance-km" class="form-label fw-semibold">Distance depuis Bordeaux (km)</label>
                <input type="number" id="distance-km" name="distance_km" class="form-control" min="0" step="1" value="0">
                <div class="form-text">Gratuit sur Bordeaux. Hors Bordeaux : 5 € + 0,59 €/km.</div>
              </div>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="pret-materiel" name="pret_materiel">
              <label class="form-check-label small" for="pret-materiel">
                Je souhaite bénéficier du <strong>prêt de matériel</strong> (restitution sous 10 jours ouvrés, caution de 600 € selon CGV).
              </label>
            </div>

            <button type="submit" class="btn btn-bordeaux w-100 fw-bold py-2 fs-5">Confirmer ma commande</button>
          </form>
        </div>
      </div>

      <!-- Colonne droite : Récapitulatif financier -->
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm p-4 bg-white sticky-top" style="top: 20px;">
          <h2 class="h5 fw-bold text-bordeaux border-bottom pb-2 mb-3">Récapitulatif du tarif</h2>
          <ul class="list-unstyled mb-3">
            <li class="d-flex justify-content-between mb-2">
              <span>Menu (<span id="recap-qte">0</span> pers. × <span id="recap-pu">0</span> €) :</span>
              <strong id="recap-sous-total">0,00 €</strong>
            </li>
            <li id="ligne-remise" class="d-flex justify-content-between mb-2 text-success d-none">
              <span>Remise quantité (-10 %) :</span>
              <strong id="recap-remise">- 0,00 €</strong>
            </li>
            <li class="d-flex justify-content-between mb-2">
              <span>Frais de livraison :</span>
              <strong id="recap-livraison">0,00 €</strong>
            </li>
          </ul>
          <hr>
          <div class="d-flex justify-content-between align-items-center fs-5 fw-bold text-bordeaux">
            <span>Total TTC à régler :</span>
            <span id="recap-total">0,00 €</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
  const catalogueMenus = <?= json_encode($menusPourJs, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require_once 'includes/footer.php'; ?>