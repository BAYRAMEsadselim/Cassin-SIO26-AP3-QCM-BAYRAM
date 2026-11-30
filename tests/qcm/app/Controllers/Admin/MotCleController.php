<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\MotCle;
use DomainException;

final class MotCleController extends Controller
{
    private const MESSAGE_LIBELLE = 'Libellé obligatoire (50 caractères maximum).';

    public function index(): void
    {
        $this->render('admin/mots-cles/index', ['motsCles' => MotCle::all()]);
    }

    public function create(): void
    {
        $this->render('admin/mots-cles/form', ['motCle' => null, 'erreur' => null]);
    }

    public function store(): void
    {
        $libelle = $this->libelle();
        if ($libelle === null) {
            $this->render('admin/mots-cles/form', ['motCle' => null, 'erreur' => self::MESSAGE_LIBELLE]);
            return;
        }
        try {
            MotCle::create($libelle);
        } catch (DomainException $e) { // mot-clé déjà existant
            $this->render('admin/mots-cles/form', ['motCle' => null, 'erreur' => $e->getMessage()]);
            return;
        }
        $this->flash('ok', 'Mot-clé créé.');
        $this->redirect('/admin/mots-cles');
    }

    public function edit(int $id): void
    {
        $motCle = MotCle::find($id) ?? $this->introuvable();
        $this->render('admin/mots-cles/form', ['motCle' => $motCle, 'erreur' => null]);
    }

    public function update(int $id): void
    {
        $motCle = MotCle::find($id) ?? $this->introuvable();
        $libelle = $this->libelle();
        if ($libelle === null) {
            $this->render('admin/mots-cles/form', ['motCle' => $motCle, 'erreur' => self::MESSAGE_LIBELLE]);
            return;
        }
        try {
            MotCle::update($id, $libelle);
        } catch (DomainException $e) { // verrou RG2 ou doublon
            $this->render('admin/mots-cles/form', ['motCle' => $motCle, 'erreur' => $e->getMessage()]);
            return;
        }
        $this->flash('ok', 'Mot-clé modifié.');
        $this->redirect('/admin/mots-cles');
    }

    public function destroy(int $id): void
    {
        try {
            MotCle::delete($id);
            $this->flash('ok', 'Mot-clé supprimé.');
        } catch (DomainException $e) {
            $this->flash('erreur', $e->getMessage());
        }
        $this->redirect('/admin/mots-cles');
    }

    private function libelle(): ?string
    {
        $libelle = trim((string) ($_POST['libelle'] ?? ''));
        return ($libelle === '' || mb_strlen($libelle) > 50) ? null : $libelle;
    }

    private function introuvable(): never
    {
        http_response_code(404);
        exit('Mot-clé introuvable.');
    }
}
