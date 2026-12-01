<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Accès à la table Matieres.
 *
 * Règle de gestion : une matière « affectée » (présente dans Enseignements,
 * c'est-à-dire associée à un formateur et/ou une classe, ou utilisée par un QCM)
 * ne peut plus être modifiée ni supprimée.
 */
final class Matiere
{
    public const LONGUEUR_MAX = 50; // taille de la colonne nomMatiere

    /** Condition SQL réutilisée : vrai si la matière (colonne $colonne) est affectée. */
    private static function sqlAffectee(string $colonne = 'm.idMatiere'): string
    {
        return "(EXISTS (SELECT 1 FROM Enseignements e WHERE e.idMatiere = $colonne)
                 OR EXISTS (SELECT 1 FROM Qcms q WHERE q.idMatiere = $colonne))";
    }

    /** @return array<int, array{idMatiere:int, nomMatiere:string, affectee:bool}> */
    public static function all(string $recherche = ''): array
    {
        $sql = 'SELECT m.idMatiere, m.nomMatiere, ' . self::sqlAffectee() . ' AS affectee
                FROM Matieres m';
        $params = [];
        if ($recherche !== '') {
            $sql .= ' WHERE m.nomMatiere LIKE ?';
            $params[] = '%' . $recherche . '%';
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY m.nomMatiere');
        $stmt->execute($params);

        return array_map(static fn(array $l) => [
            'idMatiere'  => (int) $l['idMatiere'],
            'nomMatiere' => (string) $l['nomMatiere'],
            'affectee'   => (bool) $l['affectee'],
        ], $stmt->fetchAll());
    }

    /** @return array{idMatiere:int, nomMatiere:string, affectee:bool}|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT m.idMatiere, m.nomMatiere, ' . self::sqlAffectee() . ' AS affectee
             FROM Matieres m WHERE m.idMatiere = ?'
        );
        $stmt->execute([$id]);
        $l = $stmt->fetch();
        if (!$l) {
            return null;
        }
        return ['idMatiere' => (int) $l['idMatiere'], 'nomMatiere' => (string) $l['nomMatiere'], 'affectee' => (bool) $l['affectee']];
    }

    public static function create(string $nom): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO Matieres (nomMatiere) VALUES (?)');
        $stmt->execute([$nom]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** Modifie le nom, uniquement si la matière existe et n'est pas affectée. @return bool false si refusé */
    public static function update(int $id, string $nom): bool
    {
        $matiere = self::find($id);
        if ($matiere === null || $matiere['affectee']) {
            return false;
        }
        // La condition est répétée dans la requête au cas où une affectation arriverait entre-temps.
        $stmt = Database::pdo()->prepare(
            'UPDATE Matieres SET nomMatiere = ? WHERE idMatiere = ? AND NOT ' . self::sqlAffectee('Matieres.idMatiere')
        );
        $stmt->execute([$nom, $id]);
        return true;
    }

    /** Supprime la matière, uniquement si elle n'est pas affectée. @return bool false si refusé */
    public static function delete(int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM Matieres WHERE idMatiere = ? AND NOT ' . self::sqlAffectee('Matieres.idMatiere')
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /** Vrai si une autre matière porte déjà ce nom (sans tenir compte de la casse). */
    public static function nomExiste(string $nom, ?int $saufId = null): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM Matieres WHERE LOWER(nomMatiere) = LOWER(?) AND idMatiere <> ?'
        );
        $stmt->execute([$nom, $saufId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Contrôle de saisie (sans accès à la base, donc testable unitairement).
     * @return string[] liste des erreurs, vide si le nom est valide
     */
    public static function valider(string $nom): array
    {
        $erreurs = [];
        if ($nom === '') {
            $erreurs[] = 'Le nom de la matière est obligatoire.';
        } elseif (mb_strlen($nom) > self::LONGUEUR_MAX) {
            $erreurs[] = 'Le nom de la matière ne doit pas dépasser ' . self::LONGUEUR_MAX . ' caractères.';
        }
        return $erreurs;
    }

    /** Nettoie la saisie : espaces en trop retirés. */
    public static function normaliser(string $nom): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $nom));
    }
}
