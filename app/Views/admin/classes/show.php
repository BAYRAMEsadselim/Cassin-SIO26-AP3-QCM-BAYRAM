<?php
/**
 * Fiche d'une classe : nom/année, étudiants, matières et formateurs.
 * Variables : $classe, $etudiants, $disponibles (étudiants sans classe cette année), $enseignements,
 *             $associations (couples matière/formateur ajoutables), $blocages, $erreurs, $saisie.
 */
use App\Models\Classe;

$base = '/admin/classes/' . $classe['IdClasse'];
?>
<header class="entete">
    <div>
        <p class="discret"><a href="<?= e(url('/admin/classes')) ?>">Classes</a> › <?= e(Classe::anneeScolaire($classe['annee'])) ?></p>
        <h1><?= e($classe['libelle']) ?></h1>
    </div>
    <?php if ($blocages === []): ?>
        <form method="post" action="<?= e(url($base . '/supprimer')) ?>"
              data-confirm="Supprimer la classe « <?= e($classe['libelle']) ?> » ? Ses <?= count($etudiants) ?> inscription(s) et <?= count($enseignements) ?> matière(s) seront retirées (les comptes ne sont pas supprimés).">
            <?= csrf_field() ?>
            <button type="submit" class="bouton danger">Supprimer la classe</button>
        </form>
    <?php else: ?>
        <button type="button" class="bouton danger" disabled title="<?= e(implode(', ', $blocages)) ?>">Supprimer la classe</button>
    <?php endif; ?>
</header>

<section class="carte">
    <?php if ($erreurs !== []): ?>
        <div class="flash erreur" role="alert">
            <?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url($base)) ?>" class="ligne-formulaire">
        <?= csrf_field() ?>
        <div class="champ">
            <label for="libelle">Nom de la classe</label>
            <input type="text" id="libelle" name="libelle" value="<?= e($saisie['libelle']) ?>" maxlength="<?= Classe::LIBELLE_MAX ?>" required>
        </div>
        <div class="champ champ-court">
            <label for="annee">Année de rentrée</label>
            <input type="number" id="annee" name="annee" value="<?= e($saisie['annee']) ?>" min="<?= Classe::ANNEE_MIN ?>" max="<?= Classe::ANNEE_MAX ?>" required>
        </div>
        <button type="submit" class="bouton secondaire">Enregistrer</button>
    </form>
</section>

<div class="colonnes">
    <!-- Étudiants -->
    <section class="carte sans-marge colonne-moitie">
        <div class="titre-carte">
            <h2>Étudiants (<?= count($etudiants) ?>)</h2>
        </div>
        <ul class="liste">
            <?php foreach ($etudiants as $et): ?>
                <li>
                    <span class="liste-texte"><span class="fort"><?= e($et['prenom'] . ' ' . $et['nom']) ?></span><br><span class="discret"><?= e($et['mail']) ?></span></span>
                    <?php if ($et['aDesCopies']): ?>
                        <span class="badge verrou" title="A déjà rendu une copie dans cette classe">Copies rendues</span>
                    <?php else: ?>
                        <form method="post" action="<?= e(url($base . '/etudiants/' . $et['idUtilisateur'] . '/retirer')) ?>"
                              data-confirm="Retirer <?= e($et['prenom'] . ' ' . $et['nom']) ?> de la classe ?">
                            <?= csrf_field() ?>
                            <button type="submit" class="bouton petit danger">Retirer</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            <?php if ($etudiants === []): ?>
                <li class="vide">Aucun étudiant inscrit.</li>
            <?php endif; ?>
        </ul>
        <div class="pied-carte">
            <?php if ($disponibles === []): ?>
                <p class="aide">Aucun étudiant disponible : tous ont déjà une classe en <?= e(Classe::anneeScolaire($classe['annee'])) ?>,
                    ou il faut d'abord <a href="<?= e(url('/admin/comptes/nouveau')) ?>">créer leur compte</a>.</p>
            <?php else: ?>
                <form method="post" action="<?= e(url($base . '/etudiants')) ?>">
                    <?= csrf_field() ?>
                    <label for="eleves">Inscrire des étudiants <span class="discret">(Ctrl + clic pour en choisir plusieurs)</span></label>
                    <select id="eleves" name="eleves[]" multiple size="<?= min(6, max(3, count($disponibles))) ?>" class="select-multiple">
                        <?php foreach ($disponibles as $d): ?>
                            <option value="<?= $d['idUtilisateur'] ?>"><?= e($d['nom'] . ' ' . $d['prenom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="boutons"><button type="submit" class="bouton">Inscrire</button></div>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <!-- Matières & formateurs -->
    <section class="carte sans-marge colonne-moitie">
        <div class="titre-carte">
            <h2>Matières &amp; formateurs (<?= count($enseignements) ?>)</h2>
        </div>
        <ul class="liste">
            <?php foreach ($enseignements as $en): ?>
                <li>
                    <span class="liste-texte"><span class="fort"><?= e($en['nomMatiere']) ?></span><br><span class="discret">par <?= e($en['formateur']) ?></span></span>
                    <?php if ($en['nbQcm'] > 0): ?>
                        <span class="badge verrou"><?= $en['nbQcm'] ?> QCM</span>
                    <?php else: ?>
                        <form method="post" action="<?= e(url($base . '/enseignements/' . $en['IdEnseignement'] . '/retirer')) ?>"
                              data-confirm="Retirer « <?= e($en['nomMatiere']) ?> » de la classe ?">
                            <?= csrf_field() ?>
                            <button type="submit" class="bouton petit danger">Retirer</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            <?php if ($enseignements === []): ?>
                <li class="vide">Aucune matière pour l'instant.</li>
            <?php endif; ?>
        </ul>
        <div class="pied-carte">
            <?php if ($associations === []): ?>
                <p class="aide">Aucune matière à ajouter. Une matière apparaît ici quand elle est associée à un formateur
                    dans sa <a href="<?= e(url('/admin/comptes?role=formateur')) ?>">fiche de compte</a>, et qu'elle n'est pas déjà dans la classe.</p>
            <?php else: ?>
                <form method="post" action="<?= e(url($base . '/enseignements')) ?>">
                    <?= csrf_field() ?>
                    <label for="association">Ajouter une matière</label>
                    <select id="association" name="association" required>
                        <option value="">Choisir une matière et son formateur…</option>
                        <?php foreach ($associations as $a): ?>
                            <option value="<?= $a['idMatiere'] . '-' . $a['idFormateur'] ?>"><?= e($a['nomMatiere'] . ' — ' . $a['formateur']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="aide">Seuls les formateurs qui ont la matière dans leur fiche sont proposés.</p>
                    <div class="boutons"><button type="submit" class="bouton">Ajouter</button></div>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
