<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Matiere;

/**
 * CRUD des matières (administrateur).
 * Sert de modèle pour les autres CRUD : mots clefs, classes, comptes…
 *
 *   GET  /admin/matieres                 index   liste + formulaire d'ajout
 *   POST /admin/matieres                 store   création
 *   GET  /admin/matieres/{id}/modifier   edit    formulaire de modification
 *   POST /admin/matieres/{id}            update  modification
 *   POST /admin/matieres/{id}/supprimer  destroy suppression
 */
final class MatiereController extends Controller
{
    public function index(): void
    {
        $recherche = trim((string) ($_GET['q'] ?? ''));
        $this->afficherListe($recherche);
    }

    public function store(): void
    {
        $nom = Matiere::normaliser((string) ($_POST['nomMatiere'] ?? ''));
        $erreurs = $this->controler($nom);

        if ($erreurs !== []) {
            $this->afficherListe('', $erreurs, $nom);
            return;
        }
        Matiere::create($nom);
        $this->flash('ok', "La matière « $nom » a été créée.");
        $this->redirect('/admin/matieres');
    }

    public function edit(int $id): void
    {
        $matiere = $this->trouverModifiable($id);
        $this->view('admin/matieres/edit', [
            'titre'   => 'Modifier une matière',
            'matiere' => $matiere,
            'saisie'  => $matiere['nomMatiere'],
            'erreurs' => [],
        ]);
    }

    public function update(int $id): void
    {
        $matiere = $this->trouverModifiable($id);
        $nom = Matiere::normaliser((string) ($_POST['nomMatiere'] ?? ''));
        $erreurs = $this->controler($nom, $id);

        if ($erreurs !== []) {
            $this->view('admin/matieres/edit', [
                'titre'   => 'Modifier une matière',
                'matiere' => $matiere,
                'saisie'  => $nom,
                'erreurs' => $erreurs,
            ]);
            return;
        }
        if (!Matiere::update($id, $nom)) {
            $this->flash('erreur', 'Cette matière vient d\'être affectée : elle ne peut plus être modifiée.');
        } else {
            $this->flash('ok', "La matière a été renommée en « $nom ».");
        }
        $this->redirect('/admin/matieres');
    }

    public function destroy(int $id): void
    {
        $matiere = $this->trouverModifiable($id);
        if (Matiere::delete($id)) {
            $this->flash('ok', "La matière « {$matiere['nomMatiere']} » a été supprimée.");
        } else {
            $this->flash('erreur', 'Cette matière vient d\'être affectée : elle ne peut plus être supprimée.');
        }
        $this->redirect('/admin/matieres');
    }

    /**
     * Charge la matière et refuse la suite si elle n'existe pas ou si elle est verrouillée.
     * @return array{idMatiere:int, nomMatiere:string, affectee:bool}
     */
    private function trouverModifiable(int $id): array
    {
        $matiere = Matiere::find($id);
        if ($matiere === null) {
            $this->abort(404, 'Matière introuvable.');
        }
        if ($matiere['affectee']) {
            $this->flash('erreur', "La matière « {$matiere['nomMatiere']} » est affectée : elle ne peut plus être modifiée ni supprimée.");
            $this->redirect('/admin/matieres');
        }
        return $matiere;
    }

    /** @return string[] */
    private function controler(string $nom, ?int $saufId = null): array
    {
        $erreurs = Matiere::valider($nom);
        if ($erreurs === [] && Matiere::nomExiste($nom, $saufId)) {
            $erreurs[] = 'Une matière porte déjà ce nom.';
        }
        return $erreurs;
    }

    /** @param string[] $erreurs */
    private function afficherListe(string $recherche, array $erreurs = [], string $saisie = ''): void
    {
        $matieres = Matiere::all($recherche);
        $this->view('admin/matieres/index', [
            'titre'     => 'Matières',
            'matieres'  => $matieres,
            'nbAffectees' => count(array_filter($matieres, fn(array $m) => $m['affectee'])),
            'recherche' => $recherche,
            'erreurs'   => $erreurs,
            'saisie'    => $saisie,
        ]);
    }
}
