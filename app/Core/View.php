<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Affiche une vue de app/Views, insérée dans la mise en page commune (app/Views/layout.php).
 *
 *   View::render('admin/matieres/index', ['matieres' => $liste]);
 * Dans la vue, chaque clé du tableau devient une variable ($matieres).
 */
final class View
{
    private const DOSSIER = __DIR__ . '/../Views/';

    /** @param array<string, mixed> $donnees */
    public static function render(string $vue, array $donnees = [], string $layout = 'layout'): void
    {
        $contenu = self::capture($vue, $donnees);
        if ($layout === '') {
            echo $contenu;
            return;
        }
        echo self::capture($layout, $donnees + ['contenu' => $contenu]);
    }

    /** @param array<string, mixed> $donnees */
    private static function capture(string $vue, array $donnees): string
    {
        $fichier = self::DOSSIER . $vue . '.php';
        if (!is_file($fichier)) {
            throw new \RuntimeException("Vue introuvable : $vue");
        }
        // La vue s'exécute dans une fonction à part : seules les données passées y sont visibles,
        // et une clé peut porter n'importe quel nom (même « donnees » ou « vue »).
        $afficher = static function (string $__fichier, array $__donnees): void {
            extract($__donnees, EXTR_SKIP);
            require $__fichier;
        };
        ob_start();
        try {
            $afficher($fichier, $donnees);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
