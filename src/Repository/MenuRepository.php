<?php

// =========================================================================
// REPOSITORY : ACCÈS AUX DONNÉES SQL DES MENUS, THÈMES ET RÉGIMES
// =========================================================================
class MenuRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // =====================================================================
    // 1. RECHERCHE DYNAMIQUE MULTI-CRITÈRES DES MENUS (POUR AJAX & CATALOGUE)
    // =====================================================================
    public function findByFilters(?string $theme, ?string $regime, ?float $prixMin, ?float $prixMax, ?int $persMax, bool $enStockUniquement = false): array
    {
        $sql = "SELECT m.*, t.libelle AS theme_libelle, r.libelle AS regime_libelle
                FROM menu m
                JOIN theme t ON m.theme_id = t.theme_id
                JOIN regime r ON m.regime_id = r.regime_id
                WHERE 1=1";
        $params = [];

        if ($enStockUniquement) {
            $sql .= " AND m.quantite_restante > 0";
        }
        if (!empty($theme)) {
            $sql .= " AND t.libelle = :theme";
            $params['theme'] = $theme;
        }
        if (!empty($regime)) {
            $sql .= " AND r.libelle = :regime";
            $params['regime'] = $regime;
        }
        if ($prixMin !== null) {
            $sql .= " AND m.prix_par_personne >= :prix_min";
            $params['prix_min'] = $prixMin;
        }
        if ($prixMax !== null) {
            $sql .= " AND m.prix_par_personne <= :prix_max";
            $params['prix_max'] = $prixMax;
        }
        if ($persMax !== null) {
            $sql .= " AND m.nombre_personne_minimum <= :pers_max";
            $params['pers_max'] = $persMax;
        }

        $sql .= " ORDER BY m.menu_id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $menusBdd = $stmt->fetchAll();

        // Association des visuels du dossier img/
        $imagesMenus = [
            1 => 'img/menu-noel.jpeg',
            2 => 'img/menu-paques.jpeg',
            3 => 'img/menu-jardin.jpeg',
            4 => 'img/menu-vegan.jpeg'
        ];

        // Requêtes préparées pour récupérer les plats et allergènes associés
        $stmtPlats = $this->pdo->prepare("
            SELECT p.titre_plat, p.categorie
            FROM plat p
            JOIN menu_plat mp ON p.plat_id = mp.plat_id
            WHERE mp.menu_id = :menu_id
        ");

        $stmtAllergenes = $this->pdo->prepare("
            SELECT DISTINCT a.libelle
            FROM allergene a
            JOIN plat_allergene pa ON a.allergene_id = pa.allergene_id
            JOIN menu_plat mp ON pa.plat_id = mp.plat_id
            WHERE mp.menu_id = :menu_id
        ");

        // Construction du tableau structuré prêt pour la vue ou le JSON
        $resultats = [];
        foreach ($menusBdd as $m) {
            $idMenu = (int)$m['menu_id'];
            $stmtPlats->execute(['menu_id' => $idMenu]);
            $plats = $stmtPlats->fetchAll();

            $platsOrganises = ['entree' => 'Non renseignée', 'plat' => 'Non renseigné', 'dessert' => 'Non renseigné'];
            foreach ($plats as $p) {
                if ($p['categorie'] === 'Entrée') $platsOrganises['entree'] = $p['titre_plat'];
                if ($p['categorie'] === 'Plat') $platsOrganises['plat'] = $p['titre_plat'];
                if ($p['categorie'] === 'Dessert') $platsOrganises['dessert'] = $p['titre_plat'];
            }

            $stmtAllergenes->execute(['menu_id' => $idMenu]);
            $allergenes = $stmtAllergenes->fetchAll(PDO::FETCH_COLUMN);

            $resultats[] = [
                'id' => $idMenu,
                'titre' => $m['titre'],
                'image' => $imagesMenus[$idMenu] ?? 'img/terroir-bordeaux.jpg',
                'description' => $m['description'],
                'theme' => $m['theme_libelle'],
                'regime' => $m['regime_libelle'],
                'personnesMin' => (int)$m['nombre_personne_minimum'],
                'prixParPersonne' => (float)$m['prix_par_personne'],
                'stock' => (int)$m['quantite_restante'],
                'conditions' => $m['conditions'],
                'plats' => $platsOrganises,
                'allergenes' => $allergenes
            ];
        }

        return $resultats;
    }

    // =====================================================================
    // 2. RÉCUPÉRATION DES RÉFÉRENTIELS (THÈMES & RÉGIMES) ET D'UN MENU
    // =====================================================================
    public function findAllThemes(): array
    {
        return $this->pdo->query("SELECT * FROM theme ORDER BY libelle ASC")->fetchAll();
    }

    public function findAllRegimes(): array
    {
        return $this->pdo->query("SELECT * FROM regime ORDER BY libelle ASC")->fetchAll();
    }

    public function findById(int $menuId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM menu WHERE menu_id = :id");
        $stmt->execute(['id' => $menuId]);
        $menu = $stmt->fetch();
        return $menu ?: null;
    }
}