<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

use DateTimeImmutable;
use Klinika\Business\Perbashket\GabimBiznesi;
use Klinika\Business\Perbashket\SherbimiPacienteve;
use Klinika\Data\Terminet\DepoMjekeve;
use Klinika\Data\Terminet\DepoTermineve;

/**
 * Ndërfaqja e modulit Terminet. Prezantimi dhe modulet e tjera e përdorin vetëm këtë klasë.
 * Në modelin Observer kjo klasë është subjekti.
 */
final class SherbimiTermineve
{
    /** @var VezhguesTermini[] */
    private array $vezhguesit = [];

    public function __construct(
        private DepoTermineve $depoTermineve,
        private DepoMjekeve $depoMjekeve,
        private SherbimiPacienteve $pacientet,
        private int $kohezgjatjaStandarde = 30,
    ) {
    }

    // ---------- Observer ----------

    public function regjistroVezhgues(VezhguesTermini $vezhguesi): void
    {
        $this->vezhguesit[] = $vezhguesi;
    }

    private function njoftoVezhguesit(Termin $termini): void
    {
        foreach ($this->vezhguesit as $vezhguesi) {
            $vezhguesi->terminiNdryshoi($termini, $termini->statusi());
        }
    }

    // ---------- Leximi ----------

    /** @return Mjek[] */
    public function listoMjeket(): array
    {
        return array_map(fn (array $rreshti) => Mjek::ngaRreshti($rreshti), $this->depoMjekeve->teGjithe());
    }

    public function merrTermin(int $terminId): DetajeTermini
    {
        $rreshti = $this->depoTermineve->gjejTePloteSipasId($terminId);
        if ($rreshti === null) {
            throw new GabimBiznesi('Termini nuk ekziston.');
        }
        return DetajeTermini::ngaRreshti($rreshti);
    }

    /** @return DetajeTermini[] */
    public function listoPerDaten(string $data, ?int $mjekId = null): array
    {
        $this->lexoDaten($data);
        return array_map(
            fn (array $rreshti) => DetajeTermini::ngaRreshti($rreshti),
            $this->depoTermineve->tePlotePerDaten($data, $mjekId)
        );
    }

    /**
     * Orët e lira të një mjeku për një datë.
     * @return string[] orët e fillimit në formën "HH:MM"
     */
    public function gjejOraretELira(int $mjekId, string $data): array
    {
        $this->kerkoMjekun($mjekId);
        $dita = $this->lexoDaten($data);
        $tani = $this->tani();
        if ($dita < $tani->setTime(0, 0)) {
            throw new GabimBiznesi('Data nuk mund të jetë në të kaluarën.');
        }

        $aktivet = $this->terminetAktive($mjekId, $data);
        $teLirat = [];
        foreach ($this->orariIDites($mjekId, $dita) as $orari) {
            foreach ($orari->oretEFillimit($this->kohezgjatjaStandarde) as $ora) {
                $kaKaluar = new DateTimeImmutable($data . ' ' . $ora) <= $tani;
                if (!$kaKaluar && !$this->kaMbivendosje($aktivet, $ora, $this->kohezgjatjaStandarde)) {
                    $teLirat[] = $ora;
                }
            }
        }
        return $teLirat;
    }

    // ---------- Ndryshimi i gjendjes ----------

    public function caktoTermin(int $pacientId, int $mjekId, string $data, string $ora, string $arsyeja): Termin
    {
        $this->pacientet->gjejPacientin($pacientId);
        $this->kerkoMjekun($mjekId);
        $ora = Ore::ngaMinuta(Ore::neMinuta($ora));

        $termini = Termin::iRi($pacientId, $mjekId, $data, $ora, $this->kohezgjatjaStandarde, $arsyeja);

        return $this->depoTermineve->neTransaksion(function () use ($termini): Termin {
            // Bllokimi i mjekut i rendit caktimet e njëkohshme njërin pas tjetrit.
            $this->depoMjekeve->blloko($termini->mjekId());
            $this->kerkoOrarTeLire($termini->mjekId(), $termini->data(), $termini->oraFillimit(), $termini->kohezgjatja(), null);
            $termini->vendosId($this->depoTermineve->shto($termini->siRresht()));
            return $termini;
        });
    }

    public function konfirmoTermin(int $terminId): Termin
    {
        return $this->ndryshoStatusin($terminId, fn (Termin $termini) => $termini->konfirmo());
    }

    public function anuloTermin(int $terminId): Termin
    {
        return $this->ndryshoStatusin($terminId, fn (Termin $termini) => $termini->anulo());
    }

    public function shenoSiTeKryer(int $terminId): Termin
    {
        return $this->ndryshoStatusin($terminId, fn (Termin $termini) => $termini->kryej());
    }

    public function shenoSiTeMunguar(int $terminId): Termin
    {
        return $this->ndryshoStatusin($terminId, fn (Termin $termini) => $termini->mungo($this->tani()));
    }

    public function shtyjTermin(int $terminId, string $data, string $ora): Termin
    {
        $ora = Ore::ngaMinuta(Ore::neMinuta($ora));

        return $this->depoTermineve->neTransaksion(function () use ($terminId, $data, $ora): Termin {
            $termini = $this->gjejTerminin($terminId);
            $this->depoMjekeve->blloko($termini->mjekId());
            $termini = $this->gjejTerminin($terminId);
            $this->kerkoOrarTeLire($termini->mjekId(), $data, $ora, $termini->kohezgjatja(), $termini->id());
            $termini->shtyj($data, $ora);
            $this->depoTermineve->perditeso($termini->siRresht());
            return $termini;
        });
    }

    // ---------- Ndihmëse ----------

    /** E zbaton një kalim gjendjeje, e ruan dhe pastaj i njofton vëzhguesit. */
    private function ndryshoStatusin(int $terminId, callable $kalimi): Termin
    {
        $termini = $this->depoTermineve->neTransaksion(function () use ($terminId, $kalimi): Termin {
            $termini = $this->gjejTerminin($terminId);
            $this->depoMjekeve->blloko($termini->mjekId());
            $termini = $this->gjejTerminin($terminId);
            $kalimi($termini);
            $this->depoTermineve->perditeso($termini->siRresht());
            return $termini;
        });

        $this->njoftoVezhguesit($termini);
        return $termini;
    }

    /** Para-kushti i caktimit dhe i shtyrjes: data e ardhshme, brenda orarit, pa mbivendosje. */
    private function kerkoOrarTeLire(int $mjekId, string $data, string $ora, int $kohezgjatja, ?int $perjashtoId): void
    {
        $dita = $this->lexoDaten($data);
        if (new DateTimeImmutable($data . ' ' . $ora) <= $this->tani()) {
            throw new GabimBiznesi('Termini nuk mund të caktohet në të kaluarën.');
        }

        $brendaOrarit = false;
        foreach ($this->orariIDites($mjekId, $dita) as $orari) {
            if ($orari->perfshin($ora, $kohezgjatja)) {
                $brendaOrarit = true;
                break;
            }
        }
        if (!$brendaOrarit) {
            throw new GabimBiznesi('Ora e zgjedhur është jashtë orarit të punës së mjekut.');
        }

        $aktivet = array_filter(
            $this->terminetAktive($mjekId, $data),
            fn (Termin $tjetri) => $tjetri->id() !== $perjashtoId
        );
        if ($this->kaMbivendosje($aktivet, $ora, $kohezgjatja)) {
            throw new GabimBiznesi('Orari sapo u zu. Zgjidh një orë tjetër.');
        }
    }

    /** @param Termin[] $terminet */
    private function kaMbivendosje(array $terminet, string $ora, int $kohezgjatja): bool
    {
        foreach ($terminet as $termini) {
            if ($termini->mbivendosetMe($ora, $kohezgjatja)) {
                return true;
            }
        }
        return false;
    }

    /** @return Termin[] */
    private function terminetAktive(int $mjekId, string $data): array
    {
        return array_map(
            fn (array $rreshti) => Termin::ngaRreshti($rreshti),
            $this->depoTermineve->perMjekunDheDaten($mjekId, $data, StatusTermini::vleratAktive())
        );
    }

    /** @return OrarPune[] */
    private function orariIDites(int $mjekId, DateTimeImmutable $dita): array
    {
        return array_map(
            fn (array $rreshti) => OrarPune::ngaRreshti($rreshti),
            $this->depoMjekeve->orariPerDiten($mjekId, (int) $dita->format('N'))
        );
    }

    private function gjejTerminin(int $terminId): Termin
    {
        $rreshti = $this->depoTermineve->gjejSipasId($terminId);
        if ($rreshti === null) {
            throw new GabimBiznesi('Termini nuk ekziston.');
        }
        return Termin::ngaRreshti($rreshti);
    }

    private function kerkoMjekun(int $mjekId): void
    {
        if ($this->depoMjekeve->gjejSipasId($mjekId) === null) {
            throw new GabimBiznesi('Mjeku nuk ekziston.');
        }
    }

    private function lexoDaten(string $data): DateTimeImmutable
    {
        $dita = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        if ($dita === false || $dita->format('Y-m-d') !== $data) {
            throw new GabimBiznesi('Data nuk është e vlefshme.');
        }
        return $dita;
    }

    private function tani(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
