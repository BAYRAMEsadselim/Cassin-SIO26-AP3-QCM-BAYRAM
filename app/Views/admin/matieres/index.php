<?php
/**
 * Liste des matières + formulaire d'ajout.
 * Variables : $matieres, $nbAffectees, $recherche, $erreurs (string[]), $saisie (nom saisi en cas d'erreur).
 */
use App\Models\Matiere;
?>
<header class="entete">
    <div>
        <p class="discret">Administration</p>
        <h1>Matières</h1>
    </div>
</header>

<div class="colonnes">
    <section class="carte sans-marge colonne-large">
        <form method="get" action="<?= e(url('/admin/matieres')) ?>" class="barre-filtres" role="search">
            <label for="q" class="visuellement-cache">Rechercher une matière</label>
            <input type="search" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher une matière…">
            <button type="submit" class="bouton secondaire">Rechercher</button>
            <?php if ($recherche !== ''): ?>
                <a href="<?= e(url('/admin/matieres')) ?>">Effacer</a>
            <?php endif; ?>
        </form>

        <div class="tableau-defilant">
            <table>
                <thead>
                <tr>
                    <th scope="col">Matière</th>
                    <th scope="col">Statut</th>
                    <th scope="col" class="droite">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($matieres as $m): ?>
                    <tr>
                        <td class="fort"><?= e($m['nomMatiere']) ?></td>
                        <td>
                            <?php if ($m['affectee']): ?>
                                <span class="badge verrou" title="Affectée à une classe ou un formateur">Affectée · verrouillée</span>
                            <?php else: ?>
                                <span class="badge libre">Non affectée</span>
                            <?php endif; ?>
                        </td>
                        <td class="droite actions">
                            <?php if ($m['affectee']): ?>
                                <button type="button" class="bouton petit secondaire" disabled title="Matière affectée : modification impossible">Modifier</button>
                                <button type="button" class="bouton petit danger" disabled title="Matière affectée : suppression impossible">Supprimer</button>
                            <?php else: ?>
                                <a class="bouton petit secondaire" href="<?= e(url('/admin/matieres/' . $m['idMatiere'] . '/modifier')) ?>">Modifier</a>
                                <form method="post" action="<?= e(url('/admin/matieres/' . $m['idMatiere'] . '/supprimer')) ?>"
                                      data-confirm="Supprimer la matière « <?= e($m['nomMatiere']) ?> » ?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="bouton petit danger">Supprimer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($matieres === []): ?>
                    <tr><td colspan="3" class="vide">Aucune matière<?= $recherche !== '' ? ' ne correspond à « ' . e($recherche) . ' »' : '' ?>.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="pied-tableau"><?= count($matieres) ?> matière(s) · <?= $nbAffectees ?> affectée(s)</p>
    </section>

    <aside class="carte colonne-etroite">
        <h2>Nouvelle matière</h2>
        <?php if ($erreurs !== []): ?>
            <div class="flash erreur" role="alert">
                <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/matieres')) ?>">
            <?= csrf_field() ?>
            <label for="nomMatiere">Intitulé</label>
            <input type="text" id="nomMatiere" name="nomMatiere" value="<?= e($saisie) ?>"
                   maxlength="<?= Matiere::LONGUEUR_MAX ?>" required>
            <p class="avertissement">Une fois affectée à une classe ou à un formateur, une matière ne peut plus être modifiée ni supprimée.</p>
            <button type="submit" class="bouton">Enregistrer</button>
        </form>
    </aside>
</div>
