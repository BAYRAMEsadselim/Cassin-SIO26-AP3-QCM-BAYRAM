<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Models\Utilisateur;
use App\Security\Auth;
use App\Security\LimiteurConnexion;

/** Connexion / déconnexion. */
final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::estConnecte()) {
            $this->redirect('/');
        }
        // Message éventuel laissé par App (session expirée)
        $info = $_SESSION['info_connexion'] ?? null;
        unset($_SESSION['info_connexion']);
        $this->afficherFormulaire(null, '', $info);
    }

    public function login(): void
    {
        $mail = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');
        $limiteur = new LimiteurConnexion();

        if ($mail === '' || $motDePasse === '') {
            $this->afficherFormulaire('Veuillez renseigner un e-mail et un mot de passe.', $mail);
            return;
        }

        // Trop d'échecs récents pour ce compte depuis cette adresse : on refuse sans même vérifier.
        $attente = $limiteur->attenteRestante($ip, $mail);
        if ($attente > 0) {
            $minutes = (int) ceil($attente / 60);
            $this->afficherFormulaire("Trop de tentatives de connexion. Réessayez dans $minutes minute(s).", $mail);
            return;
        }

        $compte = Utilisateur::verifierIdentifiants($mail, $motDePasse);
        if ($compte === null) {
            $limiteur->enregistrerEchec($ip, $mail);
            // Message volontairement identique dans les deux cas : on ne révèle pas si l'e-mail existe.
            $this->afficherFormulaire('E-mail ou mot de passe incorrect.', $mail);
            return;
        }

        $roles = Utilisateur::getRoles((int) $compte['idUtilisateur']);
        if ($roles === []) {
            $this->afficherFormulaire('Ce compte n\'a aucun rôle assigné, contactez un administrateur.', $mail);
            return;
        }

        $limiteur->effacer($ip, $mail);
        Auth::connecter($compte, $roles);
        $this->redirect('/');
    }

    public function logout(): void
    {
        Auth::deconnecter();
        $this->redirect('/connexion');
    }

    private function afficherFormulaire(?string $erreur = null, string $mail = '', ?string $info = null): void
    {
        View::render('auth/connexion', [
            'titre'  => 'Connexion',
            'erreur' => $erreur,
            'info'   => $info,
            'mail'   => $mail,
        ], '');
    }
}
