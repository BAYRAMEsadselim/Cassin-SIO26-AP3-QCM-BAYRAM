<?php
declare(strict_types=1);

namespace Tests;

use App\Models\Question;

/** Règles de saisie d'une question (sans base de données). */
final class QuestionTest extends TestCase
{
    private function donnees(string $type, string $titre = 'Quel mot clé permet l\'héritage en PHP ?'): array
    {
        return ['titre' => $titre, 'commentaire' => '', 'type' => $type];
    }

    /** @param bool[] $correctes */
    private function props(array $correctes): array
    {
        $libelles = ['extends', 'implements', 'inherits', 'use'];
        return array_map(fn($c, $i) => ['libelle' => $libelles[$i], 'correcte' => $c], $correctes, array_keys($correctes));
    }

    public function testLectureDuFormulaire(): void
    {
        // Lignes vides ignorées, espaces nettoyés, cases cochées gardées sur la bonne proposition
        $propositions = Question::lirePropositions(
            ['0' => ' extends ', '1' => '', '2' => 'implements', '3' => '  '],
            ['2']
        );
        $this->assertSame([
            ['libelle' => 'extends', 'correcte' => false],
            ['libelle' => 'implements', 'correcte' => true],
        ], $propositions);
    }

    public function testReponseUnique(): void
    {
        $this->assertSame([], Question::valider($this->donnees('unique'), $this->props([true, false, false]), [1]));
        $this->assertSame(1, count(Question::valider($this->donnees('unique'), $this->props([true, true, false]), [1])));
        $this->assertSame(1, count(Question::valider($this->donnees('unique'), $this->props([false, false]), [1])));
    }

    public function testReponsesMultiples(): void
    {
        $this->assertSame([], Question::valider($this->donnees('multiple'), $this->props([true, true, false]), [1]));
        $this->assertSame(['Cochez au moins une bonne réponse.'], Question::valider($this->donnees('multiple'), $this->props([false, false]), [1]));
    }

    public function testReponseNegative(): void
    {
        $this->assertSame([], Question::valider($this->donnees('negative'), $this->props([false, false, true]), [1]));
        $this->assertSame(1, count(Question::valider($this->donnees('negative'), $this->props([true, false, true]), [1])));
    }

    public function testClassementSansCaseACocher(): void
    {
        $this->assertSame([], Question::valider($this->donnees('classement'), $this->props([false, false, false]), [1]));
    }

    public function testNombreDePropositions(): void
    {
        $this->assertSame(1, count(Question::valider($this->donnees('multiple'), $this->props([true]), [1])));
        $neuf = array_map(fn($i) => ['libelle' => "Proposition $i", 'correcte' => $i === 0], range(0, 8));
        $this->assertSame(1, count(Question::valider($this->donnees('unique'), $neuf, [1])));
    }

    public function testPropositionsIdentiques(): void
    {
        $doublon = [['libelle' => 'extends', 'correcte' => true], ['libelle' => 'EXTENDS', 'correcte' => false]];
        $this->assertSame(['Deux propositions sont identiques.'], Question::valider($this->donnees('unique'), $doublon, [1]));
    }

    public function testEnonceTypeEtMotClefObligatoires(): void
    {
        $this->assertSame(['L\'énoncé de la question est obligatoire.'], Question::valider($this->donnees('unique', ''), $this->props([true, false]), [1]));
        $this->assertSame(['Choisissez un type de question.'], Question::valider($this->donnees('inconnu'), $this->props([true, false]), [1]));
        $this->assertSame(['Choisissez au moins un mot clef thématique.'], Question::valider($this->donnees('unique'), $this->props([true, false]), []));
    }
}
