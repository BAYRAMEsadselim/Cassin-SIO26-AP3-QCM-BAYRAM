<?php
/** Profil de l'utilisateur connecté. Variables : $compte, $roles. */
$libellesRoles = ['administrateur' => 'Administrateur', 'formateur' => 'Formateur', 'eleve' => 'Étudiant'];
?>
<header class="entete">
    <div>
        <p class="discret">Mon compte</p>
        <h1>Mon profil</h1>
    </div>
</header>

<section class="carte">
    <dl class="fiche">
        <dt>Nom</dt>
        <dd><?= e($compte['nom']) ?></dd>
        <dt>Prénom</dt>
        <dd><?= e($compte['prenom']) ?></dd>
        <dt>E-mail</dt>
        <dd><?= e($compte['mail']) ?></dd>
        <dt>Rôle(s)</dt>
        <dd>
            <?php foreach ($roles as $role): ?>
                <span class="badge"><?= e($libellesRoles[$role] ?? $role) ?></span>
            <?php endforeach; ?>
        </dd>
    </dl>
    <p class="discret">Pour modifier ces informations, contactez l'administrateur de la plateforme.</p>
</section>
