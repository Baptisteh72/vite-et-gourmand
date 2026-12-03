# 🍽️ Vite & Gourmand — Application Web Traiteur (ECF DWWM)

Application web réalisée dans le cadre de l'Évaluation en Cours de Formation (ECF) pour le **Titre Professionnel Développeur Web et Web Mobile (DWWM)**.

**Vite & Gourmand** est une entreprise familiale de traiteur événementiel implantée à Bordeaux depuis 25 ans, gérée par Julie et José. Ce projet digitalise le catalogue de menus saisonniers, la prise de commande sur-mesure avec calcul automatique des tarifs/remises/livraisons, ainsi que la gestion métier par rôles (Client, Employé, Administrateur).

---

## 🛠️ Stack Technique & Architecture

* **Front-end :** HTML5 sémantique, CSS3 personnalisé (charte graphique accessible RGAA), **Bootstrap 5.3**, JavaScript (ES6+) pour le filtrage dynamique et les calculs temps réel.
* **Back-end :** **PHP 8** orienté objet avec **PDO** (requêtes préparées anti-injection SQL, hachage `password_hash`, sessions sécurisées).
* **Base de données relationnelle (SQL) :** **MySQL / MariaDB** (scripts SQL purs dans `/sql`).
* **Base de données NoSQL :** **MongoDB** (collection analytique `statistiques_ventes` pour le suivi du chiffre d'affaires dans `/nosql`).
* **Gestion de versions :** Git & GitHub avec workflow par branches (`main`, `dev`, `feature/*`).

---

## 📁 Structure du projet

```text
vite-et-gourmand/
├── config/
│   ├── database.php          # Connexion sécurisée PDO MySQL
│   └── mongodb.php           # Connecteur analytique NoSQL MongoDB
├── css/
│   ├── bootstrap.min.css     # Framework CSS Bootstrap 5
│   └── style.css             # Feuille de style personnalisée (Bordeaux & Or)
├── docs/                     # Livrables PDF (Maquettes, Manuel, Doc technique, Gestion de projet)
├── includes/
│   ├── header.php            # En-tête et navigation dynamique selon le rôle
│   └── footer.php            # Pied de page avec horaires 7j/7 et liens légaux
├── js/
│   ├── auth.js               # Validation temps réel de la robustesse du mot de passe
│   ├── bootstrap.bundle.min.js
│   ├── commande.js           # Calcul dynamique remise 10% et livraison hors Bordeaux
│   └── menus.js              # Filtrage multi-critères instantané et modale détail
├── nosql/
│   └── init.mongodb.js       # Script d'initialisation de la collection MongoDB
├── sql/
│   ├── schema.sql            # Script SQL pur de création des 12 tables (MPD)
│   └── seed.sql              # Jeu de données de test (rôles, comptes, menus, avis)
├── commande.php              # Tunnel de commande sécurisé
├── connexion.php             # Authentification utilisateur
├── contact.php               # Formulaire de contact
├── cgv.php                   # Conditions Générales de Vente
├── deconnexion.php           # Destruction de session
├── espace-admin.php          # Tableau de bord Administrateur (José)
├── espace-client.php         # Espace personnel Client (suivi commandes & avis)
├── espace-employe.php        # Espace Employé (statuts commandes & modération avis)
├── index.php                 # Page d'accueil dynamique (présentation + avis validés)
├── inscription.php           # Création de compte client
├── mentions-legales.php      # Mentions légales
├── menus.php                 # Catalogue et filtres des menus
└── README.md                 # Documentation d'installation
```

---

## 🚀 Procédure d'installation et d'exécution en local

### 1. Prérequis
* Un environnement serveur local prenant en charge PHP 8+ et MySQL/MariaDB (**WampServer**, **XAMPP** ou **Laragon**).
* **Git** installé sur le poste.
* (Optionnel) Une instance **MongoDB** locale ou un cluster gratuit **MongoDB Atlas**.

### 2. Cloner le dépôt
Placez-vous dans le répertoire web de votre serveur local (ex. `C:\wamp64\www\` ou `C:\xampp\htdocs\`) et exécutez :
```bash
git clone https://github.com
cd vite-et-gourmand
```

### 3. Créer et peupler la base de données relationnelle (MySQL)
1. Démarrez **Apache** et **MySQL** via votre serveur local.
2. Ouvrez **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Allez dans l'onglet **Importer**, sélectionnez le fichier **`sql/schema.sql`** et cliquez sur **Exécuter** (la base `vite_et_gourmand` et ses 12 tables sont créées).
4. Revenez dans **Importer**, sélectionnez le fichier **`sql/seed.sql`** et cliquez sur **Exécuter** pour insérer les données de test.

### 4. Configurer les accès aux bases de données
* **MySQL (`config/database.php`) :** Par défaut, configuré pour WampServer (`host: 127.0.0.1`, `dbname: vite_et_gourmand`, `user: root`, `password: ""`). Adaptez le mot de passe si vous utilisez XAMPP/MAMP.
* **MongoDB (`config/mongodb.php` et `nosql/init.mongodb.js`) :** Renseignez votre URI MongoDB dans `config/mongodb.php` et exécutez `nosql/init.mongodb.js` pour initialiser la collection `statistiques_ventes`.

### 5. Lancer l'application
Ouvrez votre navigateur à l'adresse suivante :
👉 **`http://localhost/vite-et-gourmand/`**

---

## 🔑 Comptes de test pré-configurés

Le jeu de données (`sql/seed.sql`) met à disposition trois profils prêts à être testés (mot de passe commun respectant la politique de sécurité CNIL/ECF : **`MotDePasse123!`**) :

| Rôle | Adresse e-mail | Mot de passe | Permissions principales |
| :--- | :--- | :--- | :--- |
| **Administrateur** | `jose.admin@vite-et-gourmand.fr` | `MotDePasse123!` | Chiffre d'affaires, graphiques comparatifs, création/désactivation des comptes employés. |
| **Employé** | `claire.employe@vite-et-gourmand.fr` | `MotDePasse123!` | Gestion des statuts de commandes, modération des avis clients. |
| **Utilisateur (Client)** | `camille.client@exemple.fr` | `MotDePasse123!` | Passage de commande, suivi/annulation, dépôt d'avis sur prestations terminées. |
| **Utilisateur (Client)** | `test@gmail.fr` | `MotDePasse123!` | Passage de commande, suivi/annulation, dépôt d'avis sur prestations terminées. |

---

## ✅ Fonctionnalités métier implémentées
* **Sécurité des comptes :** Mot de passe obligatoire de 10 caractères minimum (1 majuscule, 1 minuscule, 1 chiffre, 1 caractère spécial) vérifié en front-end et en back-end.
* **Tarification intelligente :** Réduction automatique de **10 %** à partir de 5 convives supplémentaires au-dessus du minimum requis.
* **Calcul de livraison :** Livraison offerte sur Bordeaux ; forfait de **5,00 € + 0,59 €/km** hors Bordeaux.
* **Suivi du cycle de vie des commandes :** Du statut *En attente* jusqu'à *Terminée* avec alerte restitution matériel (10 jours ouvrés / pénalité de 600 €).