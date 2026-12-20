<?php
declare(strict_types=1);

namespace Klinika\Data\Terminet;

use Klinika\Data\Perbashket\Depo;

final class DepoMjekeve extends Depo
{
    private const ZGJEDHJA =
        'SELECT m.*, s.emri AS s_emri, s.pershkrimi AS s_pershkrimi
         FROM mjek m JOIN specializim s ON s.id = m.specializim_id';

    public function teGjithe(): array
    {
        return $this->rreshtat(self::ZGJEDHJA . ' ORDER BY m.mbiemri, m.emri');
    }

    public function gjejSipasId(int $id): ?array
    {
        return $this->rreshti(self::ZGJEDHJA . ' WHERE m.id = ?', [$id]);
    }

    /** Intervalet e punës së mjekut për një ditë të javës (1 = e hënë ... 7 = e diel). */
    public function orariPerDiten(int $mjekId, int $dita): array
    {
        return $this->rreshtat(
            'SELECT * FROM orar_pune WHERE mjek_id = ? AND dita = ? ORDER BY ora_fillimit',
            [$mjekId, $dita]
        );
    }

    /**
     * E bllokon rreshtin e mjekut deri në fund të transaksionit.
     * Kështu dy caktime të njëkohshme për të njëjtin mjek kryhen njëra pas tjetrës.
     */
    public function blloko(int $mjekId): void
    {
        $this->ekzekuto('SELECT id FROM mjek WHERE id = ? FOR UPDATE', [$mjekId]);
    }
}
