<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Classe mère des contrôleurs : affichage d'une vue, redirection, messages flash.
 */
abstract class Controller
{
    /** @param array<string, mixed> $donnees */
    protected function view(string $vue, array $donnees = []): void
    {
        View::render($vue, $donnees + ['flash' => $this->prendreFlash()]);
    }

    /** Redirige vers un chemin interne (ex. '/admin/matieres') et arrête le script. */
    protected function redirect(string $chemin): never
    {
        header('Location: ' . url($chemin));
        exit;
    }

    /** Message affiché une seule fois, sur la page suivante. $type : 'ok' ou 'erreur'. */
    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type:string, message:string}|null */
    private function prendreFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /** Arrête la requête avec une page d'erreur (404, 403…). */
    protected function abort(int $code, string $message): never
    {
        http_response_code($code);
        View::render('errors/404', ['titre' => $message], '');
        exit;
    }
}
