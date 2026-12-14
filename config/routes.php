<?php
declare(strict_types=1);

/**
 * Liste des routes de l'application : (méthode HTTP, URL) → Contrôleur::méthode, avec ses contrôles d'accès.
 * Chargé par App\Core\App::run(). Documentation : docs/technique/api.md
 */

use App\Controllers\AuthController;
use App\Controllers\ClasseController;
use App\Controllers\CompteController;
use App\Controllers\HomeController;
use App\Controllers\MatiereController;
use App\Controllers\MotClefController;
use App\Controllers\QuestionController;
use App\Controllers\UserController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\AuthorizationMiddleware;
use App\Security\Permission;

return static function (Router $router): void {
    $connecte = new AuthMiddleware();
    /** Contrôles d'une page protégée : être connecté ET avoir la permission. */
    $admin = fn(Permission $permission): array => [$connecte, new AuthorizationMiddleware($permission)];

    // Authentification (publique)
    $router->get('/connexion', AuthController::class, 'showLogin');
    $router->post('/connexion', AuthController::class, 'login');
    $router->post('/deconnexion', AuthController::class, 'logout');

    // Accueil et profil (tout utilisateur connecté)
    $router->get('/', HomeController::class, 'index', [$connecte]);
    $router->get('/tableau-de-bord', HomeController::class, 'dashboard', [$connecte]);
    $router->get('/profil', UserController::class, 'profile', [$connecte]);

    // Administration : matières
    $acces = $admin(Permission::GERER_MATIERES);
    $router->get('/admin/matieres', MatiereController::class, 'index', $acces);
    $router->post('/admin/matieres', MatiereController::class, 'store', $acces);
    $router->get('/admin/matieres/{id}/modifier', MatiereController::class, 'edit', $acces);
    $router->post('/admin/matieres/{id}', MatiereController::class, 'update', $acces);
    $router->post('/admin/matieres/{id}/supprimer', MatiereController::class, 'destroy', $acces);

    // Administration : comptes utilisateurs
    $acces = $admin(Permission::GERER_COMPTES);
    $router->get('/admin/comptes', CompteController::class, 'index', $acces);
    $router->get('/admin/comptes/nouveau', CompteController::class, 'create', $acces);
    $router->post('/admin/comptes', CompteController::class, 'store', $acces);
    $router->get('/admin/comptes/{id}/modifier', CompteController::class, 'edit', $acces);
    $router->post('/admin/comptes/{id}', CompteController::class, 'update', $acces);
    $router->post('/admin/comptes/{id}/supprimer', CompteController::class, 'destroy', $acces);

    // Administration : classes, avec leurs étudiants et leurs matières/formateurs
    $acces = $admin(Permission::GERER_CLASSES);
    $router->get('/admin/classes', ClasseController::class, 'index', $acces);
    $router->post('/admin/classes', ClasseController::class, 'store', $acces);
    $router->get('/admin/classes/{id}', ClasseController::class, 'show', $acces);
    $router->post('/admin/classes/{id}', ClasseController::class, 'update', $acces);
    $router->post('/admin/classes/{id}/supprimer', ClasseController::class, 'destroy', $acces);
    $router->post('/admin/classes/{id}/etudiants', ClasseController::class, 'inscrire', $acces);
    $router->post('/admin/classes/{id}/etudiants/{idEleve}/retirer', ClasseController::class, 'desinscrire', $acces);
    $router->post('/admin/classes/{id}/enseignements', ClasseController::class, 'ajouterEnseignement', $acces);
    $router->post('/admin/classes/{id}/enseignements/{idEnseignement}/retirer', ClasseController::class, 'retirerEnseignement', $acces);

    // Banque de questions (formateurs et administrateurs)
    $acces = $admin(Permission::GERER_QUESTIONS);
    $router->get('/questions', QuestionController::class, 'index', $acces);
    $router->get('/questions/nouvelle', QuestionController::class, 'create', $acces);
    $router->post('/questions', QuestionController::class, 'store', $acces);
    $router->get('/questions/{id}', QuestionController::class, 'show', $acces);
    $router->get('/questions/{id}/modifier', QuestionController::class, 'edit', $acces);
    $router->post('/questions/{id}', QuestionController::class, 'update', $acces);
    $router->post('/questions/{id}/supprimer', QuestionController::class, 'destroy', $acces);
    $router->post('/questions/{id}/dupliquer', QuestionController::class, 'duplicate', $acces);

    // Administration : mots clefs thématiques
    $acces = $admin(Permission::GERER_MOTS_CLEFS);
    $router->get('/admin/mots-clefs', MotClefController::class, 'index', $acces);
    $router->post('/admin/mots-clefs', MotClefController::class, 'store', $acces);
    $router->get('/admin/mots-clefs/{id}/modifier', MotClefController::class, 'edit', $acces);
    $router->post('/admin/mots-clefs/{id}', MotClefController::class, 'update', $acces);
    $router->post('/admin/mots-clefs/{id}/supprimer', MotClefController::class, 'destroy', $acces);
};
