<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Répond à la question « l'utilisateur connecté a-t-il le droit de… ? ».
 * Utilisable dans un middleware (AuthorizationMiddleware) comme dans une vue
 * (ex. n'afficher un lien que si Authorization::peut(Permission::GERER_MATIERES)).
 */
final class Authorization
{
    public static function peut(Permission $permission): bool
    {
        return count(array_intersect(Auth::roles(), $permission->roles())) > 0;
    }
}
