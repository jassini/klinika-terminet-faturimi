<?php
declare(strict_types=1);

namespace Klinika\Data\Faturimi;

use Klinika\Data\Perbashket\Depo;

final class DepoSherbimeve extends Depo
{
    public function teGjitha(): array
    {
        return $this->rreshtat('SELECT * FROM sherbim ORDER BY specializim_id, eshte_baze DESC, emri');
    }

    public function gjejSipasId(int $id): ?array
    {
        return $this->rreshti('SELECT * FROM sherbim WHERE id = ?', [$id]);
    }

    /** Shërbimi bazë (kontrolli) i një specializimi. */
    public function bazePerSpecializimin(int $specializimId): ?array
    {
        return $this->rreshti(
            'SELECT * FROM sherbim WHERE specializim_id = ? AND eshte_baze = 1 LIMIT 1',
            [$specializimId]
        );
    }
}
