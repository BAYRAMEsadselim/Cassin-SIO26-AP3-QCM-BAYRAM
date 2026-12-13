<?php
declare(strict_types=1);

namespace Tests;

use App\Security\LimiteurConnexion;

/** Limitation des tentatives de connexion et petit point d'entrée. */
final class SecuriteTest extends TestCase
{
    private string $dossier;

    public function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir() . '/qcm-test-limiteur-' . bin2hex(random_bytes(4));
    }

    public function testBlocageApresCinqEchecs(): void
    {
        $limiteur = new LimiteurConnexion($this->dossier);
        for ($i = 1; $i < LimiteurConnexion::MAX_ECHECS; $i++) {
            $limiteur->enregistrerEchec('10.0.0.1', 'paul@example.test');
            $this->assertSame(0, $limiteur->attenteRestante('10.0.0.1', 'paul@example.test'), "Pas encore bloqué après $i échec(s)");
        }
        $limiteur->enregistrerEchec('10.0.0.1', 'paul@example.test');
        $this->assertTrue($limiteur->attenteRestante('10.0.0.1', 'paul@example.test') > 0, 'Bloqué après 5 échecs');
    }

    public function testBlocageLimiteAuCoupleIpEmail(): void
    {
        $limiteur = new LimiteurConnexion($this->dossier);
        for ($i = 0; $i < LimiteurConnexion::MAX_ECHECS; $i++) {
            $limiteur->enregistrerEchec('10.0.0.1', 'paul@example.test');
        }
        // Un autre élève de la même salle (même IP) n'est pas bloqué, ni le même compte depuis une autre IP
        $this->assertSame(0, $limiteur->attenteRestante('10.0.0.1', 'amina@example.test'));
        $this->assertSame(0, $limiteur->attenteRestante('10.0.0.2', 'paul@example.test'));
        // La casse de l'e-mail ne permet pas de contourner le blocage
        $this->assertTrue($limiteur->attenteRestante('10.0.0.1', 'PAUL@example.test') > 0);
    }

    public function testConnexionReussieEffaceLesEchecs(): void
    {
        $limiteur = new LimiteurConnexion($this->dossier);
        for ($i = 0; $i < LimiteurConnexion::MAX_ECHECS; $i++) {
            $limiteur->enregistrerEchec('10.0.0.1', 'paul@example.test');
        }
        $limiteur->effacer('10.0.0.1', 'paul@example.test');
        $this->assertSame(0, $limiteur->attenteRestante('10.0.0.1', 'paul@example.test'));
    }

    public function testPointEntreeCourt(): void
    {
        $lignes = count(file(dirname(__DIR__) . '/public/index.php', FILE_SKIP_EMPTY_LINES | FILE_IGNORE_NEW_LINES));
        $this->assertTrue($lignes <= 10, "public/index.php doit rester court ($lignes lignes)");
    }
}
