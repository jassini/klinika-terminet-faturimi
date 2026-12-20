<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

/** Zbritje e klinikës, p.sh. për studentë dhe pensionistë. */
final class CmimiMeZbritje implements StrategjiCmimi
{
    private const PERQINDJA = 0.10;

    public function kodi(): string
    {
        return 'me_zbritje';
    }

    public function emri(): string
    {
        return 'Me zbritje (-10%)';
    }

    public function zbritja(float $cmimiNjesi, int $sasia): float
    {
        return round($cmimiNjesi * $sasia * self::PERQINDJA, 2);
    }
}
