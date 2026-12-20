<?php
declare(strict_types=1);

namespace Klinika\Data\Perbashket;

final class DepoPerdoruesve extends Depo
{
    public function gjejSipasEmrit(string $emriPerdoruesit): ?array
    {
        return $this->rreshti('SELECT * FROM perdorues WHERE emri_perdoruesit = ?', [$emriPerdoruesit]);
    }
}
