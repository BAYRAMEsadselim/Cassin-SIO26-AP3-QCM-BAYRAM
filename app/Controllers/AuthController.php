<?php

namespace App\Controllers;

use App\Models\Utilisateur;

class AuthController
{
    public function showLogin(): void
    {
        require __DIR__ . '/../Views/auth/connexion.php';
    }

    public function login(): void
    {
        $mail = trim($_POST['email'] ?? '');
        $motDePasse = $_POST['mot_de_passe'] ?? '';

        if ($mail === '' || $motDePasse === '') {
            $erreur = 'Veuillez renseigner un email et un mot de passe.';
            require __DIR__ . '/../Views/auth/connexion.php';
            return;
        }

        $compte = Utilisateur::findByEmail($mail);

        if (!$compte || !password_verify($motDePasse, $compte['motDePasse'])) {
            $erreur = 'Email ou mot de passe incorrect.';
            require __DIR__ . '/../Views/auth/connexion.php';
            return;
        }

        $roles = Utilisateur::getRoles($compte['idUtilisateur']);

        if (empty($roles)) {
            $erreur = 'Ce compte n\'a aucun rôle assigné, contactez un administrateur.';
            require __DIR__ . '/../Views/auth/connexion.php';
            return;
        }

        // Connexion réussie : on stocke les infos utiles en session
        $_SESSION['user_id'] = $compte['idUtilisateur'];
        $_SESSION['user_roles'] = $roles; // tableau, un utilisateur peut avoir plusieurs rôles
        $_SESSION['user_nom'] = $compte['nom'];
        $_SESSION['user_prenom'] = $compte['prenom'];

        header('Location: /tableau-de-bord');
        exit;
    }

    public function logout(): void
    {
        session_unset();
        session_destroy();
        header('Location: /connexion');
        exit;
    }
}
