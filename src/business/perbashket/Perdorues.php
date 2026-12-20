<?php
declare(strict_types=1);

namespace Klinika\Business\Perbashket;

final class Perdorues
{
    public function __construct(
        public readonly int $id,
        public readonly string $emriPerdoruesit,
        public readonly string $roli,
    ) {
    }
}
