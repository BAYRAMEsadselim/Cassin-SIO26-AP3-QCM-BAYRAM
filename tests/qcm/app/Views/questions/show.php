<?php use App\Models\Question; $id = (int) $question['id']; $csrf = App\Security\Csrf::token(); ?>
<p><a href="/questions">&larr; Retour aux questions</a></p>
<h1>Question n° <?= $id ?></h1>

<p><strong><?= e(Question::TYPES[$question['type']] ?? $question['type']) ?></strong>
    - par <?= e($question['prenom'] . ' ' . $question['nom']) ?>
    - <?= $verrouillee ? 'utilisée dans un QCM (verrouillée)' : 'libre' ?></p>

<p class="enonce"><?= nl2br(e($question['titre'])) ?></p>

<h2><?= $question['type'] === 'classement' ? 'Propositions dans l\'ordre correct' : 'Propositions' ?></h2>
<ol class="propositions-lecture">
    <?php foreach ($question['reponses'] as $r): ?>
        <li class="<?= $r['est_correcte'] && $question['type'] !== 'classement' ? 'bonne' : '' ?>">
            <?= e($r['libelle']) ?>
            <?php if ($r['est_correcte'] && $question['type'] !== 'classement'): ?>
                <strong>(<?= $question['type'] === 'negative' ? 'à repérer' : 'correcte' ?>)</strong>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>

<?php if ($question['commentaire'] !== ''): ?>
    <h2>Commentaire de correction</h2>
    <p><?= nl2br(e($question['commentaire'])) ?></p>
<?php endif; ?>

<h2>Mots-clés</h2>
<p><?= e(implode(', ', array_column($question['mots_cles'], 'libelle'))) ?: 'Aucun' ?></p>

<p>
    <?php if (!$verrouillee): ?>
        <a class="bouton" href="/questions/<?= $id ?>/modifier">Modifier</a>
    <?php endif; ?>
    <form method="post" action="/questions/<?= $id ?>/dupliquer" class="inline">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <button type="submit">Dupliquer</button>
    </form>
    <?php if (!$verrouillee): ?>
        <form method="post" action="/questions/<?= $id ?>/supprimer" class="inline"
              onsubmit="return confirm('Supprimer cette question ?');">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <button type="submit">Supprimer</button>
        </form>
    <?php endif; ?>
</p>
