<?php
/** Page d'erreur générique (404, 403…). Variable : $titre. */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($titre ?? 'Erreur') ?> · Plateforme QCM</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
<main class="page-erreur">
    <h1><?= e($titre ?? 'Erreur') ?></h1>
    <p><a href="<?= e(url('/')) ?>">Retour à l'accueil</a></p>
</main>
</body>
</html>
