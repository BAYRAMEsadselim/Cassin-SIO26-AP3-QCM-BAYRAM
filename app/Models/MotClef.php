<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Accès à la table MotsClefs.
 *
 * Règle de gestion : un mot clef « utilisé » ne peut plus être modifié ni supprimé.
 * Il est utilisé s'il qualifie au moins une question (table Qualifications)
 * ou s'il sert de thème à un QCM (table Cibles).
 */
final class MotClef
{
    public const LONGUEUR_MAX = 50; // taille de la colonne libelle

    /** Nombre de questions qualifiées par le mot clef de la colonne $colonne. */
    private static function sqlNbQuestions(string $colonne = 'k.IdMotClef'): string
    {
        return "(SELECT COUNT(*) FROM Qualifications ql WHERE ql.IdMotClef = $colonne)";
    }

    /** Condition SQL : vrai si le mot clef de la colonne $colonne est utilisé. */
    private static function sqlUtilise(string $colonne = 'k.IdMotClef'): string
    {
        return "(EXISTS (SELECT 1 FROM Qualifications ql WHERE ql.IdMotClef = $colonne)
                 OR EXISTS (SELECT 1 FROM Cibles c WHERE c.IdMotClef = $colonne))";
    }

    /** @return array<int, array{IdMotClef:int, libelle:string, nbQuestions:int, utilise:bool}> */
    public static function all(string $recherche = ''): array
    {
        $sql = 'SELECT k.IdMotClef, k.libelle, ' . self::sqlNbQuestions() . ' AS nbQuestions, '
             . self::sqlUtilise() . ' AS utilise FROM MotsClefs k';
        $params = [];
        if ($recherche !== '') {
            $sql .= ' WHERE k.libelle LIKE ?';
            $params[] = '%' . $recherche . '%';
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY k.libelle');
        $stmt->execute($params);

        return array_map([self::class, 'hydrater'], $stmt->fetchAll());
    }

    /** @return array{IdMotClef:int, libelle:string, nbQuestions:int, utilise:bool}|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT k.IdMotClef, k.libelle, ' . self::sqlNbQuestions() . ' AS nbQuestions, '
            . self::sqlUtilise() . ' AS utilise FROM MotsClefs k WHERE k.IdMotClef = ?'
        );
        $stmt->execute([$id]);
        $ligne = $stmt->fetch();
        return $ligne ? self::hydrater($ligne) : null;
    }

    public static function create(string $libelle): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO MotsClefs (libelle) VALUES (?)');
        $stmt->execute([$libelle]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** Renomme le mot clef, uniquement s'il existe et n'est pas utilisé. @return bool false si refusé */
    public static function update(int $id, string $libelle): bool
    {
        $motClef = self::find($id);
        if ($motClef === null || $motClef['utilise']) {
            return false;
        }
        // La condition est répétée dans la requête au cas où une question l'utiliserait entre-temps.
        $stmt = Database::pdo()->prepare(
            'UPDATE MotsClefs SET libelle = ? WHERE IdMotClef = ? AND NOT ' . self::sqlUtilise('MotsClefs.IdMotClef')
        );
        $stmt->execute([$libelle, $id]);
        return true;
    }

    /** Supprime le mot clef, uniquement s'il n'est pas utilisé. @return bool false si refusé */
    public static function delete(int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM MotsClefs WHERE IdMotClef = ? AND NOT ' . self::sqlUtilise('MotsClefs.IdMotClef')
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /** Vrai si un autre mot clef porte déjà ce libellé (sans tenir compte de la casse). */
    public static function libelleExiste(string $libelle, ?int $saufId = null): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM MotsClefs WHERE LOWER(libelle) = LOWER(?) AND IdMotClef <> ?'
        );
        $stmt->execute([$libelle, $saufId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Contrôle de saisie (sans accès à la base, donc testable unitairement).
     * @return string[] liste des erreurs, vide si le libellé est valide
     */
    public static function valider(string $libelle): array
    {
        if ($libelle === '') {
            return ['Le libellé du mot clef est obligatoire.'];
        }
        if (mb_strlen($libelle) > self::LONGUEUR_MAX) {
            return ['Le libellé ne doit pas dépasser ' . self::LONGUEUR_MAX . ' caractères.'];
        }
        if (str_contains($libelle, ',')) {
            return ['Un mot clef ne peut pas contenir de virgule : créez plusieurs mots clefs.'];
        }
        return [];
    }

    /** Nettoie la saisie : espaces en trop et « # » initial retirés (« #POO » → « POO »). */
    public static function normaliser(string $libelle): string
    {
        $libelle = trim((string) preg_replace('/\s+/u', ' ', $libelle));
        return ltrim($libelle, '#');
    }

    /** @param array<string, mixed> $ligne */
    private static function hydrater(array $ligne): array
    {
        return [
            'IdMotClef'   => (int) $ligne['IdMotClef'],
            'libelle'     => (string) $ligne['libelle'],
            'nbQuestions' => (int) $ligne['nbQuestions'],
            'utilise'     => (bool) $ligne['utilise'],
        ];
    }
}
