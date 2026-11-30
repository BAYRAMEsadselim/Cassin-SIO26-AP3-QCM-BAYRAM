<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\MotCle;
use App\Models\Question;
use App\Security\Auth;
use DomainException;

/**
 * CRUD des questions, ouvert aux administrateurs et aux formateurs (permission GERER_QUESTIONS).
 * Tout administrateur ou formateur peut gérer toutes les questions de la plateforme.
 */
final class QuestionController extends Controller
{
    public function index(): void
    {
        $type = (string) ($_GET['type'] ?? '');
        $motCle = (int) ($_GET['mot_cle'] ?? 0);

        $this->render('questions/index', [
            'questions'  => Question::all(isset(Question::TYPES[$type]) ? $type : null, $motCle ?: null),
            'motsCles'   => MotCle::all(),
            'filtreType' => $type,
            'filtreMot'  => $motCle,
        ]);
    }

    public function show(int $id): void
    {
        $question = Question::find($id) ?? $this->introuvable();
        $this->render('questions/show', [
            'question'   => $question,
            'verrouillee' => Question::estVerrouillee($id),
        ]);
    }

    public function create(): void
    {
        $this->formulaire(null, ['titre' => '', 'commentaire' => '', 'type' => 'unique', 'reponses' => [], 'mots_cles' => []], []);
    }

    public function store(): void
    {
        [$data, $erreurs] = Question::valider($_POST, $this->idsMotsCles());
        if ($erreurs === []) {
            try {
                $id = Question::create($data, Auth::user()['id']);
                $this->flash('ok', 'Question créée.');
                $this->redirect('/questions/' . $id);
            } catch (DomainException $e) {
                $erreurs[] = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->formulaire(null, $data, $erreurs);
    }

    public function edit(int $id): void
    {
        $question = Question::find($id) ?? $this->introuvable();
        $this->refuserSiVerrouillee($id);
        $this->formulaire($question, [
            'titre'       => $question['titre'],
            'commentaire' => $question['commentaire'],
            'type'        => $question['type'],
            'reponses'    => $question['reponses'],
            'mots_cles'   => array_map(fn(array $k) => (int) $k['id'], $question['mots_cles']),
        ], []);
    }

    public function update(int $id): void
    {
        $question = Question::find($id) ?? $this->introuvable();
        $this->refuserSiVerrouillee($id);

        [$data, $erreurs] = Question::valider($_POST, $this->idsMotsCles());
        if ($erreurs === []) {
            try {
                Question::update($id, $data);
                $this->flash('ok', 'Question modifiée.');
                $this->redirect('/questions/' . $id);
            } catch (DomainException $e) {
                $erreurs[] = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->formulaire($question, $data, $erreurs);
    }

    public function destroy(int $id): void
    {
        try {
            Question::delete($id);
            $this->flash('ok', 'Question supprimée.');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/questions');
    }

    public function dupliquer(int $id): void
    {
        try {
            $nouvelle = Question::dupliquer($id, Auth::user()['id']);
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->redirect('/questions');
        }
        $this->flash('ok', 'Question dupliquée : vous pouvez maintenant modifier la copie.');
        $this->redirect('/questions/' . $nouvelle . '/modifier');
    }

    // ---------- Interne ----------

    private function formulaire(?array $question, array $valeurs, array $erreurs): void
    {
        $this->render('questions/form', [
            'question'  => $question,
            'valeurs'   => $valeurs,
            'erreurs'   => $erreurs,
            'motsCles'  => MotCle::all(),
        ]);
    }

    /** @return int[] */
    private function idsMotsCles(): array
    {
        return array_map(fn(array $k) => (int) $k['id'], MotCle::all());
    }

    private function refuserSiVerrouillee(int $id): void
    {
        if (Question::estVerrouillee($id)) {
            $this->flash('erreur', 'Cette question est utilisée dans un QCM : elle ne peut plus être modifiée. Dupliquez-la.');
            $this->redirect('/questions/' . $id);
        }
    }

    private function introuvable(): never
    {
        http_response_code(404);
        exit('Question introuvable.');
    }
}
