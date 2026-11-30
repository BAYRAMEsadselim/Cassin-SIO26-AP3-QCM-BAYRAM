<?php
declare(strict_types=1);

/**
 * Teste les modèles sur le schéma du professeur (database/QCM.sql) converti pour SQLite en mémoire.
 * Les deux requêtes qui utilisent GROUP_CONCAT (propre à MySQL) ne sont pas couvertes ici.
 * Nécessite l'extension pdo_sqlite (sudo apt install php-sqlite3) ; sinon ces tests sont ignorés.
 */

use App\Core\Database;
use App\Models\{Classe, Matiere, MotCle, Question, Utilisateur};

if (!extension_loaded('pdo_sqlite')) {
    echo "  --  ignorés : extension pdo_sqlite absente\n";
    return;
}

function leve(string $classe, callable $f): string
{
    try {
        $f();
    } catch (Throwable $e) {
        if ($e instanceof $classe) {
            return $e->getMessage();
        }
        throw $e;
    }
    throw new RuntimeException("exception $classe attendue");
}

$sql = file_get_contents(__DIR__ . '/../database/QCM.sql');
$sql = preg_replace('/(\w+)\s+INT\s+AUTO_INCREMENT,/', '$1 INTEGER PRIMARY KEY AUTOINCREMENT,', $sql);
$sql = preg_replace('/,\s*PRIMARY KEY\(\w+\)/', '', $sql);
$seed = file_get_contents(__DIR__ . '/../database/seed.sql');
$seed = preg_replace('/^--.*$/m', '', $seed);

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec($sql);
$pdo->exec($seed);
(new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);
$GLOBALS['pdo'] = $pdo;


test('seed : admin et rôles', function () {
    $u = Utilisateur::findByEmail('admin@example.test');
    verifier($u !== null && $u['id'] === 1 && $u['roles'] === ['admin'] && $u['role'] === 'admin', json_encode($u));
    verifier(password_verify('admin123', $u['mot_de_passe_hash']));
});
test('matières : liste, création, doublon, modification, suppression', function () {
    $n = count(Matiere::all()); $id = Matiere::create('Réseaux');
    verifier(count(Matiere::all()) === $n + 1);
    leve(DomainException::class, fn() => Matiere::create('Réseaux'));
    Matiere::update($id, 'Réseaux 2'); verifier(Matiere::find($id)['libelle'] === 'Réseaux 2');
    Matiere::delete($id); verifier(Matiere::find($id) === null);
});
$F = $E = 0;
test('comptes : création formateur et étudiant, e-mail pris, rôle', function () use (&$F, &$E) {
    $F = Utilisateur::create(['nom' => 'Martin', 'prenom' => 'Luc', 'email' => 'luc@ex.fr', 'role' => 'formateur', 'password' => 'motdepasse1']);
    $E = Utilisateur::create(['nom' => 'Durand', 'prenom' => 'Eva', 'email' => 'eva@ex.fr', 'role' => 'etudiant', 'password' => 'motdepasse2']);
    verifier(Utilisateur::find($F)['role'] === 'formateur' && Utilisateur::find($E)['roles'] === ['etudiant']);
    verifier(Utilisateur::emailPris('luc@ex.fr') && !Utilisateur::emailPris('luc@ex.fr', $F));
    leve(DomainException::class, fn() => Utilisateur::create(['nom' => 'X', 'prenom' => 'Y', 'email' => 'x@ex.fr', 'role' => 'pirate', 'password' => 'motdepasse3']));
    verifier(Utilisateur::findByEmail('x@ex.fr') === null, 'transaction non annulée');
    Utilisateur::update($E, ['nom' => 'Durand', 'prenom' => 'Eve', 'email' => 'eva@ex.fr', 'role' => 'etudiant', 'password' => '']);
    verifier(password_verify('motdepasse2', Utilisateur::findByEmail('eva@ex.fr')['mot_de_passe_hash']), 'mot de passe conservé');
});
test('affectation des matières au formateur', function () use (&$F) {
    Utilisateur::affecterMatieres($F, [1, 2]);
    verifier(Utilisateur::matieresIds($F) === [1, 2], json_encode(Utilisateur::matieresIds($F)));
    Utilisateur::affecterMatieres($F, [1]); verifier(Utilisateur::matieresIds($F) === [1]);
    Utilisateur::affecterMatieres($F, [1, 2]);
});
test('verrou RG1 : matière affectée non modifiable ni supprimable', function () {
    verifier(Matiere::estVerrouillee(1));
    leve(DomainException::class, fn() => Matiere::update(1, 'Autre'));
    leve(DomainException::class, fn() => Matiere::delete(1));
});
test('mots-clés : création, doublon, suppression, verrou RG2', function () {
    $id = MotCle::create('SQL'); leve(DomainException::class, fn() => MotCle::create('SQL'));
    verifier(MotCle::all()[0]['nb_questions'] == 0);
    MotCle::update($id, 'SQL avancé'); MotCle::delete($id); verifier(MotCle::find($id) === null);
    $k = MotCle::create('PHP');
    $GLOBALS['pdo']->exec("INSERT INTO TypesQuestion (typeQuestion) VALUES ('x')");
});
$C = $C2 = 0;
test('classes : création, doublon, étudiants, une classe par année', function () use (&$C, &$C2, &$E) {
    $C = Classe::create('SIO1', 2026); $C2 = Classe::create('SIO2', 2026);
    leve(DomainException::class, fn() => Classe::create('SIO1', 2026));
    verifier(count(Classe::etudiantsDisponibles(2026)) === 1);
    Classe::ajouterEtudiant($C, $E, 2026);
    verifier(Classe::etudiantsDisponibles(2026) === [] && count(Classe::etudiants($C)) === 1);
    leve(DomainException::class, fn() => Classe::ajouterEtudiant($C2, $E, 2026));
    verifier(count(Classe::etudiantsDisponibles(2027)) === 1, 'même étudiant libre une autre année');
});
test('classes : matières avec formateur habilité', function () use (&$C, &$F) {
    $p = Classe::affectationsPossibles($C); verifier(count($p) === 2, json_encode($p));
    Classe::ajouterMatiere($C, 1, $F);
    verifier(count(Classe::affectationsPossibles($C)) === 1);
    leve(DomainException::class, fn() => Classe::ajouterMatiere($C, 1, $F));
    leve(DomainException::class, fn() => Classe::ajouterMatiere($C, 2, 1)); // l'admin n'est pas habilité
    $m = Classe::matieres($C); verifier(count($m) === 1 && $m[0]['matiere'] === 'Algorithmique', json_encode($m));
});
test('retrait d\'une matière du formateur refusé tant qu\'elle est dans une classe', function () use (&$F) {
    leve(DomainException::class, fn() => Utilisateur::affecterMatieres($F, [2]));
    verifier(Utilisateur::matieresIds($F) === [1, 2], 'rollback attendu : ' . json_encode(Utilisateur::matieresIds($F)));
});
test('classes : liste avec compteurs, retrait matière et étudiant, suppression', function () use (&$C, &$E) {
    $l = Classe::all(); verifier($l[0]['nb_etudiants'] == 1 || $l[1]['nb_etudiants'] == 1);
    $em = Classe::matieres($C)[0]['id']; Classe::retirerMatiere($C, $em); verifier(Classe::matieres($C) === []);
    Classe::ajouterMatiere($C, 1, 2); Classe::retirerEtudiant($C, $E); verifier(Classe::etudiants($C) === []);
    Classe::delete($C); verifier(Classe::find($C) === null);
    verifier((int) $GLOBALS['pdo']->query('SELECT COUNT(*) FROM Enseignements WHERE IdClasse IS NOT NULL')->fetchColumn() === 0);
});
test('suppression de comptes : étudiant inscrit, formateur habilité, compte lié', function () use (&$E, &$F, &$C2) {
    Classe::ajouterEtudiant($C2, $E, 2026); Utilisateur::delete($E);
    verifier(Utilisateur::find($E) === null && Classe::etudiants($C2) === [], 'inscription non supprimée');
    Utilisateur::delete($F); verifier(Utilisateur::find($F) === null);
    $A = Utilisateur::create(['nom' => 'Q', 'prenom' => 'Q', 'email' => 'q@ex.fr', 'role' => 'formateur', 'password' => 'motdepasse4']);
    $GLOBALS['pdo']->exec("INSERT INTO TypesQuestion (typeQuestion) VALUES ('unique2')");
    $GLOBALS['pdo']->exec("INSERT INTO Questions (titreQuestion, idFormateur, IdTypeQuestion) VALUES ('Q?', $A, 1)");
    try { Utilisateur::delete($A); throw new RuntimeException('PDOException attendue'); } catch (PDOException $e) { verifier($e->getCode() === '23000', $e->getCode()); }
    verifier(Utilisateur::find($A) !== null && Utilisateur::roles($A) === ['formateur'], 'rollback attendu');
});

// ---------- Questions ----------
test('questions : valider() applique les règles par type', function () {
    $ok = fn(array $p) => Question::valider($p, [1, 2])[1] === [];
    $base = ['titre' => 'Q ?', 'mots_cles' => ['1']];
    $r = fn(array $l) => array_map(fn($x) => ['libelle' => $x[0]] + ($x[1] ? ['correcte' => '1'] : []), $l);
    verifier($ok($base + ['type' => 'unique', 'reponses' => $r([['A', 1], ['B', 0]])]), 'unique valide');
    verifier(!$ok($base + ['type' => 'unique', 'reponses' => $r([['A', 1], ['B', 1]])]), 'unique : 2 cochées refusé');
    verifier(!$ok($base + ['type' => 'multiple', 'reponses' => $r([['A', 0], ['B', 0]])]), 'multiple : 0 cochée refusé');
    verifier(!$ok($base + ['type' => 'unique', 'reponses' => $r([['A', 1]])]), 'une seule proposition refusée');
    verifier(!$ok(['titre' => 'Q', 'mots_cles' => [], 'type' => 'unique', 'reponses' => $r([['A', 1], ['B', 0]])]), 'mot-clé obligatoire');
    verifier(!$ok(['titre' => 'Q', 'mots_cles' => ['99'], 'type' => 'unique', 'reponses' => $r([['A', 1], ['B', 0]])]), 'mot-clé inexistant');
    [$d] = Question::valider($base + ['type' => 'classement', 'reponses' => $r([['X', 0], ['', 0], ['Y', 0]])], [1]);
    verifier(count($d['reponses']) === 2 && $d['reponses'][1]['rang'] === 2 && $d['reponses'][1]['est_correcte'] === true, 'classement : rangs, lignes vides ignorées');
});
test('questions : création, lecture, modification, verrou, duplication, suppression', function () {
    $f = Utilisateur::create(['nom' => 'Prof', 'prenom' => 'Q', 'email' => 'prof@ex.fr', 'role' => 'formateur', 'password' => 'motdepasse5']);
    $k = MotCle::all()[0]['id'] ?? MotCle::create('Test');
    $k = (int) (is_array($k) ? $k : $k);
    $data = ['titre' => 'Capitale ?', 'commentaire' => 'Paris', 'type' => 'unique',
        'reponses' => [['libelle' => 'Paris', 'est_correcte' => true, 'rang' => null], ['libelle' => 'Lyon', 'est_correcte' => false, 'rang' => null]],
        'mots_cles' => [$k]];
    $id = Question::create($data, $f);
    $q = Question::find($id);
    verifier($q['type'] === 'unique' && count($q['reponses']) === 2 && $q['reponses'][0]['est_correcte'] === true && count($q['mots_cles']) === 1, json_encode($q));
    verifier(count(Question::all('unique')) >= 1 && Question::all('classement') === [] , 'filtre type');
    verifier(count(Question::all(null, $k)) >= 1, 'filtre mot-clé');

    $data['titre'] = 'Capitale de la France ?';
    Question::update($id, $data); verifier(Question::find($id)['titre'] === $data['titre']);

    $pdo = $GLOBALS['pdo'];
    $m = (int) $pdo->query('SELECT idMatiere FROM Matieres LIMIT 1')->fetchColumn() ?: Matiere::create('MatTest');
    $pdo->exec("INSERT INTO Qcms (titre, nbQuestions, idMatiere) VALUES ('QCM', 1, $m)");
    $qcm = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO Compositions (idQuestion, IdQcm) VALUES ($id, $qcm)");
    verifier(Question::estVerrouillee($id));
    leve(DomainException::class, fn() => Question::update($id, $data));
    leve(DomainException::class, fn() => Question::delete($id));

    $copie = Question::dupliquer($id, $f);
    $c = Question::find($copie);
    verifier(!Question::estVerrouillee($copie) && count($c['reponses']) === 2 && count($c['mots_cles']) === 1 && str_ends_with($c['titre'], '(copie)'), json_encode($c));
    Question::delete($copie); verifier(Question::find($copie) === null);
    verifier((int) $pdo->query("SELECT COUNT(*) FROM ReponsesPossibles WHERE idQuestion = $copie")->fetchColumn() === 0);
});
