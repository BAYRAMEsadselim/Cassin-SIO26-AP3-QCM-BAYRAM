<?php

session_start();

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Router;
use App\Controllers\AuthController;

$router = new Router();

$authController = new AuthController();

$router->get('/connexion', [$authController, 'showLogin']);
$router->post('/connexion', [$authController, 'login']);
$router->get('/deconnexion', [$authController, 'logout']);

// Page temporaire, à remplacer par un vrai DashboardController plus tard
$router->get('/tableau-de-bord', function () {
    echo "Connecté ! Bienvenue " . htmlspecialchars($_SESSION['user_prenom'] ?? '') . "<br>";
    echo "Rôles : " . implode(', ', $_SESSION['user_roles'] ?? []) . "<br>";
    echo '<a href="/deconnexion">Se déconnecter</a>';
});

$router->run();
