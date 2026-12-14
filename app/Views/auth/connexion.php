<?php
/** Page de connexion (sans menu). Variables : $erreur, $info (messages ou null), $mail (saisie précédente). */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · Plateforme QCM</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
<div class="connexion">
    <section class="connexion-presentation">
        <p class="marque"><span class="logo">Q</span>Plateforme QCM</p>
        <div>
            <h1>Évaluer, s'entraîner, progresser.</h1>
            <p>Les formateurs configurent leurs QCM, les étudiants y répondent dans les dates prévues et consultent leurs résultats.</p>
        </div>
        <p class="discret">BTS SIO · Atelier de professionnalisation 3</p>
    </section>

    <main class="connexion-formulaire">
        <form method="post" action="<?= e(url('/connexion')) ?>">
            <img src="<?= e(url('/assets/images/logoCassin.png')) ?>" alt="Lycée René Cassin" class="connexion-logo">
            <h2>Connexion</h2>
            <p class="discret">Votre compte est créé par l'administrateur de la plateforme.</p>

            <?php if (!empty($info)): ?>
                <p class="flash info" role="status"><?= e($info) ?></p>
            <?php endif; ?>
            <?php if (!empty($erreur)): ?>
                <p class="flash erreur" role="alert"><?= e($erreur) ?></p>
            <?php endif; ?>

            <?= csrf_field() ?>
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= e($mail ?? '') ?>" autocomplete="username" required autofocus>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>

            <button type="submit" class="bouton large">Se connecter</button>
        </form>
    </main>
</div>
</body>
</html>
