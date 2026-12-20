<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

/** Sigurimi shëndetësor e mbulon një pjesë të çmimit. Pacienti e paguan pjesën tjetër. */
final class CmimiMeSigurim implements StrategjiCmimi
{
    private const PJESA_E_SIGURIMIT = 0.40;

    public function kodi(): string
    {
        return 'me_sigurim';
    }

    public function emri(): string
    {
        return 'Me sigurim shëndetësor (-40%)';
    }

    public function zbritja(float $cmimiNjesi, int $sasia): float
    {
        return round($cmimiNjesi * $sasia * self::PJESA_E_SIGURIMIT, 2);
    }
}
