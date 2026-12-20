<?php
declare(strict_types=1);

namespace Klinika\Business\Faturimi;

use DateTimeImmutable;
use Klinika\Business\Perbashket\GabimBiznesi;
use Klinika\Business\Terminet\SherbimiTermineve;
use Klinika\Business\Terminet\StatusTermini;
use Klinika\Business\Terminet\Termin;
use Klinika\Business\Terminet\VezhguesTermini;
use Klinika\Data\Faturimi\DepoFaturave;
use Klinika\Data\Faturimi\DepoSherbimeve;

/**
 * Ndërfaqja e modulit Faturimi. Prezantimi e përdor vetëm këtë klasë.
 * Në modelin Observer kjo klasë është vëzhguesi: dëgjon kur një termin kryhet dhe e krijon faturën.
 */
final class SherbimiFaturimit implements VezhguesTermini
{
    public function __construct(
        private DepoFaturave $depoFaturave,
        private DepoSherbimeve $depoSherbimeve,
        private SherbimiTermineve $terminet,
    ) {
    }

    // ---------- Observer ----------

    public function terminiNdryshoi(Termin $termini, StatusTermini $statusiIRi): void
    {
        if ($statusiIRi === StatusTermini::I_KRYER) {
            $this->krijoFaturePerTermin((int) $termini->id());
        }
    }

    // ---------- Leximi ----------

    /** @return Fature[] */
    public function listoFaturat(): array
    {
        return array_map(fn (array $teresia) => Fature::ngaTeresia($teresia), $this->depoFaturave->teGjitha());
    }

    /** @return Sherbim[] */
    public function listoSherbimet(): array
    {
        return array_map(fn (array $rreshti) => Sherbim::ngaRreshti($rreshti), $this->depoSherbimeve->teGjitha());
    }

    /** @return StrategjiCmimi[] */
    public function listoLlojetECmimit(): array
    {
        return FabrikaStrategjive::teGjitha();
    }

    public function merrFaturen(int $faturaId): Fature
    {
        $teresia = $this->depoFaturave->gjejSipasId($faturaId);
        if ($teresia === null) {
            throw new GabimBiznesi('Fatura nuk ekziston.');
        }
        return Fature::ngaTeresia($teresia);
    }

    /** Shuma e mbetjeve të të gjitha faturave të papaguara të pacientit. */
    public function borxhiIPacientit(int $pacientId): float
    {
        $borxhi = 0.0;
        foreach ($this->depoFaturave->perPacientin($pacientId, StatusFature::vleratMeBorxh()) as $teresia) {
            $borxhi += Fature::ngaTeresia($teresia)->mbetja();
        }
        return round($borxhi, 2);
    }

    // ---------- Ndryshimi i gjendjes ----------

    public function krijoFaturePerTermin(int $terminId): Fature
    {
        $detajet = $this->terminet->merrTermin($terminId);
        if ($detajet->termini->statusi() !== StatusTermini::I_KRYER) {
            throw new GabimBiznesi('Fatura krijohet vetëm për termin të kryer.');
        }

        $rreshtiBaze = $this->depoSherbimeve->bazePerSpecializimin($detajet->mjeku->specializimi->id);
        if ($rreshtiBaze === null) {
            throw new GabimBiznesi('Specializimi i mjekut nuk ka shërbim bazë në katalog.');
        }
        $sherbimiBaze = Sherbim::ngaRreshti($rreshtiBaze);

        $strategjia = FabrikaStrategjive::krijo($detajet->pacienti->kaSigurim ? 'me_sigurim' : 'standard');
        $sot = new DateTimeImmutable();

        $id = $this->depoFaturave->neTransaksion(function () use ($terminId, $detajet, $sherbimiBaze, $strategjia, $sot): int {
            $rendori = $this->depoFaturave->numriRendorIRadhes((int) $sot->format('Y'));
            if ($this->depoFaturave->ekzistonPerTerminin($terminId)) {
                throw new GabimBiznesi('Ky termin e ka tashmë faturën.');
            }
            $fatura = Fature::eRe(
                sprintf('F-%s-%05d', $sot->format('Y'), $rendori),
                $terminId,
                (int) $detajet->pacienti->id,
                $sot->format('Y-m-d'),
                $sherbimiBaze,
                $strategjia,
            );
            return $this->depoFaturave->ruaj($fatura->siRresht(), $fatura->zeratSiRreshta(), $fatura->pagesatSiRreshta());
        });

        return $this->merrFaturen($id);
    }

    public function shtoZe(int $faturaId, int $sherbimId, int $sasia): Fature
    {
        $rreshti = $this->depoSherbimeve->gjejSipasId($sherbimId);
        if ($rreshti === null) {
            throw new GabimBiznesi('Shërbimi nuk ekziston.');
        }
        $sherbimi = Sherbim::ngaRreshti($rreshti);

        return $this->ndrysho($faturaId, function (Fature $fatura) use ($sherbimi, $sasia): void {
            $fatura->shtoZe($sherbimi, $sasia, FabrikaStrategjive::krijo($fatura->llojiCmimit()));
        });
    }

    public function hiqZe(int $faturaId, int $zeId): Fature
    {
        return $this->ndrysho($faturaId, fn (Fature $fatura) => $fatura->hiqZe($zeId));
    }

    public function ndryshoLlojinECmimit(int $faturaId, string $lloji): Fature
    {
        $strategjia = FabrikaStrategjive::krijo($lloji);
        return $this->ndrysho($faturaId, fn (Fature $fatura) => $fatura->ndryshoLlojinECmimit($strategjia));
    }

    public function regjistroPagese(int $faturaId, float $shuma, string $menyra): Fature
    {
        $tani = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        return $this->ndrysho($faturaId, fn (Fature $fatura) => $fatura->regjistroPagese($shuma, $menyra, $tani));
    }

    /** E anulon faturën dhe e kthen shumën për rimbursim. */
    public function anuloFature(int $faturaId): float
    {
        $rimbursimi = 0.0;
        $this->ndrysho($faturaId, function (Fature $fatura) use (&$rimbursimi): void {
            $rimbursimi = $fatura->anulo();
        });
        return $rimbursimi;
    }

    /** E ngarkon faturën, e zbaton ndryshimin dhe e ruan, të gjitha brenda një transaksioni. */
    private function ndrysho(int $faturaId, callable $ndryshimi): Fature
    {
        $this->depoFaturave->neTransaksion(function () use ($faturaId, $ndryshimi): void {
            $this->depoFaturave->blloko($faturaId);
            $fatura = $this->merrFaturen($faturaId);
            $ndryshimi($fatura);
            $this->depoFaturave->ruaj($fatura->siRresht(), $fatura->zeratSiRreshta(), $fatura->pagesatSiRreshta());
        });
        return $this->merrFaturen($faturaId);
    }
}
