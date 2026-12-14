<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Limite les tentatives de connexion pour empêcher de deviner un mot de passe par essais répétés (force brute).
 *
 * Après MAX_ECHECS échecs en FENETRE secondes pour un même couple (adresse IP, e-mail),
 * la connexion est refusée jusqu'à la fin de la fenêtre.
 * Le couple IP + e-mail (et pas l'IP seule) évite de bloquer toute une salle qui partage la même adresse IP.
 *
 * Les échecs sont stockés dans storage/cache/connexions/, un petit fichier par couple (nom = empreinte SHA-256).
 */
final class LimiteurConnexion
{
    public const MAX_ECHECS = 5;
    public const FENETRE = 900; // 15 minutes

    private string $dossier;

    public function __construct(?string $dossier = null)
    {
        $this->dossier = $dossier ?? dirname(__DIR__, 2) . '/storage/cache/connexions';
    }

    /** @return int secondes d'attente restantes, 0 si la connexion est autorisée */
    public function attenteRestante(string $ip, string $mail): int
    {
        $echecs = $this->echecsRecents($ip, $mail);
        if (count($echecs) < self::MAX_ECHECS) {
            return 0;
        }
        return max(1, min($echecs) + self::FENETRE - time());
    }

    public function enregistrerEchec(string $ip, string $mail): void
    {
        $echecs = $this->echecsRecents($ip, $mail);
        $echecs[] = time();
        if (!is_dir($this->dossier)) {
            @mkdir($this->dossier, 0770, true);
        }
        @file_put_contents($this->fichier($ip, $mail), json_encode($echecs), LOCK_EX);
    }

    public function effacer(string $ip, string $mail): void
    {
        @unlink($this->fichier($ip, $mail));
    }

    /** @return int[] dates (timestamp) des échecs encore dans la fenêtre */
    private function echecsRecents(string $ip, string $mail): array
    {
        $fichier = $this->fichier($ip, $mail);
        if (!is_file($fichier)) {
            return [];
        }
        $echecs = json_decode((string) file_get_contents($fichier), true);
        $limite = time() - self::FENETRE;
        return array_values(array_filter(is_array($echecs) ? $echecs : [], fn($t) => is_int($t) && $t > $limite));
    }

    private function fichier(string $ip, string $mail): string
    {
        return $this->dossier . '/' . hash('sha256', $ip . '|' . mb_strtolower(trim($mail))) . '.json';
    }
}
