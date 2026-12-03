<?php
// config/mongodb.php
// Gestionnaire de connexion NoSQL MongoDB Atlas pour les statistiques Administrateur

class MongoAnalytics {
    private string $uri;
    private string $dbName = "vite_et_gourmand_nosql";
    private string $collection = "statistiques_ventes";
    private $manager = null;

    public function __construct() {
        // Récupère l'URI depuis l'environnement serveur (évite d'exposer les identifiants sur GitHub)
        $this->uri = getenv('MONGODB_URI') ?: "mongodb+srv://VOTRE_USER:VOTRE_MDP@cluster0.mongodb.net/";

        if (extension_loaded('mongodb') && class_exists('\MongoDB\Driver\Manager')) {
            try {
                $this->manager = new \MongoDB\Driver\Manager($this->uri);
            } catch (\Throwable $e) {
                $this->manager = null;
            }
        }
    }

    public function enregistrerVente(array $document): void {
        if ($this->manager !== null) {
            try {
                $bulk = new \MongoDB\Driver\BulkWrite();
                $bulk->insert($document);
                $this->manager->executeBulkWrite("{$this->dbName}.{$this->collection}", $bulk);
            } catch (\Throwable $e) {
                // Échec silencieux si le cluster Atlas est inaccessible
            }
        }
    }

    public function getStatistiquesParMenu(?string $dateDebut = null, ?string $dateFin = null): array {
        if ($this->manager !== null) {
            try {
                $match = [];
                if (!empty($dateDebut)) {
                    $match['date_prestation']['$gte'] = $dateDebut;
                }
                if (!empty($dateFin)) {
                    $match['date_prestation']['$lte'] = $dateFin;
                }

                $pipeline = [];
                if (!empty($match)) {
                    $pipeline[] = ['$match' => $match];
                }
                $pipeline[] = [
                    '$group' => [
                        '_id' => '$menu_titre',
                        'nb_commandes' => ['$sum' => 1],
                        'ca_menu' => ['$sum' => '$chiffre_affaires']
                    ]
                ];

                $command = new \MongoDB\Driver\Command([
                    'aggregate' => $this->collection,
                    'pipeline' => $pipeline,
                    'cursor' => new \stdClass(),
                ]);

                $cursor = $this->manager->executeCommand($this->dbName, $command);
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