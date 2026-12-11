<?php

// =========================================================================
// REPOSITORY : GESTION DES OPÉRATIONS SQL SUR LES UTILISATEURS & RÔLES
// =========================================================================
class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // =====================================================================
    // 1. RECHERCHE D'UN UTILISATEUR PAR ADRESSE E-MAIL
    // =====================================================================
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM utilisateur WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    // =====================================================================
    // 2. CRÉATION D'UN COMPTE CLIENT (ROLE_ID = 3)
    // =====================================================================
    public function createClient(array $data): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO utilisateur (email, password, nom, prenom, telephone, adresse_postale, role_id)
            VALUES (:email, :password, :nom, :prenom, :telephone, :adresse, 3)
        ");
        $stmt->execute($data);
    }

    // =====================================================================
    // 3. CRÉATION & GESTION DES COMPTES EMPLOYÉS (ROLE_ID = 2)
    // =====================================================================
    public function createEmploye(string $email, string $hash, string $nom, string $prenom): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO utilisateur (email, password, nom, prenom, telephone, adresse_postale, role_id)
            VALUES (:email, :password, :nom, :prenom, '0556000000', '24 Cours de l Intendance, Bordeaux', 2)
        ");
        $stmt->execute([
            'email' => $email,
            'password' => $hash,
            'nom' => $nom,
            'prenom' => $prenom
        ]);
    }

    public function findAllEmployes(): array
    {
        return $this->pdo->query("SELECT * FROM utilisateur WHERE role_id = 2 ORDER BY utilisateur_id ASC")->fetchAll();
    }

    public function toggleEmployeStatus(int $employeId): void
    {
        $stmt = $this->pdo->prepare("UPDATE utilisateur SET actif = NOT actif WHERE utilisateur_id = :id AND role_id = 2");
        $stmt->execute(['id' => $employeId]);
    }

    // =====================================================================
    // 4. MISE À JOUR DES INFORMATIONS PERSONNELLES D'UN UTILISATEUR
    // =====================================================================
    public function updateProfil(int $userId, string $nom, string $prenom, string $telephone, string $adresse): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE utilisateur 
            SET nom = :nom, prenom = :prenom, telephone = :tel, adresse_postale = :adr 
            WHERE utilisateur_id = :uid
        ");
        $stmt->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'tel' => $telephone,
            'adr' => $adresse,
            'uid' => $userId
        ]);
    }
}