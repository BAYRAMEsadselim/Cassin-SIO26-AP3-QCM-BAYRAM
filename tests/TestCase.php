<?php
declare(strict_types=1);

namespace Tests;

/**
 * Mini-framework de test (sans dépendance) : chaque classe *Test étend TestCase
 * et chaque méthode publique dont le nom commence par « test » est un test.
 * Lancement : php tests/run.php   (ou composer test)
 */
abstract class TestCase
{
    /** Exécuté avant chaque test : session vide. */
    public function setUp(): void
    {
        $_SESSION = [];
    }

    protected function assertTrue(bool $valeur, string $message = 'La valeur devrait être vraie'): void
    {
        if (!$valeur) {
            throw new \AssertionError($message);
        }
    }

    protected function assertFalse(bool $valeur, string $message = 'La valeur devrait être fausse'): void
    {
        $this->assertTrue(!$valeur, $message);
    }

    protected function assertSame(mixed $attendu, mixed $obtenu, string $message = ''): void
    {
        if ($attendu !== $obtenu) {
            throw new \AssertionError(trim($message . ' Attendu : ' . var_export($attendu, true) . ', obtenu : ' . var_export($obtenu, true)));
        }
    }
}
