<?php
use App\Models\Question;

$action = $question ? '/questions/' . (int) $question['id'] . '/modifier' : '/questions';
$type = $valeurs['type'] ?? 'unique';
$reponses = array_values($valeurs['reponses'] ?? []);
$lignes = max(4, count($reponses));

/** Une ligne de proposition (utilisée pour les lignes existantes et pour le modèle JavaScript). */
$proposition = function (string $i, string $libelle, bool $correcte): void { ?>
    <li class="proposition">
        <input type="text" name="reponses[<?= e($i) ?>][libelle]" maxlength="100" placeholder="Proposition"
               value="<?= e($libelle) ?>">
        <label class="col-correcte">
            <input type="checkbox" name="reponses[<?= e($i) ?>][correcte]" value="1" <?= $correcte ? 'checked' : '' ?>>
            <span class="texte-coche">bonne réponse</span>
        </label>
        <button type="button" data-action="monter" title="Monter">&uarr;</button>
        <button type="button" data-action="descendre" title="Descendre">&darr;</button>
        <button type="button" data-action="supprimer" title="Supprimer la ligne">Supprimer</button>
    </li>
<?php };
?>
<h1><?= $question ? 'Modifier la question' : 'Nouvelle question' ?></h1>

<?php foreach ($erreurs as $erreur): ?>
    <p class="flash erreur"><?= e($erreur) ?></p>
<?php endforeach; ?>

<form method="post" action="<?= e($action) ?>" id="question-form" class="<?= $type === 'classement' ? 'mode-classement' : '' ?>">
    <input type="hidden" name="_csrf" value="<?= e(App\Security\Csrf::token()) ?>">

    <label>Type de question
        <select name="type">
            <?php foreach (Question::TYPES as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>" <?= $type === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Énoncé
        <textarea name="titre" rows="3" maxlength="2000" required><?= e($valeurs['titre'] ?? '') ?></textarea>
    </label>

    <h2>Propositions</h2>
    <p class="aide" data-type="unique" <?= $type === 'unique' ? '' : 'hidden' ?>>Cochez la seule bonne réponse.</p>
    <p class="aide" data-type="multiple" <?= $type === 'multiple' ? '' : 'hidden' ?>>Cochez toutes les bonnes réponses.</p>
    <p class="aide" data-type="negative" <?= $type === 'negative' ? '' : 'hidden' ?>>Question négative (par exemple « laquelle est fausse ? ») : cochez la ou les propositions qui répondent à la question.</p>
    <p class="aide" data-type="classement" <?= $type === 'classement' ? '' : 'hidden' ?>>Saisissez les propositions dans le bon ordre, de haut en bas. Elles seront présentées mélangées aux étudiants. Les flèches servent à réordonner.</p>

    <ol id="propositions">
        <?php for ($i = 0; $i < $lignes; $i++): ?>
            <?php $proposition((string) $i, $reponses[$i]['libelle'] ?? '', (bool) ($reponses[$i]['est_correcte'] ?? false)); ?>
        <?php endfor; ?>
    </ol>
    <template id="modele-proposition"><?php $proposition('__INDEX__', '', false); ?></template>
    <p><button type="button" id="ajouter-proposition">Ajouter une proposition</button>
       <small>(<?= Question::MIN_PROPOSITIONS ?> à <?= Question::MAX_PROPOSITIONS ?>, 100 caractères maximum chacune)</small></p>

    <label>Commentaire de correction (facultatif)
        <textarea name="commentaire" rows="3" maxlength="2000"><?= e($valeurs['commentaire'] ?? '') ?></textarea>
    </label>

    <h2>Mots-clés</h2>
    <?php if (!$motsCles): ?>
        <p>Aucun mot-clé n'existe. Un administrateur doit d'abord en créer dans le menu « Mots-clés ».</p>
    <?php endif; ?>
    <?php foreach ($motsCles as $k): ?>
        <label class="ligne">
            <input type="checkbox" name="mots_cles[]" value="<?= (int) $k['id'] ?>"
                <?= in_array((int) $k['id'], $valeurs['mots_cles'] ?? [], true) ? 'checked' : '' ?>>
            <?= e($k['libelle']) ?>
        </label>
    <?php endforeach; ?>

    <p><button type="submit">Enregistrer</button> <a href="/questions">Annuler</a></p>
</form>
