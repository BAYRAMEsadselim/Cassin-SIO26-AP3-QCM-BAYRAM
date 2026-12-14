<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Banque de questions : tables Questions, ReponsesPossibles (propositions) et Qualifications (mots clefs).
 *
 * Quatre types de question (table TypesQuestion) :
 *  - unique     : plusieurs propositions, une seule bonne réponse (estCorrect = 1) ;
 *  - multiple   : plusieurs propositions, au moins une bonne réponse ;
 *  - negative   : l'étudiant doit trouver LA proposition fausse, celle marquée estCorrect = 1 ;
 *  - classement : l'étudiant remet les propositions dans l'ordre ; rangReponse = position correcte (1, 2, 3…).
 *
 * Règles de gestion :
 *  - une question a au moins un mot clef thématique ;
 *  - une question utilisée par un QCM (table Compositions) ne peut plus être modifiée ni supprimée,
 *    mais elle peut être dupliquée.
 */
final class Question
{
    public const UNIQUE = 'unique';
    public const MULTIPLE = 'multiple';
    public const NEGATIVE = 'negative';
    public const CLASSEMENT = 'classement';

    /** Libellés affichés pour chaque type (code de la table TypesQuestion => libellé). */
    public const TYPES = [
        self::UNIQUE     => 'Réponse unique',
        self::MULTIPLE   => 'Réponses multiples',
        self::NEGATIVE   => 'Réponse négative',
        self::CLASSEMENT => 'Classement',
    ];

    public const TITRE_MAX = 1000;
    public const COMMENTAIRE_MAX = 1000;
    public const PROPOSITION_MAX = 100;     // taille de la colonne ReponsesPossibles.libelle
    public const PROPOSITIONS_MIN = 2;
    public const PROPOSITIONS_MAXI = 8;
    public const PAR_PAGE = 20;

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /**
     * Liste filtrée et paginée.
     * @param array{recherche?:string, type?:string, motClef?:int, statut?:string} $filtres statut : 'libre' ou 'utilisee'
     * @return array{questions: array<int, array<string, mixed>>, total: int}
     */
    public static function all(array $filtres = [], int $page = 1): array
    {
        $where = [];
        $params = [];
        if (($filtres['recherche'] ?? '') !== '') {
            $where[] = 'q.titreQuestion LIKE ?';
            $params[] = '%' . $filtres['recherche'] . '%';
        }
        if (($filtres['type'] ?? '') !== '') {
            $where[] = 't.typeQuestion = ?';
            $params[] = $filtres['type'];
        }
        if (!empty($filtres['motClef'])) {
            $where[] = 'EXISTS (SELECT 1 FROM Qualifications ql WHERE ql.idQuestion = q.idQuestion AND ql.IdMotClef = ?)';
            $params[] = (int) $filtres['motClef'];
        }
        if (($filtres['statut'] ?? '') === 'libre') {
            $where[] = 'NOT ' . self::sqlUtilisee();
        } elseif (($filtres['statut'] ?? '') === 'utilisee') {
            $where[] = self::sqlUtilisee();
        }
        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $from = ' FROM Questions q JOIN TypesQuestion t ON t.IdTypeQuestion = q.IdTypeQuestion
                  JOIN Utilisateurs u ON u.idUtilisateur = q.idFormateur';

        $stmt = Database::pdo()->prepare('SELECT COUNT(*)' . $from . $sqlWhere);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $page = max(1, $page);
        $sql = 'SELECT q.idQuestion, q.titreQuestion, t.typeQuestion, u.prenom, u.nom,
                    (SELECT COUNT(*) FROM ReponsesPossibles r WHERE r.idQuestion = q.idQuestion) AS nbPropositions,
                    (SELECT COUNT(*) FROM Compositions c WHERE c.idQuestion = q.idQuestion) AS nbQcm,
                    (SELECT GROUP_CONCAT(k.libelle) FROM Qualifications ql JOIN MotsClefs k ON k.IdMotClef = ql.IdMotClef
                      WHERE ql.idQuestion = q.idQuestion) AS motsClefs'
             . $from . $sqlWhere
             . ' ORDER BY q.idQuestion DESC LIMIT ' . self::PAR_PAGE . ' OFFSET ' . (($page - 1) * self::PAR_PAGE);
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        $questions = array_map(static fn(array $l) => [
            'idQuestion'     => (int) $l['idQuestion'],
            'titre'          => (string) $l['titreQuestion'],
            'type'           => (string) $l['typeQuestion'],
            'auteur'         => $l['prenom'] . ' ' . $l['nom'],
            'nbPropositions' => (int) $l['nbPropositions'],
            'nbQcm'          => (int) $l['nbQcm'],
            'motsClefs'      => $l['motsClefs'] ? explode(',', (string) $l['motsClefs']) : [],
        ], $stmt->fetchAll());

        return ['questions' => $questions, 'total' => $total];
    }

    /**
     * Question complète.
     * @return array{idQuestion:int, titre:string, commentaire:string, type:string, auteur:string, nbQcm:int,
     *               propositions: array<int, array{libelle:string, correcte:bool, rang:?int}>, motsClefs: int[]}|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT q.idQuestion, q.titreQuestion, q.commentaire, t.typeQuestion, u.prenom, u.nom,
                    (SELECT COUNT(*) FROM Compositions c WHERE c.idQuestion = q.idQuestion) AS nbQcm
               FROM Questions q
               JOIN TypesQuestion t ON t.IdTypeQuestion = q.IdTypeQuestion
               JOIN Utilisateurs u ON u.idUtilisateur = q.idFormateur
              WHERE q.idQuestion = ?'
        );
        $stmt->execute([$id]);
        $l = $stmt->fetch();
        if (!$l) {
            return null;
        }

        $stmt = Database::pdo()->prepare(
            'SELECT libelle, estCorrect, rangReponse FROM ReponsesPossibles
              WHERE idQuestion = ? ORDER BY COALESCE(rangReponse, 0), IdReponsePossible'
        );
        $stmt->execute([$id]);
        $propositions = array_map(static fn(array $p) => [
            'libelle'  => (string) $p['libelle'],
            'correcte' => (bool) $p['estCorrect'],
            'rang'     => $p['rangReponse'] === null ? null : (int) $p['rangReponse'],
        ], $stmt->fetchAll());

        $stmt = Database::pdo()->prepare('SELECT IdMotClef FROM Qualifications WHERE idQuestion = ?');
        $stmt->execute([$id]);

        return [
            'idQuestion'   => (int) $l['idQuestion'],
            'titre'        => (string) $l['titreQuestion'],
            'commentaire'  => (string) $l['commentaire'],
            'type'         => (string) $l['typeQuestion'],
            'auteur'       => $l['prenom'] . ' ' . $l['nom'],
            'nbQcm'        => (int) $l['nbQcm'],
            'propositions' => $propositions,
            'motsClefs'    => array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN)),
        ];
    }

    // ------------------------------------------------------------------
    // Écriture
    // ------------------------------------------------------------------

    /**
     * @param array{titre:string, commentaire:string, type:string} $donnees
     * @param array<int, array{libelle:string, correcte:bool}> $propositions dans l'ordre (ordre correct pour un classement)
     * @param int[] $motsClefs
     */
    public static function create(array $donnees, array $propositions, array $motsClefs, int $idAuteur): int
    {
        return self::transaction(function () use ($donnees, $propositions, $motsClefs, $idAuteur): int {
            $pdo = Database::pdo();
            $pdo->prepare(
                'INSERT INTO Questions (titreQuestion, commentaire, idFormateur, IdTypeQuestion)
                 SELECT ?, ?, ?, IdTypeQuestion FROM TypesQuestion WHERE typeQuestion = ?'
            )->execute([$donnees['titre'], $donnees['commentaire'], $idAuteur, $donnees['type']]);
            $id = (int) $pdo->lastInsertId();
            self::enregistrerContenu($id, $donnees['type'], $propositions, $motsClefs);
            return $id;
        });
    }

    /**
     * Remplace le contenu de la question, uniquement si aucun QCM ne l'utilise.
     * @param array{titre:string, commentaire:string, type:string} $donnees
     * @param array<int, array{libelle:string, correcte:bool}> $propositions
     * @param int[] $motsClefs
     * @return bool false si refusé (question utilisée)
     */
    public static function update(int $id, array $donnees, array $propositions, array $motsClefs): bool
    {
        return self::transaction(function () use ($id, $donnees, $propositions, $motsClefs): bool {
            if (self::estUtilisee($id)) {
                return false;
            }
            $pdo = Database::pdo();
            $pdo->prepare(
                'UPDATE Questions SET titreQuestion = ?, commentaire = ?,
                        IdTypeQuestion = (SELECT IdTypeQuestion FROM TypesQuestion WHERE typeQuestion = ?)
                  WHERE idQuestion = ?'
            )->execute([$donnees['titre'], $donnees['commentaire'], $donnees['type'], $id]);
            $pdo->prepare('DELETE FROM ReponsesPossibles WHERE idQuestion = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Qualifications WHERE idQuestion = ?')->execute([$id]);
            self::enregistrerContenu($id, $donnees['type'], $propositions, $motsClefs);
            return true;
        });
    }

    /** Supprime la question et son contenu, uniquement si aucun QCM ne l'utilise. @return bool false si refusé */
    public static function delete(int $id): bool
    {
        return self::transaction(function () use ($id): bool {
            if (self::estUtilisee($id)) {
                return false;
            }
            $pdo = Database::pdo();
            $pdo->prepare('DELETE FROM ReponsesPossibles WHERE idQuestion = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Qualifications WHERE idQuestion = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM Questions WHERE idQuestion = ?')->execute([$id]);
            return true;
        });
    }

    /** Crée une copie modifiable de la question (même contenu, auteur = $idAuteur). @return int id de la copie */
    public static function dupliquer(int $id, int $idAuteur): ?int
    {
        $question = self::find($id);
        if ($question === null) {
            return null;
        }
        $propositions = $question['propositions'];
        if ($question['type'] === self::CLASSEMENT) {
            usort($propositions, fn(array $a, array $b) => ($a['rang'] ?? 0) <=> ($b['rang'] ?? 0));
        }
        $titre = mb_substr('Copie de : ' . $question['titre'], 0, self::TITRE_MAX);
        return self::create(
            ['titre' => $titre, 'commentaire' => $question['commentaire'], 'type' => $question['type']],
            $propositions,
            $question['motsClefs'],
            $idAuteur
        );
    }

    public static function estUtilisee(int $id): bool
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM Compositions WHERE idQuestion = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ------------------------------------------------------------------
    // Contrôles (sans base de données, donc testables unitairement)
    // ------------------------------------------------------------------

    /**
     * Construit la liste des propositions à partir du formulaire : lignes vides ignorées, ordre conservé.
     * @param array<int|string, mixed> $libelles  $_POST['propositions'] (index => texte)
     * @param array<int|string, mixed> $correctes $_POST['correctes'] (liste des index cochés)
     * @return array<int, array{libelle:string, correcte:bool}>
     */
    public static function lirePropositions(array $libelles, array $correctes): array
    {
        $cochees = array_map('strval', $correctes);
        $propositions = [];
        foreach ($libelles as $index => $libelle) {
            $libelle = trim((string) preg_replace('/\s+/u', ' ', (string) $libelle));
            if ($libelle !== '') {
                $propositions[] = ['libelle' => $libelle, 'correcte' => in_array((string) $index, $cochees, true)];
            }
        }
        return $propositions;
    }

    /**
     * @param array{titre:string, commentaire:string, type:string} $donnees
     * @param array<int, array{libelle:string, correcte:bool}> $propositions
     * @param int[] $motsClefs
     * @return string[] liste des erreurs, vide si la question est valide
     */
    public static function valider(array $donnees, array $propositions, array $motsClefs): array
    {
        $erreurs = [];
        if ($donnees['titre'] === '') {
            $erreurs[] = 'L\'énoncé de la question est obligatoire.';
        } elseif (mb_strlen($donnees['titre']) > self::TITRE_MAX) {
            $erreurs[] = 'L\'énoncé ne doit pas dépasser ' . self::TITRE_MAX . ' caractères.';
        }
        if (mb_strlen($donnees['commentaire']) > self::COMMENTAIRE_MAX) {
            $erreurs[] = 'Le commentaire ne doit pas dépasser ' . self::COMMENTAIRE_MAX . ' caractères.';
        }
        if (!array_key_exists($donnees['type'], self::TYPES)) {
            return array_merge($erreurs, ['Choisissez un type de question.']);
        }

        $n = count($propositions);
        if ($n < self::PROPOSITIONS_MIN) {
            $erreurs[] = 'Saisissez au moins ' . self::PROPOSITIONS_MIN . ' propositions.';
        } elseif ($n > self::PROPOSITIONS_MAXI) {
            $erreurs[] = 'Une question ne peut pas avoir plus de ' . self::PROPOSITIONS_MAXI . ' propositions.';
        }
        foreach ($propositions as $p) {
            if (mb_strlen($p['libelle']) > self::PROPOSITION_MAX) {
                $erreurs[] = 'Chaque proposition doit faire au plus ' . self::PROPOSITION_MAX . ' caractères.';
                break;
            }
        }
        $libellesMinuscules = array_map(fn(array $p) => mb_strtolower($p['libelle']), $propositions);
        if (count(array_unique($libellesMinuscules)) < $n) {
            $erreurs[] = 'Deux propositions sont identiques.';
        }

        $nbCorrectes = count(array_filter($propositions, fn(array $p) => $p['correcte']));
        if ($n >= self::PROPOSITIONS_MIN) {
            switch ($donnees['type']) {
                case self::UNIQUE:
                    if ($nbCorrectes !== 1) {
                        $erreurs[] = 'Une question à réponse unique doit avoir exactement une bonne réponse.';
                    }
                    break;
                case self::MULTIPLE:
                    if ($nbCorrectes < 1) {
                        $erreurs[] = 'Cochez au moins une bonne réponse.';
                    }
                    break;
                case self::NEGATIVE:
                    if ($nbCorrectes !== 1) {
                        $erreurs[] = 'Une question à réponse négative doit avoir exactement une proposition fausse à trouver.';
                    }
                    break;
            }
        }

        if ($motsClefs === []) {
            $erreurs[] = 'Choisissez au moins un mot clef thématique.';
        }
        return $erreurs;
    }

    // ------------------------------------------------------------------
    // Outils internes
    // ------------------------------------------------------------------

    /**
     * @param array<int, array{libelle:string, correcte:bool}> $propositions
     * @param int[] $motsClefs
     */
    private static function enregistrerContenu(int $id, string $type, array $propositions, array $motsClefs): void
    {
        $pdo = Database::pdo();
        $ajout = $pdo->prepare(
            'INSERT INTO ReponsesPossibles (libelle, estCorrect, rangReponse, idQuestion) VALUES (?, ?, ?, ?)'
        );
        foreach (array_values($propositions) as $i => $p) {
            $classement = $type === self::CLASSEMENT;
            $ajout->execute([
                $p['libelle'],
                $classement ? 0 : ($p['correcte'] ? 1 : 0),
                $classement ? $i + 1 : null,
                $id,
            ]);
        }
        $qualif = $pdo->prepare('INSERT INTO Qualifications (idQuestion, IdMotClef) SELECT ?, IdMotClef FROM MotsClefs WHERE IdMotClef = ?');
        foreach (array_unique($motsClefs) as $idMotClef) {
            $qualif->execute([$id, $idMotClef]);
        }
    }

    /** Condition SQL : vrai si la question q est utilisée par au moins un QCM. */
    private static function sqlUtilisee(): string
    {
        return '(EXISTS (SELECT 1 FROM Compositions c WHERE c.idQuestion = q.idQuestion))';
    }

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
