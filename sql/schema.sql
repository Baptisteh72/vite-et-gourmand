--  ECF : VITE & GOURMAND (Traiteur événementiel à Bordeaux)
-- Explication des relations :
-- - Relations 1,N (Clés étrangères simples) :
--   * Un utilisateur possède un rôle (role_id)
--   * Un menu appartient à un thème (theme_id) et un régime (regime_id)
--   * Une commande est passée par un utilisateur et concerne un menu
-- - Relations N,N (Tables de liaison avec clés primaires composées) :
--   * menu_plat : relie les menus et les plats
--   * plat_allergene : relie les plats et leurs allergènes



-- Création de la base de données Vite & Gourmand


CREATE DATABASE IF NOT EXISTS vite_et_gourmand CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vite_et_gourmand;

-- 1. Table des rôles (Utilisateur, Employé, Administrateur)
CREATE TABLE role (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 2. Table des utilisateurs
CREATE TABLE utilisateur (
    utilisateur_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Stockera le hash sécurisé (password_hash)
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    adresse_postale VARCHAR(255) NOT NULL,
    ville VARCHAR(100) NOT NULL DEFAULT 'Bordeaux',
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    role_id INT NOT NULL,
    CONSTRAINT fk_utilisateur_role FOREIGN KEY (role_id) REFERENCES role(role_id)
) ENGINE=InnoDB;

-- 3. Table des thèmes (Noël, Pâques, Classique, Événement)
CREATE TABLE theme (
    theme_id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 4. Table des régimes alimentaires (Classique, Végétarien, Vegan)
CREATE TABLE regime (
    regime_id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 5. Table des menus
CREATE TABLE menu (
    menu_id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    conditions TEXT NOT NULL,
    nombre_personne_minimum INT NOT NULL,
    prix_par_personne DECIMAL(6, 2) NOT NULL,
    quantite_restante INT NOT NULL DEFAULT 10,
    theme_id INT NOT NULL,
    regime_id INT NOT NULL,
    CONSTRAINT fk_menu_theme FOREIGN KEY (theme_id) REFERENCES theme(theme_id),
    CONSTRAINT fk_menu_regime FOREIGN KEY (regime_id) REFERENCES regime(regime_id)
) ENGINE=InnoDB;

-- 6. Table des plats (Entrée, Plat, Dessert)
CREATE TABLE plat (
    plat_id INT AUTO_INCREMENT PRIMARY KEY,
    titre_plat VARCHAR(150) NOT NULL,
    categorie ENUM('Entrée', 'Plat', 'Dessert') NOT NULL,
    photo VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- 7. Table de liaison Menu <-> Plat (Relation N,N)
CREATE TABLE menu_plat (
    menu_id INT NOT NULL,
    plat_id INT NOT NULL,
    PRIMARY KEY (menu_id, plat_id),
    CONSTRAINT fk_mp_menu FOREIGN KEY (menu_id) REFERENCES menu(menu_id) ON DELETE CASCADE,
    CONSTRAINT fk_mp_plat FOREIGN KEY (plat_id) REFERENCES plat(plat_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Table des allergènes
CREATE TABLE allergene (
    allergene_id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 9. Table de liaison Plat <-> Allergène (Relation N,N)
CREATE TABLE plat_allergene (
    plat_id INT NOT NULL,
    allergene_id INT NOT NULL,
    PRIMARY KEY (plat_id, allergene_id),
    CONSTRAINT fk_pa_plat FOREIGN KEY (plat_id) REFERENCES plat(plat_id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_allergene FOREIGN KEY (allergene_id) REFERENCES allergene(allergene_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Table des commandes
CREATE TABLE commande (
    numero_commande INT AUTO_INCREMENT PRIMARY KEY,
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_prestation DATE NOT NULL,
    heure_livraison TIME NOT NULL,
    adresse_livraison VARCHAR(255) NOT NULL,
    ville_livraison VARCHAR(100) NOT NULL,
    distance_km DECIMAL(6, 2) NOT NULL DEFAULT 0,
    prix_livraison DECIMAL(6, 2) NOT NULL DEFAULT 0,
    nombre_personne INT NOT NULL,
    remise_appliquee BOOLEAN NOT NULL DEFAULT FALSE,
    prix_menu_total DECIMAL(8, 2) NOT NULL,
    pret_materiel BOOLEAN NOT NULL DEFAULT FALSE,
    restitution_materiel BOOLEAN NOT NULL DEFAULT FALSE,
    statut ENUM(
        'En attente',
        'Acceptée',
        'En préparation',
        'En cours de livraison',
        'Livré',
        'En attente du retour de matériel',
        'Terminée',
        'Annulée'
    ) NOT NULL DEFAULT 'En attente',
    utilisateur_id INT NOT NULL,
    menu_id INT NOT NULL,
    CONSTRAINT fk_commande_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(utilisateur_id),
    CONSTRAINT fk_commande_menu FOREIGN KEY (menu_id) REFERENCES menu(menu_id)
) ENGINE=InnoDB;

-- 11. Table des avis clients
CREATE TABLE avis (
    avis_id INT AUTO_INCREMENT PRIMARY KEY,
    note TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
    description TEXT NOT NULL,
    statut ENUM('en_attente', 'valide', 'refuse') NOT NULL DEFAULT 'en_attente',
    date_avis DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    utilisateur_id INT NOT NULL,
    commande_id INT NOT NULL UNIQUE,
    CONSTRAINT fk_avis_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(utilisateur_id),
    CONSTRAINT fk_avis_commande FOREIGN KEY (commande_id) REFERENCES commande(numero_commande)
) ENGINE=InnoDB;

-- 12. Table des horaires d'ouverture (modifiables par les employés)
CREATE TABLE horaire (
    horaire_id INT AUTO_INCREMENT PRIMARY KEY,
    jour VARCHAR(20) NOT NULL UNIQUE,
    heure_ouverture VARCHAR(10) NOT NULL,
    heure_fermeture VARCHAR(10) NOT NULL
) ENGINE=InnoDB;

-- 13. Table de suivi chronologique des statuts d'une commande
CREATE TABLE commande_historique (
    historique_id INT AUTO_INCREMENT PRIMARY KEY,
    numero_commande INT NOT NULL,
    statut VARCHAR(60) NOT NULL,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hist_commande FOREIGN KEY (numero_commande) REFERENCES commande(numero_commande) ON DELETE CASCADE
) ENGINE=InnoDB;