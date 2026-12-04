# 🍽️ Vite & Gourmand — Application Web Traiteur (ECF DWWM)

Application web réalisée dans le cadre de l'Évaluation en Cours de Formation (ECF) pour le **Titre Professionnel Développeur Web et Web Mobile (DWWM)**.

**Vite & Gourmand** est une entreprise familiale de traiteur événementiel implantée à Bordeaux depuis 25 ans, dirigée par Julie et José. Ce projet digitalise la présentation de la maison, le catalogue de menus saisonniers filtrables, la prise de commande sur-mesure avec calcul automatique des tarifs/remises/livraisons, ainsi que le pilotage métier par rôles (Visiteur, Client, Employé, Administrateur).

* 🌐 **Application déployée en ligne :** [https://vite-et-gourmand-bordeaux.alwaysdata.net/]
* 💻 **Dépôt GitHub public :** [https://github.com/Baptisteh72/vite-et-gourmand]
* 📋 **Tableau de gestion de projet (Trello) :** [https://trello.com/b/x0yV5WiP/ecf-vite-gourmand-gestion-de-projet]
---

## 🛠️ Stack Technique & Architecture

* **Front-end :** HTML5 sémantique, CSS3 personnalisé (charte graphique Bordeaux & Or accessible RGAA), **Bootstrap 5.3**, JavaScript (ES6+) pour le filtrage dynamique et les calculs tarifaires en temps réel.
* **Back-end :** **PHP 8** avec **PDO** (requêtes préparées anti-injection SQL, hachage Bcrypt `password_hash`, jetons anti-CSRF, sessions sécurisées, notifications e-mail).
* **Base de données relationnelle (SQL) :** **MySQL / MariaDB** hébergée sur Alwaysdata (13 tables normalisées dans `/sql`).
* **Base de données NoSQL :** **MongoDB Atlas** (collection analytique `statistiques_ventes` avec pipeline d'agrégation pour le suivi du chiffre d'affaires dans `/nosql`).
* **Hébergement & Déploiement :** Alwaysdata (serveur PHP 8 + MySQL + certificat SSL Let's Encrypt HTTPS) et MongoDB Atlas.
* **Gestion de versions :** Git & GitHub avec workflow par branches (`main`, `dev`, `feature/*`).

---

## 📁 Structure du projet

```text
vite-et-gourmand/
├── config/
│   ├── database.php          # Connexion sécurisée PDO MySQL (lecture .env)
│   ├── mailer.php            # Gestion centralisée des notifications par e-mail
│   ├── mongodb.php           # Connecteur analytique NoSQL MongoDB Atlas
│   └── security.php          # Protection CSRF, sessions et politique de mot de passe
├── css/
│   ├── bootstrap.min.css     # Framework CSS Bootstrap 5
│   └── style.css             # Feuille de style personnalisée (Bordeaux & Or, RGAA)
├── docs/
│   ├── charte-graphique.pdf          # Identité visuelle & 6 maquettes (desktop/mobile)
│   ├── documentation-technique.pdf   # Architecture, MCD/MPD, UML, sécurité & déploiement
│   ├── gestion-projet.pdf            # Organisation Agile / Kanban & suivi Trello
│   └── manuel-utilisation.pdf        # Guide par rôle & identifiants de test
├── img/                      # Visuels gastronomiques des menus et du savoir-faire
├── includes/
│   ├── header.php            # En-tête, lien d'évitement RGAA et navigation par rôle
│   └── footer.php            # Pied de page avec horaires dynamiques 7j/7 et liens légaux
├── js/
│   ├── auth.js               # Validation en temps réel de la robustesse du mot de passe
│   ├── bootstrap.bundle.min.js
│   ├── commande.js           # Calcul dynamique remise 10% et livraison hors Bordeaux
│   └── menus.js              # Filtrage multi-critères instantané et modale détail
├── nosql/
│   └── init.mongodb.js       # Script d'initialisation de la collection MongoDB
├── sql/
│   ├── schema.sql            # Script SQL pur de création des 13 tables (MPD)
│   └── seed.sql              # Jeu de données de test (rôles, comptes, menus, commandes, avis)
├── .gitignore                # Exclusion des fichiers sensibles (.env) et temporaires
├── .htaccess                 # Protection serveur contre l'accès direct au fichier .env
├── cgv.php                   # Conditions Générales de Vente
├── commande.php              # Tunnel de commande sécurisé (transaction SQL + NoSQL)
├── connexion.php             # Authentification utilisateur
├── contact.php               # Formulaire de contact
├── deconnexion.php           # Destruction sécurisée de session
├── espace-admin.php          # Tableau de bord Administrateur (José : CA NoSQL & employés)
├── espace-client.php         # Espace personnel Client (suivi/modification commandes & avis)
├── espace-employe.php        # Espace Employé (statuts commandes, menus, horaires & avis)
├── index.php                 # Page d'accueil dynamique (carrousel menus, savoir-faire & avis)
├── inscription.php           # Création de compte client sécurisée
├── mentions-legales.php      # Mentions légales, hébergeur Alwaysdata et RGPD
├── menus.php                 # Catalogue et filtres dynamiques des menus
└── README.md                 # Documentation d'installation et d'utilisation
```

---

## 🚀 Procédure d'installation et d'exécution en local

### 1. Prérequis
* Un environnement serveur local prenant en charge **PHP 8+** et **MySQL/MariaDB** (**WampServer**, **XAMPP** ou **Laragon**).
* **Git** installé sur le poste.
* (Optionnel) Une instance **MongoDB** locale ou un cluster gratuit **MongoDB Atlas** avec l'extension PHP `mongodb`.
* (Optionnel) **Mailpit** pour visualiser les e-mails automatiques en local.

### 2. Cloner le dépôt
Placez-vous dans le répertoire web de votre serveur local (ex. `C:\wamp64\www\` ou `C:\xampp\htdocs\`) et exécutez :
```bash
git clone Baptisteh72/vite-et-gourmand
cd vite-et-gourmand
```

### 3. Créer et peupler la base de données relationnelle (MySQL)
1. Démarrez **Apache** et **MySQL** via votre serveur local.
2. Ouvrez **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Allez dans l'onglet **Importer**, sélectionnez **`sql/schema.sql`** et cliquez sur **Exécuter** (la base `vite_et_gourmand` et ses 13 tables sont créées).
4. Revenez dans **Importer**, sélectionnez **`sql/seed.sql`** et cliquez sur **Exécuter** pour insérer les données de test.

### 4. Configurer les variables d'environnement (`.env`)
* En local sur WampServer, l'application fonctionne directement avec les paramètres par défaut (`127.0.0.1`, base `vite_et_gourmand`, utilisateur `root`, mot de passe vide).
* En production (ou pour connecter un cluster MongoDB Atlas), créez un fichier **`.env`** à la racine du projet (ignoré par Git) :
  ```env
  DB_HOST=127.0.0.1
  DB_NAME=vite_et_gourmand
  DB_USER=root
  DB_PASS=
  MONGODB_URI=mongodb+srv://votre_utilisateur:votre_mot_de_passe@cluster0.mongodb.net/
  ```
* Exécutez `nosql/init.mongodb.js` sur votre cluster MongoDB pour initialiser la collection `statistiques_ventes`.

### 5. Lancer l'application
Ouvrez votre navigateur à l'adresse locale :
👉 **`http://localhost/vite-et-gourmand/`**

---

## 🔑 Comptes de test pré-configurés

Le jeu de données (`sql/seed.sql`) met à disposition plusieurs profils prêts à être testés (mot de passe commun respectant la politique de sécurité CNIL/ECF : **`MotDePasse123!`**) :

| Rôle | Adresse e-mail | Mot de passe | Permissions principales |
| :--- | :--- | :--- | :--- |
| **Administrateur** | `jose.admin@vite-et-gourmand.fr` | `MotDePasse123!` | Chiffre d'affaires, graphiques comparatifs NoSQL, création/désactivation des comptes employés. |
| **Employé** | `claire.employe@vite-et-gourmand.fr` | `MotDePasse123!` | Gestion des statuts de commandes, édition des menus/horaires, modération des avis clients. |
| **Utilisateur (Client)** | `camille.client@exemple.fr` | `MotDePasse123!` | Passage de commande, suivi chronologique/modification/annulation, dépôt d'avis sur prestations terminées. |
| **Utilisateur (Client)** | `test@gmail.fr` | `MotDePasse123!` | Passage de commande, suivi chronologique/modification/annulation, dépôt d'avis sur prestations terminées. |

---

## ✅ Règles métier et sécurité implémentées
* **Sécurité & RGPD :** Mots de passe de 10 caractères minimum (majuscule, minuscule, chiffre, caractère spécial), hachage Bcrypt, protection CSRF, requêtes préparées PDO, isolation des secrets via `.env` + `.htaccess`, masquage des noms de famille sur les avis publics.
* **Tarification & Livraison :** Remise automatique de **10 %** à partir de +5 convives au-dessus du minimum requis ; livraison gratuite sur Bordeaux et **5,00 € + 0,59 €/km** hors Bordeaux.
* **Cycle de vie des commandes :** Suivi chronologique complet de *En attente* jusqu'à *Terminée* avec notifications automatiques par e-mail (bienvenue, confirmation, alerte restitution matériel sous 10 jours ouvrés / pénalité 600 €, demande d'avis).