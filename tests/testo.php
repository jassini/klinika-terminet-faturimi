<?php
declare(strict_types=1);

// Teste të rregullave të biznesit. Nuk kërkojnë bazë të dhënash.
// Ekzekutimi:  php tests/testo.php

use Klinika\Business\Faturimi\CmimiMeSigurim;
use Klinika\Business\Faturimi\CmimiMeZbritje;
use Klinika\Business\Faturimi\CmimiStandard;
use Klinika\Business\Faturimi\FabrikaStrategjive;
use Klinika\Business\Faturimi\Fature;
use Klinika\Business\Faturimi\Sherbim;
use Klinika\Business\Faturimi\StatusFature;
use Klinika\Business\Perbashket\GabimBiznesi;
use Klinika\Business\Terminet\OrarPune;
use Klinika\Business\Terminet\StatusTermini;
use Klinika\Business\Terminet\Termin;

require __DIR__ . '/../src/autoload.php';

$kaluan = 0;
$deshtuan = 0;

function prit(bool $kushti, string $pershkrimi): void
{
    global $kaluan, $deshtuan;
    if ($kushti) {
        $kaluan++;
        echo "  ok   $pershkrimi\n";
    } else {
        $deshtuan++;
        echo "  JO   $pershkrimi\n";
    }
}

function pritGabim(callable $veprimi, string $pershkrimi): void
{
    try {
        $veprimi();
        prit(false, $pershkrimi);
    } catch (GabimBiznesi) {
        prit(true, $pershkrimi);
    }
}

echo "Moduli Terminet\n";

$termini = Termin::iRi(1, 1, '2030-01-07', '09:00', 30, 'Kontroll');
prit($termini->statusi() === StatusTermini::I_CAKTUAR, 'termini i ri është i caktuar');
prit($termini->oraMbarimit() === '09:30', 'ora e mbarimit llogaritet nga kohëzgjatja');
prit($termini->mbivendosetMe('09:15', 30), 'mbivendoset me 09:15');
prit(!$termini->mbivendosetMe('09:30', 30), 'nuk mbivendoset me 09:30');
prit(!$termini->mbivendosetMe('08:30', 30), 'nuk mbivendoset me 08:30');
pritGabim(fn () => $termini->kryej(), 'termini i caktuar nuk mund të kryhet pa u konfirmuar');

$termini->konfirmo();
prit($termini->statusi() === StatusTermini::I_KONFIRMUAR, 'i caktuar -> i konfirmuar');
pritGabim(fn () => $termini->konfirmo(), 'termini i konfirmuar nuk konfirmohet sërish');
pritGabim(fn () => $termini->mungo(new DateTimeImmutable('2030-01-07 09:10')), 'nuk shënohet i munguar para se t\'i kalojë koha');

$termini->shtyj('2030-01-08', '10:00');
prit($termini->statusi() === StatusTermini::I_CAKTUAR && $termini->data() === '2030-01-08', 'shtyrja e kthen në i caktuar me datën e re');

$termini->konfirmo();
$termini->kryej();
prit($termini->statusi() === StatusTermini::I_KRYER, 'i konfirmuar -> i kryer');
pritGabim(fn () => $termini->anulo(), 'termini i kryer nuk mund të anulohet');

$munguar = Termin::iRi(1, 1, '2030-01-07', '09:00', 30, '');
$munguar->konfirmo();
$munguar->mungo(new DateTimeImmutable('2030-01-07 09:30'));
prit($munguar->statusi() === StatusTermini::I_MUNGUAR, 'i konfirmuar -> i munguar pasi kalon koha');

$orari = new OrarPune(1, '08:00', '10:00');
prit($orari->oretEFillimit(30) === ['08:00', '08:30', '09:00', '09:30'], 'orari ndahet në intervale 30-minutëshe');
prit($orari->perfshin('09:30', 30) && !$orari->perfshin('09:45', 30), 'termini duhet të bjerë i tëri brenda orarit');

echo "\nModuli Faturimi\n";

$kontroll = new Sherbim(1, 2, 'Kontroll kardiologjik', 30.00, 30, true);
$ekg = new Sherbim(2, 2, 'EKG', 20.00, 20, false);

prit((new CmimiStandard())->zbritja(30.0, 2) === 0.0, 'strategjia standard: pa zbritje');
prit((new CmimiMeSigurim())->zbritja(30.0, 2) === 24.0, 'strategjia me sigurim: 40% zbritje');
prit((new CmimiMeZbritje())->zbritja(30.0, 2) === 6.0, 'strategjia me zbritje: 10% zbritje');
prit(FabrikaStrategjive::krijo('me_sigurim') instanceof CmimiMeSigurim, 'fabrika e krijon strategjinë sipas kodit');
pritGabim(fn () => FabrikaStrategjive::krijo('nuk_ekziston'), 'fabrika e refuzon kodin e panjohur');

$fatura = Fature::eRe('F-2030-00001', 1, 1, '2030-01-08', $kontroll, new CmimiStandard());
prit($fatura->statusi() === StatusFature::E_HAPUR && $fatura->totali() === 30.0, 'fatura e re: e hapur, me shërbimin bazë');
pritGabim(fn () => $fatura->hiqZe(999), 'zëri i vetëm nuk mund të hiqet');

$fatura->shtoZe($ekg, 2, FabrikaStrategjive::krijo($fatura->llojiCmimit()));
prit($fatura->totali() === 70.0, 'totali = shuma e zërave (30 + 2 x 20)');
pritGabim(fn () => $fatura->shtoZe($ekg, 0, new CmimiStandard()), 'sasia 0 refuzohet');

$fatura->ndryshoLlojinECmimit(new CmimiMeSigurim());
prit($fatura->totali() === 42.0, 'ndryshimi i llojit të çmimit e llogarit totalin sërish (70 - 40%)');

$shumaEZerave = array_sum(array_map(fn ($zeri) => $zeri->nentotali(), $fatura->zerat()));
prit(abs($fatura->totali() - $shumaEZerave) < 0.001, 'totali është i barabartë me shumën e nëntotaleve');

pritGabim(fn () => $fatura->regjistroPagese(50.0, 'kartele', '2030-01-08 10:00:00'), 'pagesa mbi mbetjen refuzohet');
pritGabim(fn () => $fatura->regjistroPagese(0.0, 'kartele', '2030-01-08 10:00:00'), 'pagesa 0 refuzohet');
pritGabim(fn () => $fatura->regjistroPagese(10.0, 'bitcoin', '2030-01-08 10:00:00'), 'mënyra e panjohur e pagesës refuzohet');

$fatura->regjistroPagese(20.0, 'para_ne_dore', '2030-01-08 10:00:00');
prit($fatura->statusi() === StatusFature::PJESERISHT_E_PAGUAR && $fatura->mbetja() === 22.0, 'pagesë e pjesshme -> pjesërisht e paguar');
pritGabim(fn () => $fatura->shtoZe($ekg, 1, new CmimiStandard()), 'zërat nuk ndryshohen pas pagesës së parë');

$fatura->regjistroPagese(22.0, 'kartele', '2030-01-08 11:00:00');
prit($fatura->statusi() === StatusFature::E_PAGUAR && $fatura->mbetja() === 0.0, 'pagesë e plotë -> e paguar');
pritGabim(fn () => $fatura->anulo(), 'fatura e paguar nuk mund të anulohet');

$dyta = Fature::eRe('F-2030-00002', 2, 1, '2030-01-08', $kontroll, new CmimiStandard());
$dyta->regjistroPagese(10.0, 'kartele', '2030-01-08 10:00:00');
prit($dyta->anulo() === 10.0 && $dyta->statusi() === StatusFature::E_ANULUAR, 'anulimi e kthen shumën për rimbursim');

echo "\nKaluan: $kaluan, dështuan: $deshtuan\n";
exit($deshtuan === 0 ? 0 : 1);
