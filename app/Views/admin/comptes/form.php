<?php
/**
 * Formulaire de création / modification d'un compte.
 * Variables : $compte (null en création), $donnees, $roles, $matieres (toutes les matières),
 *             $matieresCochees (idMatiere => true si liée à une classe), $erreurs, $estMoi.
 */
use App\Models\Utilisateur;
use App\Security\Auth;

$creation = $compte === null;
$action = $creation ? url('/admin/comptes') : url('/admin/comptes/' . $compte['idUtilisateur']);
?>
<header class="entete">
    <div>
        <p class="discret"><a href="<?= e(url('/admin/comptes')) ?>">Comptes</a> › <?= $creation ? 'Nouveau' : 'Modifier' ?></p>
        <h1><?= $creation ? 'Créer un compte' : 'Modifier le compte de ' . e($compte['prenom'] . ' ' . $compte['nom']) ?></h1>
    </div>
</header>

<form method="post" action="<?= e($action) ?>" class="carte formulaire-moyen">
    <?= csrf_field() ?>

    <?php if ($erreurs !== []): ?>
        <div class="flash erreur" role="alert">
            <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="deux-colonnes">
        <div>
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom" value="<?= e($donnees['prenom']) ?>" maxlength="50" required>
        </div>
        <div>
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" value="<?= e($donnees['nom']) ?>" maxlength="50" required>
        </div>
    </div>

    <label for="mail">Adresse e-mail</label>
    <input type="email" id="mail" name="mail" value="<?= e($donnees['mail']) ?>" maxlength="100" required autocomplete="off">

    <fieldset>
        <legend>Rôle(s)</legend>
        <div class="choix">
            <?php foreach (Utilisateur::ROLES as $cle => $libelle): ?>
                <?php $verrou = $estMoi && $cle === Auth::ADMIN; ?>
                <label class="case">
                    <input type="checkbox" name="roles[]" value="<?= e($cle) ?>" id="role-<?= e($cle) ?>"
                        <?= in_array($cle, $roles, true) ? 'checked' : '' ?> <?= $verrou ? 'disabled' : '' ?>>
                    <?= e($libelle) ?>
                </label>
                <?php if ($verrou): ?>
                    <input type="hidden" name="roles[]" value="<?= e($cle) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <p class="aide">Un étudiant n'a que ce rôle. Un formateur peut aussi être administrateur.
            <?= $estMoi ? 'Vous ne pouvez pas retirer votre propre rôle Administrateur.' : '' ?></p>
    </fieldset>

    <fieldset data-visible-si="role-formateur">
        <legend>Matières assurées (formateur)</legend>
        <?php if ($matieres === []): ?>
            <p class="aide">Aucune matière n'existe encore : créez-les dans <a href="<?= e(url('/admin/matieres')) ?>">Matières</a>.</p>
        <?php else: ?>
            <div class="choix colonnes-choix">
                <?php foreach ($matieres as $m): ?>
                    <?php
                    $id = $m['idMatiere'];
                    $cochee = array_key_exists($id, $matieresCochees);
                    $avecClasse = $matieresCochees[$id] ?? false;
                    ?>
                    <label class="case">
                        <input type="checkbox" name="matieres[]" value="<?= $id ?>" <?= $cochee ? 'checked' : '' ?> <?= $avecClasse ? 'disabled' : '' ?>>
                        <?= e($m['nomMatiere']) ?>
                        <?php if ($avecClasse): ?><span class="discret">(assurée dans une classe)</span><?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="aide">Associer une matière la verrouille : elle ne pourra plus être modifiée ni supprimée.</p>
        <?php endif; ?>
    </fieldset>

    <fieldset>
        <legend><?= $creation ? 'Mot de passe' : 'Changer le mot de passe' ?></legend>
        <?php if (!$creation): ?><p class="aide">Laissez vide pour garder le mot de passe actuel.</p><?php endif; ?>
        <div class="deux-colonnes">
            <div>
                <label for="mot_de_passe">Mot de passe (<?= Utilisateur::MDP_MIN ?> caractères minimum)</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password"
                       minlength="<?= Utilisateur::MDP_MIN ?>" <?= $creation ? 'required' : '' ?>>
            </div>
            <div>
                <label for="confirmation">Confirmation</label>
                <input type="password" id="confirmation" name="confirmation" autocomplete="new-password"
                       minlength="<?= Utilisateur::MDP_MIN ?>" <?= $creation ? 'required' : '' ?>>
            </div>
        </div>
    </fieldset>

    <div class="boutons">
        <a class="bouton secondaire" href="<?= e(url('/admin/comptes')) ?>">Annuler</a>
        <button type="submit" class="bouton"><?= $creation ? 'Créer le compte' : 'Enregistrer' ?></button>
    </div>
</form>
