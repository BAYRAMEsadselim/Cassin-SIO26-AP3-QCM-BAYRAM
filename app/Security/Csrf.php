<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Protection CSRF : un jeton aléatoire est stocké en session et doit être renvoyé
 * par chaque formulaire POST (champ caché _csrf, voir csrf_field())
 * ou par chaque appel fetch (en-tête X-CSRF-Token, voir public/assets/js/ApiClient.js).
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function estValide(?string $jeton): bool
    {
        return is_string($jeton) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $jeton);
    }

    /** Arrête la requête (419) si le jeton envoyé est absent ou faux. */
    public static function verify(): void
    {
        $jeton = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::estValide($jeton)) {
            http_response_code(419);
            exit('Session expirée ou formulaire invalide. Rechargez la page et recommencez.');
        }
    }
}
