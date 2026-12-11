<?php
// =========================================================================
// 1. CHARGEMENT DES DÉPENDANCES & RÉCUPÉRATION DES AVIS VALIDÉS
// =========================================================================
require_once 'config/database.php';
require_once 'src/Repository/AvisRepository.php';

$avisRepo = new AvisRepository($pdo);
$avisValides = $avisRepo->findValidesPourAccueil();
$pageTitle = "Vite & Gourmand - Traiteur événementiel à Bordeaux";

// =========================================================================
// 2. AFFICHAGE DE LA VUE ACCUEIL
// =========================================================================
require 'views/accueil.php';