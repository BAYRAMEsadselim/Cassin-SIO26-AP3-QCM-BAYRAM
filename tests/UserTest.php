<?php
declare(strict_types=1);

namespace Tests;

use App\Security\Auth;
use App\Security\Authorization;
use App\Security\Permission;

/** Session de l'utilisateur connecté et droits selon ses rôles. */
final class UserTest extends TestCase
{
    private function connecter(string ...$roles): void
    {
        $_SESSION['user'] = ['id' => 7, 'nom' => 'Durand', 'prenom' => 'Paul', 'mail' => 'p@example.test', 'roles' => $roles];
    }

    public function testPersonneNestConnecteParDefaut(): void
    {
        $this->assertFalse(Auth::estConnecte());
        $this->assertSame(null, Auth::id());
        $this->assertSame([], Auth::roles());
    }

    public function testUtilisateurConnecte(): void
    {
        $this->connecter(Auth::FORMATEUR);
        $this->assertTrue(Auth::estConnecte());
        $this->assertSame(7, Auth::id());
        $this->assertTrue(Auth::aRole(Auth::FORMATEUR));
        $this->assertFalse(Auth::aRole(Auth::ADMIN));
    }

    public function testDeconnexionVideLaSession(): void
    {
        $this->connecter(Auth::ELEVE);
        Auth::deconnecter();
        $this->assertFalse(Auth::estConnecte());
    }

    public function testSeulLadministrateurGereLesMatieres(): void
    {
        $this->connecter(Auth::ADMIN);
        $this->assertTrue(Authorization::peut(Permission::GERER_MATIERES));

        $this->connecter(Auth::FORMATEUR);
        $this->assertFalse(Authorization::peut(Permission::GERER_MATIERES));

        $this->connecter(Auth::ELEVE);
        $this->assertFalse(Authorization::peut(Permission::GERER_MATIERES));
    }

    public function testFormateurEtAdminGerentLesQuestions(): void
    {
        $this->connecter(Auth::FORMATEUR);
        $this->assertTrue(Authorization::peut(Permission::GERER_QUESTIONS));
        $this->connecter(Auth::ADMIN);
        $this->assertTrue(Authorization::peut(Permission::GERER_QUESTIONS));
        $this->connecter(Auth::ELEVE);
        $this->assertFalse(Authorization::peut(Permission::GERER_QUESTIONS));
    }

    public function testRolesCumules(): void
    {
        // Un formateur qui est aussi administrateur cumule les droits des deux rôles.
        $this->connecter(Auth::FORMATEUR, Auth::ADMIN);
        $this->assertTrue(Authorization::peut(Permission::CONFIGURER_QCM));
        $this->assertTrue(Authorization::peut(Permission::GERER_COMPTES));
        $this->assertFalse(Authorization::peut(Permission::PASSER_QCM));
    }

    public function testPermissionsDeLeleve(): void
    {
        $this->assertSame([Permission::PASSER_QCM], Permission::pourRole(Auth::ELEVE));
    }
}
