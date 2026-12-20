<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

/** Një rresht i faturës: një shërbim, sasia, çmimi dhe zbritja. */
final class ZeFature
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $sherbimId,
        public readonly string $emriSherbimit,
        public readonly int $sasia,
        public readonly float $cmimiNjesi,
        private float $zbritja = 0.0,
    ) {
    }

    public static function ngaRreshti(array $rreshti): ZeFature
    {
        return new ZeFature(
            (int) $rreshti['id'],
            (int) $rreshti['sherbim_id'],
            $rreshti['emri_sherbimit'],
            (int) $rreshti['sasia'],
            (float) $rreshti['cmimi_njesi'],
            (float) $rreshti['zbritja'],
        );
    }

    public function zbritja(): float
    {
        return $this->zbritja;
    }

    public function zbatoStrategjine(StrategjiCmimi $strategjia): void
    {
        $this->zbritja = $strategjia->zbritja($this->cmimiNjesi, $this->sasia);
    }

    public function nentotali(): float
    {
        return round($this->cmimiNjesi * $this->sasia - $this->zbritja, 2);
    }

    public function siRresht(): array
    {
        return [
            'sherbim_id' => $this->sherbimId,
            'sasia' => $this->sasia,
            'cmimi_njesi' => $this->cmimiNjesi,
            'zbritja' => $this->zbritja,
        ];
    }
}
