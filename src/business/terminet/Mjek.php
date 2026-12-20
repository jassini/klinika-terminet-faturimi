<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

use Klinika\Business\Perbashket\Person;

final class Mjek extends Person
{
    public function __construct(
        ?int $id,
        string $emri,
        string $mbiemri,
        string $telefoni,
        string $email,
        public readonly string $numriLicences,
        public readonly string $dataPunesimit,
        public readonly Specializim $specializimi,
    ) {
        parent::__construct($id, $emri, $mbiemri, $telefoni, $email);
    }

    /** E ndërton mjekun nga një rresht i depos së mjekëve (me kolonat s_* të specializimit). */
    public static function ngaRreshti(array $rreshti): Mjek
    {
        return new Mjek(
            (int) $rreshti['id'],
            $rreshti['emri'],
            $rreshti['mbiemri'],
            $rreshti['telefoni'],
            $rreshti['email'],
            $rreshti['numri_licences'],
            $rreshti['data_punesimit'],
            new Specializim((int) $rreshti['specializim_id'], $rreshti['s_emri'], $rreshti['s_pershkrimi']),
        );
    }
}
