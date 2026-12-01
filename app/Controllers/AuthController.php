<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Models\Utilisateur;
use App\Security\Auth;

/** Connexion / déconnexion. */
final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::estConnecte()) {
            $this->redirect('/');
        }
        $this->afficherFormulaire();
    }

    public function login(): void
    {
        $mail = trim((string) ($_POST['email'] ?? ''));
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

        if ($mail === '' || $motDePasse === '') {
            $this->afficherFormulaire('Veuillez renseigner un e-mail et un mot de passe.', $mail);
            return;
        }

        $compte = Utilisateur::verifierIdentifiants($mail, $motDePasse);
        if ($compte === null) {
            // Message volontairement identique dans les deux cas : on ne révèle pas si l'e-mail existe.
            $this->afficherFormulaire('E-mail ou mot de passe incorrect.', $mail);
            return;
        }

        $roles = Utilisateur::getRoles((int) $compte['idUtilisateur']);
        if ($roles === []) {
            $this->afficherFormulaire('Ce compte n\'a aucun rôle assigné, contactez un administrateur.', $mail);
            return;
        }

        Auth::connecter($compte, $roles);
        $this->redirect('/');
    }

    public function logout(): void
    {
        Auth::deconnecter();
        $this->redirect('/connexion');
    }

    private function afficherFormulaire(?string $erreur = null, string $mail = ''): void
    {
        View::render('auth/connexion', ['titre' => 'Connexion', 'erreur' => $erreur, 'mail' => $mail], '');
    }
}
