<?php
declare(strict_types=1);

namespace Klinika\Business\Perbashket;

/** Çdo njeri që sistemi e njeh. Llojet e tij janë Pacient dhe Mjek. */
abstract class Person
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $emri,
        public readonly string $mbiemri,
        public readonly string $telefoni,
        public readonly string $email,
    ) {
    }

    public function emriIPlote(): string
    {
        return $this->emri . ' ' . $this->mbiemri;
    }
}
