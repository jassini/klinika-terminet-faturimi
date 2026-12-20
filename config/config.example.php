<?php
// Kopjoje këtë fajll si config/config.php dhe vendosi të dhënat e bazës tënde.
return [
    'db' => [
        'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=klinika;charset=utf8mb4',
        'perdoruesi' => 'root',
        'fjalekalimi' => '',
    ],
    // Kohëzgjatja standarde e një termini, në minuta.
    'kohezgjatja_terminit' => 30,
];
