
🍽️ Vite & Gourmand — Application Web Traiteur (ECF DWWM)

Application web réalisée dans le cadre de l'Évaluation en Cours de Formation (ECF) pour le Titre Professionnel Développeur Web et Web Mobile (DWWM).
Vite & Gourmand est une entreprise familiale de traiteur événementiel implantée à Bordeaux depuis 25 ans, dirigée par Julie et José. Ce projet digitalise la présentation de la maison, le catalogue de menus saisonniers filtrables dynamiquement en AJAX, la prise de commande sur-mesure avec calcul automatique des tarifs/remises/livraisons, ainsi que le pilotage métier par rôles (Visiteur, Client, Employé, Administrateur).
• 🌐 Application déployée en ligne : https://vite-et-gourmand-bordeaux.alwaysdata.net/
• 💻 Dépôt GitHub public : https://github.com/Baptisteh72/vite-et-gourmand
• 📋 Tableau de gestion de projet (Trello) : https://trello.com/b/x0yV5WiP/ecf-vite-gourmand-gestion-de-projet

🛠️ Stack Technique & Architecture

• Front-end : HTML5 sémantique, CSS3 personnalisé (charte graphique Bordeaux & Or accessible RGAA 4.1), Bootstrap 5.3, JavaScript (ES6+) avec requêtes asynchrones Fetch / AJAX et calculs tarifaires en temps réel.
• Back-end : PHP 8.2 structuré selon une architecture en couches (MVC / Repository / Service) avec PDO (requêtes préparées anti-injection SQL, hachage Bcrypt password_hash, jetons anti-CSRF, sessions sécurisées, notifications e-mail).
• Base de données relationnelle (SQL) : MySQL 8.0 / MariaDB (13 tables normalisées dans /sql).
• Base de données NoSQL : MongoDB (collection analytique statistiques_ventes avec pipeline d'agrégation pour le suivi du chiffre d'affaires dans /nosql).
• Conteneurisation & Déploiement : Docker & Docker Compose (conteneurs PHP/Apache, MySQL et MongoDB) pour un environnement reproductible ; hébergement en production sur Alwaysdata (HTTPS Let's Encrypt) et MongoDB Atlas.
• Gestion de versions : Git & GitHub avec workflow par branches et Pull Requests (feature/* → dev → main).

📁 Structure du projet

vite-et-gourmand/
├── api/
│   └── menus.php             # Point d'entrée API JSON pour le filtrage dynamique AJAX
├── config/
│   ├── database.php          # Connexion sécurisée PDO MySQL (lecture .env)
│   ├── mailer.php            # Gestion centralisée des notifications par e-mail
│   ├── mongodb.php           # Connecteur analytique NoSQL MongoDB
│   └── security.php          # Protection CSRF, sessions et politique de mot de passe
├── css/
│   ├── bootstrap.min.css     # Framework CSS Bootstrap 5
│   └── style.css             # Feuille de style personnalisée (Bordeaux & Or, RGAA)
├── docs/
│   ├── charte-graphique.pdf          # Identité visuelle, wireframes & mockups Figma
│   ├── documentation-technique.pdf   # Architecture MVC, MCD, diagrammes UML & déploiement
│   ├── gestion-projet.pdf            # Organisation Agile / Kanban, Trello & Pull Requests
│   └── manuel-utilisation.pdf        # Guide par rôle & scénario de recette
├── img/                      # Visuels gastronomiques des menus et du savoir-faire
├── includes/
│   ├── header.php            # En-tête, lien d'évitement RGAA et navigation par rôle
│   └── footer.php            # Pied de page avec horaires dynamiques 7j/7 et liens légaux
├── js/
│   ├── auth.js               # Validation en temps réel de la robustesse du mot de passe
│   ├── bootstrap.bundle.min.js
│   ├── commande.js           # Chargement AJAX des menus & calcul remise/livraison
│   └── menus.js              # Filtrage multi-critères AJAX (fetch) et modale détail
├── nosql/
│   └── init.mongodb.js       # Script d'initialisation de la collection MongoDB
├── sql/
│   ├── schema.sql            # Script SQL de création des 13 tables (MPD)
│   └── seed.sql              # Jeu de données de test (rôles, comptes, menus, commandes, avis)
├── src/
│   ├── Controller/           # Contrôleurs HTTP (MenuController, CommandeController...)
│   ├── Repository/           # Accès aux données SQL (MenuRepository, CommandeRepository...)
│   └── Service/              # Logique métier pure (TarifService...)
├── views/                    # Gabarits d'affichage HTML purs (sans requêtes SQL)
├── .gitignore                # Exclusion des fichiers sensibles (.env) et temporaires
├── .htaccess                 # Protection serveur contre l'accès direct au fichier .env
├── Dockerfile                # Image PHP 8.2 Apache avec extensions pdo_mysql et mongodb
├── docker-compose.yml        # Orchestration des conteneurs web, MySQL et MongoDB
└── README.md                 # Documentation d'installation et d'utilisation



🚀 Procédure d'installation et d'exécution


Option A — Lancement rapide avec Docker (Recommandé)

1. Cloner le dépôt :bash
git clone https://github.com/Baptisteh72/vite-et-gourmand.git
cd vite-et-gourmand
Utilisez le code avec précaution.
2. Démarrer les conteneurs (PHP 8.2, MySQL 8.0 et MongoDB 7.0) :bash
docker compose up -d --build
Utilisez le code avec précaution.
Les scripts sql/schema.sql, sql/seed.sql et nosql/init.mongodb.js sont exécutés automatiquement au premier démarrage.
3. Accéder à l'application :
👉 http://localhost:8080/

Option B — Installation manuelle en local (WampServer / XAMPP / Laragon)

1. Cloner le dépôt dans le répertoire web de votre serveur local (www/ ou htdocs/) :bash
git clone https://github.com/Baptisteh72/vite-et-gourmand.git
cd vite-et-gourmand
Utilisez le code avec précaution.
2. Créer et peupler la base de données MySQL :
	• Ouvrez phpMyAdmin (http://localhost/phpmyadmin).
	• Importez sql/schema.sql puis sql/seed.sql.
3. Configurer les variables d'environnement (.env) :
	• Créez un fichier .env à la racine du projet (ignoré par Git via .gitignore) :env
DB_HOST=127.0.0.1
DB_NAME=vite_et_gourmand
DB_USER=root
DB_PASS=
MONGODB_URI=mongodb://127.0.0.1:27017/
Utilisez le code avec précaution.
4. Lancer l'application :
👉 http://localhost/vite-et-gourmand/

## 🔑 Comptes de test pré-configurés

Le jeu de données (`sql/seed.sql`) met à disposition plusieurs profils prêts à être testés avec le mot de passe commun **`MotDePasse123!`** :

| Rôle | Adresse e-mail | Mot de passe | Permissions principales |
| :--- | :--- | :--- | :--- |
| **Administrateur** | `jose.admin@vite-et-gourmand.fr` | `MotDePasse123!` | Chiffre d'affaires, graphiques comparatifs NoSQL, création et activation/désactivation des comptes employés. |
| **Employé** | `claire.employe@vite-et-gourmand.fr` | `MotDePasse123!` | Gestion des statuts de commandes, annulation encadrée (contact + motif), édition des menus/horaires, modération des avis. |
| **Utilisateur (Client)** | `camille.client@exemple.fr` | `MotDePasse123!` | Passage de commande, suivi/annulation des commandes en attente, dépôt d'avis sur prestations terminées. |
| **Utilisateur (Client 2)** | `test@gmail.fr` | `MotDePasse123!` | Passage de commande, suivi/annulation des commandes en attente, dépôt d'avis sur prestations terminées. |


✅ Règles métier et sécurité implémentées

• Sécurité & RGPD : Mots de passe de 10 caractères minimum (majuscule, minuscule, chiffre, caractère spécial), hachage Bcrypt, protection CSRF (hash_equals), requêtes préparées PDO, isolation des secrets via .env + .htaccess, masquage des noms de famille sur les avis publics.
• Tarification & Livraison : Remise automatique de 10 % à partir de +5 convives au-dessus du minimum requis ; livraison gratuite sur Bordeaux et 5,00 € + 0,59 €/km hors Bordeaux.
• Cycle de vie des commandes : Suivi chronologique complet de En attente jusqu'à Terminée avec traçabilité en base (commande_historique) et notifications automatiques par e-mail.
