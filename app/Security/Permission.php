<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Liste des actions protégées de la plateforme et rôles autorisés pour chacune.
 * Ajouter ici une nouvelle permission plutôt que de tester les rôles dans les contrôleurs.
 */
enum Permission: string
{
    // Administrateur
    case GERER_MATIERES   = 'gerer_matieres';
    case GERER_COMPTES    = 'gerer_comptes';
    case GERER_CLASSES    = 'gerer_classes';
    case GERER_MOTS_CLEFS = 'gerer_mots_clefs';
    // Formateur ou administrateur
    case GERER_QUESTIONS  = 'gerer_questions';
    // Formateur
    case CONFIGURER_QCM   = 'configurer_qcm';
    // Élève
    case PASSER_QCM       = 'passer_qcm';

    /** @return string[] rôles (intitulés TypesRoles) qui disposent de cette permission */
    public function roles(): array
    {
        return match ($this) {
            self::GERER_MATIERES, self::GERER_COMPTES,
            self::GERER_CLASSES, self::GERER_MOTS_CLEFS => [Auth::ADMIN],
            self::GERER_QUESTIONS                       => [Auth::ADMIN, Auth::FORMATEUR],
            self::CONFIGURER_QCM                        => [Auth::FORMATEUR],
            self::PASSER_QCM                            => [Auth::ELEVE],
        };
    }

    /** @return Permission[] toutes les permissions accordées à un rôle */
    public static function pourRole(string $role): array
    {
        return array_values(array_filter(self::cases(), fn(self $p) => in_array($role, $p->roles(), true)));
    }
}
