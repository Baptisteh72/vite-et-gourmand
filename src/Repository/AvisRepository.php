<?php

// =========================================================================
// REPOSITORY : GESTION DES OPÉRATIONS SQL SUR LES AVIS CLIENTS
// =========================================================================
class AvisRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // =====================================================================
    // 1. RÉCUPÉRATION DES AVIS VALIDÉS POUR L'ACCUEIL (RGPD : NOM MASQUÉ)
    // =====================================================================
    public function findValidesPourAccueil(): array
    {
        $stmt = $this->pdo->query("
            SELECT a.note, a.description, u.prenom, LEFT(u.nom, 1) AS initiale
            FROM avis a
            JOIN utilisateur u ON a.utilisateur_id = u.utilisateur_id
            WHERE a.statut = 'valide'
            ORDER BY a.date_avis DESC
        ");
        return $stmt->fetchAll();
    }

    // =====================================================================
    // 2. DÉPÔT D'UN NOUVEL AVIS CLIENT (AVEC VÉRIFICATION ANTI-DOUBLON)
    // =====================================================================
    public function existsForCommande(int $commandeId): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM avis WHERE commande_id = :cid");
        $stmt->execute(['cid' => $commandeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(int $note, string $description, int $userId, int $commandeId): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO avis (note, description, statut, utilisateur_id, commande_id)
            VALUES (:note, :desc, 'en_attente', :uid, :cid)
        ");
        $stmt->execute([
            'note' => $note,
            'desc' => $description,
            'uid' => $userId,
            'cid' => $commandeId
        ]);
    }

    // =====================================================================
    // 3. MODÉRATION DES AVIS EN ATTENTE (ESPACE EMPLOYÉ)
    // =====================================================================
    public function findEnAttente(): array
    {
        return $this->pdo->query("
            SELECT a.*, u.prenom, u.nom
            FROM avis a
            JOIN utilisateur u ON a.utilisateur_id = u.utilisateur_id
            WHERE a.statut = 'en_attente'
            ORDER BY a.date_avis ASC
        ")->fetchAll();
    }

    public function moderer(int $avisId, string $statut): void
    {
        $stmt = $this->pdo->prepare("UPDATE avis SET statut = :statut WHERE avis_id = :id");
        $stmt->execute(['statut' => $statut, 'id' => $avisId]);
    }
}