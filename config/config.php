<?php
declare(strict_types=1);

/**
 * Configuration générale de l'application.
 *
 * Les valeurs sensibles (base de données) ne sont jamais écrites ici :
 * elles sont lues dans le fichier .env à la racine du projet (non versionné).
 * Modèle à copier : env.example  →  cp env.example .env
 */

/** Lit le fichier .env (lignes CLE=valeur) et place chaque valeur dans $_ENV. */
function chargerEnv(string $fichier): void
{
    if (!is_file($fichier)) {
        return;
    }
    foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
            continue;
        }
        [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
        if (preg_match('/^(["\'])(.*)\1/', $valeur, $m)) {
            $valeur = $m[2];                                     // valeur entre guillemets : gardée telle quelle
        } else {
            $valeur = trim((string) preg_replace('/(^|\s+)#.*$/', '', $valeur)); // retire un commentaire « # … » en fin de ligne
        }
        $_ENV[$cle] = $valeur;
    }
}

/** Valeur d'une variable d'environnement, ou $defaut si elle n'est pas définie. */
function env(string $cle, string $defaut = ''): string
{
    return $_ENV[$cle] ?? (getenv($cle) !== false ? (string) getenv($cle) : $defaut);
}

chargerEnv(__DIR__ . '/../.env');

return [
    'app_name' => 'Plateforme QCM',
    // true en développement : affiche les erreurs PHP. Mettre APP_DEBUG=false en production.
    'debug'    => env('APP_DEBUG', 'true') === 'true',
    'timezone' => 'Europe/Paris',
    'log_file' => __DIR__ . '/../storage/logs/app.log',
];
