<?php
/** Formulaire de modification. Variables : $matiere, $saisie, $erreurs (string[]). */
use App\Models\Matiere;
?>
<header class="entete">
    <div>
        <p class="discret"><a href="<?= e(url('/admin/matieres')) ?>">Matières</a> › Modifier</p>
        <h1>Modifier « <?= e($matiere['nomMatiere']) ?> »</h1>
    </div>
</header>

<section class="carte formulaire-etroit">
    <?php if ($erreurs !== []): ?>
        <div class="flash erreur" role="alert">
            <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/matieres/' . $matiere['idMatiere'])) ?>">
        <?= csrf_field() ?>
        <label for="nomMatiere">Intitulé</label>
        <input type="text" id="nomMatiere" name="nomMatiere" value="<?= e($saisie) ?>"
               maxlength="<?= Matiere::LONGUEUR_MAX ?>" required autofocus>
        <div class="boutons">
            <a class="bouton secondaire" href="<?= e(url('/admin/matieres')) ?>">Annuler</a>
            <button type="submit" class="bouton">Enregistrer</button>
        </div>
    </form>
</section>
