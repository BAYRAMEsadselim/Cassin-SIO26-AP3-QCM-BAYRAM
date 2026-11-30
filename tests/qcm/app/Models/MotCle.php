<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use PDOException;

/**
 * Table MotsClefs (IdMotClef, libelle) du schéma du professeur.
 * Verrou RG2 : un mot-clé rattaché à une question (table Qualifications) n'est plus modifiable ni supprimable.
 */
final class MotCle
{
    public static function all(): array
    {
        $sql = 'SELECT k.IdMotClef AS id, k.libelle,
                       (SELECT COUNT(*) FROM Qualifications q WHERE q.IdMotClef = k.IdMotClef) AS nb_questions
                FROM MotsClefs k ORDER BY k.libelle';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT IdMotClef AS id, libelle FROM MotsClefs WHERE IdMotClef = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function estVerrouille(int $id): bool
    {
        $stmt = Database::pdo()->prepare('SELECT EXISTS (SELECT 1 FROM Qualifications WHERE IdMotClef = ?)');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /** @throws DomainException si le mot-clé existe déjà */
    public static function create(string $libelle): int
    {
        self::verifierUnicite($libelle, null);
        $stmt = Database::pdo()->prepare('INSERT INTO MotsClefs (libelle) VALUES (?)');
        $stmt->execute([$libelle]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @throws DomainException si le mot-clé est verrouillé ou existe déjà */
    public static function update(int $id, string $libelle): void
    {
        if (self::estVerrouille($id)) {
            throw new DomainException('Ce mot-clé est utilisé par une question : il ne peut plus être modifié.');
        }
        self::verifierUnicite($libelle, $id);
        $stmt = Database::pdo()->prepare('UPDATE MotsClefs SET libelle = ? WHERE IdMotClef = ?');
        $stmt->execute([$libelle, $id]);
    }

    public static function delete(int $id): void
    {
        if (self::estVerrouille($id)) {
            throw new DomainException('Ce mot-clé est utilisé par une question : il ne peut plus être supprimé.');
        }
        try {
            $stmt = Database::pdo()->prepare('DELETE FROM MotsClefs WHERE IdMotClef = ?');
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // encore référencé par un QCM (table Cibles)
                throw new DomainException('Ce mot-clé est utilisé par un QCM : suppression impossible.');
            }
            throw $e;
        }
    }

    private static function verifierUnicite(string $libelle, ?int $exceptId): void
    {
        $stmt = Database::pdo()->prepare('SELECT 1 FROM MotsClefs WHERE libelle = ? AND IdMotClef <> ?');
        $stmt->execute([$libelle, $exceptId ?? 0]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Ce mot-clé existe déjà.');
        }
    }
}
