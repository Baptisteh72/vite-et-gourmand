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
}