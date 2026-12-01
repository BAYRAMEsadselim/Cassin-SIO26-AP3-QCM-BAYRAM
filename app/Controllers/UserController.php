<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Utilisateur;
use App\Security\Auth;

/** Pages liées au compte de l'utilisateur connecté. */
final class UserController extends Controller
{
    public function profile(): void
    {
        $compte = Utilisateur::find((int) Auth::id());
        if ($compte === null) {
            $this->abort(404, 'Compte introuvable.');
        }
        $this->view('user/profile', [
            'titre'  => 'Mon profil',
            'compte' => $compte,
            'roles'  => Auth::roles(),
        ]);
    }
}
