<?php

// =========================================================================
// CONTRÔLEUR : GESTION DE L'AUTHENTIFICATION (CONNEXION & INSCRIPTION)
// =========================================================================
class AuthController
{
    private UserRepository $userRepo;

    public function __construct(UserRepository $userRepo)
    {
        $this->userRepo = $userRepo;
    }

    // =====================================================================
    // 1. TRAITEMENT DE LA CONNEXION & REDIRECTION PAR RÔLE
    // =====================================================================
    public function login(): void
    {
        $erreur = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierCsrfToken();

            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $user = $this->userRepo->findByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                if (!$user['actif']) {
                    $erreur = "Ce compte a été désactivé par l'administrateur.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION['utilisateur'] = [
                        'id' => $user['utilisateur_id'],
                        'nom' => $user['nom'],
                        'prenom' => $user['prenom'],
                        'email' => $user['email'],
                        'telephone' => $user['telephone'],
                        'adresse' => $user['adresse_postale'],
                        'role_id' => $user['role_id']
                    ];

                    if ($user['role_id'] == 1) {
                        header('Location: espace-admin.php');
                    } elseif ($user['role_id'] == 2) {
                        header('Location: espace-employe.php');
                    } else {
                        header('Location: espace-client.php');
                    }
                    exit;
                }
            } else {
                $erreur = "Identifiants incorrects. Vérifiez votre e-mail et votre mot de passe.";
            }
        }

        $pageTitle = "Connexion - Vite & Gourmand";
        $extraScript = "js/auth.js";
        require __DIR__ . '/../../views/connexion.php';
    }

    // =====================================================================
    // 2. TRAITEMENT DE L'INSCRIPTION CLIENT (SÉCURISÉE CSRF + CNIL)
    // =====================================================================
    public function register(): void
    {
        $erreur = "";
        $succes = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierCsrfToken();

            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telephone = trim($_POST['telephone'] ?? '');
            $adresse = trim($_POST['adresse'] ?? '');
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';

            if (empty($nom) || empty($prenom) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($telephone) || empty($adresse)) {
                $erreur = "Veuillez remplir correctement tous les champs obligatoires.";
            } elseif (!estMotDePasseValide($password)) {
                $erreur = "Le mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.";
            } elseif ($password !== $passwordConfirm) {
                $erreur = "Les deux mots de passe ne correspondent pas.";
            } elseif ($this->userRepo->findByEmail($email)) {
                $erreur = "Un compte existe déjà avec cette adresse e-mail.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $this->userRepo->createClient([
                    'email' => $email,
                    'password' => $hash,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'telephone' => $telephone,
                    'adresse' => $adresse
                ]);

                envoyerEmailNotification(
                    $email,
                    "Bienvenue chez Vite & Gourmand !",
                    "Bonjour $prenom,\n\nVotre compte client Vite & Gourmand a bien été créé. Vous pouvez dès à présent commander nos menus traiteur en ligne.\n\nÀ très vite,\nJulie & José"
                );
                $succes = "Inscription réussie ! Vous pouvez maintenant vous connecter avec votre compte.";
            }
        }

        $pageTitle = "Inscription - Vite & Gourmand";
        $extraScript = "js/auth.js";
        require __DIR__ . '/../../views/inscription.php';
    }
}