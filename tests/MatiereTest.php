<?php
declare(strict_types=1);

namespace Tests;

use App\Models\Matiere;

/** Contrôles de saisie d'une matière (sans base de données). */
final class MatiereTest extends TestCase
{
    public function testNomValide(): void
    {
        $this->assertSame([], Matiere::valider('Algorithmique'));
    }

    public function testNomObligatoire(): void
    {
        $this->assertSame(['Le nom de la matière est obligatoire.'], Matiere::valider(''));
    }

    public function testLongueurMaximale(): void
    {
        $this->assertSame([], Matiere::valider(str_repeat('é', Matiere::LONGUEUR_MAX)), 'Les accents comptent pour un caractère.');
        $this->assertSame(1, count(Matiere::valider(str_repeat('a', Matiere::LONGUEUR_MAX + 1))));
    }

    public function testNormalisationDesEspaces(): void
    {
        $this->assertSame('Sécurité web', Matiere::normaliser("  Sécurité \t  web  "));
    }
}
