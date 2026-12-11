<?php
// =========================================================================
// POINT D'ENTRÉE : ESPACE ADMINISTRATEUR
// =========================================================================
require_once 'config/database.php';
require_once 'config/security.php';
require_once 'config/mailer.php';
require_once 'config/mongodb.php';
require_once 'src/Repository/UserRepository.php';
require_once 'src/Repository/CommandeRepository.php';
require_once 'src/Repository/AvisRepository.php';
require_once 'src/Controller/EspaceController.php';

$controller = new EspaceController($pdo, new UserRepository($pdo), new CommandeRepository($pdo), new AvisRepository($pdo));
$controller->admin();