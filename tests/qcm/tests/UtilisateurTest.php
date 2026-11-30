<?php
declare(strict_types=1);

use App\Models\Utilisateur;
use App\Security\Authorization;
use App\Security\Permission;

test("le rôle principal suit l'ordre admin, formateur, étudiant", function () {
    verifierEgal('admin', Utilisateur::rolePrincipal(['etudiant', 'admin']));
    verifierEgal('formateur', Utilisateur::rolePrincipal(['etudiant', 'formateur']));
    verifierEgal('etudiant', Utilisateur::rolePrincipal(['etudiant']));
    verifierEgal('', Utilisateur::rolePrincipal([]));
});

test('un utilisateur avec deux rôles cumule leurs permissions', function () {
    $_SESSION['user'] = ['id' => 1, 'role' => 'formateur', 'roles' => ['formateur', 'etudiant']];
    verifier(Authorization::peut(Permission::GERER_QCM), 'le formateur crée des QCM');
    verifier(Authorization::peut(Permission::PASSER_QCM), "l'étudiant passe des QCM");
    verifier(!Authorization::peut(Permission::GERER_COMPTES), 'pas de gestion des comptes');
});

test("sans session, aucune permission n'est accordée", function () {
    unset($_SESSION['user']);
    verifier(!Authorization::peut(Permission::PASSER_QCM));
});
