<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\MotClef;

/**
 * CRUD des mots clefs thématiques (administrateur).
 *
 *   GET  /admin/mots-clefs                 index   liste + formulaire d'ajout
 *   POST /admin/mots-clefs                 store   création
 *   GET  /admin/mots-clefs/{id}/modifier   edit    formulaire de modification
 *   POST /admin/mots-clefs/{id}            update  modification
 *   POST /admin/mots-clefs/{id}/supprimer  destroy suppression
 */
final class MotClefController extends Controller
{
    public function index(): void
    {
        $this->afficherListe(trim((string) ($_GET['q'] ?? '')));
    }

    public function store(): void
    {
        $libelle = MotClef::normaliser((string) ($_POST['libelle'] ?? ''));
        $erreurs = $this->controler($libelle);

        if ($erreurs !== []) {
            $this->afficherListe('', $erreurs, $libelle);
            return;
        }
        MotClef::create($libelle);
        $this->flash('ok', "Le mot clef « $libelle » a été créé.");
        $this->redirect('/admin/mots-clefs');
    }

    public function edit(int $id): void
    {
        $motClef = $this->trouverModifiable($id);
        $this->view('admin/mots-clefs/edit', [
            'titre'   => 'Modifier un mot clef',
            'motClef' => $motClef,
            'saisie'  => $motClef['libelle'],
            'erreurs' => [],
        ]);
    }

    public function update(int $id): void
    {
        $motClef = $this->trouverModifiable($id);
        $libelle = MotClef::normaliser((string) ($_POST['libelle'] ?? ''));
        $erreurs = $this->controler($libelle, $id);

        if ($erreurs !== []) {
            $this->view('admin/mots-clefs/edit', [
                'titre'   => 'Modifier un mot clef',
                'motClef' => $motClef,
                'saisie'  => $libelle,
                'erreurs' => $erreurs,
            ]);
            return;
        }
        if (MotClef::update($id, $libelle)) {
            $this->flash('ok', "Le mot clef a été renommé en « $libelle ».");
        } else {
            $this->flash('erreur', 'Ce mot clef vient d\'être associé à une question : il ne peut plus être modifié.');
        }
        $this->redirect('/admin/mots-clefs');
    }

    public function destroy(int $id): void
    {
        $motClef = $this->trouverModifiable($id);
        if (MotClef::delete($id)) {
            $this->flash('ok', "Le mot clef « {$motClef['libelle']} » a été supprimé.");
        } else {
            $this->flash('erreur', 'Ce mot clef vient d\'être associé à une question : il ne peut plus être supprimé.');
        }
        $this->redirect('/admin/mots-clefs');
    }

    /**
     * Charge le mot clef et refuse la suite s'il n'existe pas ou s'il est utilisé.
     * @return array{IdMotClef:int, libelle:string, nbQuestions:int, utilise:bool}
     */
    private function trouverModifiable(int $id): array
    {
        $motClef = MotClef::find($id);
        if ($motClef === null) {
            $this->abort(404, 'Mot clef introuvable.');
        }
        if ($motClef['utilise']) {
            $this->flash('erreur', "Le mot clef « {$motClef['libelle']} » est utilisé : il ne peut plus être modifié ni supprimé.");
            $this->redirect('/admin/mots-clefs');
        }
        return $motClef;
    }

    /** @return string[] */
    private function controler(string $libelle, ?int $saufId = null): array
    {
        $erreurs = MotClef::valider($libelle);
        if ($erreurs === [] && MotClef::libelleExiste($libelle, $saufId)) {
            $erreurs[] = 'Ce mot clef existe déjà.';
        }
        return $erreurs;
    }

    /** @param string[] $erreurs */
    private function afficherListe(string $recherche, array $erreurs = [], string $saisie = ''): void
    {
        $motsClefs = MotClef::all($recherche);
        $this->view('admin/mots-clefs/index', [
            'titre'      => 'Mots clefs',
            'motsClefs'  => $motsClefs,
            'nbUtilises' => count(array_filter($motsClefs, fn(array $k) => $k['utilise'])),
            'recherche'  => $recherche,
            'erreurs'    => $erreurs,
            'saisie'     => $saisie,
        ]);
    }
}
