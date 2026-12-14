<?php
/**
 * Mise en page commune à toutes les pages connectées.
 * Variables : $titre (titre de la page), $contenu (HTML de la vue), $flash (message éventuel).
 */
use App\Security\Auth;
use App\Security\Authorization;
use App\Security\Csrf;
use App\Security\Permission;

$user = Auth::user();
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
/** Classe CSS « actif » si le lien correspond à la page courante. */
$actif = fn(string $lien): string => str_starts_with($chemin, url($lien)) ? ' class="actif" aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($titre ?? 'Accueil') ?> · Plateforme QCM</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
    <script type="module" src="<?= e(url('/assets/js/main.js')) ?>"></script>
</head>
<body>
<div class="app">
    <nav class="menu" aria-label="Menu principal">
        <a class="marque" href="<?= e(url('/')) ?>"><span class="logo">Q</span>Plateforme QCM</a>

        <?php if (Authorization::peut(Permission::GERER_MATIERES)): ?>
            <span class="menu-titre">Administration</span>
            <a href="<?= e(url('/admin/matieres')) ?>"<?= $actif('/admin/matieres') ?>>Matières</a>
            <?php if (Authorization::peut(Permission::GERER_COMPTES)): ?>
                <a href="<?= e(url('/admin/comptes')) ?>"<?= $actif('/admin/comptes') ?>>Comptes</a>
            <?php endif; ?>
            <?php if (Authorization::peut(Permission::GERER_CLASSES)): ?>
                <a href="<?= e(url('/admin/classes')) ?>"<?= $actif('/admin/classes') ?>>Classes</a>
            <?php endif; ?>
            <?php if (Authorization::peut(Permission::GERER_MOTS_CLEFS)): ?>
                <a href="<?= e(url('/admin/mots-clefs')) ?>"<?= $actif('/admin/mots-clefs') ?>>Mots clefs</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (Auth::aRole(Auth::FORMATEUR)): ?>
            <span class="menu-titre">Espace formateur</span>
            <a href="<?= e(url('/tableau-de-bord')) ?>"<?= $actif('/tableau-de-bord') ?>>Mes QCM</a>
        <?php elseif (Auth::aRole(Auth::ELEVE)): ?>
            <span class="menu-titre">Espace étudiant</span>
            <a href="<?= e(url('/tableau-de-bord')) ?>"<?= $actif('/tableau-de-bord') ?>>Mes QCM</a>
        <?php endif; ?>

        <?php if (Authorization::peut(Permission::GERER_QUESTIONS)): ?>
            <span class="menu-titre">Questions</span>
            <a href="<?= e(url('/questions')) ?>"<?= $actif('/questions') ?>>Banque de questions</a>
        <?php endif; ?>

        <div class="menu-bas">
            <a href="<?= e(url('/profil')) ?>"<?= $actif('/profil') ?>>
                <?= e(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?>
            </a>
            <form method="post" action="<?= e(url('/deconnexion')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="lien">Se déconnecter</button>
            </form>
        </div>
    </nav>

    <main class="contenu">
        <?php if (!empty($flash)): ?>
            <p class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
        <?php endif; ?>
        <?= $contenu ?>
    </main>
</div>
</body>
</html>
