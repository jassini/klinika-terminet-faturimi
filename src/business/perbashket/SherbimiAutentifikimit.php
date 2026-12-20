<?php
declare(strict_types=1);

namespace Klinika\Business\Perbashket;

use Klinika\Data\Perbashket\DepoPerdoruesve;

/** Pjesë e përbashkët: verifikimi i përdoruesit. */
final class SherbimiAutentifikimit
{
    public function __construct(private DepoPerdoruesve $depo)
    {
    }

    /** Kthen përdoruesin nëse të dhënat janë të sakta, përndryshe null. */
    public function verifiko(string $emriPerdoruesit, string $fjalekalimi): ?Perdorues
    {
        $rreshti = $this->depo->gjejSipasEmrit(trim($emriPerdoruesit));
        if ($rreshti === null || !password_verify($fjalekalimi, $rreshti['fjalekalimi_hash'])) {
            return null;
        }
        return new Perdorues((int) $rreshti['id'], $rreshti['emri_perdoruesit'], $rreshti['roli']);
    }
}
