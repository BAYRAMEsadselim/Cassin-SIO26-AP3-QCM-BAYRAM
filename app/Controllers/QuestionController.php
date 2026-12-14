<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\MotClef;
use App\Models\Question;
use App\Security\Auth;

/**
 * Banque de questions, commune à tous les formateurs et administrateurs (permission GERER_QUESTIONS).
 *
 *   GET  /questions                   index      liste filtrable et paginée
 *   GET  /questions/nouvelle          create     formulaire de création
 *   POST /questions                   store      création
 *   GET  /questions/{id}              show       fiche (lecture seule, ou question verrouillée)
 *   GET  /questions/{id}/modifier     edit       formulaire de modification
 *   POST /questions/{id}              update     modification (refusée si un QCM l'utilise)
 *   POST /questions/{id}/supprimer    destroy    suppression (refusée si un QCM l'utilise)
 *   POST /questions/{id}/dupliquer    duplicate  copie modifiable
 */
final class QuestionController extends Controller
{
    public function index(): void
    {
        $filtres = [
            'recherche' => trim((string) ($_GET['q'] ?? '')),
            'type'      => array_key_exists($_GET['type'] ?? '', Question::TYPES) ? (string) $_GET['type'] : '',
            'motClef'   => ctype_digit((string) ($_GET['mot_clef'] ?? '')) ? (int) $_GET['mot_clef'] : 0,
            'statut'    => in_array($_GET['statut'] ?? '', ['libre', 'utilisee'], true) ? (string) $_GET['statut'] : '',
        ];
        $page = ctype_digit((string) ($_GET['page'] ?? '')) ? max(1, (int) $_GET['page']) : 1;
        $resultat = Question::all($filtres, $page);

        $this->view('questions/index', [
            'titre'     => 'Banque de questions',
            'questions' => $resultat['questions'],
            'total'     => $resultat['total'],
            'page'      => $page,
            'nbPages'   => max(1, (int) ceil($resultat['total'] / Question::PAR_PAGE)),
            'filtres'   => $filtres,
            'motsClefs' => MotClef::all(),
        ]);
    }

    public function create(): void
    {
        $this->afficherFormulaire(null, [
            'titre' => '', 'commentaire' => '', 'type' => Question::UNIQUE,
            'propositions' => [], 'motsClefs' => [],
        ], []);
    }

    public function store(): void
    {
        [$donnees, $propositions, $motsClefs] = $this->lireFormulaire();
        $erreurs = Question::valider($donnees, $propositions, $motsClefs);
        if ($erreurs !== []) {
            $this->afficherFormulaire(null, $donnees + ['propositions' => $propositions, 'motsClefs' => $motsClefs], $erreurs);
            return;
        }
        $id = Question::create($donnees, $propositions, $motsClefs, (int) Auth::id());
        $this->flash('ok', 'La question a été ajoutée à la banque.');
        $this->redirect('/questions/' . $id);
    }

    public function show(int $id): void
    {
        $question = $this->trouver($id);
        $this->view('questions/show', [
            'titre'     => 'Question n° ' . $id,
            'question'  => $question,
            'motsClefs' => $this->libellesMotsClefs($question['motsClefs']),
        ]);
    }

    public function edit(int $id): void
    {
        $question = $this->trouverModifiable($id);
        $this->afficherFormulaire($question, $question, []);
    }

    public function update(int $id): void
    {
        $question = $this->trouverModifiable($id);
        [$donnees, $propositions, $motsClefs] = $this->lireFormulaire();
        $erreurs = Question::valider($donnees, $propositions, $motsClefs);
        if ($erreurs !== []) {
            $this->afficherFormulaire($question, $donnees + ['propositions' => $propositions, 'motsClefs' => $motsClefs], $erreurs);
            return;
        }
        if (Question::update($id, $donnees, $propositions, $motsClefs)) {
            $this->flash('ok', 'La question a été modifiée.');
        } else {
            $this->flash('erreur', 'Cette question vient d\'être ajoutée à un QCM : elle ne peut plus être modifiée. Vous pouvez la dupliquer.');
        }
        $this->redirect('/questions/' . $id);
    }

    public function destroy(int $id): void
    {
        $this->trouver($id);
        if (Question::delete($id)) {
            $this->flash('ok', 'La question a été supprimée.');
            $this->redirect('/questions');
        }
        $this->flash('erreur', 'Cette question est utilisée par un QCM : elle ne peut pas être supprimée.');
        $this->redirect('/questions/' . $id);
    }

    public function duplicate(int $id): void
    {
        $this->trouver($id);
        $copie = Question::dupliquer($id, (int) Auth::id());
        $this->flash('ok', 'Copie créée : vous pouvez maintenant la modifier.');
        $this->redirect('/questions/' . $copie . '/modifier');
    }

    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function trouver(int $id): array
    {
        $question = Question::find($id);
        if ($question === null) {
            $this->abort(404, 'Question introuvable.');
        }
        return $question;
    }

    /** Refuse l'accès au formulaire si un QCM utilise la question (elle reste consultable et duplicable). */
    private function trouverModifiable(int $id): array
    {
        $question = $this->trouver($id);
        if ($question['nbQcm'] > 0) {
            $this->flash('erreur', 'Cette question est utilisée par un QCM : elle ne peut plus être modifiée. Dupliquez-la pour en faire une variante.');
            $this->redirect('/questions/' . $id);
        }
        return $question;
    }

    /** @return array{0: array{titre:string, commentaire:string, type:string}, 1: array, 2: int[]} */
    private function lireFormulaire(): array
    {
        $donnees = [
            'titre'       => trim((string) ($_POST['titre'] ?? '')),
            'commentaire' => trim((string) ($_POST['commentaire'] ?? '')),
            'type'        => (string) ($_POST['type'] ?? ''),
        ];
        $propositions = Question::lirePropositions((array) ($_POST['propositions'] ?? []), (array) ($_POST['correctes'] ?? []));
        $motsClefs = array_values(array_unique(array_map('intval', (array) ($_POST['mots_clefs'] ?? []))));
        return [$donnees, $propositions, $motsClefs];
    }

    /** @param int[] $ids @return string[] */
    private function libellesMotsClefs(array $ids): array
    {
        $libelles = [];
        foreach (MotClef::all() as $k) {
            if (in_array($k['IdMotClef'], $ids, true)) {
                $libelles[] = $k['libelle'];
            }
        }
        return $libelles;
    }

    /**
     * @param array<string, mixed>|null $question null = création
     * @param array<string, mixed> $saisie titre, commentaire, type, propositions, motsClefs
     * @param string[] $erreurs
     */
    private function afficherFormulaire(?array $question, array $saisie, array $erreurs): void
    {
        $this->view('questions/form', [
            'titre'     => $question === null ? 'Nouvelle question' : 'Modifier la question n° ' . $question['idQuestion'],
            'question'  => $question,
            'saisie'    => $saisie,
            'motsClefs' => MotClef::all(),
            'erreurs'   => $erreurs,
        ]);
    }
}
