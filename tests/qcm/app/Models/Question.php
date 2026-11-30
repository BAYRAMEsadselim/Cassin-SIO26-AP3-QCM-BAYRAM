<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;
use PDO;
use PDOException;
use Throwable;

/**
 * Tables Questions, ReponsesPossibles, Qualifications et TypesQuestion du schéma du professeur.
 *
 * Règles :
 *  - RG3 : une question utilisée dans un QCM (table Compositions) n'est plus modifiable ni supprimable ;
 *    elle peut être dupliquée.
 *  - une question a au moins un mot-clé, 2 à 10 propositions de 100 caractères maximum.
 *
 * Convention de stockage des propositions (ReponsesPossibles) :
 *  - unique / multiple / negative : estCorrect = 1 pour les propositions à cocher, rangReponse = NULL ;
 *  - classement : toutes les propositions ont estCorrect = 1 et rangReponse = leur position correcte (1, 2, 3...).
 */
final class Question
{
    /** Valeurs de TypesQuestion.typeQuestion (voir database/seed.sql) et leur libellé affiché. */
    public const TYPES = [
        'unique'     => 'Réponse unique',
        'multiple'   => 'Réponses multiples',
        'negative'   => 'Réponse négative',
        'classement' => 'Classement',
    ];

    public const MIN_PROPOSITIONS = 2;
    public const MAX_PROPOSITIONS = 10;

    // ---------- Lecture ----------

    /** Liste des questions, avec filtres facultatifs sur le type et sur un mot-clé. */
    public static function all(?string $type = null, ?int $motCleId = null): array
    {
        $sql = 'SELECT q.idQuestion AS id, q.titreQuestion AS titre, t.typeQuestion AS type,
                       u.nom, u.prenom,
                       (SELECT COUNT(*) FROM ReponsesPossibles r WHERE r.idQuestion = q.idQuestion) AS nb_reponses,
                       EXISTS (SELECT 1 FROM Compositions c WHERE c.idQuestion = q.idQuestion) AS verrouillee
                FROM Questions q
                JOIN TypesQuestion t ON t.IdTypeQuestion = q.IdTypeQuestion
                JOIN Utilisateurs u ON u.idUtilisateur = q.idFormateur';
        $where = [];
        $params = [];
        if ($type !== null && $type !== '') {
            $where[] = 't.typeQuestion = ?';
            $params[] = $type;
        }
        if ($motCleId !== null && $motCleId > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM Qualifications ql WHERE ql.idQuestion = q.idQuestion AND ql.IdMotClef = ?)';
            $params[] = $motCleId;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY q.idQuestion DESC';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $questions = $stmt->fetchAll();

        $motsCles = self::libellesMotsCles(array_map(fn(array $q) => (int) $q['id'], $questions));
        foreach ($questions as &$q) {
            $q['mots_cles'] = $motsCles[(int) $q['id']] ?? [];
        }
        return $questions;
    }

    /** Une question avec ses propositions et ses mots-clés, ou null. */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT q.idQuestion AS id, q.titreQuestion AS titre, q.commentaire, t.typeQuestion AS type,
                    q.idFormateur AS auteur_id, u.nom, u.prenom
             FROM Questions q
             JOIN TypesQuestion t ON t.IdTypeQuestion = q.IdTypeQuestion
             JOIN Utilisateurs u ON u.idUtilisateur = q.idFormateur
             WHERE q.idQuestion = ?'
        );
        $stmt->execute([$id]);
        $question = $stmt->fetch();
        if (!$question) {
            return null;
        }
        $question['commentaire'] = (string) $question['commentaire'];
        $question['reponses'] = self::reponses($id);

        $stmt = Database::pdo()->prepare(
            'SELECT k.IdMotClef AS id, k.libelle FROM Qualifications ql
             JOIN MotsClefs k ON k.IdMotClef = ql.IdMotClef
             WHERE ql.idQuestion = ? ORDER BY k.libelle'
        );
        $stmt->execute([$id]);
        $question['mots_cles'] = $stmt->fetchAll();
        return $question;
    }

    /** @return array<int, array{id:int, libelle:string, est_correcte:bool, rang:?int}> */
    public static function reponses(int $questionId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT IdReponsePossible AS id, libelle, estCorrect, rangReponse
             FROM ReponsesPossibles WHERE idQuestion = ?
             ORDER BY (rangReponse IS NULL), rangReponse, IdReponsePossible'
        );
        $stmt->execute([$questionId]);
        return array_map(fn(array $r) => [
            'id'           => (int) $r['id'],
            'libelle'      => $r['libelle'],
            'est_correcte' => (bool) $r['estCorrect'],
            'rang'         => $r['rangReponse'] === null ? null : (int) $r['rangReponse'],
        ], $stmt->fetchAll());
    }

    public static function estVerrouillee(int $id): bool
    {
        $stmt = Database::pdo()->prepare('SELECT EXISTS (SELECT 1 FROM Compositions WHERE idQuestion = ?)');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    // ---------- Écriture ----------

    /**
     * @param array{titre:string, commentaire:string, type:string, reponses:array, mots_cles:int[]} $d données validées (voir valider())
     * @throws DomainException si le type n'existe pas dans TypesQuestion
     */
    public static function create(array $d, int $formateurId): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT IdTypeQuestion FROM TypesQuestion WHERE typeQuestion = ?');
            $stmt->execute([$d['type']]);
            $typeId = $stmt->fetchColumn();
            if ($typeId === false) {
                throw new DomainException("Le type « {$d['type']} » n'existe pas dans TypesQuestion : importez database/seed.sql.");
            }
            $stmt = $pdo->prepare(
                'INSERT INTO Questions (titreQuestion, commentaire, idFormateur, IdTypeQuestion) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$d['titre'], $d['commentaire'] === '' ? null : $d['commentaire'], $formateurId, $typeId]);
            $id = (int) $pdo->lastInsertId();
            self::enregistrerDetails($id, $d);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Remplace l'énoncé, le type, le commentaire, les propositions et les mots-clés.
     * @throws DomainException si la question est verrouillée (RG3)
     */
    public static function update(int $id, array $d): void
    {
        if (self::estVerrouillee($id)) {
            throw new DomainException('Cette question est utilisée dans un QCM : elle ne peut plus être modifiée. Dupliquez-la.');
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT IdTypeQuestion FROM TypesQuestion WHERE typeQuestion = ?');
            $stmt->execute([$d['type']]);
            $typeId = $stmt->fetchColumn();
            if ($typeId === false) {
                throw new DomainException("Le type « {$d['type']} » n'existe pas dans TypesQuestion.");
            }
            $stmt = $pdo->prepare(
                'UPDATE Questions SET titreQuestion = ?, commentaire = ?, IdTypeQuestion = ? WHERE idQuestion = ?'
            );
            $stmt->execute([$d['titre'], $d['commentaire'] === '' ? null : $d['commentaire'], $typeId, $id]);
            self::supprimerDetails($id);
            self::enregistrerDetails($id, $d);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** @throws DomainException si la question est verrouillée (RG3) */
    public static function delete(int $id): void
    {
        if (self::estVerrouillee($id)) {
            throw new DomainException('Cette question est utilisée dans un QCM : elle ne peut plus être supprimée.');
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            self::supprimerDetails($id);
            $pdo->prepare('DELETE FROM Questions WHERE idQuestion = ?')->execute([$id]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                throw new DomainException('Suppression impossible : cette question est encore référencée.');
            }
            throw $e;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Copie une question (énoncé, type, commentaire, propositions, mots-clés) au nom de $formateurId.
     * La copie n'est dans aucun QCM : elle est donc modifiable. Retourne l'identifiant de la copie.
     * @throws DomainException si la question n'existe pas
     */
    public static function dupliquer(int $id, int $formateurId): int
    {
        $q = self::find($id);
        if ($q === null) {
            throw new DomainException('Question introuvable.');
        }
        return self::create([
            'titre'       => $q['titre'] . ' (copie)',
            'commentaire' => $q['commentaire'],
            'type'        => $q['type'],
            'reponses'    => array_map(fn(array $r) => [
                'libelle' => $r['libelle'], 'est_correcte' => $r['est_correcte'], 'rang' => $r['rang'],
            ], $q['reponses']),
            'mots_cles'   => array_map(fn(array $k) => (int) $k['id'], $q['mots_cles']),
        ], $formateurId);
    }

    // ---------- Validation du formulaire (fonction pure, sans base de données) ----------

    /**
     * @param array $post             contenu de $_POST
     * @param int[] $motsClesValides  identifiants de mots-clés qui existent
     * @return array{0: array, 1: string[]} [données nettoyées, messages d'erreur]
     */
    public static function valider(array $post, array $motsClesValides): array
    {
        $erreurs = [];
        $titre = trim((string) ($post['titre'] ?? ''));
        $commentaire = trim((string) ($post['commentaire'] ?? ''));
        $type = (string) ($post['type'] ?? '');

        if ($titre === '' || mb_strlen($titre) > 2000) {
            $erreurs[] = 'Énoncé obligatoire (2000 caractères maximum).';
        }
        if (mb_strlen($commentaire) > 2000) {
            $erreurs[] = 'Commentaire trop long (2000 caractères maximum).';
        }
        if (!isset(self::TYPES[$type])) {
            $erreurs[] = 'Type de question invalide.';
        }

        // Propositions : on ignore les lignes vides, l'ordre du formulaire est conservé
        $reponses = [];
        $brutes = is_array($post['reponses'] ?? null) ? array_values($post['reponses']) : [];
        foreach ($brutes as $r) {
            if (!is_array($r)) {
                continue;
            }
            $libelle = trim((string) ($r['libelle'] ?? ''));
            if ($libelle === '') {
                continue;
            }
            if (mb_strlen($libelle) > 100) {
                $erreurs[] = 'Une proposition dépasse 100 caractères : « ' . mb_substr($libelle, 0, 30) . '... »';
            }
            $reponses[] = ['libelle' => $libelle, 'est_correcte' => !empty($r['correcte']), 'rang' => null];
        }

        $nb = count($reponses);
        if ($nb < self::MIN_PROPOSITIONS) {
            $erreurs[] = 'Saisissez au moins ' . self::MIN_PROPOSITIONS . ' propositions.';
        }
        if ($nb > self::MAX_PROPOSITIONS) {
            $erreurs[] = self::MAX_PROPOSITIONS . ' propositions maximum.';
        }

        $nbCochees = count(array_filter($reponses, fn(array $r) => $r['est_correcte']));
        if ($type === 'unique' && $nbCochees !== 1) {
            $erreurs[] = 'Réponse unique : cochez exactement une bonne réponse.';
        } elseif ($type === 'multiple' && $nbCochees < 1) {
            $erreurs[] = 'Réponses multiples : cochez au moins une bonne réponse.';
        } elseif ($type === 'negative' && $nbCochees < 1) {
            $erreurs[] = 'Réponse négative : cochez au moins une proposition (celle qui répond à la question).';
        } elseif ($type === 'classement') {
            // L'ordre saisi, de haut en bas, est l'ordre correct
            foreach ($reponses as $i => $r) {
                $reponses[$i]['est_correcte'] = true;
                $reponses[$i]['rang'] = $i + 1;
            }
        }

        // Mots-clés : au moins un, et qui existent
        $demandes = is_array($post['mots_cles'] ?? null) ? array_map('intval', $post['mots_cles']) : [];
        $motsCles = array_values(array_unique(array_intersect($demandes, $motsClesValides)));
        if ($motsCles === []) {
            $erreurs[] = 'Choisissez au moins un mot-clé.';
        }

        return [[
            'titre' => $titre, 'commentaire' => $commentaire, 'type' => $type,
            'reponses' => $reponses, 'mots_cles' => $motsCles,
        ], $erreurs];
    }

    // ---------- Interne ----------

    private static function enregistrerDetails(int $id, array $d): void
    {
        $pdo = Database::pdo();
        $rep = $pdo->prepare(
            'INSERT INTO ReponsesPossibles (libelle, estCorrect, rangReponse, idQuestion) VALUES (?, ?, ?, ?)'
        );
        foreach ($d['reponses'] as $r) {
            $rep->execute([$r['libelle'], $r['est_correcte'] ? 1 : 0, $r['rang'], $id]);
        }
        $qual = $pdo->prepare('INSERT INTO Qualifications (idQuestion, IdMotClef) VALUES (?, ?)');
        foreach ($d['mots_cles'] as $motCleId) {
            $qual->execute([$id, $motCleId]);
        }
    }

    private static function supprimerDetails(int $id): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM ReponsesPossibles WHERE idQuestion = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM Qualifications WHERE idQuestion = ?')->execute([$id]);
    }

    /** @param int[] $questionIds @return array<int, string[]> libellés des mots-clés par question */
    private static function libellesMotsCles(array $questionIds): array
    {
        if ($questionIds === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($questionIds), '?'));
        $stmt = Database::pdo()->prepare(
            "SELECT ql.idQuestion AS question_id, k.libelle
             FROM Qualifications ql JOIN MotsClefs k ON k.IdMotClef = ql.IdMotClef
             WHERE ql.idQuestion IN ($in) ORDER BY k.libelle"
        );
        $stmt->execute($questionIds);
        $resultat = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $resultat[(int) $ligne['question_id']][] = $ligne['libelle'];
        }
        return $resultat;
    }
}
