<?php


// =========================================================================
// 0. CHARGEMENT DES VARIABLES D'ENVIRONNEMENT (.ENV)
// Récupère l'URI MongoDB Atlas sans l'exposer dans le code source
// =========================================================================
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

// =========================================================================
// 2. CONFIGURATION & CONNEXION SÉCURISÉE À MYSQL (PDO)
// Utilise les variables d'environnement en production ou WampServer en local
// =========================================================================
$host     = getenv('DB_HOST') ?: '127.0.0.1';
$dbname   = getenv('DB_NAME') ?: 'vite_et_gourmand';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log("Erreur BDD : " . $e->getMessage());
    die("Une erreur technique est survenue lors de la connexion à la base de données.");
}
// =========================================================================
// CONFIGURATION & CONNEXION NOSQL (MONGODB ATLAS)
// Fichier : config/mongodb.php
// =========================================================================

class MongoAnalytics {
    
    // ---------------------------------------------------------------------
    // 1. PROPRIÉTÉS DE CONFIGURATION DE LA BASE DE DONNÉES
    // ---------------------------------------------------------------------
    private string $uri;
    private string $dbName = "vite_et_gourmand_nosql";
    private string $collection = "statistiques_ventes";
     private ?object $manager = null;

    // ---------------------------------------------------------------------
    // 2. CONSTRUCTEUR : INITIALISATION DE LA CONNEXION
    // ---------------------------------------------------------------------
    public function __construct() {
        // Récupération sécurisée de l'URI via variable d'environnement
        $this->uri = getenv('MONGODB_URI') ?: "mongodb+srv://VOTRE_USER:VOTRE_MDP@cluster0.mongodb.net/";

        // Chargement dynamique de la classe Manager (évite les alertes VSC en local)
        $managerClass = '\MongoDB\Driver\Manager';

        if (extension_loaded('mongodb') && class_exists($managerClass)) {
            try {
                $this->manager = new $managerClass($this->uri);
            } catch (\Throwable $e) {
                $this->manager = null;
            }
        }
    }

    // ---------------------------------------------------------------------
    // 3. ÉCRITURE : ENREGISTREMENT D'UNE NOUVELLE VENTE
    // ---------------------------------------------------------------------
    public function enregistrerVente(array $document): void {
        if ($this->manager !== null) {
            try {
                // Préparation de l'opération d'insertion (BulkWrite)
                $bulkClass = '\MongoDB\Driver\BulkWrite';
                $bulk = new $bulkClass();
                $bulk->insert($document);

                // Exécution de l'insertion dans la collection MongoDB
                $this->manager->executeBulkWrite("{$this->dbName}.{$this->collection}", $bulk);
            } catch (\Throwable $e) {
                // Échec silencieux pour ne pas bloquer la commande client si Atlas est hors ligne
            }
        }
    }

    // ---------------------------------------------------------------------
    // 3. ÉCRITURE : SUPPRESSION D'UNE VENTE (ex: commande annulée)
    // ---------------------------------------------------------------------
      public function supprimerVente(int $numeroCommande): void {
        if ($this->manager !== null) {
            try {
                $bulkClass = '\MongoDB\Driver\BulkWrite';
                $bulk = new $bulkClass();
                $bulk->delete(['numero_commande' => $numeroCommande]);
                $this->manager->executeBulkWrite("{$this->dbName}.{$this->collection}", $bulk);
            } catch (\Throwable $e) {
                // Échec silencieux
            }
        }
    }

    // ---------------------------------------------------------------------
    // 4. LECTURE & AGRÉGATION : STATISTIQUES DU TABLEAU DE BORD ADMIN
    // ---------------------------------------------------------------------
    public function getStatistiquesParMenu(?string $dateDebut = null, ?string $dateFin = null): array {
        if ($this->manager !== null) {
            try {
                // --- A. Filtrage optionnel par plage de dates ($match) ---
                $match = [];
                if (!empty($dateDebut)) {
                    $match['date_prestation']['$gte'] = $dateDebut;
                }
                if (!empty($dateFin)) {
                    $match['date_prestation']['$lte'] = $dateFin;
                }

                // --- B. Construction du pipeline d'agrégation ---
                $pipeline = [];
                if (!empty($match)) {
                    $pipeline[] = ['$match' => $match];
                }

                // Regroupement par titre de menu ($group) : calcul du volume et du CA
                $pipeline[] = [
                    '$group' => [
                        '_id' => '$menu_titre',
                        'nb_commandes' => ['$sum' => 1],
                        'ca_menu' => ['$sum' => '$chiffre_affaires']
                    ]
                ];

                // --- C. Exécution de la commande d'agrégation ---
                $commandClass = '\MongoDB\Driver\Command';
                $command = new $commandClass([
                    'aggregate' => $this->collection,
                    'pipeline' => $pipeline,
                    'cursor' => new \stdClass(),
                ]);

                $cursor = $this->manager->executeCommand($this->dbName, $command);

                // --- D. Formatage des résultats pour l'affichage HTML ---
                $resultats = [];
                foreach ($cursor as $doc) {
                    $resultats[] = [
                        'titre' => (string)$doc->_id,
                        'nb_commandes' => (int)$doc->nb_commandes,
                        'ca_menu' => (float)$doc->ca_menu
                    ];
                }
                return $resultats;

            } catch (\Throwable $e) {
                return [];
            }
        }
        return [];
    }
}