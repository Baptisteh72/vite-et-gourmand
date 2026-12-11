<?php

// =========================================================================
// CONTRÔLEUR : GESTION DE L'AFFICHAGE DU CATALOGUE ET DE L'API JSON AJAX
// =========================================================================
class MenuController
{
    private MenuRepository $menuRepo;

    public function __construct(MenuRepository $menuRepo)
    {
        $this->menuRepo = $menuRepo;
    }

    // =====================================================================
    // 1. AFFICHAGE DE LA PAGE HTML DU CATALOGUE (views/menus.php)
    // =====================================================================
    public function index(): void
    {
        $themes = $this->menuRepo->findAllThemes();
        $regimes = $this->menuRepo->findAllRegimes();
        $pageTitle = "Nos Menus - Vite & Gourmand";
        $extraScript = "js/menus.js?v=3";

        require __DIR__ . '/../../views/menus.php';
    }

    // =====================================================================
    // 2. ENDPOINT API JSON POUR LE FILTRAGE ASYNCHRONE (FETCH / AJAX)
    // =====================================================================
    public function apiList(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $enStock = isset($_GET['en_stock']) && $_GET['en_stock'] === '1';

        $menus = $this->menuRepo->findByFilters(
            $_GET['theme'] ?? null,
            $_GET['regime'] ?? null,
            isset($_GET['prix_min']) && $_GET['prix_min'] !== '' ? (float)$_GET['prix_min'] : null,
            isset($_GET['prix_max']) && $_GET['prix_max'] !== '' ? (float)$_GET['prix_max'] : null,
            isset($_GET['personnes']) && $_GET['personnes'] !== '' ? (int)$_GET['personnes'] : null,
            $enStock
        );

        echo json_encode($menus, JSON_UNESCAPED_UNICODE);
    }
}