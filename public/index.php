<?php
declare(strict_types=1);

/**
 * Point d'entrée unique de l'application : toutes les URL arrivent ici (voir .htaccess).
 */

$racine = dirname(__DIR__);

// --- Chargement automatique des classes App\... (PSR-4 → dossier app/) ---
if (is_file($racine . '/vendor/autoload.php')) {
    require $racine . '/vendor/autoload.php';          // après « composer install »
} else {
    spl_autoload_register(function (string $classe) use ($racine): void {
        if (str_starts_with($classe, 'App\\')) {
            $fichier = $racine . '/app/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
            if (is_file($fichier)) {
                require $fichier;
            }
        }
    });
}
require $racine . '/app/Core/helpers.php';
$config = require $racine . '/config/config.php';

// --- Réglages PHP ---
date_default_timezone_set($config['timezone']);
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $config['log_file']);
error_reporting(E_ALL);

session_start([
    'cookie_httponly' => true,      // cookie de session illisible en JavaScript
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

// Sous-dossier éventuel (ex. http://localhost/Cassin-SIO26-AP3-QCM-BAYRAM/public)
base_path(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])));

// --- Routes ---
use App\Controllers\AuthController;
use App\Controllers\ClasseController;
use App\Controllers\CompteController;
use App\Controllers\HomeController;
use App\Controllers\MatiereController;
use App\Controllers\MotClefController;
use App\Controllers\UserController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\AuthorizationMiddleware;
use App\Security\Permission;

$router = new Router();
$connecte = new AuthMiddleware();

// Authentification (publique)
$router->get('/connexion', AuthController::class, 'showLogin');
$router->post('/connexion', AuthController::class, 'login');
$router->post('/deconnexion', AuthController::class, 'logout');

// Accueil et profil (tout utilisateur connecté)
$router->get('/', HomeController::class, 'index', [$connecte]);
$router->get('/tableau-de-bord', HomeController::class, 'dashboard', [$connecte]);
$router->get('/profil', UserController::class, 'profile', [$connecte]);

// Administration : matières (CRUD)
$admMatieres = [$connecte, new AuthorizationMiddleware(Permission::GERER_MATIERES)];
$router->get('/admin/matieres', MatiereController::class, 'index', $admMatieres);
$router->post('/admin/matieres', MatiereController::class, 'store', $admMatieres);
$router->get('/admin/matieres/{id}/modifier', MatiereController::class, 'edit', $admMatieres);
$router->post('/admin/matieres/{id}', MatiereController::class, 'update', $admMatieres);
$router->post('/admin/matieres/{id}/supprimer', MatiereController::class, 'destroy', $admMatieres);

// Administration : comptes utilisateurs (CRUD)
$admComptes = [$connecte, new AuthorizationMiddleware(Permission::GERER_COMPTES)];
$router->get('/admin/comptes', CompteController::class, 'index', $admComptes);
$router->get('/admin/comptes/nouveau', CompteController::class, 'create', $admComptes);
$router->post('/admin/comptes', CompteController::class, 'store', $admComptes);
$router->get('/admin/comptes/{id}/modifier', CompteController::class, 'edit', $admComptes);
$router->post('/admin/comptes/{id}', CompteController::class, 'update', $admComptes);
$router->post('/admin/comptes/{id}/supprimer', CompteController::class, 'destroy', $admComptes);

// Administration : classes, avec leurs étudiants et leurs matières/formateurs
$admClasses = [$connecte, new AuthorizationMiddleware(Permission::GERER_CLASSES)];
$router->get('/admin/classes', ClasseController::class, 'index', $admClasses);
$router->post('/admin/classes', ClasseController::class, 'store', $admClasses);
$router->get('/admin/classes/{id}', ClasseController::class, 'show', $admClasses);
$router->post('/admin/classes/{id}', ClasseController::class, 'update', $admClasses);
$router->post('/admin/classes/{id}/supprimer', ClasseController::class, 'destroy', $admClasses);
$router->post('/admin/classes/{id}/etudiants', ClasseController::class, 'inscrire', $admClasses);
$router->post('/admin/classes/{id}/etudiants/{idEleve}/retirer', ClasseController::class, 'desinscrire', $admClasses);
$router->post('/admin/classes/{id}/enseignements', ClasseController::class, 'ajouterEnseignement', $admClasses);
$router->post('/admin/classes/{id}/enseignements/{idEnseignement}/retirer', ClasseController::class, 'retirerEnseignement', $admClasses);

// Administration : mots clefs thématiques (CRUD)
$admMotsClefs = [$connecte, new AuthorizationMiddleware(Permission::GERER_MOTS_CLEFS)];
$router->get('/admin/mots-clefs', MotClefController::class, 'index', $admMotsClefs);
$router->post('/admin/mots-clefs', MotClefController::class, 'store', $admMotsClefs);
$router->get('/admin/mots-clefs/{id}/modifier', MotClefController::class, 'edit', $admMotsClefs);
$router->post('/admin/mots-clefs/{id}', MotClefController::class, 'update', $admMotsClefs);
$router->post('/admin/mots-clefs/{id}/supprimer', MotClefController::class, 'destroy', $admMotsClefs);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
