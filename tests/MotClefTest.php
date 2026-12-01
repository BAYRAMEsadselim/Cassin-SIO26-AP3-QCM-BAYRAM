<?php
declare(strict_types=1);

namespace Tests;

use App\Models\MotClef;

/** Contrôles de saisie d'un mot clef (sans base de données). */
final class MotClefTest extends TestCase
{
    public function testLibelleValide(): void
    {
        $this->assertSame([], MotClef::valider('Héritage'));
    }

    public function testLibelleObligatoire(): void
    {
        $this->assertSame(['Le libellé du mot clef est obligatoire.'], MotClef::valider(''));
    }

    public function testLongueurMaximale(): void
    {
        $this->assertSame([], MotClef::valider(str_repeat('é', MotClef::LONGUEUR_MAX)));
        $this->assertSame(1, count(MotClef::valider(str_repeat('a', MotClef::LONGUEUR_MAX + 1))));
    }

    public function testVirguleRefusee(): void
    {
        // « POO, MVC » doit donner deux mots clefs, pas un seul.
        $this->assertSame(1, count(MotClef::valider('POO, MVC')));
    }

    public function testNormalisation(): void
    {
        $this->assertSame('POO', MotClef::normaliser('  #POO '));
        $this->assertSame('Tests unitaires', MotClef::normaliser("Tests   unitaires"));
    }
}
