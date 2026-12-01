<?php
/**
 * Liste des mots clefs (cartes) + formulaire d'ajout.
 * Variables : $motsClefs, $nbUtilises, $recherche, $erreurs (string[]), $saisie.
 */
use App\Models\MotClef;
?>
<header class="entete">
    <div>
        <p class="discret">Administration</p>
        <h1>Mots clefs thématiques</h1>
    </div>
</header>

<section class="carte">
    <h2>Nouveau mot clef</h2>
    <?php if ($erreurs !== []): ?>
        <div class="flash erreur" role="alert">
            <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/mots-clefs')) ?>" class="ligne-formulaire">
        <?= csrf_field() ?>
        <div class="champ">
            <label for="libelle">Libellé</label>
            <input type="text" id="libelle" name="libelle" value="<?= e($saisie) ?>"
                   maxlength="<?= MotClef::LONGUEUR_MAX ?>" placeholder="ex. Héritage" required>
        </div>
        <button type="submit" class="bouton">Ajouter</button>
    </form>
</section>

<div class="barre-info">
    <form method="get" action="<?= e(url('/admin/mots-clefs')) ?>" role="search" class="recherche">
        <label for="q" class="visuellement-cache">Rechercher un mot clef</label>
        <input type="search" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher…">
        <button type="submit" class="bouton secondaire">Rechercher</button>
        <?php if ($recherche !== ''): ?>
            <a href="<?= e(url('/admin/mots-clefs')) ?>">Effacer</a>
        <?php endif; ?>
    </form>
    <p class="discret"><?= count($motsClefs) ?> mot(s) clef(s) · <?= $nbUtilises ?> utilisé(s) : un mot clef utilisé ne peut plus être modifié ni supprimé.</p>
</div>

<?php if ($motsClefs === []): ?>
    <p class="carte vide">Aucun mot clef<?= $recherche !== '' ? ' ne correspond à « ' . e($recherche) . ' »' : '' ?>.</p>
<?php else: ?>
    <ul class="grille-cartes">
        <?php foreach ($motsClefs as $k): ?>
            <li class="carte carte-mot">
                <div class="carte-mot-haut">
                    <span class="badge grand">#<?= e($k['libelle']) ?></span>
                    <?php if ($k['utilise']): ?>
                        <span class="badge verrou">Verrouillé</span>
                    <?php endif; ?>
                </div>
                <p class="discret">
                    <?php if ($k['nbQuestions'] > 0): ?>
                        <?= $k['nbQuestions'] ?> question(s) associée(s)
                    <?php elseif ($k['utilise']): ?>
                        Utilisé comme thème d'un QCM
                    <?php else: ?>
                        Aucune question associée
                    <?php endif; ?>
                </p>
                <?php if (!$k['utilise']): ?>
                    <div class="actions">
                        <a class="bouton petit secondaire" href="<?= e(url('/admin/mots-clefs/' . $k['IdMotClef'] . '/modifier')) ?>">Modifier</a>
                        <form method="post" action="<?= e(url('/admin/mots-clefs/' . $k['IdMotClef'] . '/supprimer')) ?>"
                              data-confirm="Supprimer le mot clef « <?= e($k['libelle']) ?> » ?">
                            <?= csrf_field() ?>
                            <button type="submit" class="bouton petit danger">Supprimer</button>
                        </form>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
