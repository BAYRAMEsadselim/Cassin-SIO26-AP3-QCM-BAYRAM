<?php
declare(strict_types=1);

/**
 * Configuration générale de l'application.
 *
 * Les valeurs sensibles (base de données) ne sont jamais écrites ici :
 * elles sont lues dans le fichier .env à la racine du projet (non versionné, hors du dossier public/).
 * Modèle à copier : env.example  →  cp env.example .env
 */

if (!function_exists('chargerEnv')) {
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
                $valeur = $m[2];                                                    // entre guillemets : gardée telle quelle
            } else {
                $valeur = trim((string) preg_replace('/(^|\s+)#.*$/', '', $valeur)); // retire un commentaire « # … »
            }
            $_ENV[$cle] = $valeur;
        }
    }

    /** Valeur d'une variable d'environnement, ou $defaut si elle n'est pas définie. */
    function env(string $cle, string $defaut = ''): string
    {
        return $_ENV[$cle] ?? (getenv($cle) !== false ? (string) getenv($cle) : $defaut);
    }
}

chargerEnv(__DIR__ . '/../.env');

return [
    'app_name' => 'Plateforme QCM',
    // false par défaut : les erreurs ne sont jamais montrées aux visiteurs (elles vont dans storage/logs/app.log).
    // Sur son propre PC uniquement, on peut mettre APP_DEBUG=true dans .env pour voir le détail des erreurs.
    'debug'    => env('APP_DEBUG', 'false') === 'true',
    'timezone' => 'Europe/Paris',
    'log_file' => __DIR__ . '/../storage/logs/app.log',
];
