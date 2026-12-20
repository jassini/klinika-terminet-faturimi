<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

use Klinika\Business\Perbashket\GabimBiznesi;

/** Ndihmës për orët në formën "HH:MM". */
final class Ore
{
    public static function neMinuta(string $ora): int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)/', $ora, $pjeset)) {
            throw new GabimBiznesi('Ora nuk është e vlefshme.');
        }
        return (int) $pjeset[1] * 60 + (int) $pjeset[2];
    }

    public static function ngaMinuta(int $minuta): string
    {
        return sprintf('%02d:%02d', intdiv($minuta, 60), $minuta % 60);
    }

    /** E kthen orën e bazës ("08:00:00") në formën "08:00". */
    public static function shkurto(string $ora): string
    {
        return substr($ora, 0, 5);
    }
}
