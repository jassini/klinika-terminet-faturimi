<?php
declare(strict_types=1);

namespace Klinika\Data\Perbashket;

final class DepoPacienteve extends Depo
{
    public function teGjithe(): array
    {
        return $this->rreshtat('SELECT * FROM pacient ORDER BY mbiemri, emri');
    }

    public function gjejSipasId(int $id): ?array
    {
        return $this->rreshti('SELECT * FROM pacient WHERE id = ?', [$id]);
    }

    public function gjejSipasNumritPersonal(string $numriPersonal): ?array
    {
        return $this->rreshti('SELECT * FROM pacient WHERE numri_personal = ?', [$numriPersonal]);
    }

    public function shto(array $rreshti): int
    {
        $this->ekzekuto(
            'INSERT INTO pacient (emri, mbiemri, telefoni, email, numri_personal, data_lindjes, ka_sigurim)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $rreshti['emri'], $rreshti['mbiemri'], $rreshti['telefoni'], $rreshti['email'],
                $rreshti['numri_personal'], $rreshti['data_lindjes'], $rreshti['ka_sigurim'],
            ]
        );
        return $this->idEFundit();
    }
}
