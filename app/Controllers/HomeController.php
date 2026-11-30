<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Security\Auth;

final class HomeController extends Controller
{
    /** Après connexion : envoie chacun vers la page d'accueil de son rôle principal. */
    public function index(): void
    {
        if (Auth::aRole(Auth::ADMIN)) {
            $this->redirect('/admin/matieres');
        }
        $this->redirect('/tableau-de-bord');
    }

    /** Tableau de bord formateur / élève (les pages métier restent à construire). */
    public function dashboard(): void
    {
        $this->view('home/index', [
            'titre'      => 'Tableau de bord',
            'user'       => Auth::user(),
            'estFormateur' => Auth::aRole(Auth::FORMATEUR),
            'estEleve'     => Auth::aRole(Auth::ELEVE),
        ]);
    }
}
