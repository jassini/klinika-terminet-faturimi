<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

/**
 * Modeli i projektimit: Strategy.
 * Çdo lloj çmimi e llogarit në mënyrën e vet zbritjen për një zë të faturës.
 * Lloji i ri shtohet me një klasë të re që e zbaton këtë ndërfaqe.
 */
interface StrategjiCmimi
{
    /** Kodi që ruhet te fatura, p.sh. "standard". */
    public function kodi(): string;

    /** Emri që i shfaqet përdoruesit. */
    public function emri(): string;

    /** Zbritja në euro për një zë me çmimin dhe sasinë e dhënë. */
    public function zbritja(float $cmimiNjesi, int $sasia): float;
}
