<?php
declare(strict_types=1);

namespace Klinika\Data\Faturimi;

use Klinika\Data\Perbashket\Depo;

/**
 * Ruan dhe lexon faturën si një tërësi: rreshti i faturës, zërat dhe pagesat.
 * Çdo tërësi kthehet në formën ['fatura' => [...], 'zerat' => [...], 'pagesat' => [...]].
 */
final class DepoFaturave extends Depo
{
    private const ZGJEDHJA =
        "SELECT f.*, CONCAT(p.emri, ' ', p.mbiemri) AS emri_pacientit
         FROM fature f JOIN pacient p ON p.id = f.pacient_id";

    public function gjejSipasId(int $id): ?array
    {
        $fatura = $this->rreshti(self::ZGJEDHJA . ' WHERE f.id = ?', [$id]);
        return $fatura === null ? null : $this->plotesoTeresine($fatura);
    }

    public function ekzistonPerTerminin(int $terminId): bool
    {
        return $this->rreshti('SELECT id FROM fature WHERE termin_id = ?', [$terminId]) !== null;
    }

    public function teGjitha(): array
    {
        $faturat = $this->rreshtat(self::ZGJEDHJA . ' ORDER BY f.id DESC');
        return array_map(fn (array $fatura) => $this->plotesoTeresine($fatura), $faturat);
    }

    /** Faturat e një pacienti që kanë njërin nga statuset e dhëna. */
    public function perPacientin(int $pacientId, array $statuset): array
    {
        $vendet = implode(', ', array_fill(0, count($statuset), '?'));
        $faturat = $this->rreshtat(
            self::ZGJEDHJA . " WHERE f.pacient_id = ? AND f.statusi IN ($vendet)",
            [$pacientId, ...$statuset]
        );
        return array_map(fn (array $fatura) => $this->plotesoTeresine($fatura), $faturat);
    }

    /** E bllokon faturën deri në fund të transaksionit. */
    public function blloko(int $id): void
    {
        $this->ekzekuto('SELECT id FROM fature WHERE id = ? FOR UPDATE', [$id]);
    }

    /** Numri rendor i faturës së radhës për një vit. */
    public function numriRendorIRadhes(int $viti): int
    {
        $rreshti = $this->rreshti(
            'SELECT COUNT(*) AS sa FROM fature WHERE YEAR(data_leshimit) = ? FOR UPDATE',
            [$viti]
        );
        return (int) $rreshti['sa'] + 1;
    }

    /**
     * E ruan tërë faturën brenda një transaksioni dhe e kthen id-në e saj.
     * Zërat zëvendësohen të gjithë. Nga pagesat shtohen vetëm ato pa id.
     */
    public function ruaj(array $fatura, array $zerat, array $pagesat): int
    {
        return $this->neTransaksion(function () use ($fatura, $zerat, $pagesat): int {
            if ($fatura['id'] === null) {
                $this->ekzekuto(
                    'INSERT INTO fature (numri, termin_id, pacient_id, data_leshimit, lloji_cmimit, totali, statusi)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $fatura['numri'], $fatura['termin_id'], $fatura['pacient_id'], $fatura['data_leshimit'],
                        $fatura['lloji_cmimit'], $fatura['totali'], $fatura['statusi'],
                    ]
                );
                $id = $this->idEFundit();
            } else {
                $id = (int) $fatura['id'];
                $this->ekzekuto(
                    'UPDATE fature SET lloji_cmimit = ?, totali = ?, statusi = ? WHERE id = ?',
                    [$fatura['lloji_cmimit'], $fatura['totali'], $fatura['statusi'], $id]
                );
                $this->ekzekuto('DELETE FROM ze_fature WHERE fature_id = ?', [$id]);
            }

            foreach ($zerat as $ze) {
                $this->ekzekuto(
                    'INSERT INTO ze_fature (fature_id, sherbim_id, sasia, cmimi_njesi, zbritja) VALUES (?, ?, ?, ?, ?)',
                    [$id, $ze['sherbim_id'], $ze['sasia'], $ze['cmimi_njesi'], $ze['zbritja']]
                );
            }

            foreach ($pagesat as $pagesa) {
                if ($pagesa['id'] === null) {
                    $this->ekzekuto(
                        'INSERT INTO pagese (fature_id, data, shuma, menyra) VALUES (?, ?, ?, ?)',
                        [$id, $pagesa['data'], $pagesa['shuma'], $pagesa['menyra']]
                    );
                }
            }

            return $id;
        });
    }

    private function plotesoTeresine(array $fatura): array
    {
        $zerat = $this->rreshtat(
            'SELECT z.*, s.emri AS emri_sherbimit
             FROM ze_fature z JOIN sherbim s ON s.id = z.sherbim_id
             WHERE z.fature_id = ? ORDER BY z.id',
            [$fatura['id']]
        );
        $pagesat = $this->rreshtat('SELECT * FROM pagese WHERE fature_id = ? ORDER BY id', [$fatura['id']]);
        return ['fatura' => $fatura, 'zerat' => $zerat, 'pagesat' => $pagesat];
    }
}
