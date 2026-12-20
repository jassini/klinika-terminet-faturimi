<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

enum StatusFature: string
{
    case E_HAPUR = 'e_hapur';
    case PJESERISHT_E_PAGUAR = 'pjeserisht_e_paguar';
    case E_PAGUAR = 'e_paguar';
    case E_ANULUAR = 'e_anuluar';

    public function etiketa(): string
    {
        return match ($this) {
            self::E_HAPUR => 'e hapur',
            self::PJESERISHT_E_PAGUAR => 'pjesërisht e paguar',
            self::E_PAGUAR => 'e paguar',
            self::E_ANULUAR => 'e anuluar',
        };
    }

    /**
     * Statuset e faturave që kanë ende borxh.
     * @return string[]
     */
    public static function vleratMeBorxh(): array
    {
        return [self::E_HAPUR->value, self::PJESERISHT_E_PAGUAR->value];
    }
}
