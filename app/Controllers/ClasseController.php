<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Classe;

/**
 * CRUD des classes (administrateur), avec leurs étudiants et leurs matières/formateurs.
 *
 *   GET  /admin/classes                                       index   liste (filtre ?annee=) + création
 *   POST /admin/classes                                       store   création
 *   GET  /admin/classes/{id}                                  show    fiche : nom, étudiants, matières
 *   POST /admin/classes/{id}                                  update  renommer / changer d'année
 *   POST /admin/classes/{id}/supprimer                        destroy suppression
 *   POST /admin/classes/{id}/etudiants                        inscrire           ajout d'étudiants
 *   POST /admin/classes/{id}/etudiants/{idEleve}/retirer      desinscrire        retrait d'un étudiant
 *   POST /admin/classes/{id}/enseignements                    ajouterEnseignement  ajout matière + formateur
 *   POST /admin/classes/{id}/enseignements/{idEnseignement}/retirer  retirerEnseignement
 */
final class ClasseController extends Controller
{
    public function index(): void
    {
        $annee = isset($_GET['annee']) && ctype_digit((string) $_GET['annee']) ? (int) $_GET['annee'] : null;
        $this->afficherListe($annee);
    }

    public function store(): void
    {
        [$libelle, $anneeSaisie] = $this->lireFormulaire();
        $erreurs = Classe::valider($libelle, $anneeSaisie);
        if ($erreurs === [] && Classe::existe($libelle, (int) $anneeSaisie)) {
            $erreurs[] = 'Une classe porte déjà ce nom pour cette année.';
        }
        if ($erreurs !== []) {
            $this->afficherListe(null, $erreurs, ['libelle' => $libelle, 'annee' => $anneeSaisie]);
            return;
        }

        $id = Classe::create($libelle, (int) $anneeSaisie);
        $this->flash('ok', "La classe « $libelle » a été créée. Ajoutez-lui ses étudiants et ses matières.");
        $this->redirect('/admin/classes/' . $id);
    }

    public function show(int $id): void
    {
        $this->afficherFiche($this->trouver($id));
    }

    public function update(int $id): void
    {
        $classe = $this->trouver($id);
        [$libelle, $anneeSaisie] = $this->lireFormulaire();

        $erreurs = Classe::valider($libelle, $anneeSaisie);
        if ($erreurs === []) {
            $annee = (int) $anneeSaisie;
            if (Classe::existe($libelle, $annee, $id)) {
                $erreurs[] = 'Une autre classe porte déjà ce nom pour cette année.';
            }
            if ($annee !== $classe['annee'] && ($conflits = Classe::conflitsAnnee($id, $annee)) !== []) {
                $erreurs[] = 'Impossible de passer en ' . Classe::anneeScolaire($annee)
                    . ' : déjà inscrit(s) dans une autre classe cette année-là : ' . implode(', ', $conflits) . '.';
            }
        }
        if ($erreurs !== []) {
            $this->afficherFiche($classe, $erreurs, ['libelle' => $libelle, 'annee' => $anneeSaisie]);
            return;
        }

        Classe::update($id, $libelle, (int) $anneeSaisie);
        $this->flash('ok', 'La classe a été modifiée.');
        $this->redirect('/admin/classes/' . $id);
    }

    public function destroy(int $id): void
    {
        $classe = $this->trouver($id);
        $blocages = Classe::blocagesSuppression($id);
        if ($blocages !== []) {
            $this->flash('erreur', "La classe « {$classe['libelle']} » ne peut pas être supprimée : " . implode(', ', $blocages) . '.');
            $this->redirect('/admin/classes/' . $id);
        }
        Classe::delete($id);
        $this->flash('ok', "La classe « {$classe['libelle']} » a été supprimée.");
        $this->redirect('/admin/classes');
    }

    public function inscrire(int $id): void
    {
        $classe = $this->trouver($id);
        $ids = array_values(array_unique(array_map('intval', (array) ($_POST['eleves'] ?? []))));
        if ($ids === []) {
            $this->flash('erreur', 'Sélectionnez au moins un étudiant à inscrire.');
            $this->redirect('/admin/classes/' . $id);
        }

        $inscrits = Classe::inscrire($id, $classe['annee'], $ids);
        $ignores = count($ids) - $inscrits;
        if ($inscrits === 0) {
            $this->flash('erreur', 'Aucun étudiant inscrit : ils ont déjà une classe cette année.');
        } else {
            $this->flash('ok', "$inscrits étudiant(s) inscrit(s) dans la classe"
                . ($ignores > 0 ? " ; $ignores ignoré(s), car déjà inscrit(s) dans une classe cette année." : '.'));
        }
        $this->redirect('/admin/classes/' . $id);
    }

    public function desinscrire(int $id, int $idEleve): void
    {
        $this->trouver($id);
        $refus = Classe::desinscrire($id, $idEleve);
        $this->flash($refus === null ? 'ok' : 'erreur', $refus ?? 'L\'étudiant a été retiré de la classe.');
        $this->redirect('/admin/classes/' . $id);
    }

    public function ajouterEnseignement(int $id): void
    {
        $this->trouver($id);
        // La liste déroulante envoie « idMatiere-idFormateur »
        $choix = explode('-', (string) ($_POST['association'] ?? ''));
        $ok = count($choix) === 2 && ctype_digit($choix[0]) && ctype_digit($choix[1])
            && Classe::ajouterEnseignement($id, (int) $choix[0], (int) $choix[1]);

        $this->flash($ok ? 'ok' : 'erreur', $ok
            ? 'La matière a été ajoutée à la classe.'
            : 'Choix invalide : la matière est peut-être déjà enseignée dans cette classe.');
        $this->redirect('/admin/classes/' . $id);
    }

    public function retirerEnseignement(int $id, int $idEnseignement): void
    {
        $this->trouver($id);
        if (Classe::retirerEnseignement($id, $idEnseignement)) {
            $this->flash('ok', 'La matière a été retirée de la classe.');
        } else {
            $this->flash('erreur', 'Cette matière ne peut pas être retirée : un QCM a déjà été programmé pour elle dans cette classe.');
        }
        $this->redirect('/admin/classes/' . $id);
    }

    // ------------------------------------------------------------------

    /** @return array{IdClasse:int, libelle:string, annee:int} */
    private function trouver(int $id): array
    {
        $classe = Classe::find($id);
        if ($classe === null) {
            $this->abort(404, 'Classe introuvable.');
        }
        return $classe;
    }

    /** @return array{0:string, 1:string} libellé nettoyé, année telle que saisie */
    private function lireFormulaire(): array
    {
        return [
            trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['libelle'] ?? ''))),
            trim((string) ($_POST['annee'] ?? '')),
        ];
    }

    /** Année de rentrée en cours : à partir d'août, c'est l'année civile ; avant, l'année précédente. */
    private function anneeCourante(): int
    {
        return (int) date('n') >= 8 ? (int) date('Y') : (int) date('Y') - 1;
    }

    /**
     * @param string[] $erreurs
     * @param array{libelle:string, annee:string}|null $saisie
     */
    private function afficherListe(?int $annee, array $erreurs = [], ?array $saisie = null): void
    {
        $this->view('admin/classes/index', [
            'titre'   => 'Classes',
            'classes' => Classe::all($annee),
            'annees'  => Classe::annees(),
            'annee'   => $annee,
            'erreurs' => $erreurs,
            'saisie'  => $saisie ?? ['libelle' => '', 'annee' => (string) $this->anneeCourante()],
        ]);
    }

    /**
     * @param array{IdClasse:int, libelle:string, annee:int} $classe
     * @param string[] $erreurs
     * @param array{libelle:string, annee:string}|null $saisie
     */
    private function afficherFiche(array $classe, array $erreurs = [], ?array $saisie = null): void
    {
        $this->view('admin/classes/show', [
            'titre'         => $classe['libelle'],
            'classe'        => $classe,
            'etudiants'     => Classe::etudiants($classe['IdClasse']),
            'disponibles'   => Classe::etudiantsDisponibles($classe['annee']),
            'enseignements' => Classe::enseignements($classe['IdClasse']),
            'associations'  => Classe::associationsDisponibles($classe['IdClasse']),
            'blocages'      => Classe::blocagesSuppression($classe['IdClasse']),
            'erreurs'       => $erreurs,
            'saisie'        => $saisie ?? ['libelle' => $classe['libelle'], 'annee' => (string) $classe['annee']],
        ]);
    }
}
