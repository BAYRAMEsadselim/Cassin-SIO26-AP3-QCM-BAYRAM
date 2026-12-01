<?php
declare(strict_types=1);

/**
 * Lance tous les tests du dossier tests/ (fichiers *Test.php).
 *   php tests/run.php
 * Code de sortie 0 si tout passe, 1 sinon.
 */

$racine = dirname(__DIR__);

spl_autoload_register(function (string $classe) use ($racine): void {
    $prefixes = ['App\\' => '/app/', 'Tests\\' => '/tests/'];
    foreach ($prefixes as $prefixe => $dossier) {
        if (str_starts_with($classe, $prefixe)) {
            $fichier = $racine . $dossier . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
            if (is_file($fichier)) {
                require $fichier;
            }
        }
    }
});
require $racine . '/app/Core/helpers.php';

$_SESSION = [];
$reussis = 0;
$echecs = [];

foreach (glob(__DIR__ . '/*Test.php') as $fichier) {
    $classe = 'Tests\\' . basename($fichier, '.php');
    require_once $fichier;
    foreach (get_class_methods($classe) as $methode) {
        if (!str_starts_with($methode, 'test')) {
            continue;
        }
        $test = new $classe();
        try {
            $test->setUp();
            $test->$methode();
            $reussis++;
            echo '.';
        } catch (\Throwable $e) {
            $echecs[] = "$classe::$methode — " . $e->getMessage();
            echo 'F';
        }
    }
}

echo PHP_EOL . PHP_EOL . $reussis . ' test(s) réussi(s), ' . count($echecs) . ' échec(s).' . PHP_EOL;
foreach ($echecs as $echec) {
    echo '  ✗ ' . $echec . PHP_EOL;
}
exit($echecs === [] ? 0 : 1);
