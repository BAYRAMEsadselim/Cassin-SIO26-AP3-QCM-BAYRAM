<?php

namespace App\Models;

use App\Core\Database;

class Utilisateur
{
    public static function findByEmail(string $mail): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM Utilisateurs WHERE mail = ?');
        $stmt->execute([$mail]);
        $resultat = $stmt->fetch();

        return $resultat ?: null;
    }

    /**
     * Retourne la liste des rôles (intitulés) d'un utilisateur, ex: ['formateur', 'administrateur']
     */
    public static function getRoles(int $idUtilisateur): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT tr.intitule
             FROM Roles r
             JOIN TypesRoles tr ON tr.idRole = r.idRole
             WHERE r.idUtilisateur = ?'
        );
        $stmt->execute([$idUtilisateur]);

        return array_column($stmt->fetchAll(), 'intitule');
    }
}
