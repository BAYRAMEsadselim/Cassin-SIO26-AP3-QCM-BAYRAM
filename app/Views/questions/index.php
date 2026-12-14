<?php
/**
 * Banque de questions : liste filtrable et paginée.
 * Variables : $questions, $total, $page, $nbPages, $filtres, $motsClefs.
 */
use App\Models\Question;

/** Lien vers une autre page en gardant les filtres. */
$lienPage = fn(int $p): string => url('/questions') . '?' . http_build_query(array_filter([
    'q' => $filtres['recherche'], 'type' => $filtres['type'],
    'mot_clef' => $filtres['motClef'] ?: null, 'statut' => $filtres['statut'], 'page' => $p,
]));
?>
<header class="entete">
    <div>
        <p class="discret">Formateurs et administrateurs</p>
        <h1>Banque de questions</h1>
    </div>
    <a class="bouton" href="<?= e(url('/questions/nouvelle')) ?>">+ Nouvelle question</a>
</header>

<form method="get" action="<?= e(url('/questions')) ?>" class="carte filtres-questions" role="search">
    <div class="champ-recherche">
        <label for="q">Rechercher dans l'énoncé</label>
        <input type="search" id="q" name="q" value="<?= e($filtres['recherche']) ?>" placeholder="ex. héritage">
    </div>
    <div>
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">Tous les types</option>
            <?php foreach (Question::TYPES as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $filtres['type'] === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="mot_clef">Mot clef</label>
        <select id="mot_clef" name="mot_clef">
            <option value="">Tous les mots clefs</option>
            <?php foreach ($motsClefs as $k): ?>
                <option value="<?= $k['IdMotClef'] ?>" <?= $filtres['motClef'] === $k['IdMotClef'] ? 'selected' : '' ?>>#<?= e($k['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="statut">Statut</label>
        <select id="statut" name="statut">
            <option value="">Tous</option>
            <option value="libre" <?= $filtres['statut'] === 'libre' ? 'selected' : '' ?>>Modifiable</option>
            <option value="utilisee" <?= $filtres['statut'] === 'utilisee' ? 'selected' : '' ?>>Utilisée dans un QCM</option>
        </select>
    </div>
    <div class="filtres-boutons">
        <button type="submit" class="bouton secondaire">Filtrer</button>
        <a href="<?= e(url('/questions')) ?>">Effacer</a>
    </div>
</form>

<section class="carte sans-marge">
    <div class="tableau-defilant">
        <table>
            <thead>
            <tr>
                <th scope="col" class="col-enonce">Question</th>
                <th scope="col">Type</th>
                <th scope="col">Mots clefs</th>
                <th scope="col">Statut</th>
                <th scope="col" class="droite">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($questions as $q): ?>
                <tr>
                    <td>
                        <a class="fort lien-question" href="<?= e(url('/questions/' . $q['idQuestion'])) ?>"><?= e(mb_strimwidth($q['titre'], 0, 140, '…')) ?></a>
                        <br><span class="discret">N° <?= $q['idQuestion'] ?> · <?= $q['nbPropositions'] ?> propositions · par <?= e($q['auteur']) ?></span>
                    </td>
                    <td><span class="badge type"><?= e(Question::TYPES[$q['type']] ?? $q['type']) ?></span></td>
                    <td>
                        <?php foreach ($q['motsClefs'] as $k): ?><span class="badge">#<?= e($k) ?></span><?php endforeach; ?>
                    </td>
                    <td>
                        <?php if ($q['nbQcm'] > 0): ?>
                            <span class="badge verrou">Dans <?= $q['nbQcm'] ?> QCM</span>
                        <?php else: ?>
                            <span class="badge libre">Modifiable</span>
                        <?php endif; ?>
                    </td>
                    <td class="droite actions">
                        <?php if ($q['nbQcm'] === 0): ?>
                            <a class="bouton petit secondaire" href="<?= e(url('/questions/' . $q['idQuestion'] . '/modifier')) ?>">Modifier</a>
                        <?php else: ?>
                            <a class="bouton petit secondaire" href="<?= e(url('/questions/' . $q['idQuestion'])) ?>">Voir</a>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('/questions/' . $q['idQuestion'] . '/dupliquer')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="bouton petit secondaire">Dupliquer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($questions === []): ?>
                <tr><td colspan="5" class="vide">Aucune question ne correspond.
                    <a href="<?= e(url('/questions/nouvelle')) ?>">Créer une question</a></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="pied-tableau pagination">
        <span><?= $total ?> question(s)</span>
        <?php if ($nbPages > 1): ?>
            <nav aria-label="Pages">
                <?php if ($page > 1): ?><a class="bouton petit secondaire" href="<?= e($lienPage($page - 1)) ?>">Précédente</a><?php endif; ?>
                <span>Page <?= $page ?> / <?= $nbPages ?></span>
                <?php if ($page < $nbPages): ?><a class="bouton petit secondaire" href="<?= e($lienPage($page + 1)) ?>">Suivante</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
