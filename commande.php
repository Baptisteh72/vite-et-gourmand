<?php
// =========================================================================
// 1. CHARGEMENT DES CONFIGURATIONS & DES COUCHES APPLICATIVES
// =========================================================================
require_once 'config/database.php';
require_once 'config/mongodb.php';
require_once 'config/security.php';
require_once 'config/mailer.php';
require_once 'src/Repository/MenuRepository.php';
require_once 'src/Repository/CommandeRepository.php';
require_once 'src/Service/TarifService.php';
require_once 'src/Controller/CommandeController.php';

// =========================================================================
// 2. INSTANCIATION DU CONTRÔLEUR & EXÉCUTION DE LA REQUÊTE
// =========================================================================
$controller = new CommandeController(
    new MenuRepository($pdo),
    new CommandeRepository($pdo),
    new TarifService()
);
$controller->handle();