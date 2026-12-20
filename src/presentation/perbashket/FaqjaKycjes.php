<?php
declare(strict_types=1);

namespace Klinika\Presentation\Perbashket;

use Klinika\Business\Perbashket\SherbimiAutentifikimit;

final class FaqjaKycjes
{
    public function __construct(private SherbimiAutentifikimit $autentifikimi)
    {
    }

    public function trajto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Pamje::kerkoCsrf();
            if (($_POST['veprimi'] ?? '') === 'dil') {
                Pamje::ckyc();
                Pamje::ridrejto('?faqja=kycja');
            }
            $perdoruesi = $this->autentifikimi->verifiko((string) ($_POST['emri'] ?? ''), (string) ($_POST['fjalekalimi'] ?? ''));
            if ($perdoruesi === null) {
                Pamje::gabim('Emri i përdoruesit ose fjalëkalimi është i gabuar.');
                Pamje::ridrejto('?faqja=kycja');
            }
            Pamje::kyc($perdoruesi);
            Pamje::ridrejto('?faqja=terminet');
        }

        Pamje::fillo('Kyçja');
        echo '<form method="post" action="?faqja=kycja" class="kartela e-ngushte">' . Pamje::fushaCsrf();
        echo '<label>Emri i përdoruesit <input name="emri" required autofocus></label>';
        echo '<label>Fjalëkalimi <input type="password" name="fjalekalimi" required></label>';
        echo '<button>Kyçu</button></form>';
        Pamje::mbaro();
    }
}
