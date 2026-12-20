<?php
declare(strict_types=1);

namespace Klinika\Presentation\Perbashket;

use Klinika\Business\Perbashket\GabimBiznesi;
use Klinika\Business\Perbashket\SherbimiPacienteve;

final class FaqjaPacienteve
{
    public function __construct(private SherbimiPacienteve $pacientet)
    {
    }

    public function trajto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Pamje::kerkoCsrf();
            try {
                $pacienti = $this->pacientet->regjistro(
                    (string) ($_POST['emri'] ?? ''),
                    (string) ($_POST['mbiemri'] ?? ''),
                    (string) ($_POST['telefoni'] ?? ''),
                    (string) ($_POST['email'] ?? ''),
                    (string) ($_POST['numri_personal'] ?? ''),
                    (string) ($_POST['data_lindjes'] ?? ''),
                    isset($_POST['ka_sigurim']),
                );
                Pamje::sukses('Pacienti ' . $pacienti->emriIPlote() . ' u regjistrua.');
            } catch (GabimBiznesi $gabimi) {
                Pamje::gabim($gabimi->getMessage());
            }
            Pamje::ridrejto('?faqja=pacientet');
        }

        Pamje::fillo('Pacientët');

        echo '<table><thead><tr><th>Emri</th><th>Numri personal</th><th>Data e lindjes</th><th>Telefoni</th><th>Sigurimi</th></tr></thead><tbody>';
        foreach ($this->pacientet->listo() as $pacienti) {
            echo '<tr><td>' . Pamje::e($pacienti->emriIPlote()) . '</td>';
            echo '<td>' . Pamje::e($pacienti->numriPersonal) . '</td>';
            echo '<td>' . Pamje::e($pacienti->dataLindjes) . '</td>';
            echo '<td>' . Pamje::e($pacienti->telefoni) . '</td>';
            echo '<td>' . ($pacienti->kaSigurim ? 'po' : 'jo') . '</td></tr>';
        }
        echo '</tbody></table>';

        echo '<h2>Pacient i ri</h2>';
        echo '<form method="post" action="?faqja=pacientet" class="kartela rrjete">' . Pamje::fushaCsrf();
        echo '<label>Emri <input name="emri" required></label>';
        echo '<label>Mbiemri <input name="mbiemri" required></label>';
        echo '<label>Telefoni <input name="telefoni" required></label>';
        echo '<label>Email <input type="email" name="email"></label>';
        echo '<label>Numri personal <input name="numri_personal" required pattern="\d{10}" title="10 shifra"></label>';
        echo '<label>Data e lindjes <input type="date" name="data_lindjes" required></label>';
        echo '<label class="kuti"><input type="checkbox" name="ka_sigurim"> Ka sigurim shëndetësor</label>';
        echo '<button>Regjistro pacientin</button></form>';

        Pamje::mbaro();
    }
}
