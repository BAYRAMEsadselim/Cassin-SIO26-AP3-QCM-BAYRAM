<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Matiere;
use App\Models\Utilisateur;
use App\Security\Auth;

/**
 * CRUD des comptes utilisateurs (administrateur).
 *
 *   GET  /admin/comptes                 index   liste (filtre ?role=, recherche ?q=)
 *   GET  /admin/comptes/nouveau         create  formulaire de création
 *   POST /admin/comptes                 store   création
 *   GET  /admin/comptes/{id}/modifier   edit    formulaire de modification
 *   POST /admin/comptes/{id}            update  modification
 *   POST /admin/comptes/{id}/supprimer  destroy suppression
 */
final class CompteController extends Controller
{
    public function index(): void
    {
        $role = (string) ($_GET['role'] ?? '');
        if (!array_key_exists($role, Utilisateur::ROLES)) {
            $role = '';
        }
        $recherche = trim((string) ($_GET['q'] ?? ''));

        $this->view('admin/comptes/index', [
            'titre'     => 'Comptes utilisateurs',
            'comptes'   => Utilisateur::all($role, $recherche),
            'role'      => $role,
            'recherche' => $recherche,
            'monId'     => Auth::id(),
        ]);
    }

    public function create(): void
    {
        $this->afficherFormulaire(null, ['nom' => '', 'prenom' => '', 'mail' => ''], [Auth::ELEVE], [], []);
    }

    public function store(): void
    {
        [$donnees, $roles, $matieres, $mdp, $confirmation] = $this->lireFormulaire();

        $erreurs = Utilisateur::valider($donnees, $roles, $mdp, $confirmation, true);
        if ($erreurs === [] && Utilisateur::mailExiste($donnees['mail'])) {
            $erreurs[] = 'Un compte utilise déjà cette adresse e-mail.';
        }
        if ($erreurs !== []) {
            $this->afficherFormulaire(null, $donnees, $roles, $this->cocher($matieres), $erreurs);
            return;
        }

        Utilisateur::create($donnees, $roles, $mdp, $matieres);
        $this->flash('ok', "Le compte de {$donnees['prenom']} {$donnees['nom']} a été créé.");
        $this->redirect('/admin/comptes');
    }

    public function edit(int $id): void
    {
        $compte = $this->trouver($id);
        $this->afficherFormulaire(
            $compte,
            $compte,
            Utilisateur::getRoles($id),
            Utilisateur::matieresFormateur($id),
            []
        );
    }

    public function update(int $id): void
    {
        $compte = $this->trouver($id);
        [$donnees, $roles, $matieres, $mdp, $confirmation] = $this->lireFormulaire();

        $erreurs = Utilisateur::valider($donnees, $roles, $mdp, $confirmation, false);
        if ($erreurs === []) {
            if (Utilisateur::mailExiste($donnees['mail'], $id)) {
                $erreurs[] = 'Un autre compte utilise déjà cette adresse e-mail.';
            }
            if ($id === Auth::id() && !in_array(Auth::ADMIN, $roles, true)) {
                $erreurs[] = 'Vous ne pouvez pas retirer votre propre rôle Administrateur.';
            }
            $erreurs = array_merge($erreurs, Utilisateur::blocagesRoles($id, $roles));
        }
        if ($erreurs !== []) {
            // Les matières liées à une classe restent cochées et grisées.
            $actuelles = Utilisateur::matieresFormateur($id);
            $cochees = array_filter($actuelles) + $this->cocher($matieres);
            $this->afficherFormulaire($compte, $donnees, $roles, $cochees, $erreurs);
            return;
        }

        Utilisateur::update($id, $donnees, $roles, $mdp === '' ? null : $mdp, $matieres);

        // Si l'administrateur modifie son propre compte, on met à jour sa session.
        if ($id === Auth::id()) {
            $_SESSION['user'] = array_merge($_SESSION['user'], $donnees, ['roles' => $roles]);
        }
        $this->flash('ok', "Le compte de {$donnees['prenom']} {$donnees['nom']} a été modifié.");
        $this->redirect('/admin/comptes');
    }

    public function destroy(int $id): void
    {
        $compte = $this->trouver($id);
        $nom = "{$compte['prenom']} {$compte['nom']}";

        if ($id === Auth::id()) {
            $this->flash('erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
            $this->redirect('/admin/comptes');
        }
        $blocages = Utilisateur::blocagesSuppression($id);
        if ($blocages !== []) {
            $this->flash('erreur', "Le compte de $nom ne peut pas être supprimé : " . implode(', ', $blocages) . '.');
            $this->redirect('/admin/comptes');
        }

        Utilisateur::delete($id);
        $this->flash('ok', "Le compte de $nom a été supprimé.");
        $this->redirect('/admin/comptes');
    }

    // ------------------------------------------------------------------

    /** @return array{idUtilisateur:int, nom:string, prenom:string, mail:string} */
    private function trouver(int $id): array
    {
        $compte = Utilisateur::find($id);
        if ($compte === null) {
            $this->abort(404, 'Compte introuvable.');
        }
        return $compte;
    }

    /**
     * Lit et nettoie les champs envoyés par le formulaire.
     * @return array{0: array{nom:string, prenom:string, mail:string}, 1: string[], 2: int[], 3: string, 4: string}
     */
    private function lireFormulaire(): array
    {
        $texte = fn(string $champ): string => trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST[$champ] ?? '')));
        $donnees = [
            'nom'    => $texte('nom'),
            'prenom' => $texte('prenom'),
            'mail'   => mb_strtolower(trim((string) ($_POST['mail'] ?? ''))),
        ];
        $roles = array_values(array_filter((array) ($_POST['roles'] ?? []), 'is_string'));
        $matieres = array_values(array_unique(array_map('intval', (array) ($_POST['matieres'] ?? []))));
        return [$donnees, $roles, $matieres, (string) ($_POST['mot_de_passe'] ?? ''), (string) ($_POST['confirmation'] ?? '')];
    }

    /** @param int[] $ids @return array<int, bool> matières cochées (sans classe) */
    private function cocher(array $ids): array
    {
        return array_fill_keys($ids, false);
    }

    /**
     * @param array{idUtilisateur:int}|null $compte null = création
     * @param array{nom:string, prenom:string, mail:string} $donnees
     * @param string[] $roles
     * @param array<int, bool> $matieresCochees idMatiere => true si liée à une classe (non décochable)
     * @param string[] $erreurs
     */
    private function afficherFormulaire(?array $compte, array $donnees, array $roles, array $matieresCochees, array $erreurs): void
    {
        $this->view('admin/comptes/form', [
            'titre'           => $compte === null ? 'Créer un compte' : 'Modifier un compte',
            'compte'          => $compte,
            'donnees'         => $donnees,
            'roles'           => $roles,
            'matieres'        => Matiere::all(),
            'matieresCochees' => $matieresCochees,
            'erreurs'         => $erreurs,
            'estMoi'          => $compte !== null && $compte['idUtilisateur'] === Auth::id(),
        ]);
    }
}
