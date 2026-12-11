<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Repository/MenuRepository.php';
require_once __DIR__ . '/../src/Controller/MenuController.php';

$controller = new MenuController(new MenuRepository($pdo));
$controller->apiList();