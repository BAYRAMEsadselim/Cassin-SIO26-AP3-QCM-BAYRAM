<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Utilisateur connecté, conservé en session.
 *
 * Un utilisateur peut cumuler plusieurs rôles (table Roles) :
 * 'administrateur', 'formateur', 'eleve' (intitulés de la table TypesRoles).
 */
final class Auth
{
    public const ADMIN     = 'administrateur';
    public const FORMATEUR = 'formateur';
    public const ELEVE     = 'eleve';

    /**
     * Ouvre la session de l'utilisateur après vérification du mot de passe.
     * @param array{idUtilisateur:int|string, nom:string, prenom:string, mail:string} $compte
     * @param string[] $roles
     */
    public static function connecter(array $compte, array $roles): void
    {
        session_regenerate_id(true); // évite la fixation de session
        $_SESSION['user'] = [
            'id'     => (int) $compte['idUtilisateur'],
            'nom'    => $compte['nom'],
            'prenom' => $compte['prenom'],
            'mail'   => $compte['mail'],
            'roles'  => array_values($roles),
        ];
    }

    public static function deconnecter(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function estConnecte(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    /** @return array{id:int, nom:string, prenom:string, mail:string, roles:string[]}|null */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return $_SESSION['user']['id'] ?? null;
    }

    /** @return string[] */
    public static function roles(): array
    {
        return $_SESSION['user']['roles'] ?? [];
    }

    public static function aRole(string $role): bool
    {
        return in_array($role, self::roles(), true);
    }
}
