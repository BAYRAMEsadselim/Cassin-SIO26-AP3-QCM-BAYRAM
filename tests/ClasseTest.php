<?php
declare(strict_types=1);

namespace Tests;

use App\Controllers\ClasseController;
use App\Core\Router;
use App\Models\Classe;

/** Contrôles de saisie d'une classe et routes à plusieurs identifiants (sans base de données). */
final class ClasseTest extends TestCase
{
    public function testClasseValide(): void
    {
        $this->assertSame([], Classe::valider('BTS SIO SLAM 2', '2026'));
    }

    public function testNomObligatoireEtLongueur(): void
    {
        $this->assertSame(['Le nom de la classe est obligatoire.'], Classe::valider('', '2026'));
        $this->assertSame(1, count(Classe::valider(str_repeat('a', Classe::LIBELLE_MAX + 1), '2026')));
    }

    public function testAnnee(): void
    {
        $this->assertSame(1, count(Classe::valider('SIO', '')));
        $this->assertSame(1, count(Classe::valider('SIO', '26')));
        $this->assertSame(1, count(Classe::valider('SIO', '2026-2027')));
        $this->assertSame(1, count(Classe::valider('SIO', '3000')));
    }

    public function testAnneeScolaire(): void
    {
        $this->assertSame('2026 – 2027', Classe::anneeScolaire(2026));
    }

    public function testRouteAvecDeuxIdentifiants(): void
    {
        $router = new Router();
        $router->post('/admin/classes/{id}/etudiants/{idEleve}/retirer', ClasseController::class, 'desinscrire');
        $this->assertSame([1, 7], $router->match('POST', '/admin/classes/1/etudiants/7/retirer')['params']);
        $this->assertSame(null, $router->match('POST', '/admin/classes/1/etudiants/x/retirer'));
    }
}
