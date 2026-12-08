<?php
/** Formulaire de modification. Variables : $motClef, $saisie, $erreurs (string[]). */
use App\Models\MotClef;
?>
<header class="entete">
    <div>
        <p class="discret"><a href="<?= e(url('/admin/mots-clefs')) ?>">Mots clefs</a> › Modifier</p>
        <h1>Modifier « #<?= e($motClef['libelle']) ?> »</h1>
    </div>
</header>

<section class="carte formulaire-etroit">
    <?php if ($erreurs !== []): ?>
        <div class="flash erreur" role="alert">
            <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/mots-clefs/' . $motClef['IdMotClef'])) ?>">
        <?= csrf_field() ?>
        <label for="libelle">Libellé</label>
        <input type="text" id="libelle" name="libelle" value="<?= e($saisie) ?>"
               maxlength="<?= MotClef::LONGUEUR_MAX ?>" required autofocus>
        <div class="boutons">
            <a class="bouton secondaire" href="<?= e(url('/admin/mots-clefs')) ?>">Annuler</a>
            <button type="submit" class="bouton">Enregistrer</button>
        </div>
    </form>
</section>
