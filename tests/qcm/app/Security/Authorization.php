<?php
declare(strict_types=1);

namespace App\Security;

/** Autorisation : l'utilisateur connecté a-t-il telle permission ? (union des permissions de tous ses rôles) */
final class Authorization
{
    public static function peut(Permission $permission): bool
    {
        $user = Auth::user();
        if ($user === null) {
            return false;
        }
        foreach ($user['roles'] ?? [$user['role']] as $role) {
            if (in_array($permission, Permission::pourRole($role), true)) {
                return true;
            }
        }
        return false;
    }
}
