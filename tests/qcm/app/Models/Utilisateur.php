<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use PDO;
use PDOException;
use Throwable;

/**
 * Tables du schéma du professeur : Utilisateurs, Roles, TypesRoles, Enseignements.
 * Les requêtes renomment les colonnes (idUtilisateur AS id, mail AS email...) pour garder
 * des clés simples dans les contrôleurs et les vues.
 */
final class Utilisateur
{
    /** Valeurs attendues dans TypesRoles.intitule (voir database/seed.sql). */
    public const ROLES = ['admin', 'formateur', 'etudiant'];

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT u.idUtilisateur AS id, u.nom, u.prenom, u.mail AS email, u.motDePasse AS mot_de_passe_hash
             FROM Utilisateurs u WHERE u.mail = ?'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }
        $user['id'] = (int) $user['id'];
        $user['roles'] = self::roles($user['id']);
        $user['role'] = self::rolePrincipal($user['roles']);
        return $user;
    }

    /** @return string[] intitulés des rôles de l'utilisateur, en minuscules */
    public static function roles(int $id): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.intitule FROM Roles r JOIN TypesRoles t ON t.idRole = r.idRole
             WHERE r.idUtilisateur = ? ORDER BY t.intitule'
        );
        $stmt->execute([$id]);
        return array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Rôle affiché et utilisé pour la page d'accueil quand l'utilisateur en a plusieurs. */
    public static function rolePrincipal(array $roles): string
    {
        foreach (self::ROLES as $r) {
            if (in_array($r, $roles, true)) {
                return $r;
            }
        }
        return '';
    }

    public static function all(): array
    {
        $sql = "SELECT u.idUtilisateur AS id, u.nom, u.prenom, u.mail AS email,
                       GROUP_CONCAT(t.intitule ORDER BY t.intitule SEPARATOR ', ') AS role
                FROM Utilisateurs u
                LEFT JOIN Roles r ON r.idUtilisateur = u.idUtilisateur
                LEFT JOIN TypesRoles t ON t.idRole = r.idRole
                GROUP BY u.idUtilisateur, u.nom, u.prenom, u.mail
                ORDER BY role, u.nom, u.prenom";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT idUtilisateur AS id, nom, prenom, mail AS email FROM Utilisateurs WHERE idUtilisateur = ?'
        );
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }
        $user['roles'] = self::roles($id);
        $user['role'] = self::rolePrincipal($user['roles']);
        return $user;
    }

    /** Vrai si l'e-mail est déjà utilisé par un autre compte que $exceptId. */
    public static function emailPris(string $email, ?int $exceptId = null): bool
    {
        $stmt = Database::pdo()->prepare('SELECT idUtilisateur FROM Utilisateurs WHERE mail = ? AND idUtilisateur <> ?');
        $stmt->execute([$email, $exceptId ?? 0]);
        return $stmt->fetch() !== false;
    }

    /**
     * @param array{nom:string, prenom:string, email:string, role:string, password:string} $d
     * @throws DomainException si le rôle n'existe pas dans TypesRoles
     */
    public static function create(array $d): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO Utilisateurs (nom, prenom, mail, motDePasse) VALUES (?, ?, ?, ?)');
            $stmt->execute([$d['nom'], $d['prenom'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT)]);
            $id = (int) $pdo->lastInsertId();
            self::definirRole($id, $d['role']);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Si $d['password'] est vide, le mot de passe actuel est conservé. Le rôle est remplacé. */
    public static function update(int $id, array $d): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($d['password'] !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE Utilisateurs SET nom = ?, prenom = ?, mail = ?, motDePasse = ? WHERE idUtilisateur = ?'
                );
                $stmt->execute([$d['nom'], $d['prenom'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE Utilisateurs SET nom = ?, prenom = ?, mail = ? WHERE idUtilisateur = ?');
                $stmt->execute([$d['nom'], $d['prenom'], $d['email'], $id]);
            }
            self::definirRole($id, $d['role']);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Supprime le compte. Les rôles, inscriptions et habilitations de formateur (Enseignements sans classe)
     * sont supprimés avec lui ; s'il reste des données liées (questions, copies...), une PDOException
     * de code 23000 est levée et rien n'est supprimé.
     */
    public static function delete(int $id): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM Roles WHERE idUtilisateur = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Inscriptions WHERE idEleve = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Enseignements WHERE idFormateur = ? AND IdClasse IS NULL')->execute([$id]);
            $pdo->prepare('DELETE FROM Utilisateurs WHERE idUtilisateur = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Remplace les rôles de l'utilisateur par un seul rôle. */
    private static function definirRole(int $id, string $role): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM Roles WHERE idUtilisateur = ?')->execute([$id]);
        $stmt = $pdo->prepare('SELECT idRole FROM TypesRoles WHERE intitule = ?');
        $stmt->execute([$role]);
        $idRole = $stmt->fetchColumn();
        if ($idRole === false) {
            throw new DomainException("Le rôle « {$role} » n'existe pas dans TypesRoles : importez database/seed.sql.");
        }
        $pdo->prepare('INSERT INTO Roles (idUtilisateur, idRole) VALUES (?, ?)')->execute([$id, $idRole]);
    }

    // ---------- Formateurs et leurs matières ----------
    // Convention : une ligne d'Enseignements SANS classe (IdClasse NULL) = « ce formateur assure cette matière » ;
    // une ligne AVEC classe = « il l'enseigne dans cette classe » (elle exige la ligne sans classe).

    /** Liste des formateurs avec leurs matières sous forme de texte ("Algo, BDD"). */
    public static function formateursAvecMatieres(): array
    {
        $sql = "SELECT u.idUtilisateur AS id, u.nom, u.prenom, u.mail AS email,
                       (SELECT GROUP_CONCAT(DISTINCT m.nomMatiere ORDER BY m.nomMatiere SEPARATOR ', ')
                        FROM Enseignements e JOIN Matieres m ON m.idMatiere = e.idMatiere
                        WHERE e.idFormateur = u.idUtilisateur) AS matieres
                FROM Utilisateurs u
                JOIN Roles r ON r.idUtilisateur = u.idUtilisateur
                JOIN TypesRoles t ON t.idRole = r.idRole AND t.intitule = 'formateur'
                ORDER BY u.nom, u.prenom";
        return Database::pdo()->query($sql)->fetchAll();
    }

    /** @return int[] identifiants des matières du formateur */
    public static function matieresIds(int $formateurId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT DISTINCT idMatiere FROM Enseignements WHERE idFormateur = ? AND idMatiere IS NOT NULL'
        );
        $stmt->execute([$formateurId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Remplace les matières du formateur par $ids.
     * Un retrait est refusé si le formateur enseigne déjà cette matière dans une classe.
     * @param int[] $ids
     * @throws DomainException
     */
    public static function affecterMatieres(int $formateurId, array $ids): void
    {
        $pdo = Database::pdo();
        $actuels = self::matieresIds($formateurId);
        $ajouts = array_diff($ids, $actuels);
        $retraits = array_diff($actuels, $ids);

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('INSERT INTO Enseignements (idFormateur, idMatiere, IdClasse) VALUES (?, ?, NULL)');
            foreach ($ajouts as $matiereId) {
                $ins->execute([$formateurId, $matiereId]);
            }
            $enClasse = $pdo->prepare(
                'SELECT COUNT(*) FROM Enseignements WHERE idFormateur = ? AND idMatiere = ? AND IdClasse IS NOT NULL'
            );
            $del = $pdo->prepare('DELETE FROM Enseignements WHERE idFormateur = ? AND idMatiere = ? AND IdClasse IS NULL');
            foreach ($retraits as $matiereId) {
                $enClasse->execute([$formateurId, $matiereId]);
                if ((int) $enClasse->fetchColumn() > 0) {
                    throw new DomainException(
                        'Retrait impossible : ce formateur enseigne déjà une des matières retirées dans une classe.'
                    );
                }
                $del->execute([$formateurId, $matiereId]);
            }
            $pdo->commit();
        } catch (DomainException $e) {
            $pdo->rollBack();
            throw $e;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                throw new DomainException('Retrait impossible : cette matière est utilisée par une évaluation.');
            }
            throw $e;
        }
    }
}
