<?php
declare(strict_types=1);

namespace Tests;

use App\Controllers\CompteController;
use App\Core\Router;
use App\Models\Utilisateur;
use App\Security\Auth;

/** Contrôles de saisie d'un compte (sans base de données). */
final class CompteTest extends TestCase
{
    private const OK = ['nom' => 'Durand', 'prenom' => 'Paul', 'mail' => 'paul.durand@example.test'];

    public function testCompteValide(): void
    {
        $this->assertSame([], Utilisateur::valider(self::OK, [Auth::FORMATEUR], 'motdepasse', 'motdepasse', true));
    }

    public function testChampsObligatoires(): void
    {
        $erreurs = Utilisateur::valider(['nom' => '', 'prenom' => '', 'mail' => 'pas-un-mail'], [Auth::ELEVE], 'motdepasse', 'motdepasse', true);
        $this->assertSame(3, count($erreurs));
    }

    public function testRoleObligatoireEtConnu(): void
    {
        $this->assertSame(['Choisissez au moins un rôle.'], Utilisateur::valider(self::OK, [], 'motdepasse', 'motdepasse', true));
        $this->assertSame(['Rôle inconnu.'], Utilisateur::valider(self::OK, ['pirate'], 'motdepasse', 'motdepasse', true));
    }

    public function testEtudiantNeCumulePas(): void
    {
        $this->assertSame(1, count(Utilisateur::valider(self::OK, [Auth::ELEVE, Auth::ADMIN], 'motdepasse', 'motdepasse', true)));
        $this->assertSame([], Utilisateur::valider(self::OK, [Auth::FORMATEUR, Auth::ADMIN], 'motdepasse', 'motdepasse', true));
    }

    public function testMotDePasse(): void
    {
        // Création : obligatoire, 8 caractères minimum, confirmation identique
        $this->assertSame(1, count(Utilisateur::valider(self::OK, [Auth::ELEVE], '', '', true)));
        $this->assertSame(1, count(Utilisateur::valider(self::OK, [Auth::ELEVE], 'court', 'court', true)));
        $this->assertSame(['Les deux mots de passe ne sont pas identiques.'], Utilisateur::valider(self::OK, [Auth::ELEVE], 'motdepasse', 'autrechose', true));
        // Modification : vide = inchangé
        $this->assertSame([], Utilisateur::valider(self::OK, [Auth::ELEVE], '', '', false));
    }

    public function testIdNumeriqueDansLesRoutes(): void
    {
        $router = new Router();
        $router->get('/admin/comptes/nouveau', CompteController::class, 'create');
        $router->get('/admin/comptes/{id}/modifier', CompteController::class, 'edit');
        $this->assertSame('create', $router->match('GET', '/admin/comptes/nouveau')['route']['action']);
        $this->assertSame([5], $router->match('GET', '/admin/comptes/5/modifier')['params']);
        $this->assertSame(null, $router->match('GET', '/admin/comptes/abc/modifier'), '{id} non numérique : 404');
    }
}
