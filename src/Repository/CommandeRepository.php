<?php

// =========================================================================
// REPOSITORY : GESTION DES OPÉRATIONS SQL SUR LES COMMANDES
// =========================================================================
class CommandeRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // =====================================================================
    // 1. ENREGISTREMENT TRANSACTIONNEL D'UNE COMMANDE, HISTORIQUE & STOCK
    // =====================================================================
    public function creerCommande(array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmtInsert = $this->pdo->prepare("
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
            $stmtInsert->execute($data);
            $numeroCommande = (int)$this->pdo->lastInsertId();

            // Trace initiale dans l'historique chronologique des statuts
            $stmtHist = $this->pdo->prepare("
                INSERT INTO commande_historique (numero_commande, statut)
                VALUES (:id, 'En attente')
            ");
            $stmtHist->execute(['id' => $numeroCommande]);

            // Décrémentation du stock disponible pour le menu commandé
            $stmtStock = $this->pdo->prepare("
                UPDATE menu SET quantite_restante = quantite_restante - 1 WHERE menu_id = :id
            ");
            $stmtStock->execute(['id' => $data['menu_id']]);

            $this->pdo->commit();
            return $numeroCommande;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
     // =====================================================================
    // 2. RÉCUPÉRATION DES COMMANDES D'UN CLIENT (ESPACE CLIENT)
    // =====================================================================
    public function findByUtilisateur(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT c.*, m.titre AS menu_titre, a.avis_id
            FROM commande c
            JOIN menu m ON c.menu_id = m.menu_id
            LEFT JOIN avis a ON c.numero_commande = a.commande_id
            WHERE c.utilisateur_id = :uid
            ORDER BY c.date_commande DESC
        ");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    // =====================================================================
    // 3. ANNULATION D'UNE COMMANDE PAR LE CLIENT (SI STATUT 'En attente')
    // =====================================================================
    public function annulerParClient(int $commandeId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE commande SET statut = 'Annulée'
            WHERE numero_commande = :id AND utilisateur_id = :uid AND statut = 'En attente'
        ");
        $stmt->execute(['id' => $commandeId, 'uid' => $userId]);

        if ($stmt->rowCount() > 0) {
            $stmtHist = $this->pdo->prepare("INSERT INTO commande_historique (numero_commande, statut) VALUES (:id, 'Annulée')");
            $stmtHist->execute(['id' => $commandeId]);
            return true;
        }
        return false;
    }

    // =====================================================================
    // 4. FILTRAGE & GESTION DES COMMANDES (ESPACE EMPLOYÉ)
    // =====================================================================
    public function findAllWithFilters(?string $statut, ?string $client): array
    {
        $sql = "SELECT c.*, u.prenom, u.nom, u.email, u.telephone, m.titre AS menu_titre
                FROM commande c
                JOIN utilisateur u ON c.utilisateur_id = u.utilisateur_id
                JOIN menu m ON c.menu_id = m.menu_id
                WHERE 1=1";
        $params = [];

        if (!empty($statut)) {
            $sql .= " AND c.statut = :statut";
            $params['statut'] = $statut;
        }
        if (!empty($client)) {
            $sql .= " AND (u.nom LIKE :client OR u.prenom LIKE :client OR u.email LIKE :client)";
            $params['client'] = "%$client%";
        }
        $sql .= " ORDER BY c.date_commande DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatut(int $commandeId, string $statut): ?array
    {
        $stmt = $this->pdo->prepare("UPDATE commande SET statut = :statut WHERE numero_commande = :id");
        $stmt->execute(['statut' => $statut, 'id' => $commandeId]);

        $stmtHist = $this->pdo->prepare("INSERT INTO commande_historique (numero_commande, statut) VALUES (:id, :statut)");
        $stmtHist->execute(['id' => $commandeId, 'statut' => $statut]);

        $stmtClient = $this->pdo->prepare("
            SELECT u.email, u.prenom
            FROM commande c
            JOIN utilisateur u ON c.utilisateur_id = u.utilisateur_id
            WHERE c.numero_commande = :id
        ");
        $stmtClient->execute(['id' => $commandeId]);
        $client = $stmtClient->fetch();
        return $client ?: null;
    }

    // =====================================================================
    // 5. STATISTIQUES FINANCIÈRES DE SECOURS (SI MONGODB INDISPONIBLE)
    // =====================================================================
    public function getStatsMenusSql(?string $dateDebut, ?string $dateFin): array
    {
        $sql = "SELECT m.titre, COUNT(c.numero_commande) AS nb_commandes, COALESCE(SUM(c.prix_menu_total + c.prix_livraison), 0) AS ca_menu
                FROM menu m
                LEFT JOIN commande c ON m.menu_id = c.menu_id AND c.statut != 'Annulée'
                WHERE 1=1";
        $params = [];

        if (!empty($dateDebut)) {
            $sql .= " AND c.date_prestation >= :debut";
            $params['debut'] = $dateDebut;
        }
        if (!empty($dateFin)) {
            $sql .= " AND c.date_prestation <= :fin";
            $params['fin'] = $dateFin;
        }
        $sql .= " GROUP BY m.menu_id, m.titre";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}