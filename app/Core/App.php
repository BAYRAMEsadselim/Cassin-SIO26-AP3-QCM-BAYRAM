<?php
declare(strict_types=1);

namespace App\Core;

use App\Security\Auth;

/**
 * Démarrage de l'application, appelé par public/index.php pour chaque requête :
 * configuration, gestion des erreurs, en-têtes de sécurité, session, puis routage.
 */
final class App
{
    /** Durée d'inactivité (en secondes) au bout de laquelle l'utilisateur est déconnecté. */
    public const INACTIVITE_MAX = 1800;

    public function __construct(private string $racine)
    {
    }

    public function run(): void
    {
        require_once $this->racine . '/app/Core/helpers.php';
        $config = require $this->racine . '/config/config.php';

        $this->configurerErreurs($config['debug'], $config['log_file']);
        date_default_timezone_set($config['timezone']);
        $this->envoyerEntetesSecurite();
        $this->demarrerSession();

        // Préfixe éventuel si le site est servi dans un sous-dossier
        base_path(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')));

        $router = new Router();
        (require $this->racine . '/config/routes.php')($router);
        $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
    }

    /**
     * En production (APP_DEBUG=false) : aucune erreur n'est montrée au visiteur, seulement une page générique ;
     * le détail (message, fichier, ligne) est écrit dans storage/logs/app.log.
     */
    private function configurerErreurs(bool $debug, string $fichierLog): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $fichierLog);

        set_exception_handler(static function (\Throwable $e) use ($debug): void {
            error_log(sprintf('%s: %s dans %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
            if (!headers_sent()) {
                http_response_code(500);
            }
            if ($debug) {
                echo '<pre>' . e((string) $e) . '</pre>';
                return;
            }
            View::render('errors/404', ['titre' => 'Une erreur est survenue. Réessayez dans quelques instants.'], '');
        });
    }

    /** En-têtes HTTP qui limitent les attaques courantes (XSS, clickjacking, détection de type…). */
    private function envoyerEntetesSecurite(): void
    {
        header_remove('X-Powered-By');                          // ne pas révéler la version de PHP
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');                        // le site ne peut pas être affiché dans une iframe
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; "
             . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('Cache-Control: no-store');                      // pas de page privée gardée en cache après déconnexion
    }

    private function demarrerSession(): void
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_name('QCM_SESSION');
        session_start([
            'cookie_httponly'  => true,     // cookie illisible en JavaScript
            'cookie_samesite'  => 'Lax',    // non envoyé par les formulaires d'autres sites
            'cookie_secure'    => $https,   // uniquement en HTTPS quand le site l'utilise
            'use_strict_mode'  => true,     // refuse un identifiant de session inventé
            'use_only_cookies' => true,
        ]);

        // Déconnexion automatique après une période d'inactivité
        if (Auth::estConnecte() && time() - (int) ($_SESSION['derniere_activite'] ?? time()) > self::INACTIVITE_MAX) {
            Auth::deconnecter();
            $_SESSION['info_connexion'] = 'Votre session a expiré après ' . intdiv(self::INACTIVITE_MAX, 60)
                . ' minutes d\'inactivité. Reconnectez-vous.';
        }
        $_SESSION['derniere_activite'] = time();
    }
}
