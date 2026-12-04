<?php
// =========================================================================
// 1. CHARGEMENT DES VARIABLES D'ENVIRONNEMENT (.ENV)
// Permet d'isoler les identifiants sensibles hors du dépôt GitHub
// =========================================================================
$env = [];
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $env[trim($name)] = trim($value);
        $_ENV[trim($name)] = trim($value);
    }
}

// =========================================================================
// 2. CONFIGURATION & CONNEXION SÉCURISÉE À MYSQL (PDO)
// Utilise les variables d'environnement en production ou WampServer en local
// =========================================================================
$host     = $env['DB_HOST'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
$dbname   = $env['DB_NAME'] ?? (getenv('DB_NAME') ?: 'vite_et_gourmand');
$username = $env['DB_USER'] ?? (getenv('DB_USER') ?: 'root');
$password = $env['DB_PASS'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log("Erreur BDD : " . $e->getMessage());
    die("Une erreur technique est survenue lors de la connexion à la base de données.");
}