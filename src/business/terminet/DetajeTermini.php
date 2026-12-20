<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

use Klinika\Business\Perbashket\Pacient;

/** Termini bashkë me pacientin dhe mjekun e tij. Këtë e marrin modulet e tjera nga merrTermin. */
final class DetajeTermini
{
    public function __construct(
        public readonly Termin $termini,
        public readonly Pacient $pacienti,
        public readonly Mjek $mjeku,
    ) {
    }

    /** E ndërton nga rreshti i plotë i depos së termineve (kolonat p_*, m_* dhe s_*). */
    public static function ngaRreshti(array $rreshti): DetajeTermini
    {
        $pacienti = new Pacient(
            (int) $rreshti['pacient_id'],
            $rreshti['p_emri'],
            $rreshti['p_mbiemri'],
            $rreshti['p_telefoni'],
            $rreshti['p_email'],
            $rreshti['p_numri_personal'],
            $rreshti['p_data_lindjes'],
            (bool) $rreshti['p_ka_sigurim'],
        );
        $mjeku = new Mjek(
            (int) $rreshti['mjek_id'],
            $rreshti['m_emri'],
            $rreshti['m_mbiemri'],
            $rreshti['m_telefoni'],
            $rreshti['m_email'],
            $rreshti['m_numri_licences'],
            $rreshti['m_data_punesimit'],
            new Specializim((int) $rreshti['m_specializim_id'], $rreshti['s_emri'], $rreshti['s_pershkrimi']),
        );
        return new DetajeTermini(Termin::ngaRreshti($rreshti), $pacienti, $mjeku);
    }
}
