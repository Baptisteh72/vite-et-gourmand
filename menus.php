<?php
// =========================================================================
// 1. CHARGEMENT DES DÉPENDANCES (BDD, REPOSITORY & CONTRÔLEUR)
// =========================================================================
require_once 'config/database.php';
require_once 'src/Repository/MenuRepository.php';
require_once 'src/Controller/MenuController.php';

// =========================================================================
// 2. INSTANCIATION DU CONTRÔLEUR & AFFICHAGE DE LA PAGE
// =========================================================================
$menuRepository = new MenuRepository($pdo);
$controller = new MenuController($menuRepository);
$controller->index();