<?php

// =========================================================================
// CONTRÔLEUR : GESTION DES ESPACES MÉTIERS (CLIENT, EMPLOYÉ, ADMINISTRATEUR)
// =========================================================================
class EspaceController
{
    private PDO $pdo;
    private UserRepository $userRepo;
    private CommandeRepository $commandeRepo;
    private AvisRepository $avisRepo;

    public function __construct(PDO $pdo, UserRepository $userRepo, CommandeRepository $commandeRepo, AvisRepository $avisRepo)
    {
        $this->pdo = $pdo;
        $this->userRepo = $userRepo;
        $this->commandeRepo = $commandeRepo;
        $this->avisRepo = $avisRepo;
    }

    // =====================================================================
    // 1. ESPACE CLIENT (ROLE_ID = 3)
    // =====================================================================
    public function client(): void
    {
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role_id'] != 3) {
            header('Location: connexion.php');
            exit;
        }

        $userId = $_SESSION['utilisateur']['id'];
        $message = "";

        // Mise à jour du profil client
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maj_profil'])) {
            verifierCsrfToken();
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $telephone = trim($_POST['telephone'] ?? '');
            $adresse = trim($_POST['adresse'] ?? '');

            if ($nom && $prenom && $telephone && $adresse) {
                $this->userRepo->updateProfil($userId, $nom, $prenom, $telephone, $adresse);
                $_SESSION['utilisateur']['nom'] = $nom;
                $_SESSION['utilisateur']['prenom'] = $prenom;
                $_SESSION['utilisateur']['telephone'] = $telephone;
                $_SESSION['utilisateur']['adresse'] = $adresse;
                $message = "Vos informations personnelles ont bien été mises à jour.";
            }
        }

        // Annulation d'une commande en attente + synchronisation MongoDB
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler_commande_id'])) {
            verifierCsrfToken();
            $cmdId = (int)$_POST['annuler_commande_id'];
            if ($this->commandeRepo->annulerParClient($cmdId, $userId)) {
                $mongo = new MongoAnalytics();
                $mongo->supprimerVente($cmdId);
                $message = "Votre commande #$cmdId a bien été annulée.";
            }
        }

        // Dépôt d'un avis client (anti-doublon)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['avis_commande_id'])) {
            verifierCsrfToken();
            $cmdId = (int)$_POST['avis_commande_id'];
            $note = max(1, min(5, (int)$_POST['note']));
            $description = trim($_POST['description'] ?? '');

            if (!empty($description) && !$this->avisRepo->existsForCommande($cmdId)) {
                $this->avisRepo->create($note, $description, $userId, $cmdId);
                $message = "Merci ! Votre avis a été envoyé et sera publié après validation par notre équipe.";
            }
        }

        $mesCommandes = $this->commandeRepo->findByUtilisateur($userId);
        $pageTitle = "Mon Espace Client - Vite & Gourmand";
        require __DIR__ . '/../../views/espace-client.php';
    }

    // =====================================================================
    // 2. ESPACE EMPLOYÉ (ROLE_ID = 1 OU 2)
    // =====================================================================
    public function employe(): void
    {
        if (!isset($_SESSION['utilisateur']) || !in_array($_SESSION['utilisateur']['role_id'], [1, 2])) {
            header('Location: connexion.php');
            exit;
        }

        $alerte = "";
        $erreur = "";

        // Mise à jour du statut de commande
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commande_id'], $_POST['nouveau_statut'])) {
            verifierCsrfToken();
            $cmdId = (int)$_POST['commande_id'];
            $statut = $_POST['nouveau_statut'];

            if ($statut === 'Annulée') {
                $erreur = "Pour annuler une commande, cliquez sur le bouton « Annuler » après avoir contacté le client.";
            } else {
                $clientInfo = $this->commandeRepo->updateStatut($cmdId, $statut);
                if ($statut === 'En attente du retour de matériel') {
                    if ($clientInfo) {
                        envoyerEmailNotification(
                            $clientInfo['email'],
                            "Restitution de matériel - Commande #$cmdId",
                            "Bonjour {$clientInfo['prenom']},\n\nVotre prestation #$cmdId est terminée. Merci de reprendre contact avec nous pour restituer le matériel prêté sous 10 jours ouvrés.\nConformément à nos CGV, passé ce délai, une indemnité forfaitaire de 600,00 € sera facturée.\n\nCordialement,\nL'équipe Vite & Gourmand"
                        );
                    }
                    $alerte = "Statut mis à jour ! Notification e-mail envoyée au client (restitution sous 10 jours ouvrés / pénalité 600 €).";
                } elseif ($statut === 'Terminée') {
                    if ($clientInfo) {
                        envoyerEmailNotification(
                            $clientInfo['email'],
                            "Donnez votre avis sur votre commande #$cmdId !",
                            "Bonjour {$clientInfo['prenom']},\n\nVotre commande #$cmdId est désormais clôturée. Connectez-vous à votre espace client pour noter votre prestation (de 1 à 5) et nous laisser un commentaire !\n\nMerci,\nJulie & José"
                        );
                    }
                    $alerte = "Commande #$cmdId clôturée ! Le client est notifié par e-mail pour déposer son avis.";
                } else {
                    $alerte = "Le statut de la commande #$cmdId est passé à « $statut ».";
                }
            }
        }

        // Annulation encadrée (contact + motif + suppression MongoDB)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler_cmd_employe'])) {
            verifierCsrfToken();
            $cmdId = (int)$_POST['annuler_cmd_id'];
            $modeContact = trim($_POST['mode_contact'] ?? '');
            $motif = trim($_POST['motif_annulation'] ?? '');

            if (empty($modeContact) || empty($motif)) {
                $erreur = "Vous devez obligatoirement préciser le mode de contact client (GSM ou Mail) et le motif d'annulation.";
            } else {
                $this->commandeRepo->updateStatut($cmdId, 'Annulée');
                $mongo = new MongoAnalytics();
                $mongo->supprimerVente($cmdId);
                $alerte = "Commande #$cmdId annulée (Client contacté par $modeContact — Motif : $motif).";
            }
        }

        // Modération des avis clients
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['avis_id'], $_POST['decision_avis'])) {
            verifierCsrfToken();
            $avisId = (int)$_POST['avis_id'];
            $decision = $_POST['decision_avis'] === 'valider' ? 'valide' : 'refuse';
            $this->avisRepo->moderer($avisId, $decision);
            $alerte = "L'avis #$avisId a été marqué comme « $decision ».";
        }

        // Modification d'un menu (prix, stock, conditions)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maj_menu_id'])) {
            verifierCsrfToken();
            $mId = (int)$_POST['maj_menu_id'];
            $prix = (float)$_POST['prix_par_personne'];
            $stock = (int)$_POST['quantite_restante'];
            $conditions = trim($_POST['conditions'] ?? '');

            if ($prix > 0 && $stock >= 0 && !empty($conditions)) {
                $stmtM = $this->pdo->prepare("UPDATE menu SET prix_par_personne = :prix, quantite_restante = :stock, conditions = :cond WHERE menu_id = :id");
                $stmtM->execute(['prix' => $prix, 'stock' => $stock, 'cond' => $conditions, 'id' => $mId]);
                $alerte = "Le menu #$mId a bien été mis à jour.";
            } else {
                $erreur = "Veuillez saisir un tarif positif, un stock valide et des conditions non vides.";
            }
        }

        // Modification des horaires
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maj_horaire_id'])) {
            verifierCsrfToken();
            $hId = (int)$_POST['maj_horaire_id'];
            $ouv = trim($_POST['heure_ouverture'] ?? '');
            $ferm = trim($_POST['heure_fermeture'] ?? '');

            if ($ouv && $ferm) {
                $stmtH = $this->pdo->prepare("UPDATE horaire SET heure_ouverture = :ouv, heure_fermeture = :ferm WHERE horaire_id = :id");
                $stmtH->execute(['ouv' => $ouv, 'ferm' => $ferm, 'id' => $hId]);
                $alerte = "Les horaires ont bien été mis à jour dans le pied de page.";
            }
        }

        $filtreStatut = trim($_GET['filtre_statut'] ?? '');
        $filtreClient = trim($_GET['filtre_client'] ?? '');
        $commandes = $this->commandeRepo->findAllWithFilters($filtreStatut, $filtreClient);
        $avisAttente = $this->avisRepo->findEnAttente();
        $menusCatalogue = $this->pdo->query("SELECT * FROM menu ORDER BY menu_id ASC")->fetchAll();
        $horaires = $this->pdo->query("SELECT * FROM horaire ORDER BY horaire_id ASC")->fetchAll();
        $statutsSansAnnulee = ['En attente', 'Acceptée', 'En préparation', 'En cours de livraison', 'Livré', 'En attente du retour de matériel', 'Terminée'];

        $pageTitle = "Espace Employé - Vite & Gourmand";
        require __DIR__ . '/../../views/espace-employe.php';
    }
     // =====================================================================
    // 3. ESPACE ADMINISTRATEUR (ROLE_ID = 1)
    // =====================================================================
    public function admin(): void
    {
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role_id'] != 1) {
            header('Location: connexion.php');
            exit;
        }

        $alerte = "";
        $erreur = "";

        // Création d'un compte Employé
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_employe'])) {
            verifierCsrfToken();
            $email = trim($_POST['email'] ?? '');
            $prenom = trim($_POST['prenom'] ?? 'Employé');
            $nom = trim($_POST['nom'] ?? 'Vite & Gourmand');
            $password = $_POST['password'] ?? '';

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = "Adresse e-mail invalide.";
            } elseif (!estMotDePasseValide($password)) {
                $erreur = "Le mot de passe employé doit contenir 10 caractères minimum (majuscule, minuscule, chiffre, spécial).";
            } elseif ($this->userRepo->findByEmail($email)) {
                $erreur = "Un compte existe déjà avec cette adresse e-mail.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $this->userRepo->createEmploye($email, $hash, $nom, $prenom);
                envoyerEmailNotification(
                    $email,
                    "Création de votre compte Employé - Vite & Gourmand",
                    "Bonjour $prenom,\n\nUn compte Employé vient d'être créé pour vous sur l'application Vite & Gourmand avec l'identifiant : $email.\nPour des raisons de sécurité, votre mot de passe n'est pas communiqué dans ce mail : merci de vous rapprocher de José (Administrateur) pour l'obtenir.\n\nCordialement,\nL'administration"
                );
                $alerte = "Compte employé créé pour $email (notification envoyée sans le mot de passe).";
            }
        }

        // Activation / désactivation d'un compte Employé
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_employe_id'])) {
            verifierCsrfToken();
            $this->userRepo->toggleEmployeStatus((int)$_POST['toggle_employe_id']);
            $alerte = "Statut du compte employé mis à jour.";
        }

        $employes = $this->userRepo->findAllEmployes();
        $listeMenus = $this->pdo->query("SELECT menu_id, titre FROM menu ORDER BY titre ASC")->fetchAll();
        $filtreMenu = trim($_GET['filtre_menu'] ?? '');
        $dateDebut = trim($_GET['date_debut'] ?? '');
        $dateFin = trim($_GET['date_fin'] ?? '');

        $mongo = new MongoAnalytics();
        $statsMenus = $mongo->getStatistiquesParMenu($dateDebut ?: null, $dateFin ?: null);
        if (empty($statsMenus)) {
            $statsMenus = $this->commandeRepo->getStatsMenusSql($dateDebut ?: null, $dateFin ?: null);
        }
        if ($filtreMenu !== '') {
            $statsMenus = array_values(array_filter($statsMenus, fn($s) => $s['titre'] === $filtreMenu));
        }

        $totalCommandes = array_sum(array_column($statsMenus, 'nb_commandes'));
        $caGlobal = array_sum(array_column($statsMenus, 'ca_menu'));

        $pageTitle = "Administration - Vite & Gourmand";
        require __DIR__ . '/../../views/espace-admin.php';
    }
}
