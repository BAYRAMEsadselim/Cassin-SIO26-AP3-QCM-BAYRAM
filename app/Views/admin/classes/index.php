<?php
/**
 * Liste des classes + formulaire de création.
 * Variables : $classes, $annees (années existantes), $annee (filtre ou null), $erreurs, $saisie.
 */
use App\Models\Classe;
?>
<header class="entete">
    <div>
        <p class="discret">Administration</p>
        <h1>Classes</h1>
    </div>
</header>

<div class="colonnes">
    <section class="carte sans-marge colonne-large">
        <form method="get" action="<?= e(url('/admin/classes')) ?>" class="barre-filtres">
            <label for="annee-filtre" class="visuellement-cache">Année scolaire</label>
            <select id="annee-filtre" name="annee" class="select-auto">
                <option value="">Toutes les années</option>
                <?php foreach ($annees as $a): ?>
                    <option value="<?= $a ?>" <?= $annee === $a ? 'selected' : '' ?>><?= e(Classe::anneeScolaire($a)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bouton secondaire">Filtrer</button>
        </form>

        <div class="tableau-defilant">
            <table>
                <thead>
                <tr>
                    <th scope="col">Classe</th>
                    <th scope="col">Année</th>
                    <th scope="col">Étudiants</th>
                    <th scope="col">Matières</th>
                    <th scope="col">QCM</th>
                    <th scope="col" class="droite">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td class="fort"><?= e($c['libelle']) ?></td>
                        <td><?= e(Classe::anneeScolaire($c['annee'])) ?></td>
                        <td><?= $c['nbEtudiants'] ?></td>
                        <td><?= $c['nbMatieres'] ?></td>
                        <td><?= $c['nbQcm'] ?></td>
                        <td class="droite">
                            <a class="bouton petit secondaire" href="<?= e(url('/admin/classes/' . $c['IdClasse'])) ?>">Gérer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($classes === []): ?>
                    <tr><td colspan="6" class="vide">Aucune classe<?= $annee !== null ? ' pour ' . e(Classe::anneeScolaire($annee)) : '' ?>.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="pied-tableau"><?= count($classes) ?> classe(s)</p>
    </section>

    <aside class="carte colonne-etroite">
        <h2>Nouvelle classe</h2>
        <?php if ($erreurs !== []): ?>
            <div class="flash erreur" role="alert">
                <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/classes')) ?>">
            <?= csrf_field() ?>
            <label for="libelle">Nom de la classe</label>
            <input type="text" id="libelle" name="libelle" value="<?= e($saisie['libelle']) ?>"
                   maxlength="<?= Classe::LIBELLE_MAX ?>" placeholder="ex. BTS SIO SLAM 2" required>
            <label for="annee">Année de rentrée</label>
            <input type="number" id="annee" name="annee" value="<?= e($saisie['annee']) ?>"
                   min="<?= Classe::ANNEE_MIN ?>" max="<?= Classe::ANNEE_MAX ?>" required>
            <p class="aide">2026 correspond à l'année scolaire 2026 – 2027.</p>
            <div class="boutons">
                <button type="submit" class="bouton">Créer la classe</button>
            </div>
        </form>
    </aside>
</div>
