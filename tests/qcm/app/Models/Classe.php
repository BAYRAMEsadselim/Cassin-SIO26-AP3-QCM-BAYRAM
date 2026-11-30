<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use PDOException;
use Throwable;

/**
 * Tables Classes (IdClasse, libelle, annee), Inscriptions (idEleve, IdClasse) et Enseignements du schéma du professeur.
 * La base n'impose ni l'unicité (libellé, année) ni « un élève par classe et par année » : ces règles sont contrôlées ici.
 */
final class Classe
{
    public static function all(): array
    {
        $sql = 'SELECT c.IdClasse AS id, c.libelle AS nom, c.annee,
                       (SELECT COUNT(*) FROM Inscriptions i WHERE i.IdClasse = c.IdClasse) AS nb_etudiants,
                       (SELECT COUNT(*) FROM Enseignements e WHERE e.IdClasse = c.IdClasse) AS nb_matieres
                FROM Classes c ORDER BY c.annee DESC, c.libelle';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT IdClasse AS id, libelle AS nom, annee FROM Classes WHERE IdClasse = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @throws DomainException si la classe existe déjà pour cette année */
    public static function create(string $nom, int $annee): int
    {
        self::verifierUnicite($nom, $annee, null);
        $stmt = Database::pdo()->prepare('INSERT INTO Classes (libelle, annee) VALUES (?, ?)');
        $stmt->execute([$nom, $annee]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @throws DomainException si la classe existe déjà pour cette année */
    public static function update(int $id, string $nom, int $annee): void
    {
        self::verifierUnicite($nom, $annee, $id);
        $stmt = Database::pdo()->prepare('UPDATE Classes SET libelle = ?, annee = ? WHERE IdClasse = ?');
        $stmt->execute([$nom, $annee, $id]);
    }

    /**
     * Supprime la classe, ses inscriptions et ses enseignements.
     * Refusé si un QCM (Evaluations) existe déjà pour un de ses enseignements.
     */
    public static function delete(int $id): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM Inscriptions WHERE IdClasse = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Enseignements WHERE IdClasse = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Classes WHERE IdClasse = ?')->execute([$id]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                throw new DomainException('Suppression impossible : des QCM existent pour cette classe.');
            }
            throw $e;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // ---------- Étudiants (Inscriptions) ----------

    public static function etudiants(int $classeId): array
    {
        $sql = 'SELECT u.idUtilisateur AS id, u.nom, u.prenom, u.mail AS email
                FROM Inscriptions i JOIN Utilisateurs u ON u.idUtilisateur = i.idEleve
                WHERE i.IdClasse = ? ORDER BY u.nom, u.prenom';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$classeId]);
        return $stmt->fetchAll();
    }

    /** Étudiants (rôle « etudiant ») qui ne sont dans aucune classe de cette année. */
    public static function etudiantsDisponibles(int $annee): array
    {
        $sql = "SELECT u.idUtilisateur AS id, u.nom, u.prenom, u.mail AS email
                FROM Utilisateurs u
                JOIN Roles r ON r.idUtilisateur = u.idUtilisateur
                JOIN TypesRoles t ON t.idRole = r.idRole AND t.intitule = 'etudiant'
                WHERE u.idUtilisateur NOT IN (SELECT i.idEleve
                                              FROM Inscriptions i JOIN Classes c ON c.IdClasse = i.IdClasse
                                              WHERE c.annee = ?)
                ORDER BY u.nom, u.prenom";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$annee]);
        return $stmt->fetchAll();
    }

    /** @throws DomainException si l'étudiant est déjà dans une classe de la même année */
    public static function ajouterEtudiant(int $classeId, int $etudiantId, int $annee): void
    {
        $ids = array_map(fn(array $e) => (int) $e['id'], self::etudiantsDisponibles($annee));
        if (!in_array($etudiantId, $ids, true)) {
            throw new DomainException("Cet étudiant est déjà dans une classe de {$annee}, ou n'est pas un étudiant.");
        }
        $stmt = Database::pdo()->prepare('INSERT INTO Inscriptions (idEleve, IdClasse) VALUES (?, ?)');
        $stmt->execute([$etudiantId, $classeId]);
    }

    public static function retirerEtudiant(int $classeId, int $etudiantId): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM Inscriptions WHERE IdClasse = ? AND idEleve = ?');
        $stmt->execute([$classeId, $etudiantId]);
    }

    // ---------- Matières et formateurs (Enseignements avec classe) ----------

    public static function matieres(int $classeId): array
    {
        $sql = 'SELECT e.IdEnseignement AS id, m.nomMatiere AS matiere, u.nom, u.prenom
                FROM Enseignements e
                JOIN Matieres m ON m.idMatiere = e.idMatiere
                JOIN Utilisateurs u ON u.idUtilisateur = e.idFormateur
                WHERE e.IdClasse = ? ORDER BY m.nomMatiere';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$classeId]);
        return $stmt->fetchAll();
    }

    /** Couples (matière, formateur) déjà habilités (Enseignements sans classe) et pas encore dans cette classe. */
    public static function affectationsPossibles(int $classeId): array
    {
        $sql = 'SELECT e.idFormateur AS formateur_id, e.idMatiere AS matiere_id,
                       m.nomMatiere AS matiere, u.nom, u.prenom
                FROM Enseignements e
                JOIN Matieres m ON m.idMatiere = e.idMatiere
                JOIN Utilisateurs u ON u.idUtilisateur = e.idFormateur
                WHERE e.IdClasse IS NULL
                  AND e.idMatiere NOT IN (SELECT e2.idMatiere FROM Enseignements e2
                                          WHERE e2.IdClasse = ? AND e2.idMatiere IS NOT NULL)
                ORDER BY m.nomMatiere, u.nom, u.prenom';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$classeId]);
        return $stmt->fetchAll();
    }

    /** @throws DomainException */
    public static function ajouterMatiere(int $classeId, int $matiereId, int $formateurId): void
    {
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT 1 FROM Enseignements WHERE idFormateur = ? AND idMatiere = ? AND IdClasse IS NULL'
        );
        $stmt->execute([$formateurId, $matiereId]);
        if ($stmt->fetchColumn() === false) {
            throw new DomainException("Ce formateur n'assure pas cette matière (voir le menu Formateurs).");
        }

        $stmt = $pdo->prepare('SELECT 1 FROM Enseignements WHERE IdClasse = ? AND idMatiere = ?');
        $stmt->execute([$classeId, $matiereId]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Cette matière est déjà affectée à la classe.');
        }

        $ins = $pdo->prepare('INSERT INTO Enseignements (idFormateur, idMatiere, IdClasse) VALUES (?, ?, ?)');
        $ins->execute([$formateurId, $matiereId, $classeId]);
    }

    /** @throws DomainException si un QCM utilise déjà cet enseignement */
    public static function retirerMatiere(int $classeId, int $enseignementId): void
    {
        try {
            $stmt = Database::pdo()->prepare('DELETE FROM Enseignements WHERE IdEnseignement = ? AND IdClasse = ?');
            $stmt->execute([$enseignementId, $classeId]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new DomainException('Impossible de retirer cette matière : des QCM l\'utilisent dans cette classe.');
            }
            throw $e;
        }
    }

    private static function verifierUnicite(string $nom, int $annee, ?int $exceptId): void
    {
        $stmt = Database::pdo()->prepare('SELECT 1 FROM Classes WHERE libelle = ? AND annee = ? AND IdClasse <> ?');
        $stmt->execute([$nom, $annee, $exceptId ?? 0]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Cette classe existe déjà pour cette année.');
        }
    }
}
