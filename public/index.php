<?php
declare(strict_types=1);

// Point d'entrée unique : Apache envoie ici toutes les requêtes (voir config/apache/qcm.conf).
$racine = dirname(__DIR__);
require $racine . '/app/Core/Autoloader.php';
App\Core\Autoloader::register($racine);
(new App\Core\App($racine))->run();
