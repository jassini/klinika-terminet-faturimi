<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

use Klinika\Business\Perbashket\GabimBiznesi;

/**
 * Fatura për një termin të kryer. Përbëhet nga zërat (agregim) dhe ka pagesat e veta.
 * Klasa e mban totalin të barabartë me shumën e zërave dhe statusin në përputhje me pagesat.
 */
final class Fature
{
    /** @var ZeFature[] */
    private array $zerat = [];

    /** @var Pagese[] */
    private array $pagesat = [];

    public function __construct(
        private ?int $id,
        private string $numri,
        private int $terminId,
        private int $pacientId,
        private string $dataLeshimit,
        private string $llojiCmimit,
        private StatusFature $statusi,
        private string $emriPacientit = '',
    ) {
    }

    /** Krijon një faturë të re të hapur me zërin e parë. */
    public static function eRe(
        string $numri,
        int $terminId,
        int $pacientId,
        string $dataLeshimit,
        Sherbim $sherbimiBaze,
        StrategjiCmimi $strategjia,
    ): Fature {
        $fatura = new Fature(null, $numri, $terminId, $pacientId, $dataLeshimit, $strategjia->kodi(), StatusFature::E_HAPUR);
        $fatura->shtoZe($sherbimiBaze, 1, $strategjia);
        return $fatura;
    }

    /** E ndërton faturën nga tërësia që e kthen DepoFaturave. */
    public static function ngaTeresia(array $teresia): Fature
    {
        $rreshti = $teresia['fatura'];
        $fatura = new Fature(
            (int) $rreshti['id'],
            $rreshti['numri'],
            (int) $rreshti['termin_id'],
            (int) $rreshti['pacient_id'],
            $rreshti['data_leshimit'],
            $rreshti['lloji_cmimit'],
            StatusFature::from($rreshti['statusi']),
            $rreshti['emri_pacientit'] ?? '',
        );
        foreach ($teresia['zerat'] as $ze) {
            $fatura->zerat[] = ZeFature::ngaRreshti($ze);
        }
        foreach ($teresia['pagesat'] as $pagesa) {
            $fatura->pagesat[] = Pagese::ngaRreshti($pagesa);
        }
        return $fatura;
    }

    // ---------- Leximi ----------

    public function id(): ?int
    {
        return $this->id;
    }

    public function numri(): string
    {
        return $this->numri;
    }

    public function terminId(): int
    {
        return $this->terminId;
    }

    public function pacientId(): int
    {
        return $this->pacientId;
    }

    public function emriPacientit(): string
    {
        return $this->emriPacientit;
    }

    public function dataLeshimit(): string
    {
        return $this->dataLeshimit;
    }

    public function llojiCmimit(): string
    {
        return $this->llojiCmimit;
    }

    public function statusi(): StatusFature
    {
        return $this->statusi;
    }

    /** @return ZeFature[] */
    public function zerat(): array
    {
        return $this->zerat;
    }

    /** @return Pagese[] */
    public function pagesat(): array
    {
        return $this->pagesat;
    }

    /** Totali është gjithmonë shuma e nëntotaleve të zërave. Nuk ruhet veçmas në objekt. */
    public function totali(): float
    {
        $shuma = 0.0;
        foreach ($this->zerat as $ze) {
            $shuma += $ze->nentotali();
        }
        return round($shuma, 2);
    }

    public function ePaguara(): float
    {
        $shuma = 0.0;
        foreach ($this->pagesat as $pagesa) {
            $shuma += $pagesa->shuma;
        }
        return round($shuma, 2);
    }

    public function mbetja(): float
    {
        return round($this->totali() - $this->ePaguara(), 2);
    }

    // ---------- Ndryshimi i zërave (vetëm fatura e hapur) ----------

    public function shtoZe(Sherbim $sherbimi, int $sasia, StrategjiCmimi $strategjia): void
    {
        $this->kerkoTeHapur();
        if ($sasia < 1) {
            throw new GabimBiznesi('Sasia duhet të jetë së paku 1.');
        }
        $zeri = new ZeFature(null, $sherbimi->id, $sherbimi->emri, $sasia, $sherbimi->cmimiBaze);
        $zeri->zbatoStrategjine($strategjia);
        $this->zerat[] = $zeri;
    }

    public function hiqZe(int $zeId): void
    {
        $this->kerkoTeHapur();
        if (count($this->zerat) <= 1) {
            throw new GabimBiznesi('Fatura duhet të ketë së paku një zë.');
        }
        foreach ($this->zerat as $indeksi => $zeri) {
            if ($zeri->id === $zeId) {
                array_splice($this->zerat, $indeksi, 1);
                return;
            }
        }
        throw new GabimBiznesi('Zëri nuk gjendet në këtë faturë.');
    }

    public function ndryshoLlojinECmimit(StrategjiCmimi $strategjia): void
    {
        $this->kerkoTeHapur();
        $this->llojiCmimit = $strategjia->kodi();
        foreach ($this->zerat as $zeri) {
            $zeri->zbatoStrategjine($strategjia);
        }
    }

    // ---------- Pagesat dhe anulimi ----------

    public function regjistroPagese(float $shuma, string $menyra, string $data): void
    {
        if ($this->statusi !== StatusFature::E_HAPUR && $this->statusi !== StatusFature::PJESERISHT_E_PAGUAR) {
            throw new GabimBiznesi('Kjo faturë nuk pranon pagesa. Statusi: ' . $this->statusi->etiketa() . '.');
        }
        $shuma = round($shuma, 2);
        if ($shuma <= 0) {
            throw new GabimBiznesi('Shuma e pagesës duhet të jetë më e madhe se 0.');
        }
        if ($shuma > $this->mbetja()) {
            throw new GabimBiznesi('Shuma e kalon mbetjen e faturës (' . number_format($this->mbetja(), 2) . ' €).');
        }

        $this->pagesat[] = new Pagese(null, $data, $shuma, $menyra);
        $this->statusi = $this->mbetja() <= 0.0
            ? StatusFature::E_PAGUAR
            : StatusFature::PJESERISHT_E_PAGUAR;
    }

    /** E anulon faturën dhe e kthen shumën që duhet t'i rimbursohet pacientit. */
    public function anulo(): float
    {
        if ($this->statusi !== StatusFature::E_HAPUR && $this->statusi !== StatusFature::PJESERISHT_E_PAGUAR) {
            throw new GabimBiznesi('Kjo faturë nuk mund të anulohet. Statusi: ' . $this->statusi->etiketa() . '.');
        }
        $this->statusi = StatusFature::E_ANULUAR;
        return $this->ePaguara();
    }

    // ---------- Ruajtja ----------

    public function siRresht(): array
    {
        return [
            'id' => $this->id,
            'numri' => $this->numri,
            'termin_id' => $this->terminId,
            'pacient_id' => $this->pacientId,
            'data_leshimit' => $this->dataLeshimit,
            'lloji_cmimit' => $this->llojiCmimit,
            'totali' => $this->totali(),
            'statusi' => $this->statusi->value,
        ];
    }

    /** @return array[] */
    public function zeratSiRreshta(): array
    {
        return array_map(fn (ZeFature $zeri) => $zeri->siRresht(), $this->zerat);
    }

    /** @return array[] */
    public function pagesatSiRreshta(): array
    {
        return array_map(fn (Pagese $pagesa) => $pagesa->siRresht(), $this->pagesat);
    }

    private function kerkoTeHapur(): void
    {
        if ($this->statusi !== StatusFature::E_HAPUR) {
            throw new GabimBiznesi('Zërat ndryshohen vetëm te fatura e hapur. Statusi: ' . $this->statusi->etiketa() . '.');
        }
    }
}
