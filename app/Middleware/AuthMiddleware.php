<?php

namespace App\Middleware;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /connexion');
            exit;
        }
    }

    /**
     * Vérifie que l'utilisateur possède au moins un des rôles autorisés.
     * Exemple : (new AuthMiddleware())->handleRole(['administrateur']);
     * Un utilisateur formateur ET administrateur passera les deux vérifications.
     */
    public function handleRole(array $rolesAutorises): void
    {
        $this->handle(); // vérifie d'abord qu'on est connecté

        $rolesUtilisateur = $_SESSION['user_roles'] ?? [];
        $aUnRoleAutorise = count(array_intersect($rolesUtilisateur, $rolesAutorises)) > 0;

        if (!$aUnRoleAutorise) {
            http_response_code(403);
            echo "Accès refusé : vous n'avez pas les droits nécessaires.";
            exit;
        }
    }
}
