<?php
declare(strict_types=1);

namespace Klinika\Presentation\Terminet;

use Klinika\Business\Perbashket\GabimBiznesi;
use Klinika\Business\Perbashket\SherbimiPacienteve;
use Klinika\Business\Terminet\DetajeTermini;
use Klinika\Business\Terminet\SherbimiTermineve;
use Klinika\Business\Terminet\StatusTermini;
use Klinika\Presentation\Perbashket\Pamje;

/** Faqja e modulit Terminet: orari ditor, caktimi dhe ndryshimi i statusit. */
final class FaqjaTermineve
{
    public function __construct(
        private SherbimiTermineve $terminet,
        private SherbimiPacienteve $pacientet,
    ) {
    }

    public function trajto(): void
    {
        $data = (string) ($_GET['data'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            $data = date('Y-m-d');
        }
        $mjekId = isset($_GET['mjek']) && $_GET['mjek'] !== '' ? (int) $_GET['mjek'] : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Pamje::kerkoCsrf();
            $this->trajtoVeprimin();
            Pamje::ridrejto('?faqja=terminet&data=' . urlencode($data) . '&mjek=' . ($mjekId ?? ''));
        }

        $mjeket = $this->terminet->listoMjeket();

        Pamje::fillo('Terminet');
        $this->shfaqFiltrin($data, $mjekId, $mjeket);

        // Forma dhe tabela shfaqen veçmas: një gabim te forma nuk e fsheh tabelën e termineve.
        if ($mjekId === null) {
            echo '<p class="shenim">Zgjidh një mjek për t\'i parë oraret e lira dhe për të caktuar termin.</p>';
        } elseif ($data < date('Y-m-d')) {
            echo '<p class="shenim">Kjo datë ka kaluar. Terminet e saj mund t\'i shohësh dhe t\'i përfundosh, por nuk mund të caktosh të reja.</p>';
        } else {
            try {
                $this->shfaqFormenECaktimit($data, $mjekId);
            } catch (GabimBiznesi $gabimi) {
                echo '<p class="mesazh gabim">' . Pamje::e($gabimi->getMessage()) . '</p>';
            }
        }

        try {
            $this->shfaqTabelen($this->terminet->listoPerDaten($data, $mjekId));
        } catch (GabimBiznesi $gabimi) {
            echo '<p class="mesazh gabim">' . Pamje::e($gabimi->getMessage()) . '</p>';
        }

        Pamje::mbaro();
    }

    private function trajtoVeprimin(): void
    {
        $id = (int) ($_POST['termin_id'] ?? 0);
        try {
            switch ($_POST['veprimi'] ?? '') {
                case 'cakto':
                    $termini = $this->terminet->caktoTermin(
                        (int) ($_POST['pacient_id'] ?? 0),
                        (int) ($_POST['mjek_id'] ?? 0),
                        (string) ($_POST['data'] ?? ''),
                        (string) ($_POST['ora'] ?? ''),
                        (string) ($_POST['arsyeja'] ?? ''),
                    );
                    Pamje::sukses('Termini u caktua për orën ' . $termini->oraFillimit() . '.');
                    break;
                case 'konfirmo':
                    $this->terminet->konfirmoTermin($id);
                    Pamje::sukses('Termini u konfirmua.');
                    break;
                case 'shtyj':
                    $termini = $this->terminet->shtyjTermin($id, (string) ($_POST['data_re'] ?? ''), (string) ($_POST['ora_re'] ?? ''));
                    Pamje::sukses('Termini u shty për ' . $termini->data() . ' në orën ' . $termini->oraFillimit() . '.');
                    break;
                case 'anulo':
                    $this->terminet->anuloTermin($id);
                    Pamje::sukses('Termini u anulua.');
                    break;
                case 'kryer':
                    $this->terminet->shenoSiTeKryer($id);
                    Pamje::sukses('Termini u krye. Fatura u krijua.');
                    break;
                case 'munguar':
                    $this->terminet->shenoSiTeMunguar($id);
                    Pamje::sukses('Termini u shënua si i munguar.');
                    break;
                default:
                    Pamje::gabim('Veprim i panjohur.');
            }
        } catch (GabimBiznesi $gabimi) {
            Pamje::gabim($gabimi->getMessage());
        }
    }

    private function shfaqFiltrin(string $data, ?int $mjekId, array $mjeket): void
    {
        echo '<form method="get" class="kartela rresht"><input type="hidden" name="faqja" value="terminet">';
        echo '<label>Data <input type="date" name="data" value="' . Pamje::e($data) . '"></label>';
        echo '<label>Mjeku <select name="mjek"><option value="">Të gjithë mjekët</option>';
        foreach ($mjeket as $mjeku) {
            $zgjedhur = $mjeku->id === $mjekId ? ' selected' : '';
            echo '<option value="' . $mjeku->id . '"' . $zgjedhur . '>'
                . Pamje::e($mjeku->emriIPlote() . ' – ' . $mjeku->specializimi->emri) . '</option>';
        }
        echo '</select></label><button>Shfaq</button></form>';
    }

    private function shfaqFormenECaktimit(string $data, int $mjekId): void
    {
        echo '<h2>Cakto termin</h2>';
        $teLirat = $this->terminet->gjejOraretELira($mjekId, $data);
        if ($teLirat === []) {
            echo '<p class="shenim">Mjeku nuk ka orare të lira në këtë datë.</p>';
            return;
        }

        echo '<form method="post" class="kartela rresht">' . Pamje::fushaCsrf();
        echo '<input type="hidden" name="veprimi" value="cakto">';
        echo '<input type="hidden" name="mjek_id" value="' . $mjekId . '">';
        echo '<input type="hidden" name="data" value="' . Pamje::e($data) . '">';
        echo '<label>Pacienti <select name="pacient_id" required><option value="">Zgjidh pacientin</option>';
        foreach ($this->pacientet->listo() as $pacienti) {
            echo '<option value="' . $pacienti->id . '">' . Pamje::e($pacienti->emriIPlote()) . '</option>';
        }
        echo '</select></label>';
        echo '<label>Ora e lirë <select name="ora" required>';
        foreach ($teLirat as $ora) {
            echo '<option>' . Pamje::e($ora) . '</option>';
        }
        echo '</select></label>';
        echo '<label>Arsyeja <input name="arsyeja" maxlength="255"></label>';
        echo '<button>Cakto terminin</button></form>';
    }

    /** @param DetajeTermini[] $terminet */
    private function shfaqTabelen(array $terminet): void
    {
        echo '<h2>Terminet e ditës</h2>';
        if ($terminet === []) {
            echo '<p class="shenim">Nuk ka termine për këtë datë.</p>';
            return;
        }

        echo '<table><thead><tr><th>Ora</th><th>Pacienti</th><th>Mjeku</th><th>Arsyeja</th><th>Statusi</th><th>Veprimet</th></tr></thead><tbody>';
        foreach ($terminet as $detajet) {
            $termini = $detajet->termini;
            echo '<tr><td>' . Pamje::e($termini->oraFillimit() . '–' . $termini->oraMbarimit()) . '</td>';
            echo '<td>' . Pamje::e($detajet->pacienti->emriIPlote()) . '</td>';
            echo '<td>' . Pamje::e($detajet->mjeku->emriIPlote()) . '</td>';
            echo '<td>' . Pamje::e($termini->arsyeja()) . '</td>';
            echo '<td><span class="status ' . Pamje::e($termini->statusi()->value) . '">' . Pamje::e($termini->statusi()->etiketa()) . '</span></td>';
            echo '<td class="veprimet">';
            $this->shfaqVeprimet((int) $termini->id(), $termini->statusi(), $termini->data());
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }

    private function shfaqVeprimet(int $terminId, StatusTermini $statusi, string $data): void
    {
        if ($statusi === StatusTermini::I_CAKTUAR) {
            $this->butoni($terminId, 'konfirmo', 'Konfirmo');
        }
        if ($statusi === StatusTermini::I_KONFIRMUAR) {
            $this->butoni($terminId, 'kryer', 'U krye');
            $this->butoni($terminId, 'munguar', 'Mungoi');
        }
        if ($statusi->eshteAktiv()) {
            $this->butoni($terminId, 'anulo', 'Anulo');
            echo '<form method="post" class="ne-rresht">' . Pamje::fushaCsrf();
            echo '<input type="hidden" name="veprimi" value="shtyj"><input type="hidden" name="termin_id" value="' . $terminId . '">';
            echo '<input type="date" name="data_re" value="' . Pamje::e($data) . '" required aria-label="Data e re">';
            echo '<input type="time" name="ora_re" step="1800" required aria-label="Ora e re">';
            echo '<button class="dytesor">Shtyj</button></form>';
        }
    }

    private function butoni(int $terminId, string $veprimi, string $teksti): void
    {
        echo '<form method="post" class="ne-rresht">' . Pamje::fushaCsrf();
        echo '<input type="hidden" name="veprimi" value="' . $veprimi . '"><input type="hidden" name="termin_id" value="' . $terminId . '">';
        echo '<button class="dytesor">' . Pamje::e($teksti) . '</button></form>';
    }
}
