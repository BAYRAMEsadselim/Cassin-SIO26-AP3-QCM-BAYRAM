<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Security\Auth;

/**
 * Accès à la table Classes et à ses deux associations :
 *  - Inscriptions  : les étudiants de la classe ;
 *  - Enseignements : les matières de la classe, chacune avec le formateur qui l'assure.
 *
 * Une classe existe pour une année scolaire : annee = année de rentrée (2026 = 2026-2027).
 *
 * Règles de gestion :
 *  - un étudiant est inscrit dans une seule classe par année ;
 *  - une matière n'est assurée que par un formateur dans une classe, et ce formateur doit
 *    l'avoir dans ses matières (fiche du compte) ;
 *  - ce qui a servi à un QCM (enseignement évalué, étudiant ayant une copie) n'est jamais retiré.
 */
final class Classe
{
    public const LIBELLE_MAX = 50;
    public const ANNEE_MIN = 2000;
    public const ANNEE_MAX = 2100;

    // ------------------------------------------------------------------
    // Classes
    // ------------------------------------------------------------------

    /** @return array<int, array{IdClasse:int, libelle:string, annee:int, nbEtudiants:int, nbMatieres:int, nbQcm:int}> */
    public static function all(?int $annee = null): array
    {
        $sql = 'SELECT c.IdClasse, c.libelle, c.annee,
                    (SELECT COUNT(*) FROM Inscriptions i WHERE i.IdClasse = c.IdClasse) AS nbEtudiants,
                    (SELECT COUNT(*) FROM Enseignements e WHERE e.IdClasse = c.IdClasse) AS nbMatieres,
                    (SELECT COUNT(DISTINCT ev.IdQcm) FROM Evaluations ev
                       JOIN Enseignements e ON e.IdEnseignement = ev.IdEnseignement
                      WHERE e.IdClasse = c.IdClasse) AS nbQcm
                FROM Classes c';
        $params = [];
        if ($annee !== null) {
            $sql .= ' WHERE c.annee = ?';
            $params[] = $annee;
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY c.annee DESC, c.libelle');
        $stmt->execute($params);
        return array_map(static fn(array $l) => [
            'IdClasse'    => (int) $l['IdClasse'],
            'libelle'     => (string) $l['libelle'],
            'annee'       => (int) $l['annee'],
            'nbEtudiants' => (int) $l['nbEtudiants'],
            'nbMatieres'  => (int) $l['nbMatieres'],
            'nbQcm'       => (int) $l['nbQcm'],
        ], $stmt->fetchAll());
    }

    /** @return int[] années qui ont au moins une classe, de la plus récente à la plus ancienne */
    public static function annees(): array
    {
        return array_map('intval', Database::pdo()
            ->query('SELECT DISTINCT annee FROM Classes ORDER BY annee DESC')
            ->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** @return array{IdClasse:int, libelle:string, annee:int}|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT IdClasse, libelle, annee FROM Classes WHERE IdClasse = ?');
        $stmt->execute([$id]);
        $l = $stmt->fetch();
        return $l ? ['IdClasse' => (int) $l['IdClasse'], 'libelle' => (string) $l['libelle'], 'annee' => (int) $l['annee']] : null;
    }

    public static function create(string $libelle, int $annee): int
    {
        Database::pdo()->prepare('INSERT INTO Classes (libelle, annee) VALUES (?, ?)')->execute([$libelle, $annee]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $libelle, int $annee): void
    {
        Database::pdo()->prepare('UPDATE Classes SET libelle = ?, annee = ? WHERE IdClasse = ?')->execute([$libelle, $annee, $id]);
    }

    /** Supprime la classe, ses inscriptions et ses enseignements (à appeler si blocagesSuppression() est vide). */
    public static function delete(int $id): void
    {
        self::transaction(function () use ($id): void {
            $pdo = Database::pdo();
            $pdo->prepare('DELETE FROM Inscriptions WHERE IdClasse = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Enseignements WHERE IdClasse = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Classes WHERE IdClasse = ?')->execute([$id]);
        });
    }

    /** @return string[] raisons qui empêchent la suppression (vide = possible) */
    public static function blocagesSuppression(int $id): array
    {
        $n = self::compter(
            'SELECT COUNT(DISTINCT ev.IdQcm) FROM Evaluations ev
               JOIN Enseignements e ON e.IdEnseignement = ev.IdEnseignement WHERE e.IdClasse = ?',
            [$id]
        );
        return $n > 0 ? ["$n QCM ont été programmés pour cette classe"] : [];
    }

    /** Vrai si une autre classe porte déjà ce libellé la même année. */
    public static function existe(string $libelle, int $annee, ?int $saufId = null): bool
    {
        return self::compter(
            'SELECT COUNT(*) FROM Classes WHERE LOWER(libelle) = LOWER(?) AND annee = ? AND IdClasse <> ?',
            [$libelle, $annee, $saufId ?? 0]
        ) > 0;
    }

    /**
     * Étudiants de la classe qui sont aussi inscrits dans une autre classe de l'année $annee
     * (empêche de déplacer une classe vers une année où ses étudiants ont déjà une classe).
     * @return string[] noms des étudiants concernés
     */
    public static function conflitsAnnee(int $id, int $annee): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT u.prenom, u.nom FROM Inscriptions i
               JOIN Utilisateurs u ON u.idUtilisateur = i.idEleve
              WHERE i.IdClasse = ?
                AND EXISTS (SELECT 1 FROM Inscriptions i2 JOIN Classes c2 ON c2.IdClasse = i2.IdClasse
                             WHERE i2.idEleve = i.idEleve AND c2.annee = ? AND c2.IdClasse <> ?)"
        );
        $stmt->execute([$id, $annee, $id]);
        return array_map(fn(array $l) => $l['prenom'] . ' ' . $l['nom'], $stmt->fetchAll());
    }

    /**
     * Contrôle de saisie (sans accès à la base, donc testable unitairement).
     * @return string[] liste des erreurs, vide si valide
     */
    public static function valider(string $libelle, string $annee): array
    {
        $erreurs = [];
        if ($libelle === '') {
            $erreurs[] = 'Le nom de la classe est obligatoire.';
        } elseif (mb_strlen($libelle) > self::LIBELLE_MAX) {
            $erreurs[] = 'Le nom de la classe ne doit pas dépasser ' . self::LIBELLE_MAX . ' caractères.';
        }
        if (!ctype_digit($annee) || (int) $annee < self::ANNEE_MIN || (int) $annee > self::ANNEE_MAX) {
            $erreurs[] = 'L\'année doit être une année de rentrée entre ' . self::ANNEE_MIN . ' et ' . self::ANNEE_MAX . '.';
        }
        return $erreurs;
    }

    /** « 2026 » → « 2026 – 2027 » */
    public static function anneeScolaire(int $annee): string
    {
        return $annee . ' – ' . ($annee + 1);
    }

    // ------------------------------------------------------------------
    // Étudiants (Inscriptions)
    // ------------------------------------------------------------------

    /** @return array<int, array{idUtilisateur:int, nom:string, prenom:string, mail:string, aDesCopies:bool}> */
    public static function etudiants(int $id): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT u.idUtilisateur, u.nom, u.prenom, u.mail, ' . self::sqlCopiesDansClasse('u.idUtilisateur') . ' AS aDesCopies
               FROM Inscriptions i JOIN Utilisateurs u ON u.idUtilisateur = i.idEleve
              WHERE i.IdClasse = ? ORDER BY u.nom, u.prenom'
        );
        $stmt->execute([$id, $id]);
        return array_map(static fn(array $l) => [
            'idUtilisateur' => (int) $l['idUtilisateur'],
            'nom'           => (string) $l['nom'],
            'prenom'        => (string) $l['prenom'],
            'mail'          => (string) $l['mail'],
            'aDesCopies'    => (bool) $l['aDesCopies'],
        ], $stmt->fetchAll());
    }

    /**
     * Étudiants (rôle eleve) qui n'ont encore aucune classe pour l'année $annee.
     * @return array<int, array{idUtilisateur:int, nom:string, prenom:string}>
     */
    public static function etudiantsDisponibles(int $annee): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT u.idUtilisateur, u.nom, u.prenom FROM Utilisateurs u
              WHERE EXISTS (SELECT 1 FROM Roles r JOIN TypesRoles tr ON tr.idRole = r.idRole
                             WHERE r.idUtilisateur = u.idUtilisateur AND tr.intitule = ?)
                AND NOT EXISTS (SELECT 1 FROM Inscriptions i JOIN Classes c ON c.IdClasse = i.IdClasse
                                 WHERE i.idEleve = u.idUtilisateur AND c.annee = ?)
              ORDER BY u.nom, u.prenom"
        );
        $stmt->execute([Auth::ELEVE, $annee]);
        return array_map(static fn(array $l) => [
            'idUtilisateur' => (int) $l['idUtilisateur'],
            'nom'           => (string) $l['nom'],
            'prenom'        => (string) $l['prenom'],
        ], $stmt->fetchAll());
    }

    /**
     * Inscrit des étudiants. Ceux qui ne sont pas disponibles (pas étudiant, déjà une classe cette année) sont ignorés.
     * @param int[] $idsEleves
     * @return int nombre d'étudiants réellement inscrits
     */
    public static function inscrire(int $id, int $annee, array $idsEleves): int
    {
        $disponibles = array_column(self::etudiantsDisponibles($annee), 'idUtilisateur');
        $aInscrire = array_values(array_intersect(array_unique($idsEleves), $disponibles));
        $stmt = Database::pdo()->prepare('INSERT INTO Inscriptions (idEleve, IdClasse) VALUES (?, ?)');
        foreach ($aInscrire as $idEleve) {
            $stmt->execute([$idEleve, $id]);
        }
        return count($aInscrire);
    }

    /**
     * Retire un étudiant de la classe.
     * @return string|null null si c'est fait, sinon la raison du refus
     */
    public static function desinscrire(int $id, int $idEleve): ?string
    {
        if (self::compter('SELECT COUNT(*) FROM Inscriptions WHERE IdClasse = ? AND idEleve = ?', [$id, $idEleve]) === 0) {
            return 'Cet étudiant n\'est pas inscrit dans cette classe.';
        }
        if (self::compter('SELECT ' . self::sqlCopiesDansClasse('?'), [$idEleve, $id]) > 0) {
            return 'Cet étudiant ne peut pas être retiré : il a déjà rendu une copie pour un QCM de cette classe.';
        }
        Database::pdo()->prepare('DELETE FROM Inscriptions WHERE IdClasse = ? AND idEleve = ?')->execute([$id, $idEleve]);
        return null;
    }

    // ------------------------------------------------------------------
    // Matières et formateurs (Enseignements)
    // ------------------------------------------------------------------

    /** @return array<int, array{IdEnseignement:int, idMatiere:int, nomMatiere:string, idFormateur:int, formateur:string, nbQcm:int}> */
    public static function enseignements(int $id): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT e.IdEnseignement, m.idMatiere, m.nomMatiere, u.idUtilisateur AS idFormateur,
                    u.prenom, u.nom,
                    (SELECT COUNT(*) FROM Evaluations ev WHERE ev.IdEnseignement = e.IdEnseignement) AS nbQcm
               FROM Enseignements e
               JOIN Matieres m ON m.idMatiere = e.idMatiere
               JOIN Utilisateurs u ON u.idUtilisateur = e.idFormateur
              WHERE e.IdClasse = ? ORDER BY m.nomMatiere'
        );
        $stmt->execute([$id]);
        return array_map(static fn(array $l) => [
            'IdEnseignement' => (int) $l['IdEnseignement'],
            'idMatiere'      => (int) $l['idMatiere'],
            'nomMatiere'     => (string) $l['nomMatiere'],
            'idFormateur'    => (int) $l['idFormateur'],
            'formateur'      => $l['prenom'] . ' ' . $l['nom'],
            'nbQcm'          => (int) $l['nbQcm'],
        ], $stmt->fetchAll());
    }

    /**
     * Couples (matière, formateur) qu'on peut ajouter à la classe : le formateur a la matière dans
     * ses matières (fiche du compte) et la matière n'est pas encore enseignée dans cette classe.
     * @return array<int, array{idMatiere:int, nomMatiere:string, idFormateur:int, formateur:string}>
     */
    public static function associationsDisponibles(int $id): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT DISTINCT m.idMatiere, m.nomMatiere, u.idUtilisateur AS idFormateur, u.prenom, u.nom
               FROM Enseignements e
               JOIN Matieres m ON m.idMatiere = e.idMatiere
               JOIN Utilisateurs u ON u.idUtilisateur = e.idFormateur
              WHERE EXISTS (SELECT 1 FROM Roles r JOIN TypesRoles tr ON tr.idRole = r.idRole
                             WHERE r.idUtilisateur = u.idUtilisateur AND tr.intitule = ?)
                AND NOT EXISTS (SELECT 1 FROM Enseignements e2 WHERE e2.IdClasse = ? AND e2.idMatiere = m.idMatiere)
              ORDER BY m.nomMatiere, u.nom"
        );
        $stmt->execute([Auth::FORMATEUR, $id]);
        return array_map(static fn(array $l) => [
            'idMatiere'   => (int) $l['idMatiere'],
            'nomMatiere'  => (string) $l['nomMatiere'],
            'idFormateur' => (int) $l['idFormateur'],
            'formateur'   => $l['prenom'] . ' ' . $l['nom'],
        ], $stmt->fetchAll());
    }

    /** Ajoute « matière assurée par formateur » à la classe. @return bool false si le couple n'est pas disponible */
    public static function ajouterEnseignement(int $id, int $idMatiere, int $idFormateur): bool
    {
        foreach (self::associationsDisponibles($id) as $a) {
            if ($a['idMatiere'] === $idMatiere && $a['idFormateur'] === $idFormateur) {
                Database::pdo()->prepare('INSERT INTO Enseignements (idFormateur, idMatiere, IdClasse) VALUES (?, ?, ?)')
                    ->execute([$idFormateur, $idMatiere, $id]);
                return true;
            }
        }
        return false;
    }

    /** Retire une matière de la classe, sauf si un QCM l'utilise. @return bool false si refusé */
    public static function retirerEnseignement(int $id, int $idEnseignement): bool
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM Enseignements WHERE IdEnseignement = ? AND IdClasse = ?
               AND NOT EXISTS (SELECT 1 FROM Evaluations ev WHERE ev.IdEnseignement = Enseignements.IdEnseignement)'
        );
        $stmt->execute([$idEnseignement, $id]);
        return $stmt->rowCount() > 0;
    }

    // ------------------------------------------------------------------
    // Outils internes
    // ------------------------------------------------------------------

    /**
     * Sous-requête : vrai si l'étudiant $colonneEleve a une copie pour un QCM de la classe
     * (l'identifiant de la classe est le paramètre ? suivant).
     */
    private static function sqlCopiesDansClasse(string $colonneEleve): string
    {
        return "EXISTS (SELECT 1 FROM Copies cp
                          JOIN Evaluations ev ON ev.IdQcm = cp.IdQcm
                          JOIN Enseignements e ON e.IdEnseignement = ev.IdEnseignement
                         WHERE cp.idEleve = $colonneEleve AND e.IdClasse = ?)";
    }

    /** @param array<int, mixed> $params */
    private static function compter(string $sql, array $params): int
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function transaction(callable $operation): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $operation();
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
