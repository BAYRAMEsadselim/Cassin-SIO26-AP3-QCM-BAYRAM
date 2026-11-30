<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Matiere;
use DomainException;

final class MatiereController extends Controller
{
    private const MESSAGE_LIBELLE = 'Nom obligatoire (50 caractères maximum).';

    public function index(): void
    {
        $this->render('admin/matieres/index', ['matieres' => Matiere::all()]);
    }

    public function create(): void
    {
        $this->render('admin/matieres/form', ['matiere' => null, 'erreur' => null]);
    }

    public function store(): void
    {
        $libelle = $this->libelle();
        if ($libelle === null) {
            $this->render('admin/matieres/form', ['matiere' => null, 'erreur' => self::MESSAGE_LIBELLE]);
            return;
        }
        try {
            Matiere::create($libelle);
        } catch (DomainException $e) { // nom déjà utilisé
            $this->render('admin/matieres/form', ['matiere' => null, 'erreur' => $e->getMessage()]);
            return;
        }
        $this->flash('ok', 'Matière créée.');
        $this->redirect('/admin/matieres');
    }

    public function edit(int $id): void
    {
        $matiere = Matiere::find($id) ?? $this->introuvable();
        $this->render('admin/matieres/form', ['matiere' => $matiere, 'erreur' => null]);
    }

    public function update(int $id): void
    {
        $matiere = Matiere::find($id) ?? $this->introuvable();
        $libelle = $this->libelle();
        if ($libelle === null) {
            $this->render('admin/matieres/form', ['matiere' => $matiere, 'erreur' => self::MESSAGE_LIBELLE]);
            return;
        }
        try {
            Matiere::update($id, $libelle);
        } catch (DomainException $e) { // verrou RG1 ou nom déjà utilisé
            $this->render('admin/matieres/form', ['matiere' => $matiere, 'erreur' => $e->getMessage()]);
            return;
        }
        $this->flash('ok', 'Matière modifiée.');
        $this->redirect('/admin/matieres');
    }

    public function destroy(int $id): void
    {
        try {
            Matiere::delete($id);
            $this->flash('ok', 'Matière supprimée.');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/admin/matieres');
    }

    private function libelle(): ?string
    {
        $libelle = trim((string) ($_POST['libelle'] ?? ''));
        return ($libelle === '' || mb_strlen($libelle) > 50) ? null : $libelle;
    }

    private function introuvable(): never
    {
        http_response_code(404);
        exit('Matière introuvable.');
    }
}
