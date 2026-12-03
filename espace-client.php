<?php
require_once 'config/database.php';
session_start();

// Sécurité : réservé aux clients connectés (role_id = 3)
if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role_id'] != 3) {
    header('Location: connexion.php');
    exit;
}

$userId = $_SESSION['utilisateur']['id'];
$message = "";

// Action 1 : Annulation d'une commande (tant qu'elle est "En attente")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler_commande_id'])) {
    $cmdId = (int)$_POST['annuler_commande_id'];
    $stmt = $pdo->prepare("UPDATE commande SET statut = 'Annulée' WHERE numero_commande = :id AND utilisateur_id = :uid AND statut = 'En attente'");
    $stmt->execute(['id' => $cmdId, 'uid' => $userId]);
    $message = "Votre commande #$cmdId a bien été annulée.";
}

// Action 2 : Dépôt d'un avis (uniquement si commande "Terminée")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['avis_commande_id'])) {
    $cmdId = (int)$_POST['avis_commande_id'];
    $note = max(1, min(5, (int)$_POST['note']));
    $description = trim($_POST['description'] ?? '');

    if (!empty($description)) {
        $stmtAvis = $pdo->prepare("
            INSERT INTO avis (note, description, statut, utilisateur_id, commande_id)
            VALUES (:note, :desc, 'en_attente', :uid, :cid)
        ");
        $stmtAvis->execute([
            'note' => $note,
            'desc' => $description,
            'uid' => $userId,
            'cid' => $cmdId
        ]);
        $message = "Merci ! Votre avis a été envoyé et sera publié après validation par notre équipe.";
    }
}

// Récupération des commandes du client avec jointure sur menu et avis
$stmt = $pdo->prepare("
    SELECT c.*, m.titre AS menu_titre, a.avis_id
    FROM commande c
    JOIN menu m ON c.menu_id = m.menu_id
    LEFT JOIN avis a ON c.numero_commande = a.commande_id
    WHERE c.utilisateur_id = :uid
    ORDER BY c.date_commande DESC
");
$stmt->execute(['uid' => $userId]);
$mesCommandes = $stmt->fetchAll();

$pageTitle = "Mon Espace Client - Vite & Gourmand";
require_once 'includes/header.php';
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h1 class="h2 text-bordeaux fw-bold mb-0">Bonjour <?= htmlspecialchars($_SESSION['utilisateur']['prenom']) ?></h1>
      <a href="menus.php" class="btn btn-bordeaux fw-semibold">Passer une nouvelle commande</a>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success" role="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm p-4 bg-white">
      <h2 class="h5 fw-bold text-bordeaux mb-4">Historique et suivi de mes commandes</h2>
      
      <?php if (empty($mesCommandes)): ?>
        <p class="text-muted">Vous n'avez pas encore passé de commande. <a href="menus.php">Découvrez nos menus !</a></p>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($mesCommandes as $cmd): ?>
            <?php $totalTtc = $cmd['prix_menu_total'] + $cmd['prix_livraison']; ?>
            <div class="col-md-6">
              <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold">Commande #<?= $cmd['numero_commande'] ?></span>
                    <span class="badge <?= $cmd['statut'] === 'Terminée' ? 'bg-success' : ($cmd['statut'] === 'Annulée' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                      <?= htmlspecialchars($cmd['statut']) ?>
                    </span>
                  </div>
                  <p class="mb-1"><strong>Menu :</strong> <?= htmlspecialchars($cmd['menu_titre']) ?></p>
                  <p class="mb-1 small text-muted">
                    <strong>Prestation :</strong> le <?= date('d/m/Y', strtotime($cmd['date_prestation'])) ?> à <?= substr($cmd['heure_livraison'], 0, 5) ?><br>
                    <strong>Convives :</strong> <?= (int)$cmd['nombre_personne'] ?> pers. — <strong>Total TTC :</strong> <?= number_format($totalTtc, 2, ',', ' ') ?> €
                  </p>
                </div>

                <div class="mt-3 pt-2 border-top">
                  <?php if ($cmd['statut'] === 'En attente'): ?>
                    <form method="POST" onsubmit="return confirm('Confirmer l\'annulation de cette commande ?');">
                      <input type="hidden" name="annuler_commande_id" value="<?= $cmd['numero_commande'] ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm">Annuler la commande</button>
                    </form>
                  <?php elseif ($cmd['statut'] === 'Terminée' && !$cmd['avis_id']): ?>
                    <form method="POST" class="mt-2">
                      <input type="hidden" name="avis_commande_id" value="<?= $cmd['numero_commande'] ?>">
                      <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text">Note</span>
                        <select name="note" class="form-select">
                          <option value="5">5 / 5 ★</option>
                          <option value="4">4 / 5 ★</option>
                          <option value="3">3 / 5 ★</option>
                          <option value="2">2 / 5 ★</option>
                          <option value="1">1 / 5 ★</option>
                        </select>
                      </div>
                      <textarea name="description" class="form-control form-control-sm mb-2" rows="2" required placeholder="Votre avis sur la prestation..."></textarea>
                      <button type="submit" class="btn btn-bordeaux btn-sm w-100">Publier mon avis</button>
                    </form>
                  <?php elseif ($cmd['avis_id']): ?>
                    <span class="text-success small fw-semibold">✅ Avis enregistré</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>