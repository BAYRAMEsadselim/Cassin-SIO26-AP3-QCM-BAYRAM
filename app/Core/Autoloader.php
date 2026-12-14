<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Chargement automatique des classes App\… (norme PSR-4 : App\Models\Matiere → app/Models/Matiere.php).
 * Utilise celui de Composer s'il a été généré (composer install), sinon un chargeur équivalent.
 */
final class Autoloader
{
    public static function register(string $racine): void
    {
        if (is_file($racine . '/vendor/autoload.php')) {
            require_once $racine . '/vendor/autoload.php';
            return;
        }
        spl_autoload_register(static function (string $classe) use ($racine): void {
            if (str_starts_with($classe, 'App\\')) {
                $fichier = $racine . '/app/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
                if (is_file($fichier)) {
                    require $fichier;
                }
            }
        });
    }
}
