<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Security\Auth;

/**
 * Accès à la table Utilisateurs, à ses rôles (Roles / TypesRoles)
 * et aux matières assurées par un formateur (Enseignements).
 *
 * Une matière associée à un formateur « sans classe » est une ligne d'Enseignements
 * avec IdClasse = NULL. L'association à une classe se fera dans le CRUD des classes.
 */
final class Utilisateur
{
    /** Rôles proposés dans les formulaires (intitulé TypesRoles => libellé affiché). */
    public const ROLES = [
        Auth::ELEVE     => 'Étudiant',
        Auth::FORMATEUR => 'Formateur',
        Auth::ADMIN     => 'Administrateur',
    ];
    public const MDP_MIN = 8;
    private const NOM_MAX = 50;
    private const MAIL_MAX = 100;

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /** @return array<string, mixed>|null le compte complet (avec le hash), ou null */
    public static function findByEmail(string $mail): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM Utilisateurs WHERE mail = ?');
        $stmt->execute([$mail]);
        return $stmt->fetch() ?: null;
    }

    /** @return array{idUtilisateur:int, nom:string, prenom:string, mail:string}|null (sans le mot de passe) */
    public static function find(int $idUtilisateur): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT idUtilisateur, nom, prenom, mail FROM Utilisateurs WHERE idUtilisateur = ?'
        );
        $stmt->execute([$idUtilisateur]);
        $ligne = $stmt->fetch();
        if (!$ligne) {
            return null;
        }
        $ligne['idUtilisateur'] = (int) $ligne['idUtilisateur'];
        return $ligne;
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
        if ($compte === null) {
            // Calcul fictif pour que la réponse prenne le même temps : la durée ne révèle pas si l'e-mail existe.
            password_verify($motDePasse, '$2y$10$ZZfIhaPv8lKCKyRMar3yV.bPm/prSo/dSA/Po9iKOcc1jOAHMhIgq');
            return null;
        }
        if (!password_verify($motDePasse, (string) $compte['motDePasse'])) {
            return null;
        }
        // Rehachage automatique si l'algorithme par défaut de PHP a évolué
        if (password_needs_rehash((string) $compte['motDePasse'], PASSWORD_DEFAULT)) {
            Database::pdo()->prepare('UPDATE Utilisateurs SET motDePasse = ? WHERE idUtilisateur = ?')
                ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $compte['idUtilisateur']]);
        }
        return $compte;
    }

    /**
     * Liste des comptes pour l'administration.
     * @param string $role filtre sur un intitulé de rôle ('' = tous)
     * @return array<int, array{idUtilisateur:int, nom:string, prenom:string, mail:string, roles:string[], matieres:string, classes:string}>
     */
    public static function all(string $role = '', string $recherche = ''): array
    {
        $sql = "SELECT u.idUtilisateur, u.nom, u.prenom, u.mail,
                    (SELECT GROUP_CONCAT(tr.intitule) FROM Roles r JOIN TypesRoles tr ON tr.idRole = r.idRole
                      WHERE r.idUtilisateur = u.idUtilisateur) AS roles,
                    (SELECT GROUP_CONCAT(DISTINCT m.nomMatiere) FROM Enseignements e JOIN Matieres m ON m.idMatiere = e.idMatiere
                      WHERE e.idFormateur = u.idUtilisateur) AS matieres,
                    (SELECT GROUP_CONCAT(c.libelle) FROM Inscriptions i JOIN Classes c ON c.IdClasse = i.IdClasse
                      WHERE i.idEleve = u.idUtilisateur) AS classes
                FROM Utilisateurs u WHERE 1 = 1";
        $params = [];
        if ($role !== '') {
            $sql .= ' AND EXISTS (SELECT 1 FROM Roles r JOIN TypesRoles tr ON tr.idRole = r.idRole
                                  WHERE r.idUtilisateur = u.idUtilisateur AND tr.intitule = ?)';
            $params[] = $role;
        }
        if ($recherche !== '') {
            $sql .= ' AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.mail LIKE ?)';
            array_push($params, "%$recherche%", "%$recherche%", "%$recherche%");
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY u.nom, u.prenom');
        $stmt->execute($params);

        return array_map(static fn(array $l) => [
            'idUtilisateur' => (int) $l['idUtilisateur'],
            'nom'           => (string) $l['nom'],
            'prenom'        => (string) $l['prenom'],
            'mail'          => (string) $l['mail'],
            'roles'         => $l['roles'] ? explode(',', (string) $l['roles']) : [],
            'matieres'      => str_replace(',', ', ', (string) $l['matieres']),
            'classes'       => str_replace(',', ', ', (string) $l['classes']),
        ], $stmt->fetchAll());
    }

    /**
     * Matières associées à un formateur : idMatiere => true si au moins une association
     * porte sur une classe (elle ne peut alors pas être retirée depuis la fiche du compte).
     * @return array<int, bool>
     */
    public static function matieresFormateur(int $idFormateur): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT idMatiere, MAX(CASE WHEN IdClasse IS NULL THEN 0 ELSE 1 END) AS avecClasse
             FROM Enseignements WHERE idFormateur = ? GROUP BY idMatiere'
        );
        $stmt->execute([$idFormateur]);
        $resultat = [];
        foreach ($stmt->fetchAll() as $l) {
            $resultat[(int) $l['idMatiere']] = (bool) $l['avecClasse'];
        }
        return $resultat;
    }

    public static function mailExiste(string $mail, ?int $saufId = null): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM Utilisateurs WHERE LOWER(mail) = LOWER(?) AND idUtilisateur <> ?'
        );
        $stmt->execute([$mail, $saufId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ------------------------------------------------------------------
    // Écriture (chaque opération est faite dans une transaction)
    // ------------------------------------------------------------------

    /**
     * @param array{nom:string, prenom:string, mail:string} $donnees
     * @param string[] $roles
     * @param int[] $matieres matières assurées (si formateur)
     */
    public static function create(array $donnees, array $roles, string $motDePasse, array $matieres): int
    {
        return self::transaction(function () use ($donnees, $roles, $motDePasse, $matieres): int {
            $pdo = Database::pdo();
            $pdo->prepare('INSERT INTO Utilisateurs (nom, prenom, mail, motDePasse) VALUES (?, ?, ?, ?)')
                ->execute([$donnees['nom'], $donnees['prenom'], $donnees['mail'], password_hash($motDePasse, PASSWORD_DEFAULT)]);
            $id = (int) $pdo->lastInsertId();
            self::enregistrerRoles($id, $roles);
            self::synchroniserMatieres($id, in_array(Auth::FORMATEUR, $roles, true) ? $matieres : []);
            return $id;
        });
    }

    /**
     * @param array{nom:string, prenom:string, mail:string} $donnees
     * @param string[] $roles
     * @param ?string $motDePasse null = mot de passe inchangé
     * @param int[] $matieres
     */
    public static function update(int $id, array $donnees, array $roles, ?string $motDePasse, array $matieres): void
    {
        self::transaction(function () use ($id, $donnees, $roles, $motDePasse, $matieres): void {
            $pdo = Database::pdo();
            $pdo->prepare('UPDATE Utilisateurs SET nom = ?, prenom = ?, mail = ? WHERE idUtilisateur = ?')
                ->execute([$donnees['nom'], $donnees['prenom'], $donnees['mail'], $id]);
            if ($motDePasse !== null) {
                $pdo->prepare('UPDATE Utilisateurs SET motDePasse = ? WHERE idUtilisateur = ?')
                    ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
            }
            $pdo->prepare('DELETE FROM Roles WHERE idUtilisateur = ?')->execute([$id]);
            self::enregistrerRoles($id, $roles);
            self::synchroniserMatieres($id, in_array(Auth::FORMATEUR, $roles, true) ? $matieres : []);
        });
    }

    /** Supprime le compte et ses liens simples (rôles, inscriptions, matières sans classe). */
    public static function delete(int $id): void
    {
        self::transaction(function () use ($id): void {
            $pdo = Database::pdo();
            $pdo->prepare('DELETE FROM Roles WHERE idUtilisateur = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Inscriptions WHERE idEleve = ?')->execute([$id]);
            self::synchroniserMatieres($id, []);
            $pdo->prepare('DELETE FROM Utilisateurs WHERE idUtilisateur = ?')->execute([$id]);
        });
    }

    // ------------------------------------------------------------------
    // Règles de gestion
    // ------------------------------------------------------------------

    /**
     * Raisons qui empêchent de supprimer un compte (vide = suppression possible).
     * Un compte qui a laissé des traces (questions, copies, enseignements dans une classe) est conservé.
     * @return string[]
     */
    public static function blocagesSuppression(int $id): array
    {
        $raisons = [];
        if (($n = self::compter('SELECT COUNT(*) FROM Questions WHERE idFormateur = ?', $id)) > 0) {
            $raisons[] = "il a rédigé $n question(s)";
        }
        if (($n = self::compter('SELECT COUNT(*) FROM Copies WHERE idEleve = ?', $id)) > 0) {
            $raisons[] = "il a $n copie(s) de QCM";
        }
        if (($n = self::compter('SELECT COUNT(*) FROM Enseignements WHERE idFormateur = ? AND IdClasse IS NOT NULL', $id)) > 0) {
            $raisons[] = "il enseigne dans $n classe(s)";
        }
        return $raisons;
    }

    /**
     * Raisons qui empêchent de retirer un rôle à un compte existant.
     * @param string[] $nouveauxRoles
     * @return string[]
     */
    public static function blocagesRoles(int $id, array $nouveauxRoles): array
    {
        $raisons = [];
        if (!in_array(Auth::FORMATEUR, $nouveauxRoles, true)) {
            if (self::compter('SELECT COUNT(*) FROM Questions WHERE idFormateur = ?', $id) > 0
                || self::compter('SELECT COUNT(*) FROM Enseignements WHERE idFormateur = ? AND IdClasse IS NOT NULL', $id) > 0) {
                $raisons[] = 'Le rôle Formateur ne peut pas être retiré : ce compte a des questions ou enseigne dans une classe.';
            }
        }
        if (!in_array(Auth::ELEVE, $nouveauxRoles, true)) {
            if (self::compter('SELECT COUNT(*) FROM Copies WHERE idEleve = ?', $id) > 0) {
                $raisons[] = 'Le rôle Étudiant ne peut pas être retiré : ce compte a déjà rendu des copies.';
            }
        }
        return $raisons;
    }

    /**
     * Contrôle de saisie (sans accès à la base, donc testable unitairement).
     * @param array{nom:string, prenom:string, mail:string} $donnees
     * @param string[] $roles
     * @param bool $creation à la création le mot de passe est obligatoire ; en modification, vide = inchangé
     * @return string[] liste des erreurs, vide si tout est valide
     */
    public static function valider(array $donnees, array $roles, string $motDePasse, string $confirmation, bool $creation): array
    {
        $erreurs = [];
        foreach (['nom' => 'Le nom', 'prenom' => 'Le prénom'] as $champ => $libelle) {
            if ($donnees[$champ] === '') {
                $erreurs[] = "$libelle est obligatoire.";
            } elseif (mb_strlen($donnees[$champ]) > self::NOM_MAX) {
                $erreurs[] = "$libelle ne doit pas dépasser " . self::NOM_MAX . ' caractères.';
            }
        }
        if (!filter_var($donnees['mail'], FILTER_VALIDATE_EMAIL) || mb_strlen($donnees['mail']) > self::MAIL_MAX) {
            $erreurs[] = 'L\'adresse e-mail n\'est pas valide.';
        }

        $roles = array_values(array_unique($roles));
        if ($roles === []) {
            $erreurs[] = 'Choisissez au moins un rôle.';
        } elseif (array_diff($roles, array_keys(self::ROLES)) !== []) {
            $erreurs[] = 'Rôle inconnu.';
        } elseif (in_array(Auth::ELEVE, $roles, true) && count($roles) > 1) {
            $erreurs[] = 'Un compte étudiant ne peut pas être aussi formateur ou administrateur.';
        }

        if ($creation || $motDePasse !== '') {
            if (mb_strlen($motDePasse) < self::MDP_MIN) {
                $erreurs[] = 'Le mot de passe doit contenir au moins ' . self::MDP_MIN . ' caractères.';
            } elseif ($motDePasse !== $confirmation) {
                $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';
            }
        }
        return $erreurs;
    }

    // ------------------------------------------------------------------
    // Outils internes
    // ------------------------------------------------------------------

    /** @param string[] $roles */
    private static function enregistrerRoles(int $id, array $roles): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO Roles (idUtilisateur, idRole) SELECT ?, idRole FROM TypesRoles WHERE intitule = ?'
        );
        foreach (array_unique($roles) as $role) {
            $stmt->execute([$id, $role]);
        }
    }

    /**
     * Met les matières « sans classe » du formateur en accord avec $matieres.
     * Les associations à une classe, ou utilisées par un QCM, ne sont jamais supprimées ici.
     * @param int[] $matieres
     */
    private static function synchroniserMatieres(int $idFormateur, array $matieres): void
    {
        $pdo = Database::pdo();
        $actuelles = self::matieresFormateur($idFormateur);

        $ajout = $pdo->prepare('INSERT INTO Enseignements (idFormateur, idMatiere, IdClasse) VALUES (?, ?, NULL)');
        foreach (array_unique($matieres) as $idMatiere) {
            if (!isset($actuelles[$idMatiere])) {
                $ajout->execute([$idFormateur, $idMatiere]);
            }
        }

        $retrait = $pdo->prepare(
            'DELETE FROM Enseignements
             WHERE idFormateur = ? AND idMatiere = ? AND IdClasse IS NULL
               AND NOT EXISTS (SELECT 1 FROM Evaluations ev WHERE ev.IdEnseignement = Enseignements.IdEnseignement)'
        );
        foreach (array_keys($actuelles) as $idMatiere) {
            if (!in_array($idMatiere, $matieres, true)) {
                $retrait->execute([$idFormateur, $idMatiere]);
            }
        }
    }

    private static function compter(string $sql, int $id): int
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    /** Exécute $operation dans une transaction : tout est enregistré, ou rien. */
    private static function transaction(callable $operation): mixed
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $resultat = $operation();
            $pdo->commit();
            return $resultat;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
