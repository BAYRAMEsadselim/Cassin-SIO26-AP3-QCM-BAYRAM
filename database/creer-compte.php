<?php
declare(strict_types=1);

/**
 * Crée un compte depuis le terminal, par exemple le premier administrateur après l'installation :
 *
 *   php database/creer-compte.php
 *
 * Le mot de passe est saisi sans s'afficher et n'est écrit nulle part en clair :
 * aucun mot de passe connu n'est donc présent dans le dépôt Git ni dans seed.sql.
 * Ce script n'est utilisable qu'en ligne de commande (il est hors du dossier public/).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$racine = dirname(__DIR__);
require $racine . '/app/Core/Autoloader.php';
App\Core\Autoloader::register($racine);
require $racine . '/config/config.php';

use App\Models\Utilisateur;

/** Pose une question et renvoie la réponse (ou $defaut si l'utilisateur appuie seulement sur Entrée). */
function demander(string $question, string $defaut = ''): string
{
    echo $question . ($defaut !== '' ? " [$defaut]" : '') . ' : ';
    $reponse = trim((string) fgets(STDIN));
    return $reponse === '' ? $defaut : $reponse;
}

/** Demande un mot de passe sans l'afficher à l'écran. */
function demanderSecret(string $question): string
{
    echo $question . ' : ';
    $masquer = stream_isatty(STDIN);
    if ($masquer) {
        shell_exec('stty -echo');
    }
    $reponse = rtrim((string) fgets(STDIN), "\r\n");
    if ($masquer) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $reponse;
}

echo "Création d'un compte sur la plateforme QCM" . PHP_EOL . PHP_EOL;

$roles = array_keys(Utilisateur::ROLES);
$role = demander('Rôle (' . implode(', ', $roles) . ')', 'administrateur');
$donnees = [
    'prenom' => demander('Prénom'),
    'nom'    => demander('Nom'),
    'mail'   => mb_strtolower(demander('Adresse e-mail')),
];
$motDePasse = demanderSecret('Mot de passe (' . Utilisateur::MDP_MIN . ' caractères minimum)');
$confirmation = demanderSecret('Confirmer le mot de passe');

$erreurs = Utilisateur::valider($donnees, [$role], $motDePasse, $confirmation, true);
try {
    if ($erreurs === [] && Utilisateur::mailExiste($donnees['mail'])) {
        $erreurs[] = 'Un compte utilise déjà cette adresse e-mail.';
    }
    if ($erreurs !== []) {
        fwrite(STDERR, PHP_EOL . 'Compte non créé :' . PHP_EOL . ' - ' . implode(PHP_EOL . ' - ', $erreurs) . PHP_EOL);
        exit(1);
    }
    Utilisateur::create($donnees, [$role], $motDePasse, []);
} catch (PDOException $e) {
    fwrite(STDERR, PHP_EOL . 'Connexion à la base impossible : vérifiez le fichier .env et que MariaDB est démarré.' . PHP_EOL
        . '(' . $e->getMessage() . ')' . PHP_EOL);
    exit(1);
}

echo PHP_EOL . "Compte « {$donnees['prenom']} {$donnees['nom']} » ($role) créé. Il peut se connecter avec {$donnees['mail']}." . PHP_EOL;
