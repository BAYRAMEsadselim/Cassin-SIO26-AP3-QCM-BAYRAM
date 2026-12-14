<?php
/** Tableau de bord formateur / élève. Variables : $user, $estFormateur, $estEleve. */
?>
<header class="entete">
    <div>
        <p class="discret">Bonjour <?= e($user['prenom']) ?></p>
        <h1>Tableau de bord</h1>
    </div>
</header>

<section class="carte">
    <?php if ($estFormateur): ?>
        <h2>Espace formateur</h2>
        <p>Ici apparaîtront vos QCM (en cours, à venir, terminés) et le bouton « Configurer un QCM ».</p>
        <p><a class="bouton" href="<?= e(url('/questions')) ?>">Ouvrir la banque de questions</a></p>
    <?php elseif ($estEleve): ?>
        <h2>Espace étudiant</h2>
        <p>Ici apparaîtront les QCM de votre classe : à venir (titre seul), en cours (répondre) et passés (résultats).</p>
    <?php endif; ?>
    <p class="discret">Page provisoire : les fonctionnalités de cet espace restent à développer.</p>
</section>
