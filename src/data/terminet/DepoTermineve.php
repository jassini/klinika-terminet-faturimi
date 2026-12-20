<?php
declare(strict_types=1);

namespace Klinika\Data\Terminet;

use Klinika\Data\Perbashket\Depo;

final class DepoTermineve extends Depo
{
    /** Termini bashkë me pacientin, mjekun dhe specializimin. */
    private const ZGJEDHJA_E_PLOTE =
        'SELECT t.*,
                p.emri AS p_emri, p.mbiemri AS p_mbiemri, p.telefoni AS p_telefoni, p.email AS p_email,
                p.numri_personal AS p_numri_personal, p.data_lindjes AS p_data_lindjes, p.ka_sigurim AS p_ka_sigurim,
                m.emri AS m_emri, m.mbiemri AS m_mbiemri, m.telefoni AS m_telefoni, m.email AS m_email,
                m.numri_licences AS m_numri_licences, m.data_punesimit AS m_data_punesimit,
                m.specializim_id AS m_specializim_id,
                s.emri AS s_emri, s.pershkrimi AS s_pershkrimi
         FROM termin t
         JOIN pacient p ON p.id = t.pacient_id
         JOIN mjek m ON m.id = t.mjek_id
         JOIN specializim s ON s.id = m.specializim_id';

    public function gjejSipasId(int $id): ?array
    {
        return $this->rreshti('SELECT * FROM termin WHERE id = ?', [$id]);
    }

    public function gjejTePloteSipasId(int $id): ?array
    {
        return $this->rreshti(self::ZGJEDHJA_E_PLOTE . ' WHERE t.id = ?', [$id]);
    }

    /** Terminet e një date, sipas dëshirës vetëm për një mjek. */
    public function tePlotePerDaten(string $data, ?int $mjekId = null): array
    {
        $sql = self::ZGJEDHJA_E_PLOTE . ' WHERE t.data = ?';
        $parametrat = [$data];
        if ($mjekId !== null) {
            $sql .= ' AND t.mjek_id = ?';
            $parametrat[] = $mjekId;
        }
        return $this->rreshtat($sql . ' ORDER BY t.ora_fillimit, m.mbiemri', $parametrat);
    }

    /** Terminet e një mjeku në një datë që kanë njërin nga statuset e dhëna. */
    public function perMjekunDheDaten(int $mjekId, string $data, array $statuset): array
    {
        $vendet = implode(', ', array_fill(0, count($statuset), '?'));
        return $this->rreshtat(
            "SELECT * FROM termin WHERE mjek_id = ? AND data = ? AND statusi IN ($vendet) ORDER BY ora_fillimit",
            [$mjekId, $data, ...$statuset]
        );
    }

    public function shto(array $rreshti): int
    {
        $this->ekzekuto(
            'INSERT INTO termin (pacient_id, mjek_id, data, ora_fillimit, kohezgjatja, arsyeja, statusi)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $rreshti['pacient_id'], $rreshti['mjek_id'], $rreshti['data'], $rreshti['ora_fillimit'],
                $rreshti['kohezgjatja'], $rreshti['arsyeja'], $rreshti['statusi'],
            ]
        );
        return $this->idEFundit();
    }

    public function perditeso(array $rreshti): void
    {
        $this->ekzekuto(
            'UPDATE termin SET data = ?, ora_fillimit = ?, kohezgjatja = ?, arsyeja = ?, statusi = ? WHERE id = ?',
            [
                $rreshti['data'], $rreshti['ora_fillimit'], $rreshti['kohezgjatja'],
                $rreshti['arsyeja'], $rreshti['statusi'], $rreshti['id'],
            ]
        );
    }
}
