<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Accès à la table Utilisateurs (et à ses rôles via Roles / TypesRoles).
 */
final class Utilisateur
{
    /** @return array<string, mixed>|null le compte, ou null s'il n'existe pas */
    public static function findByEmail(string $mail): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM Utilisateurs WHERE mail = ?');
        $stmt->execute([$mail]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function find(int $idUtilisateur): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT idUtilisateur, nom, prenom, mail FROM Utilisateurs WHERE idUtilisateur = ?'
        );
        $stmt->execute([$idUtilisateur]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Intitulés des rôles d'un utilisateur, ex. ['formateur', 'administrateur'].
     * @return string[]
     */
    public static function getRoles(int $idUtilisateur): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT tr.intitule
             FROM Roles r
             JOIN TypesRoles tr ON tr.idRole = r.idRole
             WHERE r.idUtilisateur = ?'
        );
        $stmt->execute([$idUtilisateur]);
        return array_column($stmt->fetchAll(), 'intitule');
    }

    /** Vérifie un couple e-mail / mot de passe. @return array<string, mixed>|null le compte si correct */
    public static function verifierIdentifiants(string $mail, string $motDePasse): ?array
    {
        $compte = self::findByEmail($mail);
        if ($compte === null || !password_verify($motDePasse, (string) $compte['motDePasse'])) {
            return null;
        }
        return $compte;
    }
}
