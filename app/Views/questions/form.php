<?php
/**
 * Formulaire de création / modification d'une question.
 * Variables : $question (null en création), $saisie (titre, commentaire, type, propositions, motsClefs),
 *             $motsClefs (tous les mots clefs), $erreurs.
 *
 * Sans JavaScript, le formulaire fonctionne tel quel (8 lignes, cases à cocher).
 * Avec JavaScript (public/assets/js/main.js), les lignes vides sont masquées, les libellés s'adaptent au type
 * et une seule case peut être cochée pour les types « réponse unique » et « réponse négative ».
 */
use App\Models\Question;

$creation = $question === null;
$action = $creation ? url('/questions') : url('/questions/' . $question['idQuestion']);
$propositions = array_values($saisie['propositions']);
$aides = [
    Question::UNIQUE     => 'Cochez la bonne réponse (une seule).',
    Question::MULTIPLE   => 'Cochez toutes les bonnes réponses (au moins une).',
    Question::NEGATIVE   => 'Cochez la proposition FAUSSE que l\'étudiant doit trouver (une seule).',
    Question::CLASSEMENT => 'Saisissez les propositions dans l\'ordre correct : elles seront mélangées pour l\'étudiant.',
];
$descriptions = [
    Question::UNIQUE     => 'Une seule bonne réponse',
    Question::MULTIPLE   => 'Plusieurs bonnes réponses',
    Question::NEGATIVE   => 'Trouver la proposition fausse',
    Question::CLASSEMENT => 'Remettre dans l\'ordre',
];
?>
<header class="entete">
    <div>
        <p class="discret"><a href="<?= e(url('/questions')) ?>">Banque de questions</a> › <?= $creation ? 'Nouvelle' : 'N° ' . $question['idQuestion'] ?></p>
        <h1><?= e($titre) ?></h1>
    </div>
</header>

<form method="post" action="<?= e($action) ?>" class="carte formulaire-question" id="form-question">
    <?= csrf_field() ?>

    <?php if ($erreurs !== []): ?>
        <div class="flash erreur" role="alert">
            <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <fieldset>
        <legend>1. Type de question</legend>
        <div class="types-question">
            <?php foreach (Question::TYPES as $code => $libelle): ?>
                <label class="carte-type">
                    <input type="radio" name="type" value="<?= e($code) ?>" data-aide="<?= e($aides[$code]) ?>"
                        <?= $saisie['type'] === $code ? 'checked' : '' ?> required>
                    <span><span class="fort"><?= e($libelle) ?></span><br><span class="discret"><?= e($descriptions[$code]) ?></span></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <label for="titre">2. Énoncé de la question</label>
    <textarea id="titre" name="titre" rows="3" maxlength="<?= Question::TITRE_MAX ?>" required><?= e($saisie['titre']) ?></textarea>

    <fieldset>
        <legend>3. Propositions et correction</legend>
        <p class="aide" id="aide-propositions"><?= e($aides[$saisie['type']] ?? $aides[Question::UNIQUE]) ?></p>
        <ol class="lignes-propositions">
            <?php for ($i = 0; $i < Question::PROPOSITIONS_MAXI; $i++): ?>
                <?php $p = $propositions[$i] ?? ['libelle' => '', 'correcte' => false]; ?>
                <li class="ligne-proposition">
                    <label class="case case-correcte" title="Bonne réponse">
                        <input type="checkbox" name="correctes[]" value="<?= $i ?>" <?= $p['correcte'] ? 'checked' : '' ?>
                               aria-label="Proposition <?= $i + 1 ?> : marquée comme correcte">
                        <span class="libelle-case">Bonne réponse</span>
                    </label>
                    <label for="proposition-<?= $i ?>" class="visuellement-cache">Proposition <?= $i + 1 ?></label>
                    <input type="text" id="proposition-<?= $i ?>" name="propositions[<?= $i ?>]" value="<?= e($p['libelle']) ?>"
                           maxlength="<?= Question::PROPOSITION_MAX ?>" placeholder="Proposition <?= $i + 1 ?>">
                </li>
            <?php endfor; ?>
        </ol>
        <button type="button" class="bouton petit secondaire" id="ajouter-proposition" hidden>+ Ajouter une proposition</button>
        <p class="aide">Entre <?= Question::PROPOSITIONS_MIN ?> et <?= Question::PROPOSITIONS_MAXI ?> propositions, <?= Question::PROPOSITION_MAX ?> caractères maximum chacune. Les lignes vides sont ignorées.</p>
    </fieldset>

    <label for="commentaire">4. Commentaire de correction <span class="discret">(facultatif, montré à l'étudiant avec sa correction)</span></label>
    <textarea id="commentaire" name="commentaire" rows="2" maxlength="<?= Question::COMMENTAIRE_MAX ?>"><?= e($saisie['commentaire']) ?></textarea>

    <fieldset>
        <legend>5. Mots clefs thématiques (au moins un)</legend>
        <?php if ($motsClefs === []): ?>
            <p class="aide">Aucun mot clef n'existe encore. Un administrateur doit en créer dans Administration › Mots clefs.</p>
        <?php else: ?>
            <div class="choix">
                <?php foreach ($motsClefs as $k): ?>
                    <label class="case puce">
                        <input type="checkbox" name="mots_clefs[]" value="<?= $k['IdMotClef'] ?>"
                            <?= in_array($k['IdMotClef'], $saisie['motsClefs'], true) ? 'checked' : '' ?>>
                        #<?= e($k['libelle']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </fieldset>

    <div class="boutons">
        <a class="bouton secondaire" href="<?= e(url($creation ? '/questions' : '/questions/' . $question['idQuestion'])) ?>">Annuler</a>
        <button type="submit" class="bouton"><?= $creation ? 'Ajouter à la banque' : 'Enregistrer' ?></button>
    </div>
</form>
