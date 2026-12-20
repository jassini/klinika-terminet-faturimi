<?php
declare(strict_types=1);

namespace Klinika\Data\Perbashket;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Lidhja me bazën e të dhënave.
 * Modeli i projektimit: Singleton. I gjithë sistemi e përdor një lidhje të vetme,
 * që transaksionet t'i përfshijnë të gjitha depot.
 */
final class LidhjaDb
{
    private static ?LidhjaDb $instanca = null;
    private static ?array $konfigurimi = null;
    private PDO $pdo;

    private function __construct(array $konfigurimi)
    {
        $this->pdo = new PDO(
            $konfigurimi['dsn'],
            $konfigurimi['perdoruesi'],
            $konfigurimi['fjalekalimi'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    /** Thirret një herë në nisje të aplikacionit. */
    public static function konfiguro(array $konfigurimi): void
    {
        self::$konfigurimi = $konfigurimi;
        self::$instanca = null;
    }

    public static function instanca(): LidhjaDb
    {
        if (self::$instanca === null) {
            if (self::$konfigurimi === null) {
                throw new RuntimeException('Lidhja me bazën nuk është konfiguruar.');
            }
            self::$instanca = new LidhjaDb(self::$konfigurimi);
        }
        return self::$instanca;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * E ekzekuton punën brenda një transaksioni.
     * Nëse një transaksion është tashmë i hapur, puna bëhet pjesë e tij.
     */
    public function neTransaksion(callable $pune): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $pune();
        }
        $this->pdo->beginTransaction();
        try {
            $rezultati = $pune();
            $this->pdo->commit();
            return $rezultati;
        } catch (Throwable $gabimi) {
            $this->pdo->rollBack();
            throw $gabimi;
        }
    }
}
