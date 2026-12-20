<?php
declare(strict_types=1);

// Pika e vetme e hyrjes. E nis aplikacionin dhe e zgjedh faqen sipas parametrit "faqja".

use Klinika\Aplikacioni;
use Klinika\Presentation\Faturimi\FaqjaFaturave;
use Klinika\Presentation\Perbashket\FaqjaKycjes;
use Klinika\Presentation\Perbashket\FaqjaPacienteve;
use Klinika\Presentation\Perbashket\Pamje;
use Klinika\Presentation\Terminet\FaqjaTermineve;

require __DIR__ . '/../src/autoload.php';

date_default_timezone_set('Europe/Belgrade');
session_start();

$shtegu = __DIR__ . '/../config/config.php';
$konfigurimi = require (is_file($shtegu) ? $shtegu : __DIR__ . '/../config/config.example.php');

try {
    $aplikacioni = Aplikacioni::nis($konfigurimi);
} catch (PDOException $gabimi) {
    http_response_code(500);
    exit('Lidhja me bazën e të dhënave dështoi. Kontrollo config/config.php dhe a është MySQL i ndezur.');
}

$faqja = (string) ($_GET['faqja'] ?? 'terminet');

if ($faqja !== 'kycja' && Pamje::perdoruesi() === null) {
    Pamje::ridrejto('?faqja=kycja');
}

match ($faqja) {
    'kycja' => (new FaqjaKycjes($aplikacioni->autentifikimi))->trajto(),
    'pacientet' => (new FaqjaPacienteve($aplikacioni->pacientet))->trajto(),
    'faturat' => (new FaqjaFaturave($aplikacioni->faturimi))->trajto(),
    default => (new FaqjaTermineve($aplikacioni->terminet, $aplikacioni->pacientet))->trajto(),
};
