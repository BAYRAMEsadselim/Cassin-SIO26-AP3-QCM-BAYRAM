<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;

/**
 * Table Matieres (idMatiere, nomMatiere) du schéma du professeur.
 * Verrou RG1 : une matière affectée (Enseignements) ou utilisée par un QCM n'est plus modifiable ni supprimable.
 * La base n'impose pas d'unicité du nom : le contrôle est fait ici.
 */
final class Matiere
{
    public static function all(): array
    {
        $sql = 'SELECT m.idMatiere AS id, m.nomMatiere AS libelle,
                       (EXISTS (SELECT 1 FROM Enseignements e WHERE e.idMatiere = m.idMatiere)
                     OR EXISTS (SELECT 1 FROM Qcms q WHERE q.idMatiere = m.idMatiere)) AS verrouillee
                FROM Matieres m ORDER BY m.nomMatiere';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT idMatiere AS id, nomMatiere AS libelle FROM Matieres WHERE idMatiere = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function estVerrouillee(int $id): bool
    {
        $sql = 'SELECT EXISTS (SELECT 1 FROM Enseignements WHERE idMatiere = ?)
                    OR EXISTS (SELECT 1 FROM Qcms WHERE idMatiere = ?)';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$id, $id]);
        return (bool) $stmt->fetchColumn();
    }

    /** @throws DomainException si une matière porte déjà ce nom */
    public static function create(string $libelle): int
    {
        self::verifierUnicite($libelle, null);
        $stmt = Database::pdo()->prepare('INSERT INTO Matieres (nomMatiere) VALUES (?)');
        $stmt->execute([$libelle]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @throws DomainException si la matière est verrouillée ou si le nom existe déjà */
    public static function update(int $id, string $libelle): void
    {
        if (self::estVerrouillee($id)) {
            throw new DomainException('Cette matière est affectée : elle ne peut plus être modifiée.');
        }
        self::verifierUnicite($libelle, $id);
        $stmt = Database::pdo()->prepare('UPDATE Matieres SET nomMatiere = ? WHERE idMatiere = ?');
        $stmt->execute([$libelle, $id]);
    }

    public static function delete(int $id): void
    {
        if (self::estVerrouillee($id)) {
            throw new DomainException('Cette matière est affectée : elle ne peut plus être supprimée.');
        }
        $stmt = Database::pdo()->prepare('DELETE FROM Matieres WHERE idMatiere = ?');
        $stmt->execute([$id]);
    }

    private static function verifierUnicite(string $libelle, ?int $exceptId): void
    {
        $stmt = Database::pdo()->prepare('SELECT 1 FROM Matieres WHERE nomMatiere = ? AND idMatiere <> ?');
        $stmt->execute([$libelle, $exceptId ?? 0]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Cette matière existe déjà.');
        }
    }
}
