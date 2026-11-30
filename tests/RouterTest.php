<?php
declare(strict_types=1);

namespace Tests;

use App\Controllers\MatiereController;
use App\Core\Router;
use App\Security\Csrf;

/** Correspondance des URL avec les routes, et jeton CSRF. */
final class RouterTest extends TestCase
{
    private Router $router;

    public function setUp(): void
    {
        parent::setUp();
        base_path('');
        $this->router = new Router();
        $this->router->get('/admin/matieres', MatiereController::class, 'index');
        $this->router->get('/admin/matieres/{id}/modifier', MatiereController::class, 'edit');
        $this->router->post('/admin/matieres/{id}', MatiereController::class, 'update');
    }

    public function testRouteSimple(): void
    {
        $trouve = $this->router->match('GET', '/admin/matieres?q=algo');
        $this->assertSame('index', $trouve['route']['action']);
        $this->assertSame([], $trouve['params']);
    }

    public function testParametreConvertiEnEntier(): void
    {
        $trouve = $this->router->match('GET', '/admin/matieres/12/modifier');
        $this->assertSame('edit', $trouve['route']['action']);
        $this->assertSame([12], $trouve['params']);
    }

    public function testLaMethodeHttpCompte(): void
    {
        $this->assertSame(null, $this->router->match('GET', '/admin/matieres/12'));
        $this->assertSame('update', $this->router->match('POST', '/admin/matieres/12')['route']['action']);
    }

    public function testSlashFinalIgnoreEtRouteInconnue(): void
    {
        $this->assertSame('index', $this->router->match('GET', '/admin/matieres/')['route']['action']);
        $this->assertSame(null, $this->router->match('GET', '/inconnue'));
    }

    public function testSiteDansUnSousDossier(): void
    {
        base_path('/Cassin-SIO26-AP3-QCM-BAYRAM/public');
        $trouve = $this->router->match('GET', '/Cassin-SIO26-AP3-QCM-BAYRAM/public/admin/matieres/3/modifier');
        $this->assertSame([3], $trouve['params']);
        $this->assertSame('/Cassin-SIO26-AP3-QCM-BAYRAM/public/connexion', url('/connexion'));
        base_path('');
    }

    public function testJetonCsrf(): void
    {
        $jeton = Csrf::token();
        $this->assertSame(64, strlen($jeton));
        $this->assertSame($jeton, Csrf::token(), 'Le jeton reste le même pendant la session.');
        $this->assertTrue(Csrf::estValide($jeton));
        $this->assertFalse(Csrf::estValide('faux'));
        $this->assertFalse(Csrf::estValide(null));
    }
}
