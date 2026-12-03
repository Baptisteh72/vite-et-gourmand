USE vite_et_gourmand;

-- 1. Rôles
INSERT INTO role (role_id, libelle) VALUES
(1, 'Administrateur'),
(2, 'Employé'),
(3, 'Utilisateur');

-- 2. Comptes utilisateurs de test (Mot de passe pour tous : MotDePasse123!)
INSERT INTO utilisateur (utilisateur_id, email, password, nom, prenom, telephone, adresse_postale, ville, role_id) VALUES
(1, 'jose.admin@vite-et-gourmand.fr', '$2y$10$PupgoxxsrdIelfdzl1eZZu6sMiYSJIAqDFyZrZNwsFP/Qyt7AbP6q/.og/at2.uheWG/igi', 'Gourmand', 'José', '0556000001', '24 Cours de l Intendance', 'Bordeaux', 1),
(2, 'claire.employe@vite-et-gourmand.fr', '$2y$10$PupgoxxsrdIelfdzl1eZZu6sMiYSJIAqDFyZrZNwsFP/Qyt7AbP6q/.og/at2.uheWG/igi', 'Martin', 'Claire', '0556000002', '24 Cours de l Intendance', 'Bordeaux', 2),
(3, 'camille.client@exemple.fr', '$2y$10$PupgoxxsrdIelfdzl1eZZu6sMiYSJIAqDFyZrZNwsFP/Qyt7AbP6q/.og/at2.uheWG/igi', 'Dupont', 'Camille', '0612345678', '10 Place de la Bourse', 'Bordeaux', 3);

-- 3. Horaires d'ouverture (7j/7 comme exigé)
INSERT INTO horaire (jour, heure_ouverture, heure_fermeture) VALUES
('Lundi', '09h00', '19h00'),
('Mardi', '09h00', '19h00'),
('Mercredi', '09h00', '19h00'),
('Jeudi', '09h00', '19h00'),
('Vendredi', '09h00', '19h00'),
('Samedi', '09h00', '20h00'),
('Dimanche', '10h00', '16h00');

-- 4. Thèmes et Régimes
INSERT INTO theme (theme_id, libelle) VALUES (1, 'Noël'), (2, 'Pâques'), (3, 'Classique'), (4, 'Événement');
INSERT INTO regime (regime_id, libelle) VALUES (1, 'Classique'), (2, 'Végétarien'), (3, 'Vegan');

-- 5. Allergènes
INSERT INTO allergene (allergene_id, libelle) VALUES
(1, 'Gluten'), (2, 'Lait'), (3, 'Œufs'), (4, 'Fruits à coque'), (5, 'Sésame'), (6, 'Sulfites');

-- 6. Menus
INSERT INTO menu (menu_id, titre, description, conditions, nombre_personne_minimum, prix_par_personne, quantite_restante, theme_id, regime_id) VALUES
(1, 'Menu Féerie de Noël', 'Un repas festif traditionnel élaboré avec des produits du Sud-Ouest.', 'Commande obligatoire 7 jours avant minimum. Conservation au frais.', 6, 45.00, 12, 1, 1),
(2, 'Menu Printemps de Pâques', 'Célébrez Pâques en famille autour d un menu printanier raffiné.', 'Commande au moins 5 jours à l avance.', 4, 38.00, 8, 2, 1),
(3, 'Menu Jardin Bordelais', 'Une déclinaison gourmande mettant à l honneur les légumes de Gironde.', 'Commande au moins 48h à l avance.', 4, 29.00, 15, 3, 2),
(4, 'Menu Réception 100% Végétal', 'Un menu 100% vegan créatif et savoureux pour vos événements.', 'Commande au moins 72h à l avance.', 8, 32.00, 10, 4, 3);

-- 7. Plats
INSERT INTO plat (plat_id, titre_plat, categorie) VALUES
(1, 'Foie gras de canard mi-cuit maison et chutney de figues', 'Entrée'),
(2, 'Chapon fermier rôti aux marrons et gratin dauphinois', 'Plat'),
(3, 'Bûche glacée chocolat noir et éclats de noisettes', 'Dessert'),
(4, 'Velouté de butternut rôti et éclats de châtaignes', 'Entrée'),
(5, 'Risotto crémeux aux cèpes de Bordeaux', 'Plat'),
(6, 'Tarte fine aux pommes caramélisées', 'Dessert');

-- 8. Association Menus <-> Plats
INSERT INTO menu_plat (menu_id, plat_id) VALUES
(1, 1), (1, 2), (1, 3),
(3, 4), (3, 5), (3, 6);

-- 9. Association Plats <-> Allergènes
INSERT INTO plat_allergene (plat_id, allergene_id) VALUES
(1, 1), (1, 6),
(2, 2),
(3, 2), (3, 4),
(5, 2);

-- 10. Commandes & Avis validés pour l'accueil
INSERT INTO commande (numero_commande, date_prestation, heure_livraison, adresse_livraison, ville_livraison, nombre_personne, prix_menu_total, statut, utilisateur_id, menu_id) VALUES
(1, '2026-11-15', '12:30:00', '10 Place de la Bourse', 'Bordeaux', 6, 270.00, 'Terminée', 3, 1);

INSERT INTO avis (note, description, statut, utilisateur_id, commande_id) VALUES
(5, 'Un menu de Noël exceptionnel ! Livraison ponctuelle sur Bordeaux et plats délicieux.', 'valide', 3, 1);