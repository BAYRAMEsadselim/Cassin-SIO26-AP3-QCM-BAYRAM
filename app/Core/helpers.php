<?php
declare(strict_types=1);

/**
 * Petites fonctions globales utilisées surtout dans les vues.
 */

/** Échappe une valeur pour l'affichage HTML (protection XSS). À utiliser pour TOUT affichage de donnée. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Préfixe du site quand il n'est pas servi à la racine
 * (ex. http://localhost/Cassin-SIO26-AP3-QCM-BAYRAM/public). Fixé une fois par public/index.php.
 */
function base_path(?string $nouveau = null): string
{
    static $base = '';
    if ($nouveau !== null) {
        $base = rtrim($nouveau, '/');
    }
    return $base;
}

/** Construit une URL interne : url('/admin/matieres') → '/…/public/admin/matieres'. */
function url(string $chemin = '/'): string
{
    return base_path() . '/' . ltrim($chemin, '/');
}

/** Champ caché contenant le jeton CSRF, à placer dans chaque formulaire POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Security\Csrf::token()) . '">';
}
