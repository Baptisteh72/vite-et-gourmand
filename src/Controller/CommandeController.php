<?php

// =========================================================================
// CONTRÔLEUR : GESTION DU TUNNEL DE COMMANDE CLIENT
// =========================================================================
class CommandeController
{
    private MenuRepository $menuRepo;
    private CommandeRepository $commandeRepo;
    private TarifService $tarifService;

    public function __construct(MenuRepository $menuRepo, CommandeRepository $commandeRepo, TarifService $tarifService)
    {
        $this->menuRepo = $menuRepo;
        $this->commandeRepo = $commandeRepo;
        $this->tarifService = $tarifService;
    }

    // =====================================================================
    // 1. TRAITEMENT DU FORMULAIRE POST & AFFICHAGE DE LA VUE DE COMMANDE
    // =====================================================================
    public function handle(): void
    {
        // Contrôle d'accès : redirige vers la connexion si non authentifié
        if (!isset($_SESSION['utilisateur'])) {
            header('Location: connexion.php');
            exit;
        }

        $user = $_SESSION['utilisateur'];
        $menusDisponibles = $this->menuRepo->findByFilters(null, null, null, null, null, true);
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
            $distanceKm = (float)($_POST['distance_km'] ?? 0);
            $pretMateriel = isset($_POST['pret_materiel']) ? 1 : 0;

            $menuChoisi = $this->menuRepo->findById($menuId);

            if (!$menuChoisi) {
                $erreur = "Le menu sélectionné n'existe pas.";
            } elseif ($menuChoisi['quantite_restante'] <= 0) {
                $erreur = "Ce menu n'est malheureusement plus en stock.";
            } elseif ($nbPersonnes < $menuChoisi['nombre_personne_minimum']) {
                $erreur = "Ce menu nécessite un minimum de " . $menuChoisi['nombre_personne_minimum'] . " personnes.";
            } elseif (empty($datePrestation) || empty($heureLivraison) || empty($adresseLivraison) || empty($villeLivraison)) {
                $erreur = "Veuillez remplir tous les champs de date et d'adresse de livraison.";
            } else {
                // Calcul métier sécurisé côté serveur
                $calcul = $this->tarifService->calculerCommande(
                    $nbPersonnes,
                    (int)$menuChoisi['nombre_personne_minimum'],
                    (float)$menuChoisi['prix_par_personne'],
                    $villeLivraison,
                    $distanceKm
                );

                try {
                    // Enregistrement SQL transactionnel
                    $nouveauNum = $this->commandeRepo->creerCommande([
                        'date_prestation' => $datePrestation,
                        'heure_livraison' => $heureLivraison,
                        'adresse_livraison' => $adresseLivraison,
                        'ville_livraison' => $villeLivraison,
                        'distance_km' => $calcul['distance_km'],
                        'prix_livraison' => $calcul['prix_livraison'],
                        'nombre_personne' => $nbPersonnes,
                        'remise_appliquee' => $calcul['remise_appliquee'],
                        'prix_menu_total' => $calcul['prix_menu_total'],
                        'pret_materiel' => $pretMateriel,
                        'utilisateur_id' => $user['id'],
                        'menu_id' => $menuId
                    ]);

                    // Synchronisation analytique NoSQL (MongoDB)
                    $mongo = new MongoAnalytics();
                    $mongo->enregistrerVente([
                        'numero_commande' => $nouveauNum,
                        'menu_id' => $menuId,
                        'menu_titre' => $menuChoisi['titre'],
                        'date_prestation' => $datePrestation,
                        'nombre_personne' => $nbPersonnes,
                        'chiffre_affaires' => $calcul['total_ttc'],
                        'ville' => $villeLivraison
                    ]);

                    // Notification e-mail de confirmation au client
                    $totalTtcMail = number_format($calcul['total_ttc'], 2, ',', ' ');
                    envoyerEmailNotification(
                        $user['email'],
                        "Confirmation de votre commande #$nouveauNum - Vite & Gourmand",
                        "Bonjour {$user['prenom']},\n\nNous vous confirmons la prise en compte de votre commande #$nouveauNum pour le $datePrestation à $heureLivraison.\nMenu : {$menuChoisi['titre']} ($nbPersonnes personnes)\nTotal TTC : $totalTtcMail €\n\nMerci de votre confiance,\nJulie & José"
                    );
                    $succes = "Votre commande #$nouveauNum a bien été enregistrée ! Un e-mail de confirmation vous a été envoyé.";
                } catch (Exception $e) {
                    $erreur = "Une erreur technique est survenue lors de l'enregistrement.";
                }
            }
        }

        $pageTitle = "Passer une commande - Vite & Gourmand";
        $extraScript = "js/commande.js?v=2";
        require __DIR__ . '/../../views/commande.php';
    }
}