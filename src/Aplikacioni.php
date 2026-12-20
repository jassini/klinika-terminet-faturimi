<?php
declare(strict_types=1);

namespace Klinika;

use Klinika\Business\Faturimi\SherbimiFaturimit;
use Klinika\Business\Perbashket\SherbimiAutentifikimit;
use Klinika\Business\Perbashket\SherbimiPacienteve;
use Klinika\Business\Terminet\SherbimiTermineve;
use Klinika\Data\Faturimi\DepoFaturave;
use Klinika\Data\Faturimi\DepoSherbimeve;
use Klinika\Data\Perbashket\DepoPacienteve;
use Klinika\Data\Perbashket\DepoPerdoruesve;
use Klinika\Data\Perbashket\LidhjaDb;
use Klinika\Data\Terminet\DepoMjekeve;
use Klinika\Data\Terminet\DepoTermineve;

/**
 * Konfigurimi i sistemit (punë e përbashkët e grupit).
 * Këtu krijohen objektet e të tria shtresave dhe lidhen mes vete.
 * Këtu regjistrohet edhe Faturimi si vëzhgues i Termineve.
 */
final class Aplikacioni
{
    private function __construct(
        public readonly SherbimiAutentifikimit $autentifikimi,
        public readonly SherbimiPacienteve $pacientet,
        public readonly SherbimiTermineve $terminet,
        public readonly SherbimiFaturimit $faturimi,
    ) {
    }

    public static function nis(array $konfigurimi): Aplikacioni
    {
        LidhjaDb::konfiguro($konfigurimi['db']);
        $lidhja = LidhjaDb::instanca();

        $autentifikimi = new SherbimiAutentifikimit(new DepoPerdoruesve($lidhja));
        $pacientet = new SherbimiPacienteve(new DepoPacienteve($lidhja));

        $terminet = new SherbimiTermineve(
            new DepoTermineve($lidhja),
            new DepoMjekeve($lidhja),
            $pacientet,
            (int) ($konfigurimi['kohezgjatja_terminit'] ?? 30),
        );

        $faturimi = new SherbimiFaturimit(new DepoFaturave($lidhja), new DepoSherbimeve($lidhja), $terminet);

        // Observer: Faturimi njoftohet për çdo ndryshim të statusit të terminit.
        $terminet->regjistroVezhgues($faturimi);

        return new Aplikacioni($autentifikimi, $pacientet, $terminet, $faturimi);
    }
}
