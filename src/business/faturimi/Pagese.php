<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

use Klinika\Business\Perbashket\GabimBiznesi;

/** Një shumë që pacienti e ka paguar për një faturë. */
final class Pagese
{
    public const MENYRAT = [
        'para_ne_dore' => 'Para në dorë',
        'kartele' => 'Kartelë',
        'transfer' => 'Transfer bankar',
    ];

    public function __construct(
        public readonly ?int $id,
        public readonly string $data,
        public readonly float $shuma,
        public readonly string $menyra,
    ) {
        if (!isset(self::MENYRAT[$menyra])) {
            throw new GabimBiznesi('Mënyra e pagesës nuk njihet.');
        }
    }

    public static function ngaRreshti(array $rreshti): Pagese
    {
        return new Pagese((int) $rreshti['id'], $rreshti['data'], (float) $rreshti['shuma'], $rreshti['menyra']);
    }

    public function emriIMenyres(): string
    {
        return self::MENYRAT[$this->menyra];
    }

    public function siRresht(): array
    {
        return ['id' => $this->id, 'data' => $this->data, 'shuma' => $this->shuma, 'menyra' => $this->menyra];
    }
}
