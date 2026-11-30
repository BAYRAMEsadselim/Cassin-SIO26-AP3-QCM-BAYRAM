<?php use App\Models\Question; $csrf = App\Security\Csrf::token(); ?>
<h1>Questions</h1>
<p><a class="bouton" href="/questions/creer">Nouvelle question</a></p>

<form method="get" action="/questions" class="filtres">
    <label>Type
        <select name="type">
            <option value="">Tous</option>
            <?php foreach (Question::TYPES as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>" <?= $filtreType === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Mot-clé
        <select name="mot_cle">
            <option value="0">Tous</option>
            <?php foreach ($motsCles as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $filtreMot === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Filtrer</button>
    <a href="/questions">Réinitialiser</a>
</form>

<table>
    <thead><tr><th>Énoncé</th><th>Type</th><th>Mots-clés</th><th>Auteur</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($questions as $q): ?>
        <tr>
            <td><a href="/questions/<?= (int) $q['id'] ?>"><?= e(mb_strimwidth($q['titre'], 0, 80, '...')) ?></a></td>
            <td><?= e(Question::TYPES[$q['type']] ?? $q['type']) ?></td>
            <td><?= e(implode(', ', $q['mots_cles'])) ?></td>
            <td><?= e($q['prenom'] . ' ' . $q['nom']) ?></td>
            <td><?= $q['verrouillee'] ? 'Utilisée (verrouillée)' : 'Libre' ?></td>
            <td>
                <?php if (!$q['verrouillee']): ?>
                    <a href="/questions/<?= (int) $q['id'] ?>/modifier">Modifier</a>
                <?php endif; ?>
                <form method="post" action="/questions/<?= (int) $q['id'] ?>/dupliquer" class="inline">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button type="submit">Dupliquer</button>
                </form>
                <?php if (!$q['verrouillee']): ?>
                    <form method="post" action="/questions/<?= (int) $q['id'] ?>/supprimer" class="inline"
                          onsubmit="return confirm('Supprimer cette question ?');">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$questions): ?>
        <tr><td colspan="6">Aucune question.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
