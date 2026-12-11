<?php
// =========================================================================
// 1. CHARGEMENT DES CONFIGURATIONS & DES COUCHES APPLICATIVES
// =========================================================================
require_once 'config/database.php';
require_once 'config/security.php';
require_once 'src/Repository/UserRepository.php';
require_once 'src/Controller/AuthController.php';

// =========================================================================
// 2. INSTANCIATION DU CONTRÔLEUR & TRAITEMENT DE LA CONNEXION
// =========================================================================
$controller = new AuthController(new UserRepository($pdo));
$controller->login();