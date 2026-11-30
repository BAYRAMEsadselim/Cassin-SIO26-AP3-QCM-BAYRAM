<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\View;
use App\Security\Authorization;
use App\Security\Permission;

/**
 * Exige une permission précise (voir Permission::roles()). À placer après AuthMiddleware :
 *   [new AuthMiddleware(), new AuthorizationMiddleware(Permission::GERER_MATIERES)]
 */
final class AuthorizationMiddleware implements MiddlewareInterface
{
    public function __construct(private Permission $permission)
    {
    }

    public function handle(): void
    {
        if (!Authorization::peut($this->permission)) {
            http_response_code(403);
            View::render('errors/404', ['titre' => 'Accès refusé : vous n\'avez pas les droits nécessaires.'], '');
            exit;
        }
    }
}
