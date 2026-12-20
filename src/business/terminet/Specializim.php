<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

final class Specializim
{
    public function __construct(
        public readonly int $id,
        public readonly string $emri,
        public readonly string $pershkrimi,
    ) {
    }
}
