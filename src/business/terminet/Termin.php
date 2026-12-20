<?php
declare(strict_types=1);

namespace Klinika\Business\Terminet;

use DateTimeImmutable;
use Klinika\Business\Perbashket\GabimBiznesi;

/**
 * Takimi i caktuar mes një pacienti dhe një mjeku.
 * Klasa i zbaton kalimet e lejuara mes statuseve.
 */
final class Termin
{
    public function __construct(
        private ?int $id,
        private int $pacientId,
        private int $mjekId,
        private string $data,
        private string $oraFillimit,
        private int $kohezgjatja,
        private string $arsyeja,
        private StatusTermini $statusi,
    ) {
    }

    /** Krijon një termin të ri me statusin "i caktuar". */
    public static function iRi(
        int $pacientId,
        int $mjekId,
        string $data,
        string $oraFillimit,
        int $kohezgjatja,
        string $arsyeja,
    ): Termin {
        return new Termin(null, $pacientId, $mjekId, $data, $oraFillimit, $kohezgjatja, trim($arsyeja), StatusTermini::I_CAKTUAR);
    }

    public static function ngaRreshti(array $rreshti): Termin
    {
        return new Termin(
            (int) $rreshti['id'],
            (int) $rreshti['pacient_id'],
            (int) $rreshti['mjek_id'],
            $rreshti['data'],
            Ore::shkurto($rreshti['ora_fillimit']),
            (int) $rreshti['kohezgjatja'],
            $rreshti['arsyeja'],
            StatusTermini::from($rreshti['statusi']),
        );
    }

    public function siRresht(): array
    {
        return [
            'id' => $this->id,
            'pacient_id' => $this->pacientId,
            'mjek_id' => $this->mjekId,
            'data' => $this->data,
            'ora_fillimit' => $this->oraFillimit,
            'kohezgjatja' => $this->kohezgjatja,
            'arsyeja' => $this->arsyeja,
            'statusi' => $this->statusi->value,
        ];
    }

    // ---------- Leximi ----------

    public function id(): ?int
    {
        return $this->id;
    }

    public function vendosId(int $id): void
    {
        $this->id = $id;
    }

    public function pacientId(): int
    {
        return $this->pacientId;
    }

    public function mjekId(): int
    {
        return $this->mjekId;
    }

    public function data(): string
    {
        return $this->data;
    }

    public function oraFillimit(): string
    {
        return $this->oraFillimit;
    }

    public function oraMbarimit(): string
    {
        return Ore::ngaMinuta(Ore::neMinuta($this->oraFillimit) + $this->kohezgjatja);
    }

    public function kohezgjatja(): int
    {
        return $this->kohezgjatja;
    }

    public function arsyeja(): string
    {
        return $this->arsyeja;
    }

    public function statusi(): StatusTermini
    {
        return $this->statusi;
    }

    public function mbarimi(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->data . ' ' . $this->oraMbarimit());
    }

    /** A mbivendoset ky termin me intervalin e dhënë në të njëjtën ditë? */
    public function mbivendosetMe(string $ora, int $kohezgjatja): bool
    {
        $fillimi = Ore::neMinuta($ora);
        $imi = Ore::neMinuta($this->oraFillimit);
        return $fillimi < $imi + $this->kohezgjatja && $imi < $fillimi + $kohezgjatja;
    }

    // ---------- Kalimet mes gjendjeve ----------

    public function konfirmo(): void
    {
        $this->kerkoStatusin([StatusTermini::I_CAKTUAR], 'Vetëm termini i caktuar mund të konfirmohet.');
        $this->statusi = StatusTermini::I_KONFIRMUAR;
    }

    public function shtyj(string $data, string $oraFillimit): void
    {
        $this->kerkoStatusin(
            [StatusTermini::I_CAKTUAR, StatusTermini::I_KONFIRMUAR],
            'Vetëm termini i caktuar ose i konfirmuar mund të shtyhet.'
        );
        $this->data = $data;
        $this->oraFillimit = $oraFillimit;
        $this->statusi = StatusTermini::I_CAKTUAR;
    }

    public function anulo(): void
    {
        $this->kerkoStatusin(
            [StatusTermini::I_CAKTUAR, StatusTermini::I_KONFIRMUAR],
            'Vetëm termini i caktuar ose i konfirmuar mund të anulohet.'
        );
        $this->statusi = StatusTermini::I_ANULUAR;
    }

    public function kryej(): void
    {
        $this->kerkoStatusin([StatusTermini::I_KONFIRMUAR], 'Vetëm termini i konfirmuar mund të shënohet si i kryer.');
        $this->statusi = StatusTermini::I_KRYER;
    }

    public function mungo(DateTimeImmutable $tani): void
    {
        $this->kerkoStatusin([StatusTermini::I_KONFIRMUAR], 'Vetëm termini i konfirmuar mund të shënohet si i munguar.');
        if ($tani < $this->mbarimi()) {
            throw new GabimBiznesi('Termini nuk mund të shënohet si i munguar para se t\'i kalojë koha.');
        }
        $this->statusi = StatusTermini::I_MUNGUAR;
    }

    /** @param StatusTermini[] $teLejuarat */
    private function kerkoStatusin(array $teLejuarat, string $mesazhi): void
    {
        if (!in_array($this->statusi, $teLejuarat, true)) {
            throw new GabimBiznesi($mesazhi . ' Statusi tani: ' . $this->statusi->etiketa() . '.');
        }
    }
}
