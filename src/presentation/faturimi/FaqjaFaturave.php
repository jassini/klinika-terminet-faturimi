<?php
declare(strict_types=1);

namespace Klinika\Presentation\Faturimi;

use Klinika\Business\Faturimi\Fature;
use Klinika\Business\Faturimi\Pagese;
use Klinika\Business\Faturimi\SherbimiFaturimit;
use Klinika\Business\Faturimi\StatusFature;
use Klinika\Business\Perbashket\GabimBiznesi;
use Klinika\Presentation\Perbashket\Pamje;

/** Faqja e modulit Faturimi: lista e faturave, zërat, lloji i çmimit, pagesat dhe anulimi. */
final class FaqjaFaturave
{
    public function __construct(private SherbimiFaturimit $faturimi)
    {
    }

    public function trajto(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null) {
            Pamje::kerkoCsrf();
            $this->trajtoVeprimin($id);
            Pamje::ridrejto('?faqja=faturat&id=' . $id);
        }

        if ($id === null) {
            $this->shfaqListen();
            return;
        }

        try {
            $fatura = $this->faturimi->merrFaturen($id);
        } catch (GabimBiznesi $gabimi) {
            Pamje::gabim($gabimi->getMessage());
            Pamje::ridrejto('?faqja=faturat');
        }
        $this->shfaqFaturen($fatura);
    }

    private function trajtoVeprimin(int $id): void
    {
        try {
            switch ($_POST['veprimi'] ?? '') {
                case 'shto_ze':
                    $this->faturimi->shtoZe($id, (int) ($_POST['sherbim_id'] ?? 0), (int) ($_POST['sasia'] ?? 0));
                    Pamje::sukses('Zëri u shtua.');
                    break;
                case 'hiq_ze':
                    $this->faturimi->hiqZe($id, (int) ($_POST['ze_id'] ?? 0));
                    Pamje::sukses('Zëri u hoq.');
                    break;
                case 'lloji':
                    $this->faturimi->ndryshoLlojinECmimit($id, (string) ($_POST['lloji'] ?? ''));
                    Pamje::sukses('Lloji i çmimit u ndryshua dhe totali u llogarit sërish.');
                    break;
                case 'pagese':
                    $shuma = (float) str_replace(',', '.', (string) ($_POST['shuma'] ?? '0'));
                    $fatura = $this->faturimi->regjistroPagese($id, $shuma, (string) ($_POST['menyra'] ?? ''));
                    Pamje::sukses('Pagesa u regjistrua. Statusi: ' . $fatura->statusi()->etiketa() . '.');
                    break;
                case 'anulo':
                    $rimbursimi = $this->faturimi->anuloFature($id);
                    Pamje::sukses('Fatura u anulua. Për rimbursim: ' . Pamje::euro($rimbursimi) . '.');
                    break;
                default:
                    Pamje::gabim('Veprim i panjohur.');
            }
        } catch (GabimBiznesi $gabimi) {
            Pamje::gabim($gabimi->getMessage());
        }
    }

    private function shfaqListen(): void
    {
        Pamje::fillo('Faturat');
        $faturat = $this->faturimi->listoFaturat();
        if ($faturat === []) {
            echo '<p class="shenim">Ende nuk ka fatura. Fatura krijohet vetë kur një termin shënohet si i kryer.</p>';
            Pamje::mbaro();
            return;
        }

        echo '<table><thead><tr><th>Numri</th><th>Data</th><th>Pacienti</th><th class="djathtas">Totali</th><th class="djathtas">Mbetja</th><th>Statusi</th></tr></thead><tbody>';
        foreach ($faturat as $fatura) {
            echo '<tr><td><a href="?faqja=faturat&amp;id=' . $fatura->id() . '">' . Pamje::e($fatura->numri()) . '</a></td>';
            echo '<td>' . Pamje::e($fatura->dataLeshimit()) . '</td>';
            echo '<td>' . Pamje::e($fatura->emriPacientit()) . '</td>';
            echo '<td class="djathtas">' . Pamje::euro($fatura->totali()) . '</td>';
            echo '<td class="djathtas">' . Pamje::euro($this->mbetjaPerShfaqje($fatura)) . '</td>';
            echo '<td>' . $this->etiketaEStatusit($fatura) . '</td></tr>';
        }
        echo '</tbody></table>';
        Pamje::mbaro();
    }

    private function shfaqFaturen(Fature $fatura): void
    {
        $eHapur = $fatura->statusi() === StatusFature::E_HAPUR;
        $pranonPagesa = $eHapur || $fatura->statusi() === StatusFature::PJESERISHT_E_PAGUAR;
        $adresa = '?faqja=faturat&amp;id=' . $fatura->id();

        Pamje::fillo('Fatura ' . $fatura->numri());
        echo '<p><a href="?faqja=faturat">← Të gjitha faturat</a></p>';

        echo '<dl class="kartela te-dhenat">';
        echo '<dt>Pacienti</dt><dd>' . Pamje::e($fatura->emriPacientit()) . '</dd>';
        echo '<dt>Data e lëshimit</dt><dd>' . Pamje::e($fatura->dataLeshimit()) . '</dd>';
        echo '<dt>Statusi</dt><dd>' . $this->etiketaEStatusit($fatura) . '</dd>';
        echo '<dt>Borxhi i pacientit në të gjitha faturat</dt><dd>' . Pamje::euro($this->faturimi->borxhiIPacientit($fatura->pacientId())) . '</dd>';
        echo '</dl>';

        // Zërat
        echo '<h2>Zërat</h2><table><thead><tr><th>Shërbimi</th><th class="djathtas">Sasia</th><th class="djathtas">Çmimi</th><th class="djathtas">Zbritja</th><th class="djathtas">Nëntotali</th><th></th></tr></thead><tbody>';
        foreach ($fatura->zerat() as $zeri) {
            echo '<tr><td>' . Pamje::e($zeri->emriSherbimit) . '</td>';
            echo '<td class="djathtas">' . $zeri->sasia . '</td>';
            echo '<td class="djathtas">' . Pamje::euro($zeri->cmimiNjesi) . '</td>';
            echo '<td class="djathtas">' . Pamje::euro($zeri->zbritja()) . '</td>';
            echo '<td class="djathtas">' . Pamje::euro($zeri->nentotali()) . '</td><td>';
            if ($eHapur && count($fatura->zerat()) > 1) {
                echo '<form method="post" action="' . $adresa . '" class="ne-rresht">' . Pamje::fushaCsrf();
                echo '<input type="hidden" name="veprimi" value="hiq_ze"><input type="hidden" name="ze_id" value="' . $zeri->id . '">';
                echo '<button class="dytesor">Hiq</button></form>';
            }
            echo '</td></tr>';
        }
        echo '</tbody><tfoot>';
        echo '<tr><th colspan="4" class="djathtas">Totali</th><th class="djathtas">' . Pamje::euro($fatura->totali()) . '</th><th></th></tr>';
        echo '<tr><td colspan="4" class="djathtas">E paguar</td><td class="djathtas">' . Pamje::euro($fatura->ePaguara()) . '</td><td></td></tr>';
        echo '<tr><th colspan="4" class="djathtas">Mbetja</th><th class="djathtas">' . Pamje::euro($this->mbetjaPerShfaqje($fatura)) . '</th><th></th></tr>';
        echo '</tfoot></table>';

        if ($eHapur) {
            echo '<div class="dy-kolona">';
            echo '<form method="post" action="' . $adresa . '" class="kartela rresht">' . Pamje::fushaCsrf();
            echo '<input type="hidden" name="veprimi" value="shto_ze">';
            echo '<label>Shërbimi <select name="sherbim_id" required>';
            foreach ($this->faturimi->listoSherbimet() as $sherbimi) {
                echo '<option value="' . $sherbimi->id . '">' . Pamje::e($sherbimi->emri . ' (' . Pamje::euro($sherbimi->cmimiBaze) . ')') . '</option>';
            }
            echo '</select></label>';
            echo '<label>Sasia <input type="number" name="sasia" value="1" min="1" max="99" required></label>';
            echo '<button>Shto zë</button></form>';

            echo '<form method="post" action="' . $adresa . '" class="kartela rresht">' . Pamje::fushaCsrf();
            echo '<input type="hidden" name="veprimi" value="lloji">';
            echo '<label>Lloji i çmimit <select name="lloji">';
            foreach ($this->faturimi->listoLlojetECmimit() as $strategjia) {
                $zgjedhur = $strategjia->kodi() === $fatura->llojiCmimit() ? ' selected' : '';
                echo '<option value="' . Pamje::e($strategjia->kodi()) . '"' . $zgjedhur . '>' . Pamje::e($strategjia->emri()) . '</option>';
            }
            echo '</select></label><button>Ndrysho</button></form>';
            echo '</div>';
        }

        // Pagesat
        echo '<h2>Pagesat</h2>';
        if ($fatura->pagesat() === []) {
            echo '<p class="shenim">Ende nuk ka pagesa.</p>';
        } else {
            echo '<table><thead><tr><th>Data</th><th>Mënyra</th><th class="djathtas">Shuma</th></tr></thead><tbody>';
            foreach ($fatura->pagesat() as $pagesa) {
                echo '<tr><td>' . Pamje::e($pagesa->data) . '</td><td>' . Pamje::e($pagesa->emriIMenyres()) . '</td>';
                echo '<td class="djathtas">' . Pamje::euro($pagesa->shuma) . '</td></tr>';
            }
            echo '</tbody></table>';
        }

        if ($pranonPagesa) {
            echo '<div class="dy-kolona">';
            echo '<form method="post" action="' . $adresa . '" class="kartela rresht">' . Pamje::fushaCsrf();
            echo '<input type="hidden" name="veprimi" value="pagese">';
            echo '<label>Shuma (€) <input type="number" name="shuma" step="0.01" min="0.01" max="' . $fatura->mbetja() . '" value="' . $fatura->mbetja() . '" required></label>';
            echo '<label>Mënyra <select name="menyra">';
            foreach (Pagese::MENYRAT as $kodi => $emri) {
                echo '<option value="' . Pamje::e($kodi) . '">' . Pamje::e($emri) . '</option>';
            }
            echo '</select></label><button>Regjistro pagesën</button></form>';

            echo '<form method="post" action="' . $adresa . '" class="kartela rresht">' . Pamje::fushaCsrf();
            echo '<input type="hidden" name="veprimi" value="anulo">';
            echo '<span>Anulimi nuk kthehet mbrapsht. Pagesat e bëra rimbursohen.</span>';
            echo '<button class="rrezik">Anulo faturën</button></form>';
            echo '</div>';
        }

        Pamje::mbaro();
    }

    /** Fatura e anuluar nuk ka mbetje për t'u paguar. */
    private function mbetjaPerShfaqje(Fature $fatura): float
    {
        return $fatura->statusi() === StatusFature::E_ANULUAR ? 0.0 : $fatura->mbetja();
    }

    private function etiketaEStatusit(Fature $fatura): string
    {
        return '<span class="status ' . Pamje::e($fatura->statusi()->value) . '">' . Pamje::e($fatura->statusi()->etiketa()) . '</span>';
    }
}
