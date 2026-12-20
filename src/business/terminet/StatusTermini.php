<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

enum StatusTermini: string
{
    case I_CAKTUAR = 'i_caktuar';
    case I_KONFIRMUAR = 'i_konfirmuar';
    case I_KRYER = 'i_kryer';
    case I_ANULUAR = 'i_anuluar';
    case I_MUNGUAR = 'i_munguar';

    public function etiketa(): string
    {
        return match ($this) {
            self::I_CAKTUAR => 'i caktuar',
            self::I_KONFIRMUAR => 'i konfirmuar',
            self::I_KRYER => 'i kryer',
            self::I_ANULUAR => 'i anuluar',
            self::I_MUNGUAR => 'i munguar',
        };
    }

    /** Termini aktiv e zë orarin e mjekut. */
    public function eshteAktiv(): bool
    {
        return $this === self::I_CAKTUAR || $this === self::I_KONFIRMUAR;
    }

    /**
     * Statuset që e zënë orarin.
     * @return string[]
     */
    public static function vleratAktive(): array
    {
        return [self::I_CAKTUAR->value, self::I_KONFIRMUAR->value];
    }
}
