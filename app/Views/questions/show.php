<?php
/**
 * Fiche d'une question (lecture seule).
 * Variables : $question (voir Question::find()), $motsClefs (libellés).
 */
use App\Models\Question;

$type = $question['type'];
$utilisee = $question['nbQcm'] > 0;
?>
<header class="entete">
    <div>
        <p class="discret"><a href="<?= e(url('/questions')) ?>">Banque de questions</a> › N° <?= $question['idQuestion'] ?></p>
        <h1>Question n° <?= $question['idQuestion'] ?></h1>
    </div>
    <div class="boutons-entete">
        <?php if (!$utilisee): ?>
            <a class="bouton secondaire" href="<?= e(url('/questions/' . $question['idQuestion'] . '/modifier')) ?>">Modifier</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/questions/' . $question['idQuestion'] . '/dupliquer')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="bouton secondaire">Dupliquer</button>
        </form>
        <?php if (!$utilisee): ?>
            <form method="post" action="<?= e(url('/questions/' . $question['idQuestion'] . '/supprimer')) ?>"
                  data-confirm="Supprimer définitivement cette question ?">
                <?= csrf_field() ?>
                <button type="submit" class="bouton danger">Supprimer</button>
            </form>
        <?php endif; ?>
    </div>
</header>

<?php if ($utilisee): ?>
    <p class="avertissement">Cette question est utilisée par <?= $question['nbQcm'] ?> QCM : elle ne peut plus être modifiée ni supprimée.
        Pour en faire une variante, utilisez « Dupliquer ».</p>
<?php endif; ?>

<section class="carte fiche-question">
    <div class="carte-mot-haut">
        <span class="badge type"><?= e(Question::TYPES[$type] ?? $type) ?></span>
        <span class="discret">Rédigée par <?= e($question['auteur']) ?></span>
    </div>
    <p class="enonce"><?= nl2br(e($question['titre'])) ?></p>

    <h2>
        <?php if ($type === Question::CLASSEMENT): ?>Propositions dans l'ordre correct
        <?php else: ?>Propositions<?php endif; ?>
    </h2>
    <ol class="propositions <?= $type === Question::CLASSEMENT ? 'numerotees' : '' ?>">
        <?php foreach ($question['propositions'] as $p): ?>
            <?php $marquee = $type !== Question::CLASSEMENT && $p['correcte']; ?>
            <li class="<?= $marquee ? ($type === Question::NEGATIVE ? 'fausse' : 'bonne') : '' ?>">
                <span><?= e($p['libelle']) ?></span>
                <?php if ($marquee): ?>
                    <span class="badge <?= $type === Question::NEGATIVE ? 'verrou' : 'libre' ?>">
                        <?= $type === Question::NEGATIVE ? 'Proposition fausse à trouver' : 'Bonne réponse' ?>
                    </span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if ($question['commentaire'] !== ''): ?>
        <h2>Commentaire de correction</h2>
        <p><?= nl2br(e($question['commentaire'])) ?></p>
    <?php endif; ?>

    <h2>Mots clefs</h2>
    <p><?php foreach ($motsClefs as $k): ?><span class="badge">#<?= e($k) ?></span><?php endforeach; ?></p>
</section>
