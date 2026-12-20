<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

use Klinika\Business\Perbashket\GabimBiznesi;

/**
 * Modeli i projektimit: Factory.
 * E krijon strategjinë e çmimit sipas kodit që ruhet te fatura.
 * Lloji i ri i çmimit regjistrohet vetëm këtu.
 */
final class FabrikaStrategjive
{
    /** @return StrategjiCmimi[] */
    public static function teGjitha(): array
    {
        return [new CmimiStandard(), new CmimiMeSigurim(), new CmimiMeZbritje()];
    }

    public static function krijo(string $kodi): StrategjiCmimi
    {
        foreach (self::teGjitha() as $strategjia) {
            if ($strategjia->kodi() === $kodi) {
                return $strategjia;
            }
        }
        throw new GabimBiznesi('Lloji i çmimit nuk njihet.');
    }
}
