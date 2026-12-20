<?php
declare(strict_types=1);

namespace Klinika\Presentation\Perbashket;

use Klinika\Business\Perbashket\Perdorues;

/** Pjesët e përbashkëta të faqeve: koka, fundi, mesazhet, mbrojtja e formave dhe sesioni. */
final class Pamje
{
    /** E siguron tekstin para se të shfaqet në HTML. */
    public static function e(string|int|float|null $teksti): string
    {
        return htmlspecialchars((string) $teksti, ENT_QUOTES, 'UTF-8');
    }

    public static function euro(float $shuma): string
    {
        return number_format($shuma, 2, ',', '.') . ' €';
    }

    public static function fillo(string $titulli): void
    {
        $perdoruesi = self::perdoruesi();
        echo '<!DOCTYPE html><html lang="sq"><head><meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . self::e($titulli) . ' – Klinika</title>';
        echo '<link rel="stylesheet" href="css/style.css"></head><body>';
        echo '<header><strong>Klinika</strong>';
        if ($perdoruesi !== null) {
            echo '<nav>';
            echo '<a href="?faqja=terminet">Terminet</a>';
            echo '<a href="?faqja=faturat">Faturat</a>';
            echo '<a href="?faqja=pacientet">Pacientët</a>';
            echo '</nav>';
            echo '<form method="post" action="?faqja=kycja" class="dalja">' . self::fushaCsrf();
            echo '<input type="hidden" name="veprimi" value="dil">';
            echo '<span>' . self::e($perdoruesi['emri']) . '</span> <button>Dil</button></form>';
        }
        echo '</header><main><h1>' . self::e($titulli) . '</h1>';

        foreach ($_SESSION['mesazhet'] ?? [] as [$lloji, $teksti]) {
            echo '<p class="mesazh ' . self::e($lloji) . '">' . self::e($teksti) . '</p>';
        }
        unset($_SESSION['mesazhet']);
    }

    public static function mbaro(): void
    {
        echo '</main></body></html>';
    }

    // ---------- Mesazhet ----------

    public static function sukses(string $teksti): void
    {
        $_SESSION['mesazhet'][] = ['sukses', $teksti];
    }

    public static function gabim(string $teksti): void
    {
        $_SESSION['mesazhet'][] = ['gabim', $teksti];
    }

    public static function ridrejto(string $adresa): never
    {
        header('Location: ' . $adresa);
        exit;
    }

    // ---------- Mbrojtja e formave (CSRF) ----------

    public static function fushaCsrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
    }

    public static function kerkoCsrf(): void
    {
        $derguar = $_POST['csrf'] ?? '';
        if (!is_string($derguar) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $derguar)) {
            http_response_code(400);
            exit('Kërkesë e pavlefshme. Kthehu dhe provo sërish.');
        }
    }

    // ---------- Sesioni i përdoruesit ----------

    public static function kyc(Perdorues $perdoruesi): void
    {
        session_regenerate_id(true);
        $_SESSION['perdoruesi'] = ['id' => $perdoruesi->id, 'emri' => $perdoruesi->emriPerdoruesit, 'roli' => $perdoruesi->roli];
    }

    public static function ckyc(): void
    {
        unset($_SESSION['perdoruesi']);
        session_regenerate_id(true);
    }

    public static function perdoruesi(): ?array
    {
        return $_SESSION['perdoruesi'] ?? null;
    }
}
