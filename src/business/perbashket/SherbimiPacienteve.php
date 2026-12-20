<?php
declare(strict_types=1);

namespace Klinika\Business\Perbashket;

use Klinika\Data\Perbashket\DepoPacienteve;

/** Pjesë e përbashkët: regjistri i pacientëve. */
final class SherbimiPacienteve
{
    public function __construct(private DepoPacienteve $depo)
    {
    }

    /** @return Pacient[] */
    public function listo(): array
    {
        return array_map(fn (array $rreshti) => Pacient::ngaRreshti($rreshti), $this->depo->teGjithe());
    }

    public function gjejPacientin(int $pacientId): Pacient
    {
        $rreshti = $this->depo->gjejSipasId($pacientId);
        if ($rreshti === null) {
            throw new GabimBiznesi('Pacienti nuk ekziston.');
        }
        return Pacient::ngaRreshti($rreshti);
    }

    public function regjistro(
        string $emri,
        string $mbiemri,
        string $telefoni,
        string $email,
        string $numriPersonal,
        string $dataLindjes,
        bool $kaSigurim,
    ): Pacient {
        $emri = trim($emri);
        $mbiemri = trim($mbiemri);
        $numriPersonal = trim($numriPersonal);

        if ($emri === '' || $mbiemri === '' || trim($telefoni) === '') {
            throw new GabimBiznesi('Emri, mbiemri dhe telefoni janë të detyrueshëm.');
        }
        if (!preg_match('/^\d{10}$/', $numriPersonal)) {
            throw new GabimBiznesi('Numri personal duhet të ketë 10 shifra.');
        }
        $lindja = \DateTimeImmutable::createFromFormat('!Y-m-d', $dataLindjes);
        if ($lindja === false || $lindja > new \DateTimeImmutable('today')) {
            throw new GabimBiznesi('Data e lindjes nuk është e vlefshme.');
        }
        if ($this->depo->gjejSipasNumritPersonal($numriPersonal) !== null) {
            throw new GabimBiznesi('Ekziston një pacient me këtë numër personal.');
        }

        $id = $this->depo->shto([
            'emri' => $emri,
            'mbiemri' => $mbiemri,
            'telefoni' => trim($telefoni),
            'email' => trim($email),
            'numri_personal' => $numriPersonal,
            'data_lindjes' => $dataLindjes,
            'ka_sigurim' => $kaSigurim ? 1 : 0,
        ]);
        return $this->gjejPacientin($id);
    }
}
