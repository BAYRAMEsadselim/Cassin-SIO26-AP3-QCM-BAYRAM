<?php
/**
 * Liste des comptes.
 * Variables : $comptes, $role (filtre actif), $recherche, $monId (id de l'administrateur connecté).
 */
use App\Models\Utilisateur;

$onglets = ['' => 'Tous'] + ['formateur' => 'Formateurs', 'eleve' => 'Étudiants', 'administrateur' => 'Administrateurs'];
$styleRole = ['administrateur' => 'admin', 'formateur' => 'formateur', 'eleve' => 'libre'];
?>
<header class="entete">
    <div>
        <p class="discret">Administration</p>
        <h1>Comptes utilisateurs</h1>
    </div>
    <a class="bouton" href="<?= e(url('/admin/comptes/nouveau')) ?>">+ Créer un compte</a>
</header>

<section class="carte sans-marge">
    <div class="barre-filtres">
        <nav class="onglets" aria-label="Filtrer par rôle">
            <?php foreach ($onglets as $cle => $libelle): ?>
                <?php $lien = url('/admin/comptes') . ($cle !== '' ? '?role=' . $cle : ''); ?>
                <a href="<?= e($lien) ?>" class="onglet<?= $role === $cle ? ' actif' : '' ?>"<?= $role === $cle ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="get" action="<?= e(url('/admin/comptes')) ?>" role="search" class="recherche">
            <?php if ($role !== ''): ?><input type="hidden" name="role" value="<?= e($role) ?>"><?php endif; ?>
            <label for="q" class="visuellement-cache">Rechercher un compte</label>
            <input type="search" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Nom, prénom, e-mail…">
            <button type="submit" class="bouton secondaire">Rechercher</button>
        </form>
    </div>

    <div class="tableau-defilant">
        <table>
            <thead>
            <tr>
                <th scope="col">Utilisateur</th>
                <th scope="col">Rôle(s)</th>
                <th scope="col">Classe / matières</th>
                <th scope="col" class="droite">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($comptes as $c): ?>
                <tr>
                    <td>
                        <span class="fort"><?= e($c['prenom'] . ' ' . $c['nom']) ?></span>
                        <?php if ($c['idUtilisateur'] === $monId): ?><span class="discret">(vous)</span><?php endif; ?>
                        <br><span class="discret"><?= e($c['mail']) ?></span>
                    </td>
                    <td>
                        <?php foreach ($c['roles'] as $r): ?>
                            <span class="badge <?= e($styleRole[$r] ?? '') ?>"><?= e(Utilisateur::ROLES[$r] ?? $r) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="discret">
                        <?= e(trim($c['classes'] . ($c['classes'] !== '' && $c['matieres'] !== '' ? ' · ' : '') . $c['matieres']) ?: '—') ?>
                    </td>
                    <td class="droite actions">
                        <a class="bouton petit secondaire" href="<?= e(url('/admin/comptes/' . $c['idUtilisateur'] . '/modifier')) ?>">Modifier</a>
                        <?php if ($c['idUtilisateur'] !== $monId): ?>
                            <form method="post" action="<?= e(url('/admin/comptes/' . $c['idUtilisateur'] . '/supprimer')) ?>"
                                  data-confirm="Supprimer le compte de <?= e($c['prenom'] . ' ' . $c['nom']) ?> ?">
                                <?= csrf_field() ?>
                                <button type="submit" class="bouton petit danger">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($comptes === []): ?>
                <tr><td colspan="4" class="vide">Aucun compte ne correspond.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="pied-tableau"><?= count($comptes) ?> compte(s)</p>
</section>
