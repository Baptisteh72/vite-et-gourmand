USE vite_et_gourmand;

-- =========================================================================
-- 1. INSERTION DES 3 RÔLES APPLICATIFS
-- =========================================================================
INSERT INTO role (role_id, libelle) VALUES
(1, 'Administrateur'),
(2, 'Employé'),
(3, 'Utilisateur');

-- =========================================================================
-- 2. COMPTES DE TEST (Mot de passe commun : MotDePasse123!)
-- =========================================================================
INSERT INTO utilisateur (utilisateur_id, email, password, nom, prenom, telephone, adresse_postale, ville, role_id) VALUES
(1, 'jose.admin@vite-et-gourmand.fr', '$2y$10$wK8nQ3Z8yL5v9J1pX7rB2eH4mC6tD0fG2sA9kL8qW3eR5tY7uI9oP', 'Gourmand', 'José', '0556000001', '24 Cours de l Intendance', 'Bordeaux', 1),
(2, 'claire.employe@vite-et-gourmand.fr', '$2y$10$wK8nQ3Z8yL5v9J1pX7rB2eH4mC6tD0fG2sA9kL8qW3eR5tY7uI9oP', 'Martin', 'Claire', '0556000002', '24 Cours de l Intendance', 'Bordeaux', 2),
(3, 'camille.client@exemple.fr', '$2y$10$wK8nQ3Z8yL5v9J1pX7rB2eH4mC6tD0fG2sA9kL8qW3eR5tY7uI9oP', 'Dupont', 'Camille', '0612345678', '10 Place de la Bourse', 'Bordeaux', 3),
(4, 'test@gmail.fr', '$2y$10$wK8nQ3Z8yL5v9J1pX7rB2eH4mC6tD0fG2sA9kL8qW3eR5tY7uI9oP', 'Test', 'Client', '0698765432', '15 Rue Sainte-Catherine', 'Bordeaux', 3);

-- =========================================================================
-- 3. HORAIRES D'OUVERTURE (7 JOURS SUR 7)
-- =========================================================================
INSERT INTO horaire (jour, heure_ouverture, heure_fermeture) VALUES
('Lundi', '09h00', '19h00'),
('Mardi', '09h00', '19h00'),
('Mercredi', '09h00', '19h00'),
('Jeudi', '09h00', '19h00'),
('Vendredi', '09h00', '19h00'),
('Samedi', '09h00', '20h00'),
('Dimanche', '10h00', '16h00');

-- =========================================================================
-- 4. RÉFÉRENTIELS : THÈMES, RÉGIMES ALIMENTAIRES ET ALLERGÈNES
-- =========================================================================
INSERT INTO theme (theme_id, libelle) VALUES (1, 'Noël'), (2, 'Pâques'), (3, 'Classique'), (4, 'Événement');
INSERT INTO regime (regime_id, libelle) VALUES (1, 'Classique'), (2, 'Végétarien'), (3, 'Vegan');

INSERT INTO allergene (allergene_id, libelle) VALUES
(1, 'Gluten'), (2, 'Lait'), (3, 'Œufs'), (4, 'Fruits à coque'), (5, 'Sésame'), (6, 'Sulfites');

-- =========================================================================
-- 5. CATALOGUE DES 4 MENUS TRAITEUR
-- =========================================================================
INSERT INTO menu (menu_id, titre, description, conditions, nombre_personne_minimum, prix_par_personne, quantite_restante, theme_id, regime_id) VALUES
(1, 'Menu Féerie de Noël', 'Un repas festif traditionnel élaboré avec des produits du Sud-Ouest.', 'Commande obligatoire 7 jours avant minimum. Conservation au frais entre 0°C et 4°C.', 6, 45.00, 12, 1, 1),
(2, 'Menu Printemps de Pâques', 'Célébrez Pâques en famille autour d un menu printanier raffiné.', 'Commande au moins 5 jours à l avance. À réchauffer 20 min au four à 160°C.', 4, 38.00, 8, 2, 1),
(3, 'Menu Jardin Bordelais', 'Une déclinaison gourmande mettant à l honneur les légumes de Gironde.', 'Commande au moins 48h à l avance.', 4, 29.00, 15, 3, 2),
(4, 'Menu Réception 100% Végétal', 'Un menu 100% vegan créatif et savoureux pour vos événements.', 'Commande au moins 72h à l avance.', 8, 32.00, 10, 4, 3);

-- =========================================================================
-- 6. PLATS (ENTRÉES, PLATS, DESSERTS) & ASSOCIATIONS N,N
-- =========================================================================
INSERT INTO plat (plat_id, titre_plat, categorie) VALUES
(1, 'Foie gras de canard mi-cuit maison et chutney de figues', 'Entrée'),
(2, 'Chapon fermier rôti aux marrons et gratin dauphinois', 'Plat'),
(3, 'Bûche glacée chocolat noir et éclats de noisettes', 'Dessert'),
(4, 'Velouté de butternut rôti et éclats de châtaignes', 'Entrée'),
(5, 'Risotto crémeux aux cèpes de Bordeaux', 'Plat'),
(6, 'Tarte fine aux pommes caramélisées', 'Dessert'),
(7, 'Asperges blanches du Blayais et sauce mousseline', 'Entrée'),
(8, 'Gigot d agneau de Pauillac rôti aux herbes fraîches', 'Plat'),
(9, 'Nid de Pâques praliné et fraises Gariguette', 'Dessert'),
(10, 'Tartare d avocat, mangue fraîche et graines de sésame torréfiées', 'Entrée'),
(11, 'Wok de légumes croquants, tofu fumé et lait de coco', 'Plat'),
(12, 'Mousse au chocolat noir 70% et framboises fraîches', 'Dessert');

-- Liaison Menus <-> Plats
INSERT INTO menu_plat (menu_id, plat_id) VALUES
(1, 1), (1, 2), (1, 3),
(2, 7), (2, 8), (2, 9),
(3, 4), (3, 5), (3, 6),
(4, 10), (4, 11), (4, 12);

-- Liaison Plats <-> Allergènes
INSERT INTO plat_allergene (plat_id, allergene_id) VALUES
(1, 1), (1, 6),
(2, 2),
(3, 2), (3, 4),
(5, 2),
(7, 3),
(9, 1), (9, 2), (9, 3), (9, 4),
(10, 5);

-- =========================================================================
-- 7. COMMANDES SYNCHRONISÉES AVEC MONGODB & AVIS VALIDÉS
-- =========================================================================
INSERT INTO commande (numero_commande, date_prestation, heure_livraison, adresse_livraison, ville_livraison, distance_km, prix_livraison, nombre_personne, prix_menu_total, statut, utilisateur_id, menu_id) VALUES
(101, '2026-12-24', '12:30:00', '10 Place de la Bourse', 'Bordeaux', 0, 0.00, 8, 360.00, 'Terminée', 3, 1),
(102, '2026-04-05', '12:00:00', '15 Rue Sainte-Catherine', 'Bordeaux', 0, 0.00, 6, 228.00, 'Terminée', 4, 2),
(103, '2026-05-12', '19:30:00', '12 Avenue de la Marne', 'Mérignac', 8, 9.72, 10, 261.00, 'Terminée', 3, 3),
(104, '2026-06-20', '20:00:00', '24 Cours de l Intendance', 'Bordeaux', 0, 0.00, 12, 384.00, 'Acceptée', 4, 4);

INSERT INTO commande_historique (numero_commande, statut, date_modification) VALUES
(101, 'En attente', '2026-12-10 10:15:00'),
(101, 'Acceptée', '2026-12-10 14:20:00'),
(101, 'En préparation', '2026-12-24 08:00:00'),
(101, 'Livré', '2026-12-24 12:25:00'),
(101, 'Terminée', '2026-12-24 18:00:00'),
(102, 'En attente', '2026-03-25 09:30:00'),
(102, 'Acceptée', '2026-03-25 11:00:00'),
(102, 'Terminée', '2026-04-05 16:00:00');

INSERT INTO avis (note, description, statut, utilisateur_id, commande_id) VALUES
(5, 'Un menu de Noël exceptionnel ! Livraison ponctuelle sur Bordeaux et plats délicieux.', 'valide', 3, 101),
(5, 'Menu de Pâques raffiné, gigot fondant et livraison impeccable. Merci à Julie et José !', 'valide', 4, 102);