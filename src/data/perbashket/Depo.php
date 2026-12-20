<?php
declare(strict_types=1);

namespace Klinika\Data\Perbashket;

use PDOStatement;

/**
 * Klasa bazë për të gjitha depot (repository).
 * Depot kthejnë vetëm rreshta të thjeshtë (vargje asociative).
 * Nuk i njohin klasat e shtresës së biznesit.
 */
abstract class Depo
{
    public function __construct(protected LidhjaDb $lidhja)
    {
    }

    public function neTransaksion(callable $pune): mixed
    {
        return $this->lidhja->neTransaksion($pune);
    }

    protected function ekzekuto(string $sql, array $parametrat = []): PDOStatement
    {
        $pyetja = $this->lidhja->pdo()->prepare($sql);
        $pyetja->execute($parametrat);
        return $pyetja;
    }

    protected function rreshtat(string $sql, array $parametrat = []): array
    {
        return $this->ekzekuto($sql, $parametrat)->fetchAll();
    }

    protected function rreshti(string $sql, array $parametrat = []): ?array
    {
        $rreshti = $this->ekzekuto($sql, $parametrat)->fetch();
        return $rreshti === false ? null : $rreshti;
    }

    protected function idEFundit(): int
    {
        return (int) $this->lidhja->pdo()->lastInsertId();
    }
}
