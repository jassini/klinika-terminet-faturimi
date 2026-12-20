<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

/** Çmimi i plotë, pa zbritje. */
final class CmimiStandard implements StrategjiCmimi
{
    public function kodi(): string
    {
        return 'standard';
    }

    public function emri(): string
    {
        return 'Standard';
    }

    public function zbritja(float $cmimiNjesi, int $sasia): float
    {
        return 0.0;
    }
}
