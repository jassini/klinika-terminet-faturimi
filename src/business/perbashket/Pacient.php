<?php
declare(strict_types=1);

namespace Klinika\Business\Perbashket;

final class Pacient extends Person
{
    public function __construct(
        ?int $id,
        string $emri,
        string $mbiemri,
        string $telefoni,
        string $email,
        public readonly string $numriPersonal,
        public readonly string $dataLindjes,
        public readonly bool $kaSigurim,
    ) {
        parent::__construct($id, $emri, $mbiemri, $telefoni, $email);
    }

    /** E ndërton pacientin nga një rresht i shtresës së të dhënave. */
    public static function ngaRreshti(array $rreshti): Pacient
    {
        return new Pacient(
            (int) $rreshti['id'],
            $rreshti['emri'],
            $rreshti['mbiemri'],
            $rreshti['telefoni'],
            $rreshti['email'],
            $rreshti['numri_personal'],
            $rreshti['data_lindjes'],
            (bool) $rreshti['ka_sigurim'],
        );
    }
}
