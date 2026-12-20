<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

/**
 * Modeli i projektimit: Observer.
 * Çdo modul që do të njoftohet për ndryshimin e statusit të një termini e zbaton këtë ndërfaqe
 * dhe regjistrohet te SherbimiTermineve. Moduli Terminet nuk e di kush e dëgjon.
 */
interface VezhguesTermini
{
    public function terminiNdryshoi(Termin $termini, StatusTermini $statusiIRi): void;
}
