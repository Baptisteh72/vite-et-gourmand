<?php
// config/mongodb.php
// Gestionnaire de connexion NoSQL MongoDB pour les statistiques Administrateur

class MongoAnalytics {
    //  Identifiants et MDP
    private $uri = "mongodb+srv://VOTRE_USER:VOTRE_MDP@cluster0.mongodb.net/";
    private $dbName = "vite_et_gourmand_nosql";
    private $collection = "statistiques_ventes";
    private $manager = null;

    public function __construct() {
        if (class_exists('MongoDB\Driver\Manager')) {
            try {
                $this->manager = new MongoDB\Driver\Manager($this->uri);
            } catch (Exception $e) {
                $this->manager = null;
            }
        }
    }

    public function enregistrerVente(array $document): void {
        if ($this->manager) {
            $bulk = new MongoDB\Driver\BulkWrite();
            $bulk->insert($document);
            $this->manager->executeBulkWrite("{$this->dbName}.{$this->collection}", $bulk);
        }
    }

    public function getStatistiquesParMenu(?string $dateDebut = null, ?string $dateFin = null): array {
        if ($this->manager) {
            $match = [];
            if ($dateDebut) $match['date_prestation']['$gte'] = $dateDebut;
            if ($dateFin) $match['date_prestation']['$lte'] = $dateFin;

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

            $command = new MongoDB\Driver\Command([
                'aggregate' => $this->collection,
                'pipeline' => $pipeline,
                'cursor' => new stdClass(),
            ]);

            $cursor = $this->manager->executeCommand($this->dbName, $command);
            $resultats = [];
            foreach ($cursor as $doc) {
                $resultats[] = [
                    'titre' => $doc->_id,
                    'nb_commandes' => $doc->nb_commandes,
                    'ca_menu' => $doc->ca_menu
                ];
            }
            return $resultats;
        }
        return [];
    }
}