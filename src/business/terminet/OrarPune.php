<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

/** Një interval kohor në javë kur mjeku pranon pacientë. */
final class OrarPune
{
    public function __construct(
        public readonly int $dita,
        public readonly string $oraFillimit,
        public readonly string $oraMbarimit,
    ) {
    }

    public static function ngaRreshti(array $rreshti): OrarPune
    {
        return new OrarPune(
            (int) $rreshti['dita'],
            Ore::shkurto($rreshti['ora_fillimit']),
            Ore::shkurto($rreshti['ora_mbarimit']),
        );
    }

    /** A bie i tërë termini brenda këtij intervali? */
    public function perfshin(string $ora, int $kohezgjatja): bool
    {
        $fillimi = Ore::neMinuta($ora);
        return $fillimi >= Ore::neMinuta($this->oraFillimit)
            && $fillimi + $kohezgjatja <= Ore::neMinuta($this->oraMbarimit);
    }

    /**
     * Orët e mundshme të fillimit brenda intervalit, me hapin e dhënë.
     * @return string[]
     */
    public function oretEFillimit(int $kohezgjatja): array
    {
        $oret = [];
        $fundi = Ore::neMinuta($this->oraMbarimit);
        for ($minuta = Ore::neMinuta($this->oraFillimit); $minuta + $kohezgjatja <= $fundi; $minuta += $kohezgjatja) {
            $oret[] = Ore::ngaMinuta($minuta);
        }
        return $oret;
    }
}
