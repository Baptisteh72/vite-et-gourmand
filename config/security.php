<?php
// Démarre la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Génère un jeton CSRF unique par session
function genererCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// 2. Affiche directement le champ caché dans les formulaires HTML
function champCsrf(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(genererCsrfToken()) . '">';
}

// 3. Vérifie le jeton lors de la réception d'un formulaire POST
function verifierCsrfToken(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tokenPost = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenPost)) {
            die("Erreur de sécurité : jeton CSRF invalide ou expiré.");
        }
    }
}

// 4. Politique de mot de passe fort unique (CNIL / ANSSI)
function estMotDePasseValide(string $password): bool {
    return strlen($password) >= 10
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[^A-Za-z0-9]/', $password);
        }