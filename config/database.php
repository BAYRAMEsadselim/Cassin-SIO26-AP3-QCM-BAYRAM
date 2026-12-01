<?php
declare(strict_types=1);

/**
 * Paramètres de connexion à la base MariaDB, lus dans le fichier .env.
 * Ne jamais écrire de mot de passe ici : ce fichier est versionné.
 */
return [
    'host'    => env('DB_HOST', 'localhost'),
    'name'    => env('DB_NAME', 'qcm_db'),
    'user'    => env('DB_USER', 'qcm_user'),
    'pass'    => env('DB_PASSWORD'),
    'charset' => env('DB_CHARSET', 'utf8mb4'),
];
