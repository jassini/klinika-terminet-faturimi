<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

/** Një shërbim mjekësor nga katalogu i klinikës. */
final class Sherbim
{
    public function __construct(
        public readonly int $id,
        public readonly int $specializimId,
        public readonly string $emri,
        public readonly float $cmimiBaze,
        public readonly int $kohezgjatja,
        public readonly bool $eshteBaze,
    ) {
    }

    public static function ngaRreshti(array $rreshti): Sherbim
    {
        return new Sherbim(
            (int) $rreshti['id'],
            (int) $rreshti['specializim_id'],
            $rreshti['emri'],
            (float) $rreshti['cmimi_baze'],
            (int) $rreshti['kohezgjatja'],
            (bool) $rreshti['eshte_baze'],
        );
    }
}
