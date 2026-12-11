<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
// =========================================================================
// 1. CHARGEMENT DES DÉPENDANCES (BDD, REPOSITORY & CONTRÔLEUR)
// =========================================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Repository/MenuRepository.php';
require_once __DIR__ . '/../src/Controller/MenuController.php';

// =========================================================================
// 2. EXÉCUTION DE LA REQUÊTE ET RENVOI DES DONNÉES AU FORMAT JSON
// =========================================================================
$menuRepository = new MenuRepository($pdo);
$controller = new MenuController($menuRepository);
$controller->apiList();